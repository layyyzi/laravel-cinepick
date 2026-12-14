# CinePick

Мініпроєкт на Laravel для підбору фільму. Обираєш настрій, жанр і час, а сайт показує відповідний фільм та останні 10 підборів.

[Демо на GitHub Pages](https://layyyzi.github.io/laravel-cinepick/)

## Запуск

Потрібні PHP 8.2+, Composer і розширення PHP `pdo_sqlite`. У мене проєкт запускається через XAMPP. MySQL та npm не потрібні.

У PowerShell:

```powershell
git clone https://github.com/layyyzi/laravel-cinepick.git
cd laravel-cinepick
composer install
Copy-Item .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
php artisan serve
```

Відкрий http://127.0.0.1:8000. Термінал залиш відкритим, для зупинки натисни `Ctrl+C`.

Якщо PHP не знайдено, додай його в PATH або замість `php` використовуй `C:\xampp\php\php.exe`. У Linux та macOS замість `Copy-Item .env.example .env` виконай `cp .env.example .env`.

Для повторного запуску достатньо команди `php artisan serve` у папці проєкту.

## Що реалізовано

- Підбір за настроєм, жанром і тривалістю з каталогу 8 фільмів.
- Перевірка введених даних і повідомлення, якщо збігів немає.
- Збереження підборів у SQLite та показ останніх 10 записів.
- Розгортання запису історії для перегляду умов.

## Де що знаходиться

- `routes/web.php` — один маршрут `/` для GET і POST.
- `app/Http/Controllers/RecommendationController.php` — обробка запиту.
- `app/Http/Requests/RecommendationRequest.php` — правила для полів форми.
- `app/Rules/ViewingTimeValidator.php` — перевірка кроку 15 хвилин.
- `app/Services/RecommendationService.php` — підбір фільму й робота з базою.
- `database/migrations/` — одна міграція таблиці `recommendations`.
- `config/movies.php` — каталог фільмів, який можна доповнювати.
- `resources/views/` — сторінка та іконки, `public/style.css` — оформлення.

Службову таблицю `migrations` створює сам Laravel. Дані застосунку зберігаються тільки в `recommendations`.

## Перевірка

```bash
php artisan route:list
composer test
```

Для прикладу обери «Хочу замислитися», «Фантастика» і 150 хв — має з’явитися «Марсіянин». Якщо вказати 90 хв, буде повідомлення без збігів. При значенні 121 хв форма покаже помилку.

## GitHub Pages

Pages показує окреме демо на HTML і JavaScript. Там немає PHP та SQLite, тому історія зберігається у браузері. Для перевірки Laravel потрібно запустити проєкт за інструкцією вище.

Файли демо лежать у `docs`. Після зміни оформлення чи каталогу їх можна оновити:

```bash
php tools/build-pages.php
node tests/pages.test.mjs
```

Node.js потрібен тільки для цієї перевірки демо. У налаштуваннях репозиторію для Pages вибираються гілка `main` і папка `/docs`.
