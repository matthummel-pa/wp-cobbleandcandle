#!/usr/bin/env bash
# Smoke test a running WordPress site that has the built theme zip installed and the Core plugin active.
# Called from .github/workflows/zip-smoke.yml; it can also run against any local site:
#   WP_PATH=/path/to/wordpress BASE=http://127.0.0.1:8080 ADMIN_USER=admin ADMIN_PASS=secret \
#     bash .github/scripts/smoke-test.sh
# WP_CMD overrides how WP-CLI is called (for example WP_CMD="studio wp --path ~/Studio/site").
#
# Checks: front-end pages (including the seeded locations, events and archives, search and a 404) answer with the
# right status and finish rendering; the theme's CSS, JS and fonts load; wp-admin pages load for an admin; and
# debug.log has no PHP fatals, parse errors, warnings or notices. PHP deprecations are reported, not failed.
set -uo pipefail

: "${WP_PATH:?set WP_PATH to the WordPress folder}"
: "${BASE:?set BASE to the site URL, no trailing slash}"
: "${ADMIN_USER:?set ADMIN_USER}"
: "${ADMIN_PASS:?set ADMIN_PASS}"
WP_CMD="${WP_CMD:-wp --path=$WP_PATH}"
BASE="${BASE%/}"

fails=0
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

fail() { echo "::error::$*"; fails=$((fails + 1)); }
pass() { echo "ok    $*"; }

# check_page <url> <expected status> [cookie jar]
check_page() {
  local url="$1" want="$2" jar="${3:-}" out="$work/page.html" code
  local args=(-sS -L --max-time 90 -o "$out" -w '%{http_code}')
  [[ -n "$jar" ]] && args+=(-b "$jar")
  code="$(curl "${args[@]}" "$url")" || { fail "$url: request failed"; return; }
  if [[ "$code" != "$want" ]]; then fail "$url: HTTP $code, expected $want"; return; fi
  if grep -qiE 'There has been a critical error|Fatal error|Parse error|Stack trace:|Uncaught ' "$out"; then
    fail "$url: the page shows an error message"; return
  fi
  if ! grep -qi '</html>' "$out"; then fail "$url: the page stopped before </html>"; return; fi
  pass "$url ($code)"
}

# --- Front end -------------------------------------------------------------------------------------------------
# The URLs come from WordPress itself, so whatever the seed command created gets visited.
$WP_CMD eval '
$urls = [home_url("/"), home_url("/?s=test")];
foreach (get_post_types(["public" => true], "names") as $type) {
    if ($archive = get_post_type_archive_link($type)) { $urls[] = $archive; }
    foreach (get_posts(["post_type" => $type, "post_status" => "publish", "numberposts" => 3, "fields" => "ids"]) as $id) {
        $urls[] = get_permalink($id);
    }
}
echo implode("\n", array_unique($urls));
' > "$work/urls.txt" 2> "$work/urls.err" || { cat "$work/urls.err" >&2; fail "WP-CLI could not list the site's URLs"; }

# Keep only URL lines: a wrapper such as `studio wp` may print banners around the output.
grep -E '^https?://' "$work/urls.txt" > "$work/urls-clean.txt" || true
while IFS= read -r url; do
  check_page "$url" 200
done < "$work/urls-clean.txt"
echo "$(wc -l < "$work/urls-clean.txt" | tr -d ' ') front-end URLs visited"

check_page "$BASE/this-page-does-not-exist-smoke-test/" 404

# --- The plain-text files for AI search (Core plugin) ------------------------------------------------------------
for file in llms.txt llms-full.txt llms-menu.txt llms-rooms.txt llms-events.txt; do
  res="$(curl -sS --max-time 90 -o "$work/llms.txt" -w '%{http_code} %{content_type}' "$BASE/$file")" || { fail "/$file: request failed"; continue; }
  if [[ "$res" == "200 text/plain"* ]] && head -c 2 "$work/llms.txt" | grep -q '^# ' && ! grep -qiE 'Fatal error|Warning:|Deprecated:' "$work/llms.txt"; then
    pass "/$file"
  else
    fail "/$file: got '$res', expected 200 text/plain starting with a heading"
  fi
done

# --- Theme assets: CSS and JS linked from the home page, then the fonts the CSS points to ---------------------
curl -sS --max-time 60 -o "$work/home.html" "$BASE/"
# WordPress prints stylesheet links with single quotes and script tags with double quotes: accept both.
mapfile -t assets < <(grep -oE "(href|src)=[\"'][^\"']*/themes/cobbleandcandle/[^\"']*\.(css|js)[^\"']*[\"']" "$work/home.html" \
  | sed -E "s/^(href|src)=[\"']//; s/[\"']\$//; s/&#038;/\&/g; s/&amp;/\&/g" | sort -u | head -20)
[[ ${#assets[@]} -gt 0 ]] || fail "the home page links no theme CSS or JS (is public/build in the zip?)"

fonts_seen=0
for asset in "${assets[@]}"; do
  url="$asset"
  [[ "$url" == //* ]] && url="http:$url"
  [[ "$url" == /* ]] && url="$BASE$url"
  res="$(curl -s --max-time 60 -o "$work/asset" -w '%{http_code} %{content_type}' "$url")"
  code="${res%% *}"; ctype="${res#* }"
  if [[ "$code" == 200 ]]; then pass "asset ${asset##*/}"; else fail "asset $url: HTTP $code"; continue; fi
  # A real web server decides the Content-Type from its own mime list (a browser refuses a stylesheet or module sent as
  # text/plain). Checked only where CHECK_MIME=1, on the nginx job, because PHP's built-in server is not a real host.
  if [[ "${CHECK_MIME:-}" == 1 ]]; then
    case "$url" in
      *.css*) [[ "$ctype" == text/css* ]] || fail "asset ${asset##*/}: Content-Type is '$ctype', expected text/css" ;;
      *.js*) [[ "$ctype" == *javascript* ]] || fail "asset ${asset##*/}: Content-Type is '$ctype', expected JavaScript" ;;
    esac
  fi

  [[ "$url" == *.css* ]] || continue
  css_dir="${url%%\?*}"; css_dir="${css_dir%/*}/"
  while IFS= read -r ref; do
    [[ -n "$ref" ]] || continue
    case "$ref" in
      http*) font="$ref" ;;
      /*) font="$BASE$ref" ;;
      *) font="$css_dir${ref#./}" ;;
    esac
    fonts_seen=$((fonts_seen + 1))
    fres="$(curl -s --max-time 60 -o /dev/null -w '%{http_code} %{content_type}' "$font")"
    fcode="${fres%% *}"; fctype="${fres#* }"
    if [[ "$fcode" == 200 ]]; then pass "font ${font##*/}"; else fail "font $font: HTTP $fcode"; fi
    if [[ "${CHECK_MIME:-}" == 1 && "$fcode" == 200 && "$fctype" != *woff2* ]]; then
      fail "font ${font##*/}: Content-Type is '$fctype', expected font/woff2"
    fi
  done < <(grep -oE 'url\([^)]*\.woff2[^)]*\)' "$work/asset" | sed -E "s/^url\(['\"]?//; s/['\"]?\)\$//" | sort -u | head -12)
done
[[ "$fonts_seen" -gt 0 ]] || echo "::warning::no .woff2 references found in the theme CSS, so fonts were not checked"

# --- wp-admin as an administrator --------------------------------------------------------------------------------
jar="$work/cookies"
curl -sS --max-time 60 -o /dev/null -c "$jar" -b "$jar" -H 'Cookie: wordpress_test_cookie=WP%20Cookie%20check' \
  --data-urlencode "log=$ADMIN_USER" --data-urlencode "pwd=$ADMIN_PASS" --data-urlencode 'wp-submit=Log In' \
  --data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode 'testcookie=1' "$BASE/wp-login.php"

curl -sS --max-time 60 -o "$work/admin.html" -b "$jar" "$BASE/wp-admin/"
if grep -q 'id="wpadminbar"' "$work/admin.html"; then
  pass "admin login"
  for page in \
    "wp-admin/" "wp-admin/themes.php" "wp-admin/plugins.php" "wp-admin/tools.php?page=cobble-status" \
    "wp-admin/edit.php?post_type=cobble_location" "wp-admin/edit.php?post_type=cobble_event" "wp-admin/site-editor.php"; do
    check_page "$BASE/$page" 200 "$jar"
  done
else
  fail "admin login failed, so wp-admin pages were not checked"
fi

# --- debug.log ---------------------------------------------------------------------------------------------------
log="$WP_PATH/wp-content/debug.log"
if [[ -f "$log" ]]; then
  errors="$(grep -E 'PHP (Fatal error|Parse error|Warning|Notice)' "$log" | sort -u | head -20 || true)"
  deprecated="$(grep -E 'PHP Deprecated' "$log" | sort -u | head -20 || true)"
  if [[ -n "$errors" ]]; then
    echo "$errors" >&2
    fail "debug.log has PHP fatals, warnings or notices (first lines above)"
  else
    pass "debug.log: no PHP fatals, warnings or notices"
  fi
  if [[ -n "$deprecated" ]]; then
    echo "$deprecated"
    echo "::warning title=PHP deprecations::$(echo "$deprecated" | wc -l | tr -d ' ') distinct deprecation message(s) in debug.log; see the job log"
  fi
else
  pass "debug.log: not created (nothing was logged)"
fi

echo
if (( fails > 0 )); then echo "Smoke test FAILED: $fails problem(s)"; exit 1; fi
echo "Smoke test passed"
