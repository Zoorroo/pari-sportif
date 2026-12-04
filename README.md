# Paribet — fictional sports-betting platform

Pedagogical Symfony app (ESGI, year 4, Web Engineering, 2025–2026). Players bet virtual money on sport events, with responsible-gaming limits, a manager back office, and an admin KPI dashboard.

> Fictional, education-only. Do not use in production.

*FR : le README français actuel du dépôt est déjà clair ; cette version anglaise est destinée aux recruteurs internationaux.*

## Stack

- **PHP 8.1+** / **Symfony 6.4** (Twig, Security, Forms, Mailer, Messenger, Validator)
- **Doctrine ORM** + migrations (SQLite by default, PostgreSQL supported)
- **PHPUnit**, **PHPStan**, Doctrine fixtures
- **Docker** + GitLab CI (build, static analysis, tests, `composer audit`, image build)

## Features (implemented in this repo)

**Player (`ROLE_USER`)**
- Registration with an age check (≥ 18)
- Virtual wallet (deposits, transaction history)
- Bets on published events (odds are frozen when the bet is placed)
- Responsible-gaming daily limits, with a delay before a limit increase is applied
- Temporary self-exclusion
- Password reset

**Manager (`ROLE_MANAGER`)**
- CRUD for sport events (draft → published → closed)
- Settlement with a winning outcome and payout calculation
- Cancellation with refunds of pending bets

**Admin (`ROLE_ADMIN`)**
- User management (roles, suspension)
- KPI dashboard (users, dormant funds, stakes, GGR)
- Global bet audit

**Public REST API**
- `GET /api/events` — published events (JSON)
- `GET /api/events/{id}` — event detail with odds

A console command (`app:limits:apply-pending`) applies limit increases when they fall due.

## Screenshots

<!-- Add captures: player wallet, event page, admin dashboard. -->

![Player wallet](docs/screenshot-wallet.png)
![Admin dashboard](docs/screenshot-admin.png)

## Run locally

Prerequisites: PHP 8.1+ with `ctype`, `iconv`, and `pdo_sqlite` (or `pdo_pgsql`), and Composer.

```bash
git clone https://github.com/Zoorroo/pari-sportif.git
cd pari-sportif
composer install
cp .env.example .env
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
symfony server:start
# or: php -S 127.0.0.1:8000 -t public
```

App: [http://127.0.0.1:8000](http://127.0.0.1:8000)

Demo accounts (from fixtures):

| Email | Role | Password |
|-------|------|----------|
| admin@paribet.fr | Admin | admin123 |
| manager@paribet.fr | Manager | manager123 |
| user@paribet.fr | Player | user123 |

```bash
vendor/bin/phpunit
vendor/bin/phpstan analyse --memory-limit=512M
```

## What I learned

- Designing a domain with Doctrine entities, enums, voters, and application services
- Responsible-gaming rules (delayed limit changes, self-exclusion, suspended users)
- Exposing a small public API with DTOs alongside a Twig UI
- Putting PHPUnit, PHPStan, and a multi-stage CI pipeline around a Symfony app
