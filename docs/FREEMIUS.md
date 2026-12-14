# Selling Cobble & Candle through Freemius

Plan: one zip with a free edition (menu only) and a paid Pro license, sold on matthummel.com. Freemius is the merchant of record (sales tax and VAT), issues license keys, takes the embedded checkout, and delivers updates. The theme code stays GPL-2.0-or-later; the key buys updates and support (`Legal pages` draft in Notion).

What is already in the repo, and what only you can do.

## In the repo

| Piece | Where | State |
| --- | --- | --- |
| Freemius WordPress SDK | `composer.json` (`freemius/wordpress-sdk`, locked at 2.13.5) | Installed with `composer install`; ships in `vendor/` inside the zip |
| SDK init snippet | top of `functions.php` | Product 42939, freemium: unlicensed installs run the free edition. Clearing either constant makes it inert and everything unlocks |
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
3. The workflow refuses a tag that does not match `style.css`. It then builds the zip and runs the smoke tests on it (install into clean WordPress sites on PHP 8.3 and 8.4, plus installs broken on purpose to check the preflight). Only if every smoke job passes does it attach that same tested `cobbleandcandle.zip` to the GitHub Release and upload it to Freemius. If a smoke job fails, nothing is published: fix it, delete the tag (`git push origin :refs/tags/v1.0.1`, `git tag -d v1.0.1`), and tag again. To rehearse without publishing, run **Actions → Release → Run workflow** on `main`: it runs the same gate and stops before the GitHub Release and the Freemius upload.
4. In Freemius, **Deployment**: the new version is *pending*. Test it by installing the zip on staging, then set its release mode to **Released** (or **Beta**). Customers see updates only after that.

## The theme zip and the Demo Bar plugin

There is one theme zip, `cobbleandcandle.zip`, for Freemius, buyers and the demo site alike. The demo bar (the slim bar above the header with the "Theme demo" label, the style and business-type switchers and "Get this theme", plus the strip under it with "Demo content included" and the creator's photo, tagline and button) is a separate plugin, `plugins/cobbleandcandle-demo-bar`. A customer's live site must never show it, so the theme carries none of it.

| Zip | For | Goes to Freemius |
| --- | --- | --- |
| `cobbleandcandle.zip` | **Freemius, buyers and the demo site.** The release workflow uploads this one to Freemius. | Yes |
| `cobbleandcandle-demo-bar.zip` | The theme shop demo site only. Attached to the GitHub Release and to `theme-latest`. | Never |

- The demo site installs the theme zip, then the Demo Bar plugin. Its settings (the "Get this theme" link and the strip photo, tagline and button) are under **Settings → Demo bar**. Deactivate the plugin and the bar is gone.
- The plugin defines `COBBLE_FREEMIUS_ID` as empty before the theme loads (`functions.php` only sets the product ID when none is defined), so Freemius never starts on the demo site: no opt-in screen, no license prompt.
- The style and business-type switching itself is the theme's: the style directions are `data-theme` rules in the theme's CSS and the business kinds are page settings. The plugin only adds the buttons and remembers the visitor's pick.
- Build locally: `bash .github/scripts/pack-theme.sh cobbleandcandle` and `bash .github/scripts/pack-demo-bar.sh` (writes `cobbleandcandle-demo-bar.zip`; needs `zip`).
- CI checks the theme zip holds no demo bar file and still has the Freemius ID, installs it into clean WordPress sites, and on one leg installs the Demo Bar plugin on top and checks the bar shows with it and disappears when it is deactivated. The release job refuses to continue if the theme zip contains demo bar files.

## Checks before the first paid sale

- Install the zip from Freemius on a clean site: activate the theme, accept the opt-in, activate a test license, confirm an update arrives after releasing a second version.
- Confirm **Cobble & Candle Core** still installs from the admin notice (it is bundled at `plugins/cobbleandcandle-core.zip` and does not use the SDK, so the plugin stays portable).
- Publish License, Refunds, Terms (drafts in Notion), and add Freemius as a data processor in the privacy policy (name, email, site URL, license activations).
- Run the Lighthouse mobile pass on each demo and record the scores for the product page.

## Upload limits and hosting

The zip is about 7 MB. A host refuses it when its upload cap is lower; nginx answers `413 Request Entity Too Large` before WordPress sees the file.

**Measured on a real host (Hostinger Agency, cobbleandcandle.matthummel.com, 2026-11-03).** nginx/1.24.0 answers 413 to any request over about 1 MB (accepted at 1.00 MB, refused at 1.25 MB; the same on `/` and on `/wp-admin/update.php`), which is nginx's default `client_max_body_size 1m`. PHP allows up to 12 GB, so PHP is not the cause. `.htaccess` is disabled and hPanel does not expose or change the value, so the site cannot raise it. The zip cannot get under 1 MB while it carries the Laravel libraries (about 7 MB of the zip), so shrinking it does not help: install by extracting instead (File Manager or SFTP, table below). `scripts/probe-upload-limit.py yourdomain.com` measures any host's limit by sending only request headers, so nothing is uploaded. The `nginx-host` job in `zip-smoke.yml` puts a real nginx with the same 1 MB limit and no `.htaccess` in front of PHP (it tests the web-server layer, not PHP-FPM) and checks that the zip is refused by a browser upload and that the extract-then-activate route works.

If you control the server, check three settings:

- nginx `client_max_body_size` (default 1 MB). Set `client_max_body_size 64m;` in the `http` or `server` block, then `nginx -t && systemctl reload nginx`.
- PHP `upload_max_filesize` and `post_max_size` (both at least 16M; often 2M or 8M by default on shared hosting).
- PHP `max_execution_time` and `memory_limit` (30 s and 128 M are enough to unpack the zip).

Which install route fits which cap (the zip is about 8 MB, or about 7 MB when the pack step can turn the screenshot into a JPEG):

| Upload cap on the host | Route |
| --- | --- |
| 16 MB or more | Appearance → Themes → Add New → Upload Theme |
| Under 8 MB (PHP default `post_max_size`) | Raise `upload_max_filesize` and `post_max_size` in the host panel, `.user.ini` or `php.ini`; otherwise use SFTP |
| Under 2 MB (PHP default `upload_max_filesize`) or no way to raise it | SFTP or the host's file manager: unzip locally, upload the `cobbleandcandle` folder to `wp-content/themes/`, then activate |
| About 1 MB, set by the host's web server (nginx's default) and not changeable from the site | File Manager or SFTP: put `cobbleandcandle.zip` in `wp-content/themes/`, extract it there, activate. Steps for customers: owner guide, Troubleshooting → *Install when the host refuses the upload* |
| No SSH, Composer or Node on the host | Nothing to do: the zip already contains `vendor/` and `public/build/`, so install the CI-built zip, never a git checkout |

The zip cannot get under 2 MB while the theme runs on Acorn: about 7 MB of it is Acorn's Laravel and Symfony dependencies in `vendor/`.

The pack step (`.github/scripts/pack-theme.sh`) converts `screenshot.png` to `screenshot.jpg` when ImageMagick is installed (it is best effort; the PNG ships if not) and fails the build if the zip grows past `MAX_ZIP_MB` (9).

## Local testing

Add these to the Studio site's `wp-config.php` (never commit the secret key; it is under Freemius → SDK Integration):

```php
define( 'WP_FS__DEV_MODE', true );
define( 'WP_FS__SKIP_EMAIL_ACTIVATION', true );
define( 'WP_FS__cobbleandcandle_SECRET_KEY', '...' );
```

Open wp-admin, accept the opt-in, generate a test license from the SDK Integration page and activate it, then click **Check**. Confirm the front end and Site Editor are unchanged and `debug.log` has no PHP notices.

## Free edition

The same zip is free and Pro. `cobble_is_pro()` (in `plugins/cobbleandcandle-core/includes/license.php`) is the one switch, and the theme answers it from Freemius `can_use_premium_code()`.

| State | What works |
| --- | --- |
| Licensed or trial | Everything |
| No license | Menu (dishes, menus, sections, import and export, feed, menu blocks), header, footer, page headings, blog, settings and support |
| No Freemius (dev checkout, Demo Bar plugin active) | Everything |

Nothing is deleted when a site is locked. Saved locations, events, rooms and messages return with a license.

For local testing, `define( 'COBBLE_EDITION', 'free' );` or `'pro'` in `wp-config.php` forces either state.

### Manual steps before releasing it (Freemius dashboard)

1. Add a Free plan to product 42939, then compare the generated SDK snippet with `functions.php`. The dashboard wins.
2. Decide what an expired license does. `can_use_premium_code()` follows the license's "block features after expiration" setting; leave that off so expiry stops updates and support only.
3. Plan for existing customers: any 1.x install **without an active license** drops to the free edition when it updates.
4. Set up the free download and get its public URL before adding a "Try for free" button.

Not yet tested: a real Freemius test license, checkout, and the upgrade page.
