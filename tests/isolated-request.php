<?php

// Один запит в окремому PHP-процесі для перевірки файлових сесій і SQLite.
// Використовується тільки tests/run.php, не є маршрутом застосунку.
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app['env'] = 'local';
config([
    'app.key' => $input['key'],
    'app.debug' => true,
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $input['database'],
    'session.driver' => 'file',
    'session.files' => $input['sessions'],
    'session.secure' => false,
]);
DB::purge('sqlite');

$request = Request::create('http://localhost/', $input['method'], $input['data'] ?? [], $input['cookies'] ?? [], [], [
    'HTTP_ACCEPT' => 'text/html', 'HTTP_REFERER' => 'http://localhost/',
]);
$response = $kernel->handle($request);
$cookies = [];
foreach ($response->headers->getCookies() as $cookie) {
    $cookies[$cookie->getName()] = $cookie->getValue();
}
$kernel->terminate($request, $response);
echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => base64_encode($response->getContent()),
    'cookies' => $cookies,
    'count' => DB::table('recommendations')->count(),
], JSON_THROW_ON_ERROR);
