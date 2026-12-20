# ProperLy

**Property, managed properly.**

[![CI](https://github.com/muhd-hazeeq/Property-Listing/actions/workflows/ci.yml/badge.svg)](https://github.com/muhd-hazeeq/Property-Listing/actions/workflows/ci.yml)

**Live demo: [properly-vlmh.onrender.com](https://properly-vlmh.onrender.com)**.
It runs on a free plan and sleeps when nobody visits, so the first page can take a minute or more
to open. After that it's quick. The listings are samples.

ProperLy is a property listing web app for the Malaysian market, built with **Laravel 13**,
**Inertia.js** and **Vue 3**. Visitors browse homes for sale and for rent across Malaysia;
owners list their properties with photos, manage them from a personal dashboard, and can
restore anything they delete.

## Features

- **Buy or rent:** every listing is for sale or for rent, with rent shown as a monthly amount
  and its own price limits.
- **Malaysian property data:**
  - property types as listed locally (condominium, serviced residence, terrace, Semi-D,
    bungalow and more);
  - built-up area in sq ft, with price per sq ft on sale listings;
  - addresses in Malaysian order (unit, street, postcode, town, state), with units like `B-12-3`;
  - validated 5-digit postcodes and all 13 states and 3 federal territories;
  - prices in RM.
- **Browse and search:** separate Buy and Rent pages with keyword search, sorting, and filters
  for state, town, property type, price range, minimum bedrooms and bathrooms, and built-up
  area. Filters live in the URL, so a search can be bookmarked or shared, and results are
  paginated.
- **Map:** owners drop an optional pin on an OpenStreetMap map (Leaflet) in the listing form.
  The listing page shows where it is, and Buy/Rent have a map view with every matching
  listing as a pin.
- **Listings with a title and description,** shown on cards and on the listing page.
- **Accounts:** registration, login, password reset, email verification and profile
  management (Laravel Breeze). Publishing a listing or contacting an owner needs a confirmed
  email; sign-ups and password reset requests are rate-limited.
- **Ownership and authorization:** every listing belongs to the user who created it. Only the
  owner can edit, delete or manage its photos. This is enforced on the server with a Laravel
  Policy, not just hidden in the UI.
- **Photo uploads:** multiple images per listing, validated for type (JPG, PNG, WebP) and size
  (5 MB, 25 megapixels), stored with Laravel's filesystem and removed from disk when deleted. A queued job
  makes smaller WebP copies for cards and the gallery, and owners choose the cover photo
  and the order.
- **Drafts:** save a listing without publishing it. Drafts are only visible to their owner
  until they're published.
- **Link previews:** a listing shared in WhatsApp, Facebook or similar shows its cover photo,
  price and key facts.
- **Sold / Rented:** owners mark a listing when it's gone. It leaves Buy, Rent and search alerts,
  but its page stays up, marked as sold, without the enquiry form. It can be put back.
- **Enquiries:** logged-in visitors message a listing's owner, who gets an email (Reply-To
  the sender) and an inbox with an unread count. Rate-limited against spam.
- **Favourites:** a heart on every listing saves it to a "Saved" page; owners see how many
  people saved each listing.
- **Saved searches:** save any set of Buy or Rent filters and get one email a day with new
  matches. Alerts can be paused. A scheduled command (`php artisan searches:notify`, 8 am
  Malaysian time) queues the emails; on a server, cron runs `php artisan schedule:run`.
- **Admin area:** admins can search all live listings and users, take a listing down (the owner
  is emailed the reason and can't republish it), and suspend a user, which logs them out
  everywhere and hides their listings. `php artisan user:admin <email>` gives someone the role.
- **Contact page:** open to everyone, including suspended users. Messages are emailed to
  `MAIL_CONTACT_ADDRESS` and rate-limited.
- **My listings dashboard:** the owner's listings in Live, Sold / Rented, Drafts and Deleted tabs, with
  totals (count, total sale value, total monthly rent, drafts, listings without photos) and
  quick actions.
- **Soft deletes:** deleted listings can be restored from a "Deleted" tab, or removed
  permanently (photos included) after confirmation.
- **Friendly feedback:** clear validation messages, dismissible success and error messages,
  and styled 403/404/500 error pages.
- **Dark mode** following the operating system setting.

## Screenshots

| Browse and filter | Listing page |
| --- | --- |
| ![Property for sale, with search and filters](docs/screenshots/listings.webp) | ![A listing with photos, price and location](docs/screenshots/listing.webp) |

| Map view | My listings |
| --- | --- |
| ![Search results as pins on a map](docs/screenshots/map.webp) | ![The owner's dashboard](docs/screenshots/dashboard.webp) |

| Managing photos | Admin |
| --- | --- |
| ![Uploading, ordering and choosing the cover photo](docs/screenshots/images.webp) | ![The admin's list of live listings](docs/screenshots/admin.webp) |

The listings are demo data, with illustrations in place of real photos. Map data ©
[OpenStreetMap](https://www.openstreetmap.org/copyright) contributors.

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.4+, Laravel 13 |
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
- **No hidden data in photos.** Phones store details such as GPS position inside photos.
  `App\Support\PhotoCleaner` writes a new file from the picture itself before anything is
  stored, so none of it is published.
- **Link previews come from the server.** Chat apps don't run JavaScript, so the Open Graph
  tags are rendered by Blade (`App\Support\LinkPreview`), not by Vue's `<Head>`.
- **Files follow their records.** Eloquent model events delete image files when an image,
  a listing (permanently) or a whole account is deleted. Database cascades alone would leave
  orphaned files.
- **Fixed choices as PHP enums.** Sale/rent, property types and states are backed enums
  (`app/Enums`). The database stores their values, the model casts them back to enums,
  `Rule::enum()` validates them, and Inertia shares their labels with Vue, so the form
  options, filters and badges all come from one place.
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

- PHP 8.4 or newer with the `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`, `gd` and `exif` extensions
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

`php artisan migrate --seed` creates an admin and three users with Malaysian demo listings (real towns with
matching postcodes and states, realistic sizes and prices), so you can see that
each user can only change their own listings:

| Email | Password |
| --- | --- |
| `demo@example.com` | `password` |
| `other@example.com` | `password` |
| `agent@example.com` | `password` |
| `admin@example.com` (admin) | `password` |

These are for local development only: on a live site the sample owners get random passwords
and the admin isn't created. To start over with fresh demo data, run
`php artisan migrate:fresh --seed`.

## Testing and code style

```bash
composer test          # run the test suite
composer lint          # fix code style with Laravel Pint
composer lint:check    # check code style without changing files
```

To try the app by hand, follow the checklist for [your computer](docs/manual-test-local.md) or
for [the live site](docs/manual-test-live.md).

The test suite covers authentication, creating, viewing, updating and deleting listings,
the ownership rules, image uploads and validation, search filters and pagination, the
dashboard, soft deletes and the error pages. Tests use an in-memory SQLite database and a
fake disk for uploads, so they don't touch your local data.

GitHub Actions runs on every push and pull request:

- the tests on PHP 8.4, against both SQLite and PostgreSQL 17
- Pint in check mode
- a production build of the frontend (`npm run build`)

## Going live

**For free, with Docker:** [docs/free-hosting.md](docs/free-hosting.md) explains it step by step,
using Render, Neon, Cloudflare R2 and Resend. The [`Dockerfile`](Dockerfile) runs the website
and the queue worker in one container.

**On any other PHP host**, such as Laravel Cloud or your own server, Docker isn't needed.
The settings are explained in [`.env.production.example`](.env.production.example). The server needs:

- **PHP 8.4** with `gd`, `exif` and `pdo_pgsql`, and upload limits that fit ten 5 MB photos
  (`upload_max_filesize=6M`, `post_max_size=55M`)
- **PostgreSQL**, an **email service**, and **S3-compatible storage** for photos, unless the
  server keeps its disk between deploys (then set `PHOTO_DISK=public` and run
  `php artisan storage:link`)
- a **queue worker** that always runs: `php artisan queue:work --tries=3 --max-time=3600`
- **cron**, every minute: `php artisan schedule:run`

For each deploy:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

Once, after the first deploy: register your own account and run
`php artisan user:admin <your email>`. For sample listings, run
`php artisan db:seed --class=DemoSeeder --force`.

## Possible improvements

- Use a map tile provider for production traffic: OpenStreetMap's own tile servers are
  fine for a demo, but their usage policy asks heavier users to use a commercial provider
- Let visitors report a listing, and keep a log of admin actions
- Upgrade to Tailwind CSS 4 and Inertia 3

## What I learned

<!-- Write a few points in your own words: what was hard, what you'd do differently,
     and what you can now explain in an interview. Some prompts:
     - Reviving a broken project: rebuilding the Laravel skeleton and upgrading 11 → 13
     - Server-side authorization with Policies vs. hiding buttons in the UI
     - How Inertia connects Laravel controllers to Vue pages
     - Writing feature tests, and catching a PostgreSQL-only bug in CI -->

_Coming soon._
