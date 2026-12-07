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
$head = visit('HEAD');
check($head->getStatusCode() === 200 && $head->getContent() === '', 'HEAD opens the page without a response body');
check(DB::table('recommendations')->count() === 0, 'GET and HEAD never create records');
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
    'Missing genre' => ['genre' => ''],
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

// Конкретні приклади перевіряють різні поєднання жанру, настрою та часу.
$examples = [
    [['mood' => 'relax', 'genre' => 'drama', 'max_minutes' => 105], 'Soul'],
    [['mood' => 'adventure', 'genre' => 'drama', 'max_minutes' => 120], 'Coco'],
    [['mood' => 'inspire', 'genre' => 'sci-fi', 'max_minutes' => 120], 'Free Guy'],
    [['mood' => 'think', 'genre' => 'sci-fi', 'max_minutes' => 135], null],
];
foreach ($examples as [$input, $expectedTitle]) {
    $recommendation = $service->recommend($input);
    check(($recommendation['movie']['original_title'] ?? null) === $expectedTitle, 'Catalog example: '.($expectedTitle ?? 'no match'));
}

// Наступна частина використовує справжній файл SQLite і окремі PHP-процеси.
// Робочий database/database.sqlite залишається недоторканим.
$processTemp = sys_get_temp_dir().'/cinepick-tests-'.bin2hex(random_bytes(8));
mkdir($processTemp.'/sessions', 0777, true);
$processDatabase = $processTemp.'/database.sqlite';
touch($processDatabase);
config(['database.connections.sqlite.database' => $processDatabase]);
DB::purge('sqlite');
Artisan::call('migrate', ['--force' => true]);
$processKey = 'base64:'.base64_encode(random_bytes(32));
$processCookies = [];

function isolatedVisit(string $method, array $data = []): array
{
    global $processDatabase, $processTemp, $processKey, $processCookies;
    $process = proc_open([PHP_BINARY, __DIR__.'/isolated-request.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start the isolated PHP request.');
    }
    fwrite($pipes[0], json_encode([
        'method' => $method, 'data' => $data, 'cookies' => $processCookies,
        'database' => $processDatabase, 'sessions' => $processTemp.'/sessions', 'key' => $processKey,
    ], JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException('Isolated PHP request failed: '.$error);
    }
    $response = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    $processCookies = array_replace($processCookies, $response['cookies']);
    $response['body'] = base64_decode($response['body'], true);

    return $response;
}

$freshPage = isolatedVisit('GET');
preg_match('/name="_token" value="([^"]+)"/', $freshPage['body'], $processToken);
check($freshPage['status'] === 200 && isset($processToken[1]), 'A separate process opens an empty database and starts a file session');
$processInput = ['mood' => 'think', 'genre' => 'sci-fi', 'max_minutes' => 150, '_token' => $processToken[1]];
$post = isolatedVisit('POST', $processInput);
check($post['status'] === 302 && $post['count'] === 1, 'A separate process accepts CSRF from the file session and saves to SQLite');
$freshPage = isolatedVisit('GET');
check(str_contains($freshPage['body'], 'Знайшли дещо для тебе') && str_contains($freshPage['body'], 'Марсіянин'), 'A new PHP process restores the saved result from the flash session');
$refresh = isolatedVisit('GET');
check($refresh['count'] === 1 && ! str_contains($refresh['body'], 'Знайшли дещо для тебе'), 'The result is flashed once and refresh does not duplicate the record');
$post = isolatedVisit('POST', array_replace($processInput, ['max_minutes' => 121]));
check($post['status'] === 302 && $post['count'] === 1, 'Invalid input is rejected between processes without changing SQLite');
$errorPage = isolatedVisit('GET');
check(str_contains($errorPage['body'], 'Перевір поля нижче') && str_contains($errorPage['body'], 'value="121"'), 'File sessions preserve validation errors and old input between processes');
$post = isolatedVisit('POST', array_replace($processInput, ['_token' => 'wrong-token']));
check($post['status'] === 419 && $post['count'] === 1, 'A wrong CSRF token is rejected with persistent sessions');
for ($i = 0; $i < 11; $i++) {
    $post = isolatedVisit('POST', $processInput);
    check($post['status'] === 302 && $post['count'] === $i + 2, 'Persistent SQLite search '.($i + 2));
}
$finalPage = isolatedVisit('GET');
preg_match_all('/data-history-id="(\d+)"/', $finalPage['body'], $visibleIds);
check(array_map('intval', $visibleIds[1]) === range(12, 3), 'A fresh process renders exactly the latest ten persisted IDs: 12 to 3');
check(DB::table('recommendations')->count() === 12, 'Older results remain in SQLite even though the page shows only ten');
Artisan::call('migrate:rollback', ['--force' => true]);
check(! $app['db']->connection()->getSchemaBuilder()->hasTable('recommendations'), 'The migration can be rolled back on the isolated database');
Artisan::call('migrate', ['--force' => true]);
check($app['db']->connection()->getSchemaBuilder()->hasTable('recommendations'), 'The migration can be applied again after rollback');
DB::disconnect('sqlite');
// Видаляємо лише власні тимчасові файли, не використовуємо рекурсивне видалення.
foreach (glob($processTemp.'/sessions/*') as $sessionFile) {
    unlink($sessionFile);
}
foreach ([$processDatabase, $processDatabase.'-wal', $processDatabase.'-shm'] as $databaseFile) {
    if (is_file($databaseFile)) {
        unlink($databaseFile);
    }
}
rmdir($processTemp.'/sessions');
rmdir($processTemp);

echo "\nPassed: $checks checks. Working database unchanged.\n";
