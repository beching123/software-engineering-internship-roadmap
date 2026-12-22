# Velour - Product Catalogue & Admin Panel

A Laravel product catalogue with a public storefront and a protected admin panel
(products, categories, image uploads, delete confirmations).

* **Storefront** - home page, shop with search + category filter + pagination, product pages
* **Admin** - sign-in and create-account pages, dashboard, product CRUD, category CRUD, image upload with preview,
  designed delete-confirmation dialog
* **Stack** - Laravel 13, PostgreSQL, Blade, Vite + Tailwind CSS 4, a little vanilla JavaScript

> New to the code? Read **[STUDY_GUIDE.md](STUDY_GUIDE.md)** - it explains every part, why it was used and what the alternatives were.

## Requirements

| Tool | Version |
|------|---------|
| PHP | **8.4 or newer** (the locked Symfony 8 packages need it) with extensions `pdo_pgsql`, `mbstring`, `fileinfo`, `openssl`, `ctype`, `xml` (and `gd` + `pdo_sqlite` to run the tests) |
| Composer | 2.x |
| Node.js | 20+ (for building CSS/JS) |
| PostgreSQL | 13+ |

## Setup

```bash
# 1. install dependencies
composer install
npm install

# 2. environment file + app key
cp .env.example .env            # on Windows: copy .env.example .env
php artisan key:generate

# 3. create an empty PostgreSQL database (name must match DB_DATABASE in .env)
createdb product_catalogue      # or create it in pgAdmin

# 4. open .env and set DB_USERNAME / DB_PASSWORD, and choose the admin login:
#    ADMIN_EMAIL=...   ADMIN_PASSWORD=...
#    and the code people need to use the "Create account" page: ADMIN_REGISTRATION_CODE=...

# 5. create the tables and the admin account
php artisan migrate --seed

# 6. make uploaded images reachable from the browser (one time)
php artisan storage:link

# 7. build the CSS/JS
npm run build
```

The shop starts empty: sign in to the admin panel and add categories and products. Whatever you add there is what the storefront shows.

## Run

```bash
php artisan serve
```

* Store: <http://127.0.0.1:8000>
* Admin: <http://127.0.0.1:8000/login> - sign in with the `ADMIN_EMAIL` / `ADMIN_PASSWORD` from your `.env`
* New admin accounts: <http://127.0.0.1:8000/register> - needs the `ADMIN_REGISTRATION_CODE` from your `.env`

While editing CSS/JS, run `npm run dev` in a second terminal for instant reloads.

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database, so they never touch your real PostgreSQL data.
They cover the public pages, login/logout/throttling, route protection, product and
category create/update/delete, image storage, validation and the delete confirmation markup.
To run them against PostgreSQL instead, create a database `product_catalogue_test` and run
`DB_CONNECTION=pgsql DB_DATABASE=product_catalogue_test php artisan test`.

## Configuration worth knowing

| Setting (`.env`) | Purpose |
|---|---|
| `APP_NAME` | Brand name shown in headers, titles and the logo mark |
| `CATALOGUE_CURRENCY` | Symbol before prices, e.g. `$`, `EUR `, `FCFA ` |
| `ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Account created by the seeder. **Change the password.** |
| `ADMIN_REGISTRATION_CODE` | Secret code required on the "Create account" page. **Change it.** Leave it empty to switch registration off. |

Other options (items per page) are in `config/catalogue.php`.
