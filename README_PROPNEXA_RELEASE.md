# PropNexa release: design, SEO, features and fixes

Overlay on the existing project:

```bash
unzip -o propnexa_release_update.zip -d .        # in the project root
php artisan migrate                              # NEW table: property_price_histories (backfills current prices)
php artisan optimize:clear
php artisan db:seed --class=PropNexaContentSeeder   # starter pages, FAQs and guides (safe to repeat)
php artisan test
php artisan marketplace:doctor
```

Set in `.env`: `APP_NAME=PropNexa`, `APP_URL=https://your-domain` (the site falls back to "PropNexa" if APP_NAME is still "Laravel").
Delete `public/robots.txt` (the site now serves a correct one at /robots.txt) or run `php artisan marketplace:write-robots`.
On shared hosting copy `public/css`, `public/images`, `public/favicon.ico` and `public/.htaccess` into `public_html`.

## New features
- **Compare properties** (up to 4): Compare button on every card and property page, floating compare bar, side-by-side table (`/compare`).
- **Price history**: every price change is recorded (including admin edits) and shown on the property page with the % change.
- **Maps** (Leaflet + OpenStreetMap, no API key): approximate-area map on property pages; pick-on-map in the listing form;
  "Show on map" for search results is a **package feature** (`map_search`, included in Premium plans) through the feature engine.
  Public maps show only an approximate area (coordinates rounded to ~1 km); exact coordinates and the address stay private.
- **WhatsApp chat** button, shown only after a full (not masked) phone number was revealed under the viewer's plan.
- **Branded error pages** (404, 403, 419, 429, 500, 503) that work even if the database is down.
- **Branded emails** (logo and colours).

## SEO
Home page schema (Organization, WebSite with search box, FAQ), city and area landing pages with data-driven copy, FAQ and ItemList schema,
dynamic robots.txt, noindex on private pages, default share image, compression and caching headers, 5 trust pages, 12 FAQs, 6 guides.

## Bugs fixed in the original project (all found by running it)
1. `routes/admin_cms.php`: `->where()` needed an array (this stopped `php artisan migrate`).
2. Security headers were missing on redirects raised by the `auth` middleware (now registered globally).
3. Requirement posting failed with only a maximum budget (`gte:budget_min` on a missing field).
4. Admin notification settings never saved ticked boxes (event keys contain dots).
5. Saved-search alerts crashed: `SavedSearch` had no `user` relation.
6. System check reported a stale cron and a stuck queue as healthy (Carbon 3 signed diffs).
7. Public layout called `auth()->user()` on the default guard; it now uses the `web` guard explicitly.

## Tests
267 automated tests pass (the original suite had 15 failing). New: `PropNexaFeaturesTest`, `SmokeAllRoutesTest` (every GET route as guest, user and admin).
Four existing tests were wrong (not the app) and were corrected: usage-reset count, verification setters (columns are intentionally not mass-assignable),
HSTS request scheme, and the default homepage headline.

## Not built yet
CSV bulk import for brokers and locality insights (nearby schools, hospitals, transport) from the PRD are still open.
