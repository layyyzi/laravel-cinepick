<?php

// Статичне демо використовує той самий Blade-шаблон, стилі та каталог.
use App\Services\RecommendationService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
config([
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'session.driver' => 'array',
]);
DB::purge('sqlite');
Artisan::call('migrate', ['--force' => true]);
$request = Request::create('https://cinepick.example/');
$response = $kernel->handle($request);
$kernel->terminate($request, $response);
if ($response->getStatusCode() !== 200) {
    throw new RuntimeException('Не вдалося сформувати демосторінку.');
}

$html = $response->getContent();
$html = preg_replace('~https?://cinepick\.example/?~', './', $html);
$html = str_replace('<title>CinePick — кіно під твій настрій</title>', '<title>CinePick — демоверсія</title>', $html);
$html = preg_replace('/<input[^>]*name="_token"[^>]*>/u', '', $html);
$html = str_replace('<form method="POST" action="./">', '<form method="GET" action="./">', $html);
$html = str_replace('<button class="submit-button" type="submit">', '<button class="submit-button" type="submit" disabled>', $html);
$notice = '<aside class="demo-notice"><strong>Демоверсія</strong><span>Історія зберігається тільки в цьому браузері.</span><a href="https://github.com/layyyzi/laravel-cinepick#readme" target="_blank" rel="noopener noreferrer">Laravel-проєкт та інструкція</a><span id="storage-message" hidden></span></aside><noscript><p class="demo-notice">Для підбору фільмів у демоверсії потрібно увімкнути JavaScript.</p></noscript>';
$html = str_replace('</header>', '</header>'.$notice, $html);
$catalog = json_encode([
    'movies' => config('movies'),
    'moods' => RecommendationService::MOODS,
    'genres' => RecommendationService::GENRES,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
$html = str_replace('</body>', '<script id="cinepick-data" type="application/json">'.$catalog.'</script><script type="module" src="./demo.js"></script></body>', $html);
$html = str_replace('</head>', '<link rel="stylesheet" href="./demo.css"></head>', $html);
$html = preg_replace('/[ \t]+$/m', '', $html);

$destination = $root.'/docs';
file_put_contents($destination.'/index.html', $html);
copy($root.'/public/style.css', $destination.'/style.css');
copy($root.'/public/favicon.svg', $destination.'/favicon.svg');
file_put_contents($destination.'/.nojekyll', '');
echo "GitHub Pages demo generated in docs/. Working SQLite database unchanged.\n";
