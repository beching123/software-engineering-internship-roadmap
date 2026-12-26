# Velour: Product Catalogue and Admin Panel

A Laravel product catalogue with a public storefront and a protected admin panel.

* **Storefront**: home page, shop with search, category filter and pagination, product pages
* **Admin panel**: sign in, create account, dashboard, product and category management,
  image upload with preview, designed delete confirmations
* **Stack**: Laravel 13, PostgreSQL, Blade, Vite + Tailwind CSS 4, a little vanilla JavaScript

> New to the code? Read **[STUDY_GUIDE.md](STUDY_GUIDE.md)**. It explains every part, why it
> was used and what the alternatives were.

## Requirements

| Tool | Version |
|------|---------|
| PHP | **8.4+** with `pdo_pgsql`, `mbstring`, `fileinfo`, `openssl`, `ctype`, `xml` (`gd` and `pdo_sqlite` too, to run the tests) |
| Composer | 2.x |
| Node.js | 20+ |
| PostgreSQL | 13+ |

## Quick start

This repository contains **no passwords or keys**. You supply your own values in a private
`.env` file, which Git ignores.

```bash
# 1. install dependencies
composer install
npm install

# 2. create YOUR private settings file and the app key
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate

# 3. create an empty PostgreSQL database, e.g.
createdb product_catalogue

# 4. open .env and fill in YOUR values (see the table below):
#    DB_USERNAME, DB_PASSWORD, ADMIN_EMAIL, ADMIN_PASSWORD

# 5. build the tables and create your admin account
php artisan migrate --seed

# 6. make uploaded images reachable (one time) and build CSS/JS
php artisan storage:link
npm run build

# 7. run
php artisan serve               # http://127.0.0.1:8000
```

Sign in at `/login` with the `ADMIN_EMAIL` and `ADMIN_PASSWORD` you put in `.env`.
The shop starts empty: add categories and products in the admin panel.

## Environment variables

Set these in `.env` locally, or in the environment-variable settings of your host.
**Never** write real values in `.env.example`, in code, or in a commit.

| Variable | Required | Purpose |
|---|---|---|
| `APP_KEY` | yes | Encryption key. Created by `php artisan key:generate` |
| `APP_ENV`, `APP_DEBUG` | yes | `local` / `true` on your computer. On a server: `production` / `false` |
| `APP_URL` | yes | The address of the site |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE` | yes | Where your PostgreSQL database is |
| `DB_USERNAME`, `DB_PASSWORD` | yes | Your database login |
| `ADMIN_EMAIL` | yes (to seed) | Email of the first admin. No default |
| `ADMIN_PASSWORD` | yes (to seed) | Password of the first admin. No default. 8+ characters; examples like `password` are refused |
| `ADMIN_USERNAME` | no | Display name of the first admin (default `admin`) |
| `ADMIN_REGISTRATION_CODE` | no | Secret code for the `/register` page. **Empty = registration is off** (default) |
| `CATALOGUE_CURRENCY` | no | Symbol before prices, e.g. `$`, `EUR `, `FCFA ` |

If `ADMIN_EMAIL` or `ADMIN_PASSWORD` is missing, `php artisan db:seed` stops with a clear
message. It never creates an account with a guessable password.

## Tests

```bash
php artisan test
```

54 tests. They use an in-memory SQLite database, so they never touch your PostgreSQL data,
and they do not need `npm run build`. The same tests run automatically on GitHub
(`.github/workflows/ci.yml`) with throw-away values and no secrets.

## Before you push to GitHub

```bash
git status                       # .env must NOT appear in the list
git ls-files | grep -E '(^|/)\.env($|\.)'   # must only print .env.example
git diff --cached                # read it once before committing
```

* `.env` and every `.env.*` file except `.env.example` are ignored by `.gitignore`.
* If you ever commit a secret by mistake, **change that secret** first. Deleting the file
  later does not remove it from Git history. See [SECURITY.md](SECURITY.md).
* GitHub can block pushes that contain known secret formats: turn on
  *Settings > Code security > Secret scanning* and *Push protection* for your repository.
* The CI workflow also runs a secret scanner (gitleaks) on every push.

## Deploying (checklist)

1. Set `APP_ENV=production` and `APP_DEBUG=false`. Debug pages can reveal secrets.
2. Put all values in the host's environment-variable panel, not in files in the repository.
3. Use a strong `ADMIN_PASSWORD`. Leave `ADMIN_REGISTRATION_CODE` empty unless you need `/register`.
4. Serve over HTTPS.
5. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`,
   `php artisan storage:link`, `npm run build`.
6. Optional: `php artisan config:cache` and `php artisan route:cache`.

## Images and licence

`public/images/hero-bags.jpg` and `public/images/login-laptop.jpg` are design photos from the
original project brief. **Check that you have the right to publish them**, or replace them with
your own or licensed images (same file names) before making the repository public.

## Troubleshooting

| Message | Fix |
|---|---|
| `ADMIN_PASSWORD is not set` | Add `ADMIN_EMAIL` and `ADMIN_PASSWORD` to `.env`, run `php artisan db:seed` again |
| `Unable to locate file in Vite manifest` | Run `npm run build` |
| Uploaded images do not show | Run `php artisan storage:link` |
| `could not connect to server` / `password authentication failed` | Check the `DB_*` values in `.env` |
| `/register` says registration is switched off | Set `ADMIN_REGISTRATION_CODE` in `.env` (or leave it off on purpose) |
