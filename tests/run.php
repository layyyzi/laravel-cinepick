<?php

use App\Services\RecommendationService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app['env'] = 'local';

// Тестова база в пам'яті, робоча історія не змінюється.
config([
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'database.connections.sqlite.database' => ':memory:',
    'session.driver' => 'array',
    'session.secure' => false,
]);
DB::purge('sqlite');
Artisan::call('migrate', ['--force' => true]);
$cookies = [];
$checks = 0;

function check($condition, $message)
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
    echo "OK: $message\n";
}

function visit($method, $data = [])
{
    global $kernel, $cookies;
    $request = Request::create('http://localhost/', $method, $data, $cookies, [], ['HTTP_ACCEPT' => 'text/html']);
    $response = $kernel->handle($request);
    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }
    $kernel->terminate($request, $response);
    return $response;
}

check(count($app['router']->getRoutes()) === 1, 'Один маршрут');
$page = visit('GET');
check($page->getStatusCode() === 200, 'Сторінка відкривається');
check(visit('HEAD')->getStatusCode() === 200, 'HEAD не перевіряє поля форми');
preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $token);
$input = ['mood' => 'think', 'genre' => 'sci-fi', 'max_minutes' => 150];
check(visit('POST', $input)->getStatusCode() === 419, 'Форма захищена CSRF');
$input['_token'] = $token[1];
check(visit('POST', $input)->getStatusCode() === 302, 'Після підбору є перенаправлення');
check(DB::table('recommendations')->count() === 1, 'Підбір збережено');
check(str_contains(visit('GET')->getContent(), 'Марсіянин'), 'Результат показано на сторінці');
visit('GET');
check(DB::table('recommendations')->count() === 1, 'Оновлення не створює дубль');

foreach ([['max_minutes' => 121], ['max_minutes' => 45], ['max_minutes' => 255], ['genre' => 'wrong'], ['mood' => []]] as $change) {
    visit('POST', array_replace($input, $change));
    check(DB::table('recommendations')->count() === 1, 'Некоректні дані не зберігаються');
}
visit('POST', array_replace($input, ['max_minutes' => 90]));
check(DB::table('recommendations')->latest('id')->value('movie') === null, 'Спроба без збігів теж зберігається');
check(str_contains(visit('GET')->getContent(), 'Цього разу без збігів'), 'Є повідомлення без збігів');

$service = $app->make(RecommendationService::class);
for ($i = 0; $i < 12; $i++) {
    $service->recommend(['mood' => 'relax', 'genre' => 'any', 'max_minutes' => 120]);
}
check($service->latestTen()->pluck('id')->all() === range(14, 5), 'Вибираються 10 найновіших записів');
check(substr_count(visit('GET')->getContent(), 'data-history-id=') === 10, 'На сторінці рівно 10 записів');
echo "\nПройдено перевірок: $checks\n";
