# LaraZillow: Property Listing App

[![CI](https://github.com/muhd-hazeeq/Property-Listing/actions/workflows/ci.yml/badge.svg)](https://github.com/muhd-hazeeq/Property-Listing/actions/workflows/ci.yml)

A full-stack property listing web app built with **Laravel 13**, **Inertia.js** and **Vue 3**.
Visitors can browse and search property listings; registered users can publish their own
listings with photos, manage them from a personal dashboard, and restore anything they delete.

## Features

- **Browse and search:** filter listings by city, price range, minimum beds and baths, and
  floor area. Filters live in the URL, so a search can be bookmarked or shared, and results
  are paginated.
- **Accounts:** registration, login, password reset, email verification and profile
  management (Laravel Breeze).
- **Ownership and authorization:** every listing belongs to the user who created it. Only the
  owner can edit, delete or manage its photos. This is enforced on the server with a Laravel
  Policy, not just hidden in the UI.
- **Photo uploads:** multiple images per listing, validated for type (JPG, PNG, WebP) and size
  (5 MB), stored with Laravel's filesystem and removed from disk when deleted.
- **My listings dashboard:** the owner's own listings with totals (count, total asking price,
  listings without photos) and quick actions.
- **Soft deletes:** deleted listings can be restored from a "Deleted" tab, or removed
  permanently (photos included) after confirmation.
- **Friendly feedback:** clear validation messages, dismissible success and error messages,
  and styled 403/404/500 error pages.
- **Dark mode** following the operating system setting.

## Screenshots

_Screenshots coming soon._

<!--
Add screenshots to docs/screenshots/ and uncomment:

| Listings with filters | Listing details |
| --- | --- |
| ![Listings with filters](docs/screenshots/listings.png) | ![Listing details](docs/screenshots/listing.png) |

| My listings | Managing photos |
| --- | --- |
| ![My listings dashboard](docs/screenshots/dashboard.png) | ![Managing photos](docs/screenshots/images.png) |
-->

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Vue 3 (Composition API, `<script setup>`), Inertia.js 2, Tailwind CSS 3, Vite 7 |
| Routing in Vue | Ziggy (Laravel's named routes in JavaScript) |
| Authentication | Laravel Breeze (Vue + Inertia stack) |
| Database | SQLite for local development; tests also run against PostgreSQL in CI |
| Testing | PHPUnit 12: feature tests and unit tests |
| Code style | Laravel Pint |
| CI | GitHub Actions |

## How it's built

Inertia lets Laravel controllers return Vue pages directly (`inertia('Listing/Index', [...])`)
instead of building a separate JSON API, so routing, validation, authorization and sessions
all stay in Laravel while the UI is a single-page Vue app.

Some decisions worth pointing out:

- **Authorization in one place.** `app/Policies/ListingPolicy.php` holds the rules (owners
  may update, delete, restore and permanently delete). Controllers and the `ListingRequest`
  form request call it, and the UI receives `can` flags computed from the same policy to
  decide which buttons to show.
- **Ownership can't be spoofed.** Listings are created through
  `$request->user()->listings()->create(...)`, and `user_id` is not mass assignable, so a
  forged form field can't create a listing for someone else.
- **Nested, scoped routes for photos.** `/listing/{listing}/image/{image}` uses `scoped()`
  bindings, so an image ID only resolves under the listing it belongs to.
- **Files follow their records.** Eloquent model events delete image files when an image,
  a listing (permanently) or a whole account is deleted. Database cascades alone would leave
  orphaned files.
- **Search as a query scope.** `Listing::filter()` builds the search query; invalid
  query-string values are ignored rather than causing errors, and `whereLike()` keeps the
  city search case-insensitive on every database.

```
app/
├── Http/Controllers/   ListingController, ListingImageController, DashboardController, Auth/
├── Http/Requests/      ListingRequest (validation + authorization for listing forms)
├── Models/             Listing, ListingImage, User
└── Policies/           ListingPolicy
resources/js/
├── Pages/              Inertia pages: Listing/*, Dashboard, Profile/*, Auth/*, Error
├── Layouts/            MainLayout (app shell), GuestLayout (auth and error pages)
└── Components/         ListingFilters, Price, ListingUtil, UI/Box, UI/Pagination, ...
tests/
├── Feature/            HTTP-level tests for every feature
└── Unit/               ListingPolicyTest
```

## Getting started

### Requirements

- PHP 8.3 or newer with the `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo` and `gd` extensions
- Composer 2
- Node.js 22 and npm

### Setup

```bash
git clone https://github.com/muhd-hazeeq/Property-Listing.git
cd Property-Listing

composer install
npm install

cp .env.example .env
php artisan key:generate

# Create the SQLite database, then the tables and demo data
php -r "touch('database/database.sqlite');"
php artisan migrate --seed

# Make uploaded photos reachable at /storage/...
php artisan storage:link
```

### Run it

```bash
composer run dev
```

This starts the Laravel server, a queue worker and the Vite dev server together. Open
<http://localhost:8000>.

On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`. Everything else is
the same.

### Demo accounts

`php artisan migrate --seed` creates two users with 10 listings each, so you can see that
each user can only change their own listings:

| Email | Password |
| --- | --- |
| `demo@example.com` | `password` |
| `other@example.com` | `password` |

These are for local development only. To start over with fresh demo data, run
`php artisan migrate:fresh --seed`.

## Testing and code style

```bash
composer test          # run the test suite
composer lint          # fix code style with Laravel Pint
composer lint:check    # check code style without changing files
```

The test suite covers authentication, creating, viewing, updating and deleting listings,
the ownership rules, image uploads and validation, search filters and pagination, the
dashboard, soft deletes and the error pages. Tests use an in-memory SQLite database and a
fake disk for uploads, so they don't touch your local data.

GitHub Actions runs on every push and pull request:

- the tests on PHP 8.3 and 8.4 with SQLite, and on PHP 8.4 against PostgreSQL 17
- Pint in check mode
- a production build of the frontend (`npm run build`)

## Possible improvements

- Deploy with PostgreSQL and S3-compatible storage for uploaded photos
- Generate resized thumbnails for uploaded images
- Let visitors make offers on a listing (the listing page has a placeholder for this)
- Upgrade to Tailwind CSS 4 and Inertia 3

## What I learned

<!-- Write a few points in your own words: what was hard, what you'd do differently,
     and what you can now explain in an interview. Some prompts:
     - Reviving a broken project: rebuilding the Laravel skeleton and upgrading 11 → 13
     - Server-side authorization with Policies vs. hiding buttons in the UI
     - How Inertia connects Laravel controllers to Vue pages
     - Writing feature tests, and catching a PostgreSQL-only bug in CI -->

_Coming soon._
