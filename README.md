# Multi-tenancy

A Laravel application exploring database-per-tenant isolation for companies, users and projects. Each tenant has its own users, roles, companies and projects. The original application uses ULIDs for user IDs, Livewire for its screens and Spatie packages for tenant switching and roles.

## Run locally

Requirements: Docker with Compose. The commands below use the included PHP 8.5, MySQL 8.4 and Node 24 containers.

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose run --rm node npm ci
docker compose run --rm node npm run build
docker compose exec app php artisan migrate --database=mysql --path=database/migrations/landlord --force
docker compose exec app php artisan tenant:create tenant1 tenant1.localhost
docker compose exec app php artisan tenant:create tenant2 tenant2.localhost
```

Visit `http://tenant1.localhost:8088` and `http://tenant2.localhost:8088`. Use `APP_PORT` to change the host port, and set `APP_UID`/`APP_GID` if your local user is not 1000:1000. The sample environment and database root credentials are for local development only. Registration is open on each tenant host.

To populate both tenants with sample data, run:

```sh
docker compose exec app php artisan tenants:artisan 'db:seed --force'
```

The demo administrator is `john.doe@example.com` with password `password123`. Seed only disposable local databases. Admins can list and create users, and manage companies; moderators can list companies assigned to them. Project creators and admins can edit projects. The remaining unlinked CRUD components are placeholders; project creation and role assignment are not exposed in the UI.

Email is written to the application log in the sample configuration. Configure a mail transport to send password-reset messages.

## Architecture and decisions

The `mysql` connection points to the landlord database, which maps a unique hostname to a tenant database. Requests resolve the hostname before starting the session; an unknown host returns 404. The `tenant` connection is the default for application data. Spatie's switch task selects the database and clears it after the request; tenant-aware jobs use the same switching mechanism. Sessions are bound to a tenant ID, and the permission cache uses a process-local array store that is cleared on each switch. This avoids sharing permission data between tenants at the cost of caching it only for the current process.

Tenant provisioning validates the database identifier, creates a database, records the mapping and runs tenant migrations. It removes the newly created database if provisioning fails. The local MySQL account has database-creation privileges for this demonstration; a deployment should restrict provisioning credentials and trusted proxy/host configuration to its environment. Do not expose the development credentials or debug mode publicly.

Landlord and tenant migrations are in `database/migrations/landlord` and `database/migrations/tenant`. The older root migrations remain for historical reference and are **not** the installation path. This is a fresh-install schema; there is no tested migration of existing application data from the original prototype. Back up and plan a data migration before using it with an existing database.

## Checks

Tests deliberately use separate databases named `landlord_test` and `tenant_test`. They recreate or clear test data; never point them at databases containing useful data. Create those databases once in the local MySQL container:

```sh
docker compose exec db mysql -uroot -plocal-password -e 'CREATE DATABASE IF NOT EXISTS landlord_test; CREATE DATABASE IF NOT EXISTS tenant_test;'
docker compose exec app php artisan test
docker compose exec app vendor/bin/phpstan analyse --no-progress --memory-limit=512M
docker compose exec app composer audit --locked
docker compose run --rm node npm audit
```

The feature tests exercise isolated tenant databases, unknown hosts, session binding, provisioning validation, authentication and management authorization. GitHub Actions runs the checks against MySQL as well as building the frontend.
