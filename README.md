# ad-laravel

Laravel scaffold of the AD department. It passes the CI gates as it is. Keep the layout, replace the sample, and build
your project on top.

## Stack

Laravel 13 (PHP 8.5), nwidart modules, Spatie Permission, Sanctum session cookies, LDAP sign-in, PostgreSQL, Redis,
Vue 3, Vite, Vuetify, Pinia.

## Layout

```
backend/                 Laravel application
backend/Modules/<Name>/  one folder per business module
frontend/resources/js/   Vue source
frontend/tests/          Vitest specs
docker/                  images used by CD
docker-compose.registry.yml  services deployed by CD
```

CI resolves these paths literally. Do not move the application to the repository root. Do not commit
`tools/qa-guardian`, `arch_rules/policies`, `arch_rules/semgrep`, `phpstan.neon` or `deptrac.yaml`: CI injects them.

## Run locally

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan user:create-local admin admin@example.com "Admin" --role=admin
php artisan serve

cd ../frontend
npm ci
npm run dev
```

## The pattern to copy

Roles is the worked example. Follow the same path for every feature:

| Step | Example |
|---|---|
| Route with an explicit gate | `backend/Modules/Identity/routes/api.php` |
| Validation | `Http/Requests/SaveRoleRequest.php` |
| Thin controller + audit log | `Http/Controllers/RoleController.php` |
| Business logic | `Services/RoleCatalogService.php` |
| Queries | `app/Repositories/RoleRepository.php` |
| Response shape | `Http/Resources/RoleResource.php` |
| API calls | `frontend/resources/js/modules/identity/services/roleService.js` |
| State | `frontend/resources/js/modules/identity/stores/roleStore.js` |
| Page | `frontend/resources/js/pages/admin/roles.vue` |
| Tests | `backend/Modules/Identity/tests`, `frontend/tests/role-store.spec.js` |

## Rules that fail a PR

- **Routes:** a write route naming a record uses `can:<ability>,<param>`; one without a record uses
  `permission:<name>` or `can:<ability>,<Class>`.
- **Queries:** `Model::query()`, `::where()`, `::find()` and `DB::` live only in `Repositories`.
- **Modules:** a module never imports another module. Keep `resources/views/.gitkeep` in every module.
- **Tables:** every data table has `timestamps`, `softDeletes`, `created_by`, `updated_by`, `deleted_by`. Models use
  `Blameable` and `BlameableObserver`. Name the column `status`, never `state`.
- **Config:** `env()` only in `config/*.php`.
- **Audit:** login, user, role, permission and token changes call `AuditLog::record()`. Never log a credential.
- **Frontend:** components never call axios directly. Never store a token in `localStorage` or `sessionStorage`.
- **Code:** `declare(strict_types=1)` in every PHP file, no `dd()` or `dump()`, comments in plain ASCII.

## Before opening a PR

```bash
cd backend && ./vendor/bin/pint && php artisan test
cd ../frontend && npm run lint && npm run test:run
```

The HEAD commit of the PR must carry `[ci]`, for example `[ci][feat] add stock module`. Add `[cd]` when the merge must
deploy.

Roles and permissions are seeded on deploy by `DeploySeeder`, which may only insert missing rows. List the first
administrators in `BOOTSTRAP_ADMINS`.
