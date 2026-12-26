# Study guide

How the application works, **what** each part is, **where** it is used, **why** it was chosen
and what the **alternatives** were. Read it top to bottom once, then use it as a reference.

## 1. What happens when someone opens a page

```
Browser -> public/index.php -> routes/web.php -> middleware (auth?) -> Controller
        -> (FormRequest validates input) -> Service (business logic) -> Model/DB
        -> Controller returns a Blade view -> HTML back to the browser
```

Example, "admin deletes a product":
`click Delete` -> JS opens the confirm dialog -> `Delete product` submits a form (`DELETE /admin/products/5`
with a CSRF token) -> `auth` middleware checks the session -> `Admin\ProductController@destroy` ->
`ProductService::deleteProduct()` removes the row and the image file -> redirect to the list with a success message.

## 2. Folder map

| Path | Responsibility |
|---|---|
| `routes/web.php` | The list of URLs and which controller answers each |
| `app/Http/Controllers/` | Thin HTTP layer: read request, call a service, return a view/redirect |
| `app/Http/Requests/` | Validation rules for forms (`FormRequest` classes) |
| `app/Services/` | The real logic: products, categories, image files |
| `app/DTOs/ProductRequestDTO.php` | A small typed bag of data passed from controller to service |
| `app/Models/` | Eloquent models = PHP classes that represent database tables |
| `app/Exceptions/` | One class per "expected failure" (not found, duplicate, bad image...) |
| `bootstrap/app.php` | Middleware and **central exception handling** |
| `database/migrations/` | Table definitions, versioned |
| `database/seeders/` | Creates the admin account |
| `resources/views/` | Blade templates (layouts, pages, components) |
| `resources/css`, `resources/js` | Styles and scripts, compiled by Vite |
| `config/catalogue.php` | Our own settings (currency, page size, admin seed account) |
| `tests/` | Automated tests |

## 3. The pieces, one by one

### Routes (`routes/web.php`)
*What:* maps URL + HTTP method to a controller method. *Why `Route::resource`:* one line creates the 6 standard
admin routes (index, create, store, edit, update, destroy) with consistent names like `admin.products.edit`.
*Alternative:* write each route by hand - more typing, easier to make inconsistencies.

### Middleware (`auth`, `guest`)
*What:* code that runs before a controller. `auth` sends visitors who are not signed in to `/login`; the whole
`/admin` group sits behind it, so no admin page or action can be reached without signing in. `guest` keeps signed-in
admins away from the login form. *Alternative:* check `Auth::check()` inside every controller (easy to forget one).

### Controllers
Deliberately **thin**: they don't contain business rules. This is the "separation of responsibilities" - controllers
speak HTTP, services speak "catalogue". *Alternative:* "fat controllers" (everything inside the controller) are quicker at first but get hard to test and reuse.
`Public\ProductController` serves the shop; `Admin\*` serve the panel; `Auth\AuthenticatedSessionController` handles login/logout.

### Form Requests (`app/Http/Requests`)
*What:* a class holding validation rules + friendly messages. Laravel runs it **before** the controller; failures redirect back with errors
and the old input (`old('name')` in the form). `UpdateProductRequest extends StoreProductRequest` and only changes the image rule to optional (no duplication).
*Alternative:* `$request->validate([...])` inside the controller - fine for tiny forms, noisy for larger ones.

### Services (`app/Services`) - *your original work, kept*
`ProductService` (create/update/delete/list/search), `CategoryService` (create/rename/delete with rollback), `ImageStorageService`
(save/move/delete files). Why: the logic lives in one place, separate from the HTTP layer, so it can be reused and tested; the logic is in one place;
database changes use transactions so a failure doesn't leave half-finished data (e.g. deleting a category moves its images and
products together, and restores them if something fails). I added: `paginate()`, `getLatest()`, `getRelated()`, `getStats()`,
`updateCategory()`, `listWithProductCounts()`, `listForStorefront()`.

### DTO (`ProductRequestDTO`)
A tiny class that carries name/description/price/category/image into the service with real types. Why: the service doesn't depend on the
HTTP `Request`, so it can be called from a seeder or a test. *Alternative:* pass an array (no type safety, typos like `'categroy_id'` go unnoticed).

### Models (`Product`, `Category`, `User`)
Eloquent maps a table to a class. `Category hasMany Product`, `Product belongsTo Category` - so `$product->category->name` works.
`Product` also has two **accessors**: `image_url` (builds the browser address of the stored image) and `formatted_price`
(adds the currency symbol), so views never repeat that logic. `Category::coverProduct()` (a `latestOfMany` relation) picks the picture shown on category cards.
`price` is cast to `decimal:2` so money is never treated as a float.
*Mass-assignment:* only fields in `$fillable` can be filled from arrays, which blocks a visitor from injecting extra fields.

### Migrations
Versioned table definitions (`php artisan migrate`). Your three migrations were kept: categories (unique `folder_name`), products (foreign key to categories, `price >= 0` check)
and the "Default category" migration. I made two statements **database-aware**: the PostgreSQL-only `setval` runs only on PostgreSQL, and the CHECK constraint is skipped on SQLite (used by the tests).

### Seeders
`AdminUserSeeder` creates the admin from `.env` (no password in the source code). It is the only seeder: all products and categories are added by the admin in the panel, and the storefront just displays what is in the database.

### Centralised exception handling (`bootstrap/app.php`)
Services throw named exceptions (`CategoryAlreadyExistsException`, `InvalidImageException`...). One place turns them into user-friendly behaviour:
inside `/admin`, go back to the page, keep what the admin typed and show the message in a red toast; "not found" shows a 404 page (public) or returns to the list (admin).
*Alternative:* `try/catch` in every controller method - repetitive and easy to forget.

### Blade views
`layouts/app.blade.php` (store) and `layouts/admin.blade.php` (panel) hold the page frame; pages fill `@section('content')`.
`components/` are reusable pieces: `<x-product-card>`, `<x-flash>`, `<x-icon>`, `<x-brand>`. `admin/*/_form.blade.php` is shared by "create" and "edit" so a form exists once.
`{{ }}` escapes output, which protects against XSS (never use `{!! !!}` for user text).

### Front end: Vite + Tailwind 4
`npm run build` bundles `resources/css/*.css` and `resources/js/*.js` into `public/build`. `@vite([...])` in the layouts loads them.
`base.css` holds the design tokens (colours, radius, shadows) and shared components (buttons, fields, chips, toasts), `app.css` styles the store, `admin.css` styles the panel.
Tailwind is used for its reset and design-token system; components are written as readable semantic classes (`.btn`, `.product-card`) rather than long utility strings, which is easier to study.
*Alternative:* Bootstrap (faster defaults, more generic look) or plain `<link>` CSS (no build step).

### The delete confirmation (the lecturer's requirement)
* **Front end:** every Delete button has `data-confirm-delete` plus the URL, title and message. `resources/js/admin.js` fills **one shared** `<dialog>`
  (`admin/partials/confirm-dialog.blade.php`) and opens it with `showModal()`. Cancel, Esc or clicking outside closes it; only the red button submits.
  The native `<dialog>` element gives focus trapping and keyboard support for free. *Alternative:* `confirm()` (ugly, can't be styled) or a modal library (extra dependency).
* **Back end (a front-end popup alone is not security):** deletion is only possible via a `DELETE` request, which needs a valid **CSRF token** and a signed-in session
  (`auth` middleware). A `GET` link cannot delete anything (tested). The service also refuses to delete the Default category, and deleting a category moves its products to Default inside a transaction.

### Images
Uploads are validated (`image`, `jpg/jpeg/png/webp`, max 2 MB) and stored by `ImageStorageService` on the `public` disk under `storage/app/public/products/<category-folder>/<uuid>.<ext>`
(random file names avoid collisions and guessing). `php artisan storage:link` exposes that folder as `/storage/...`. The database stores only the relative path.
Renaming a category keeps its folder name on purpose, so existing image paths never break.

### Authentication
Laravel's session authentication with the `users` table (your `username`, `email`, `password`). The password is hashed automatically (model cast). `LoginRequest`
validates input and limits attempts (5 failures -> 1 minute lock); the session id is regenerated after login (prevents session fixation); logout invalidates the session and regenerates the CSRF token.
### Creating an account (`/register`)
`RegisteredUserController` + `RegisterRequest`. Everyone who has an account is an administrator (they can edit and delete products), so an open sign-up page would let any visitor take over the shop. The form therefore asks for a **registration code** that only the owner knows (`ADMIN_REGISTRATION_CODE` in `.env`, read through `config/catalogue.php`). The code is compared with `hash_equals` (constant-time), the route is throttled (6 tries per minute), the email is lower-cased so `A@x.com` and `a@x.com` are the same account, usernames and emails must be unique, passwords need 8+ characters and a confirmation, and the password is stored hashed. If the code is empty in `.env`, registration is off (403). *Alternatives:* open registration (unsafe here), an invitation link by email, or admins creating accounts from inside the panel.

*Alternative to hand-written login:* Laravel Breeze/Fortify packages - more features (registration, reset) but more code than this project needs.

### Tests (`tests/Feature`)
54 tests: public pages, search/filter/pagination, 404, login, registration (code, validation, uniqueness), logout, throttling, "guest is redirected" for every admin route, product and category
create/update/delete, image files appearing/disappearing, validation, default-category protection, and the presence of the confirmation dialog markup.
`RefreshDatabase` rebuilds the tables for each test; `Storage::fake('public')` keeps files out of the real folders.

## 4. Where to start reading
1. `routes/web.php` 2. `Admin\ProductController` 3. `StoreProductRequest` 4. `ProductService::createProduct` 5. `ImageStorageService::storeImage`
6. `resources/views/admin/products/_form.blade.php` 7. `resources/js/admin.js` 8. `tests/Feature/Admin/AdminProductManagementTest.php`

## 5. Keeping secrets out of GitHub (how this project does it)
| Technique | Where | What it protects |
|---|---|---|
| Environment variables | `.env` (private) read through `config/*.php` | Database password, admin login, registration code, app key |
| Placeholder file | `.env.example` (public) | Shows *which* values are needed, never the values |
| `.gitignore` | repository root | Keeps `.env`, `.env.*`, key files, SQLite files, uploads, `vendor/`, `node_modules/` out of Git |
| No default credentials | `config/catalogue.php`, `AdminUserSeeder` | The seeder refuses to run without your own email and a strong password |
| Registration off by default | `ADMIN_REGISTRATION_CODE` empty | Strangers cannot create admin accounts on your deployment |
| Secret scanning in CI | `.github/workflows/ci.yml` (gitleaks) | Fails the build if a secret is ever committed |
| GitHub push protection | repository settings | Blocks a push that contains a known secret format |
| Host environment variables | your hosting panel | Real values live on the server, never in the repository |
*Why not just put the password in a PHP file?* Anything committed stays in Git history forever, even after you delete it.
