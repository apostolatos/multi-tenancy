# Multi-tenancy

A small Laravel application for experimenting with a database per tenant. Users belong to companies, and projects belong to a company and have a creator. Each tenant has its own database, users and roles.

The application uses PHP 8.5, Laravel 13, Livewire and MySQL. Tenant switching and roles are handled by Spatie's multitenancy and permission packages. User IDs are ULIDs.

## Getting started

You will need Docker and Docker Compose.

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose run --rm node npm ci
docker compose run --rm node npm run build
```

Create the landlord tables, then provision two tenants:

```sh
docker compose exec app php artisan migrate --database=mysql --path=database/migrations/landlord --force
docker compose exec app php artisan tenant:create tenant1 tenant1.localhost
docker compose exec app php artisan tenant:create tenant2 tenant2.localhost
```

The application is available at [tenant1.localhost:8088](http://tenant1.localhost:8088) and [tenant2.localhost:8088](http://tenant2.localhost:8088). Set `APP_PORT` to use a different port, or `APP_UID` and `APP_GID` if your local user does not use ID 1000.

Registration is enabled on each tenant. To add sample companies, projects and an administrator to both databases:

```sh
docker compose exec app php artisan tenants:artisan 'db:seed --force'
```

The sample administrator is `john.doe@example.com` / `password123`. Use the seed data and the credentials in `.env.example` only locally. Mail is logged by default; configure a mail transport to send password-reset messages.

## How tenancy works

The landlord database stores tenant names, hostnames and database names. The `mysql` connection points to that database; the `tenant` connection is used for application data.

For each request, middleware looks up the hostname and switches the tenant connection before the session starts. Unknown hosts return 404. Sessions carry the tenant ID, so a session from another tenant is invalidated. The permission cache uses an in-memory store and is cleared when the tenant changes. Tenant-aware jobs use the same database-switching task.

The `tenant:create` command validates its arguments, creates the database and runs its migrations. The local database account has permission to create databases. A deployment needs appropriately restricted provisioning credentials and trusted host and proxy settings.

Landlord and tenant migrations live in `database/migrations/landlord` and `database/migrations/tenant`. The older migrations in the root directory are retained from the original prototype and are not used in the setup above. **There is no tested migration path for data from the original schema.**

Company creation and editing use the same validated `CompanyData` DTO and rules, keeping the fields consistent across both forms. Project editing uses `ProjectData` for its validated fields.

## Current functionality

- Administrators can list and create users, and list, create and edit companies.
- Moderators can list companies assigned to them.
- Project creators and administrators can edit projects.

Project creation and role assignment are not exposed in the UI. Other unlinked CRUD components are still placeholders.

## Tests and checks

The tests use two dedicated MySQL databases, `landlord_test` and `tenant_test`, and clear their data. Create them once before running the suite:

```sh
docker compose exec db mysql -uroot -plocal-password -e 'CREATE DATABASE IF NOT EXISTS landlord_test; CREATE DATABASE IF NOT EXISTS tenant_test;'
docker compose exec app php artisan test
```

The suite covers authentication, tenant database separation, session binding, provisioning and management permissions. To run static analysis and dependency audits:

```sh
docker compose exec app vendor/bin/phpstan analyse --no-progress --memory-limit=512M
docker compose exec app composer audit --locked
docker compose run --rm node npm audit
```

The same checks and the frontend build are configured in GitHub Actions.
