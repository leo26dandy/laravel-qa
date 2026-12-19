# laravel-qa

A small Q&A ("Stack Overflow clone") application built with Laravel. Started as a 2020 tutorial project on Laravel 6 and upgraded in place through every major version to Laravel 13.

- **Framework:** Laravel 13
- **PHP:** 8.3+
- **Database:** MySQL / MariaDB (SQLite for tests)
- **Frontend:** Bootstrap 4 (frontend rewrite pending — see [Roadmap](#roadmap))
- **Tests:** PHPUnit 11

## Features

- Register / login
- List, view, create, edit, delete questions
- Only the author can edit or delete a question
- Rate limits on question writes, registration, password-reset email and login
- Passwords of at least 12 characters (checked against known breaches in production)

## Requirements

- PHP 8.3 or newer
- Composer 2
- MySQL 5.7+ or MariaDB 10.3+ (or SQLite for tests only)
- Node.js + npm (only needed if rebuilding frontend assets — pre-built assets ship in `public/`; the current Laravel Mix 4 build does not run on Node 22 and is replaced in the planned Vite step)

## Installation

```bash
git clone https://github.com/leo26dandy/laravel-qa.git
cd laravel-qa

composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your database credentials:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_qa
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

Create the database, then run migrations:

```bash
php artisan migrate
```

## Running the app

```bash
php artisan serve
```

Visit http://localhost:8000.

## Running tests

Tests use SQLite in-memory by default — no database setup required:

```bash
vendor/bin/phpunit --testdox
```

The same suite also runs against MariaDB/MySQL, using a separate database whose name must end in `_test` (the test bootstrap refuses any other database):

```bash
DB_PASSWORD=... vendor/bin/phpunit -c phpunit.mariadb.xml
```

CI runs both.

## Routes

| Method | URI                             | Action              | Auth |
|--------|---------------------------------|---------------------|------|
| GET    | `/questions`                    | List questions      | No   |
| GET    | `/questions/{question}`         | Show one question   | No   |
| GET    | `/questions/create`             | New question form   | Yes  |
| POST   | `/questions`                    | Create question     | Yes  |
| GET    | `/questions/{question}/edit`    | Edit question form  | Owner |
| PUT    | `/questions/{question}`         | Update question     | Owner |
| DELETE | `/questions/{question}`         | Delete question     | Owner |

`/` redirects to `/questions`.

## Roadmap

- Replace `Auth::routes()` / `laravel/ui` with Laravel Breeze (Blade + Tailwind)
- Replace Laravel Mix (webpack) with Vite; drop Bootstrap 4 in favor of Tailwind
- Add Answer, Vote, and Tag models to bring the app closer to a real Stack-Overflow-style forum

## Contributing

Pull requests welcome. Please:

1. Open an issue first for anything larger than a small fix, so the approach can be agreed on.
2. Include tests where behavior changes.
3. Keep commits focused; one logical change per commit.

## License

[MIT](LICENSE) © Leo Dandy
