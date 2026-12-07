<?php

// Невеликий інтеграційний набір без додаткових пакетів для тестування.
// SQLite працює в пам'яті: робочі записи користувача не змінюються.
use App\Services\RecommendationService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app['env'] = 'local'; // CSRF залишається ввімкненим навіть у цьому тестовому запуску.
config([
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'app.debug' => true,
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'session.driver' => 'array',
    'session.secure' => false,
]);
DB::purge('sqlite');
Artisan::call('migrate', ['--force' => true]);

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (! $condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
    $checks++;
    echo "OK: $message\n";
}

$cookies = [];
function visit(string $method, array $data = [], string $uri = '/'): Response
{
    global $kernel, $cookies;
    $request = Request::create('http://localhost'.$uri, $method, $data, $cookies, [], [
        'HTTP_ACCEPT' => 'text/html', 'HTTP_REFERER' => 'http://localhost/',
    ]);
    $response = $kernel->handle($request);
    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }
    $kernel->terminate($request, $response);

    return $response;
}

function token(): string
{
    $response = visit('GET');
    preg_match('/name="_token" value="([^"]+)"/', $response->getContent(), $matches);
    check(isset($matches[1]), 'The form has a CSRF token');

    return $matches[1];
}

$routes = $app['router']->getRoutes();
check(count($routes) === 1, 'Exactly one application route');
$methods = $routes->getByName('recommendations')->methods();
sort($methods);
check($methods === ['GET', 'HEAD', 'POST'], 'One route accepts GET, HEAD and POST');
check(count(glob(__DIR__.'/../database/migrations/*.php')) === 1, 'Exactly one migration');
$tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND name != 'migrations'");
check(array_column($tables, 'name') === ['recommendations'], 'Exactly one application table');

$page = visit('GET');
check($page->getStatusCode() === 200 && str_contains($page->getContent(), 'CinePick'), 'The page opens');
check(str_contains($page->getContent(), 'Перший вечір ще попереду'), 'Empty history is explained');
$valid = ['mood' => 'think', 'genre' => 'sci-fi', 'max_minutes' => 150];
$response = visit('POST', $valid);
check($response->getStatusCode() === 419 && DB::table('recommendations')->count() === 0, 'POST without CSRF is rejected without a database write');

$valid['_token'] = token();
$response = visit('POST', $valid + ['movie' => ['title' => 'Injected movie']]);
check($response->getStatusCode() === 302, 'A valid POST redirects to GET');
check(DB::table('recommendations')->count() === 1, 'A valid POST saves exactly one record');
$saved = json_decode(DB::table('recommendations')->value('movie'), true, 512, JSON_THROW_ON_ERROR);
check($saved['title'] === 'Марсіянин', 'All three filters are applied; user-provided movie data is ignored');
$page = visit('GET');
check(str_contains($page->getContent(), 'Знайшли дещо для тебе') && str_contains($page->getContent(), 'Марсіянин'), 'The selected movie is shown after redirect');
visit('GET');
check(DB::table('recommendations')->count() === 1, 'Refreshing GET does not create another record');

$invalidCases = [
    'Missing mood' => ['mood' => ''],
    'Unknown mood' => ['mood' => 'unknown'],
    'Array instead of mood' => ['mood' => ['think']],
    'Unknown genre' => ['genre' => 'unknown'],
    'Array instead of genre' => ['genre' => ['drama']],
    'Missing time' => ['max_minutes' => ''],
    'Non-integer time' => ['max_minutes' => '120.5'],
    'Time below the minimum' => ['max_minutes' => 45],
    'Time above the maximum' => ['max_minutes' => 255],
    'Custom validator: wrong step' => ['max_minutes' => 121],
    'Array instead of time' => ['max_minutes' => [120]],
];
foreach ($invalidCases as $name => $changes) {
    $data = array_replace($valid, $changes, ['_token' => token()]);
    $before = DB::table('recommendations')->count();
    $response = visit('POST', $data);
    check($response->getStatusCode() === 302 && DB::table('recommendations')->count() === $before, $name.' is rejected');
    $page = visit('GET');
    check(str_contains($page->getContent(), 'Перевір поля нижче'), $name.' shows a validation message');
}

$response = visit('POST', ['mood' => 'think', 'genre' => 'sci-fi', 'max_minutes' => 90, '_token' => token()]);
check($response->getStatusCode() === 302 && DB::table('recommendations')->orderByDesc('id')->value('movie') === null, 'No match is saved as a valid unsuccessful search');
check(str_contains(visit('GET')->getContent(), 'Цього разу без збігів'), 'No match is explained on the page');

$service = $app->make(RecommendationService::class);
foreach (RecommendationService::MOODS as $mood => $label) {
    foreach ([60, 120, 240] as $minutes) {
        $result = $service->recommend(['mood' => $mood, 'genre' => 'any', 'max_minutes' => $minutes]);
        check($result['movie'] === null || ($result['movie']['minutes'] <= $minutes && in_array($mood, $result['movie']['moods'], true)), "Mood and time limits: $mood / $minutes");
    }
}
$history = $service->latestTen();
$expected = DB::table('recommendations')->orderByDesc('id')->limit(10)->pluck('id')->all();
check($history->count() === 10 && $history->pluck('id')->all() === $expected, 'History contains exactly the newest ten records in descending ID order');
$page = visit('GET');
check(substr_count($page->getContent(), 'data-history-id=') === 10, 'Exactly ten history items are rendered');
check(visit('DELETE')->getStatusCode() === 405, 'Unsupported HTTP methods are rejected');
check(visit('GET', [], '/unknown')->getStatusCode() === 404, 'Unknown paths return 404');

echo "\nPassed: $checks checks. Working database unchanged.\n";
