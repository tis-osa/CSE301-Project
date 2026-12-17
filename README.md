# JeffQuant

JeffQuant is the campus events calendar for the University of Kurdistan Hewlêr (CSE301, team Maasdam N7).
Students browse and search approved events, save them to their calendar and get a reminder 24 hours before.
Organizers create events (with a venue clash check), publish them for approval and see how many students saved each one.
Admins approve or reject events with a reason. Live site: https://jeffquant.site

## Built with

- Front end: React 19 + Vite 8 (`CampusCal/`)
- API: plain PHP 8.3, layered as controllers, services and repositories (`api/`)
- Database: MySQL or MariaDB (`database/`)
- Tests: PHPUnit 11 (`tests/unit/`) and integration tests over HTTP (`tests/*_test.php`)

## Install

1. Install PHP 8.2 or newer (with pdo_mysql and curl), MySQL or MariaDB, Node.js 20+ and Composer.
2. Copy `api/.env.example` to `api/.env` and set the database name, user and password.
3. Create the database and demo data: `php database/install.php`
4. Install the tools: `npm install` (formatter), `cd CampusCal && npm install` (front end), `composer install` (PHPUnit).

Demo accounts (password `Password123!`): student@jeffquant.test, organizer@jeffquant.test, admin@jeffquant.test.

## Run

1. Start the API: `php -S 127.0.0.1:8000 -t api api/index.php`
2. In a second terminal: `cd CampusCal && npm run dev`, then open http://localhost:5173

Vite sends every `/api` call to the API on port 8000.

## Test

- Unit tests: `vendor/bin/phpunit --testdox` (or `composer test`). No database is needed.
- Integration tests: use a separate test database, never the real one.
  1. `DB_NAME=jeffquant_test php database/install.php`
  2. `DB_NAME=jeffquant_test php -S 127.0.0.1:8099 -t api api/index.php`
  3. In a second terminal, run each file, for example `DB_NAME=jeffquant_test php tests/search_test.php`
- Style: `npm run format:check` and `cd CampusCal && npm run lint`

## Deploy

`bash scripts/build.sh` builds the front end into `deploy/`. Upload the contents of `deploy/` to `public_html`,
create `api/.env` on the host, and add the cron job in `api/cron/` for the reminders.

## Team

- Ahmed Nawzad Fatel: Scrum Master and Technical Lead
- Alan Salahaddin Yasin: Product Owner and Quality Lead
- Ibrahim Mohammed Arif: Development Team
- Osamah Mohammed Mustafa: Development Team and Repository Keeper

We follow CODING_STANDARD.md. Work goes through feature branches and reviewed pull requests.