# Selling Cobble & Candle through Freemius

Plan: Pro-only theme sold on matthummel.com. Freemius is the merchant of record (sales tax and VAT), issues license keys, takes the embedded checkout, and delivers updates. The theme code stays GPL-2.0-or-later; the key buys updates and support (`Legal pages` draft in Notion).

What is already in the repo, and what only you can do.

## In the repo

| Piece | Where | State |
| --- | --- | --- |
| Freemius WordPress SDK | `composer.json` (`freemius/wordpress-sdk`, locked at 2.13.5) | Installed with `composer install`; ships in `vendor/` inside the zip |
| SDK init snippet | top of `functions.php` | Live: product 42939, premium-only (no free build). Clearing either constant makes it inert again |
| Tagged-release workflow | `.github/workflows/release-freemius.yml` | Builds the zip, attaches it to the GitHub Release, uploads to Freemius as **pending** |
| `theme-latest` build | `.github/workflows/deploy-theme.yml` | Unchanged; your own installs. The constants are filled in, so every build (including `theme-latest` and the demo site) shows the Freemius opt-in. Skip it on the demo site or clear the constants for an unlicensed build |

The SDK is GPL-3.0-only and the theme is GPL-2.0-or-later. Many GPL-2.0-or-later products bundle it, but put it on the list for the lawyer pass on the Terms. It is listed in `CREDITS.md`.

## One-time setup (Freemius dashboard)

1. Create the product: type **Theme**, name Cobble & Candle, slug `cobbleandcandle` (must match the theme folder and the `slug` in `functions.php`).
2. Add the plans from the plan page: Single site (1 site), Up to 5 sites, Agency (unlimited). Annual billing, auto-renew, 30-day refund. The numbers in the Notion plan ($59 / $99 / $199) are a starting ladder, not a fact; set what you decide.
3. Open **SDK Integration** for the product. The **ID** (`42939`) and **public key** (`pk_...`) are already in `COBBLE_FREEMIUS_ID` and `COBBLE_FREEMIUS_PUBLIC_KEY` in `functions.php`; confirm they match the dashboard. The public key is not a secret; it ships in every Freemius product. The secret key never goes in the repo.
4. Compare the generated snippet with the one in `functions.php`. The dashboard snippet wins if they differ (for example `menu` or `is_premium_only` settings); keep the array passed literally to `fs_dynamic_init()`, never through a variable.
5. In GitHub (Settings → Secrets and variables → Actions): secret `FREEMIUS_API_TOKEN` (product-scoped Bearer token, Developer Dashboard → Product → API & Keys) and variable `FREEMIUS_PRODUCT_ID` (the numeric ID). The workflow reads only these two. Other `FS_*` secrets in the repository are not used by it, and without the token the upload step is skipped with a warning on the run summary (v1.0.0 was released that way).
6. Turn on embedded checkout and add the Freemius checkout button to `/themes/cobble-and-candle/` (Freemius dashboard → Checkout / Embed). One Buy button per page.

## Releasing a version

1. Bump `Version:` in `style.css` and `readme.txt` (Stable tag), move the Unreleased notes in `CHANGELOG.md` under the new version.
2. Merge to `main`, then tag: `git tag v1.0.1 && git push origin v1.0.1`.
3. The workflow refuses a tag that does not match `style.css`. It builds, attaches `cobbleandcandle.zip` to the GitHub Release, and uploads it to Freemius.
4. In Freemius, **Deployment**: the new version is *pending*. Test it by installing the zip on staging, then set its release mode to **Released** (or **Beta**). Customers see updates only after that.

## Checks before the first paid sale

- Install the zip from Freemius on a clean site: activate the theme, accept the opt-in, activate a test license, confirm an update arrives after releasing a second version.
- Confirm **Cobble & Candle Core** still installs from the admin notice (it is bundled at `plugins/cobbleandcandle-core.zip` and does not use the SDK, so the plugin stays portable).
- Publish License, Refunds, Terms (drafts in Notion), and add Freemius as a data processor in the privacy policy (name, email, site URL, license activations).
- Run the Lighthouse mobile pass on each demo and record the scores for the product page.

## Local testing

Add these to the Studio site's `wp-config.php` (never commit the secret key; it is under Freemius → SDK Integration):

```php
define( 'WP_FS__DEV_MODE', true );
define( 'WP_FS__SKIP_EMAIL_ACTIVATION', true );
define( 'WP_FS__cobbleandcandle_SECRET_KEY', '...' );
```

Open wp-admin, accept the opt-in, generate a test license from the SDK Integration page and activate it, then click **Check**. Confirm the front end and Site Editor are unchanged and `debug.log` has no PHP notices.

An expired license stops updates and support only. Never gate theme or plugin features on the license.
