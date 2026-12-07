#!/usr/bin/env bash
# Pack a built Sage theme (vendor + public/build, no node_modules or dev tooling) for WordPress install.
#   bash .github/scripts/pack-theme.sh <theme-slug> [out.zip]
# The zip's top folder is <theme-slug>, which must match the Vite `base` in vite.config.js.
#
# One zip, for Freemius, buyers and the demo site alike. The demo bar (the "Theme demo" bar with the style switchers and
# "Get this theme") is a separate plugin, plugins/cobbleandcandle-demo-bar, packed by pack-demo-bar.sh and installed on
# the demo site only. Nothing of it is in the theme, so a customer's site can never show a theme advert.
set -euo pipefail

slug="${1:?usage: pack-theme.sh <theme-slug> [out.zip]}"
root="$(pwd)"
out="${2:-$root/$slug.zip}"
[[ "$out" == /* ]] || out="$root/$out"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/$slug"
# Dev and AI tooling would otherwise be publicly readable under wp-content/themes/<slug>/ on the live site.
tar -C "$root" \
  --exclude='.git' --exclude='.github' --exclude='.cursor' --exclude='.claude' \
  --exclude='node_modules' --exclude='docs' --exclude='tests' \
  --exclude='.env' --exclude='.env.*' --exclude='*.log' --exclude='*fatal*.txt' \
  --exclude='*.zip' --exclude='*.zip.sha256' --exclude='.mcp.json' --exclude='.wp-env.json' --exclude='.pa11yci.json' \
  --exclude='.wp-review-allow' --exclude='.gitignore' --exclude='.editorconfig' --exclude='.coderabbit.yaml' \
  --exclude='CLAUDE.md' --exclude='AGENTS.md' --exclude='phpcs.xml.dist' --exclude='phpstan*.neon*' \
  --exclude='lighthouse-report*' --exclude='plugins' --exclude='resources/lang/.views' \
  -cf - . | tar -C "$stage/$slug" -xf -

[[ -f "$stage/$slug/style.css" ]] || { echo "style.css missing from pack" >&2; exit 1; }
[[ -f "$stage/$slug/public/build/manifest.json" ]] || { echo "Vite manifest missing: run npm run build first" >&2; exit 1; }
[[ -f "$stage/$slug/vendor/autoload.php" ]] || { echo "Composer vendor missing: run composer install --no-dev first" >&2; exit 1; }
grep -q "base: './'" "$root/vite.config.js" \
  || { echo "vite.config.js base must be './' so built CSS finds its fonts in any install path" >&2; exit 1; }

# The theme tells admins to update a Core plugin older than CORE_MIN_VERSION (app/admin.php) using the plugin zip
# bundled below. Refuse to ship a zip whose bundled plugin is itself older, or that notice could never be satisfied.
core_min="$(sed -n "s/^const CORE_MIN_VERSION = '\([0-9][0-9.]*\)';.*/\1/p" "$root/app/admin.php")"
core_has="$(sed -n "s/^define( 'COBBLE_CORE_VERSION', '\([0-9][0-9.]*\)' );.*/\1/p" "$root/plugins/cobbleandcandle-core/cobbleandcandle-core.php")"
[[ -n "$core_min" && -n "$core_has" ]] \
  || { echo "Could not read CORE_MIN_VERSION (app/admin.php) and COBBLE_CORE_VERSION (plugin) to compare" >&2; exit 1; }
[[ "$(printf '%s\n%s\n' "$core_min" "$core_has" | sort -V | head -n1)" == "$core_min" ]] \
  || { echo "The bundled Core plugin is $core_has but the theme expects at least $core_min (app/admin.php CORE_MIN_VERSION): bump the plugin version" >&2; exit 1; }

# The plugin's React block editors and Interactivity API modules are compiled by @wordpress/scripts
# (cd plugins/cobbleandcandle-core && npm ci && npm run build). Without them those blocks lose their editor UI.
[[ -f "$root/plugins/cobbleandcandle-core/build/site-store.js" && -f "$root/plugins/cobbleandcandle-core/build/full-menu/index.js" ]] \
  || { echo "Core plugin build missing: run npm ci && npm run build in plugins/cobbleandcandle-core first" >&2; exit 1; }

# The companion plugin ships inside the theme; the admin notice installs it from here (app/admin.php).
# Its JS sources (blocks/, js/, package.json) ship too, so the compiled files stay reviewable (GPL); node_modules and the lockfile never do.
mkdir -p "$stage/$slug/plugins"
(cd "$root/plugins" && zip -rqX9 "$stage/$slug/plugins/cobbleandcandle-core.zip" cobbleandcandle-core -x '*.DS_Store' 'cobbleandcandle-core/node_modules/*' 'cobbleandcandle-core/package-lock.json')

rm -f "$stage/$slug/public/hot"

# Build-only files a buyer never needs (composer.json stays: Acorn reads it for package discovery).
(cd "$stage/$slug" && rm -f package.json package-lock.json vite.config.js pint.json composer.lock README.md BRAND.md CONTRIBUTING.md)
# Vendor docs, tests and CI files: dead weight in a theme zip. Licence files stay.
find "$stage/$slug/vendor" -type d \( -iname tests -o -iname test -o -iname docs -o -iname doc -o -name .github \) -prune -exec rm -rf {} +
find "$stage/$slug/vendor" -type f \( \( -iname '*.md' ! -iname 'license*' \) -o -name 'phpunit.xml*' -o -name '.gitattributes' -o -name '.editorconfig' -o -name 'psalm*.xml' -o -name 'phpstan*.neon*' \) -delete

# Host-compatibility pruning. Nothing below is loaded at runtime on a web host.
# Dev scripts, placeholder files and editor/CI metadata.
rm -rf "$stage/$slug/scripts"
find "$stage/$slug" -type f \( -name '.gitkeep' -o -name '.DS_Store' -o -name '.deepsource.toml' -o -name '.phpstorm.meta.php' \) -delete
# CLI-only entry points and Windows binaries. Malware scanners on shared hosts (Imunify360, Wordfence, cPanel
# ClamAV) flag .exe files inside a theme, and a flagged upload gets quarantined.
rm -rf "$stage/$slug/vendor/bin" "$stage/$slug/vendor/nesbot/carbon/bin"
find "$stage/$slug/vendor/symfony" -type d -path '*/Resources/bin' -prune -exec rm -rf {} +
find "$stage/$slug/vendor" -type f \( -name '*.exe' -o -name '*.phar' -o -name '*.bat' -o -name '*.sh' \) -delete
# The theme's web fonts are served from Vite's copies in public/build/assets (fonts.css and the preload in
# app/theme.php both go through the manifest), so the source .woff2 files in resources/fonts are byte-for-byte
# duplicates at runtime (about 0.23 MB zipped). Ship only the licences there; refuse to pack if a built copy is missing.
for font in "$stage/$slug"/resources/fonts/*.woff2; do
  [[ -e "$font" ]] || continue
  name="$(basename "$font" .woff2)"
  compgen -G "$stage/$slug/public/build/assets/$name-*.woff2" >/dev/null \
    || { echo "Built copy of resources/fonts/$name.woff2 missing from public/build: run npm run build first" >&2; exit 1; }
  rm -f "$font"
done
# Carbon ships ~820 locale files (about 2 MB, 0.5 MB zipped). It falls back to English when a locale is missing.
find "$stage/$slug/vendor/nesbot/carbon/src/Carbon/Lang" -type f ! -name 'en.php' ! -name 'en_*.php' -delete
# The 1200x900 theme screenshot is a PNG of up to ~1 MB; WordPress accepts screenshot.jpg too (~0.1 MB at quality 74,
# which keeps the zip under its 9 MB budget with the photo hero screenshot from 1.8.0).
# Best effort: needs ImageMagick (`magick` or `convert`); if it is missing or fails, the PNG ships unchanged.
shot="$stage/$slug/screenshot.png"
if [[ -f "$shot" ]]; then
  im=""
  if command -v magick >/dev/null 2>&1; then im="magick"
  elif command -v convert >/dev/null 2>&1 && convert -version 2>/dev/null | grep -q ImageMagick; then im="convert"; fi
  if [[ -z "$im" ]]; then
    echo "note: screenshot.png left as PNG (ImageMagick not found: no 'magick', and no ImageMagick 'convert')" >&2
  elif err="$($im "$shot" -strip -quality 74 -sampling-factor 4:2:0 "$stage/$slug/screenshot.jpg" 2>&1)" \
     && [[ -s "$stage/$slug/screenshot.jpg" ]] \
     && (( $(wc -c < "$stage/$slug/screenshot.jpg") < $(wc -c < "$shot") )); then
    rm -f "$shot"
    echo "screenshot.png -> screenshot.jpg ($im)"
  else
    rm -f "$stage/$slug/screenshot.jpg"
    echo "note: screenshot.png left as PNG ($im ran but conversion failed or was not smaller): ${err:-no error output}" >&2
  fi
fi
# Strict hosts (suPHP, some FastCGI setups) reject group/world-writable files and executable PHP.
find "$stage/$slug" -type d -exec chmod 755 {} +
find "$stage/$slug" -type f -exec chmod 644 {} +

# Guards: fail the build instead of shipping a zip a host will refuse or quarantine.
bad="$(find "$stage/$slug" \( -type l -o -iname '*.exe' -o -iname '*.phar' -o -iname '*.sh' -o -iname '*.mjs' -o -iname '*.map' -o -iname '.env*' -o -iname '*.sql' \) -print)"
[[ -z "$bad" ]] || { echo "Files that must not ship:" >&2; echo "$bad" >&2; exit 1; }
leftover="$(find "$stage/$slug" \( -iname 'demo-bar*' -o -iname 'demo-strip*' -o -iname 'cobbleandcandle-demo-bar*' \) -print)"
[[ -z "$leftover" ]] || { echo "The theme zip must not contain any demo bar files:" >&2; echo "$leftover" >&2; exit 1; }
stray="$(find "$stage/$slug" -iname '*.zip.sha256' -print)"
[[ -z "$stray" ]] || { echo "A checksum file from an earlier pack leaked into the zip:" >&2; echo "$stray" >&2; exit 1; }
nested="$(cd "$stage/$slug" && find . -iname '*.zip' ! -path './plugins/cobbleandcandle-core.zip' -print)"
[[ -z "$nested" ]] || { echo "Unexpected nested archive:" >&2; echo "$nested" >&2; exit 1; }
long="$(cd "$stage/$slug" && find . -type f | awk 'length($0) > 150' | head -3)"
[[ -z "$long" ]] || { echo "Paths over 150 characters break extraction on some Windows/shared hosts:" >&2; echo "$long" >&2; exit 1; }
big="$(find "$stage/$slug" -type f -size +1100k -print)"
[[ -z "$big" ]] || { echo "Single file over 1.1 MB:" >&2; echo "$big" >&2; exit 1; }

(cd "$stage" && zip -rqX9 "$out" "$slug")

# A checksum beside the zip lets anyone check that a download, or an upload through File Manager or SFTP, arrived
# intact. (FTP in text mode silently corrupts a zip; WordPress then reports "could not create directory" or "bad zip".)
(cd "$(dirname "$out")" && sha256sum "$(basename "$out")" > "$out.sha256")

# Size budget. Hosts cap uploads (nginx client_max_body_size 1 MB by default, PHP upload_max_filesize 2-64 MB).
# Raise MAX_ZIP_MB deliberately if the theme genuinely grows; docs/FREEMIUS.md lists the host limits to check.
max_mb="${MAX_ZIP_MB:-9}"
bytes="$(wc -c < "$out" | tr -d ' ')"
(( bytes <= max_mb * 1024 * 1024 )) || { echo "Zip is $((bytes / 1024)) KB, over the ${max_mb} MB budget" >&2; exit 1; }
echo "Wrote $out ($(du -h "$out" | awk '{print $1}'), $(find "$stage/$slug" -type f | wc -l) files)"
