# laravel-qa

A small Q&A ("Stack Overflow clone") application built with Laravel. Started as a 2020 tutorial project on Laravel 6 and upgraded in place through every major version to Laravel 13.

- **Framework:** Laravel 13
- **PHP:** 8.3+
- **Database:** MySQL / MariaDB (SQLite for tests)
- **Frontend:** Blade + Tailwind CSS 3 + Alpine.js, built with Vite
- **Auth:** Laravel Breeze (Blade stack)
- **Tests:** PHPUnit 11

## Features

- Register / login / password reset by email
- List, view, create, edit, delete questions
- Answer questions; edit and delete your own answers
- The question owner can mark one best answer, which is listed first
- Only the author can edit or delete a question or an answer
- Rate limits on question and answer writes, registration, password-reset email and login
- Passwords of at least 12 characters (checked against known breaches in production)

## Requirements

- PHP 8.3 or newer
- Composer 2
- MySQL 5.7+ or MariaDB 10.3+ (or SQLite for tests only)
- Node.js `^20.19.0 || >=22.12.0` and npm (to build the CSS and JS; CI uses Node 24)

## Installation

```bash
git clone https://github.com/leo26dandy/laravel-qa.git
cd laravel-qa

composer install
cp .env.example .env
php artisan key:generate

npm ci
npm run build
```

Run `composer install` before `npm run build`: Tailwind reads Laravel's pagination views from `vendor/`. Built files go to `public/build` (not in git); without them every page fails with "Vite manifest not found". During development, `npm run dev` rebuilds on change.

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

Tests use SQLite in-memory by default — no database setup and no frontend build required:

```bash
vendor/bin/phpunit --testdox
```

The same suite also runs against MariaDB/MySQL, using a separate database whose name must end in `_test` (the test bootstrap refuses any other database):

```bash
DB_PASSWORD=... vendor/bin/phpunit -c phpunit.mariadb.xml
```

CI runs both.

## Routes

| Method | URI                                 | Action                            | Auth           |
|--------|-------------------------------------|-----------------------------------|----------------|
| GET    | `/questions`                        | List questions                    | No             |
| GET    | `/questions/{question}`             | Show one question and its answers | No             |
| GET    | `/questions/create`                 | New question form                 | Yes            |
| POST   | `/questions`                        | Create question                   | Yes            |
| GET    | `/questions/{question}/edit`        | Edit question form                | Question owner |
| PUT    | `/questions/{question}`             | Update question                   | Question owner |
| DELETE | `/questions/{question}`             | Delete question                   | Question owner |
| POST   | `/questions/{question}/answers`     | Post an answer                    | Yes            |
| PUT    | `/questions/{question}/best-answer` | Mark the best answer              | Question owner |
| DELETE | `/questions/{question}/best-answer` | Remove the best answer mark       | Question owner |
| GET    | `/answers/{answer}/edit`            | Edit answer form                  | Answer author  |
| PUT    | `/answers/{answer}`                 | Update answer                     | Answer author  |
| DELETE | `/answers/{answer}`                 | Delete answer                     | Answer author  |

`/` redirects to `/questions`. Auth pages: `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`; `POST /logout`.

## Roadmap

- Add votes, tags, user profiles and search to bring the app closer to a real Stack-Overflow-style forum

## Contributing

Pull requests welcome. Please:

1. Open an issue first for anything larger than a small fix, so the approach can be agreed on.
2. Include tests where behavior changes.
3. Keep commits focused; one logical change per commit.

## License

[MIT](LICENSE) © Leo Dandy
