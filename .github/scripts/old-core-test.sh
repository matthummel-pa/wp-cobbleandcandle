#!/usr/bin/env bash
# The new theme on a site that still has an OLD Cobble & Candle Core plugin, which is what a customer has the day
# they update the theme: Freemius updates the theme, not the plugin. Called from .github/workflows/zip-smoke.yml.
#
# Expects: a WordPress site with the theme zip installed and active, the Core plugin from the v1.0.1 release (1.0.0)
# active, demo content, a page that holds the Reservations block with every location in OpenTable mode, and a running
# web server. Checks that:
#   1. the page and the home page still render (no PHP fatal) with the old plugin,
#   2. an admin is told the plugin needs updating,
#   3. the notice's own button replaces the plugin with the copy bundled in the theme, and
#   4. afterwards the notice is gone, the pages still render and nothing was logged.
#
#   WP_PATH=... BASE=... ADMIN_USER=... ADMIN_PASS=... THEME_SLUG=cobbleandcandle PAGE_SLUG=reserve-test \
#     bash .github/scripts/old-core-test.sh
set -uo pipefail

: "${WP_PATH:?}" "${BASE:?}" "${ADMIN_USER:?}" "${ADMIN_PASS:?}" "${THEME_SLUG:?}" "${PAGE_SLUG:?}"
BASE="${BASE%/}"
PLUGIN=cobbleandcandle-core
fails=0
work="$(mktemp -d)"
jar="$work/cookies"
trap 'rm -rf "$work"' EXIT

fail() { echo "::error::$*"; fails=$((fails + 1)); }
pass() { echo "ok    $*"; }
wpc() { wp --path="$WP_PATH" "$@"; }
plugin_version() { wpc plugin get "$PLUGIN" --field=version 2>/dev/null | tail -1; }

# visit <label> <url> [with cookies]: status must be 200, the page must finish, and no error text may appear.
visit() {
  local label="$1" url="$2" use_jar="${3:-}" code args=(-sS -L --max-time 90 -o "$work/out.html" -w '%{http_code}')
  [[ -n "$use_jar" ]] && args+=(-b "$jar")
  code="$(curl "${args[@]}" "$url")" || { fail "$label: request failed"; return 1; }
  if [[ "$code" != 200 ]]; then fail "$label: HTTP $code, expected 200"; return 1; fi
  if grep -qiE 'There has been a critical error|Fatal error|Parse error|Uncaught |Stack trace:' "$work/out.html"; then
    fail "$label: the page shows an error"; return 1
  fi
  grep -qi '</html>' "$work/out.html" || { fail "$label: the page stopped before </html>"; return 1; }
  pass "$label (200)"
}

echo "== 1. The old plugin is really what is installed"
before="$(plugin_version)"
[[ "$before" == "1.0.0" ]] && pass "Core plugin version before: $before" || { fail "setup problem: expected Core 1.0.0, found '$before'"; exit 1; }
wpc plugin is-active "$PLUGIN" && pass "it is active" || { fail "setup problem: the old plugin is not active"; exit 1; }

echo "== 2. The pages still render (the old plugin has no cobble_is_web_link())"
visit "Reservations block page" "$BASE/$PAGE_SLUG/"
visit "home page" "$BASE/"

echo "== 3. An admin is told the plugin needs updating"
curl -sS --max-time 60 -o /dev/null -c "$jar" -b "$jar" -H 'Cookie: wordpress_test_cookie=WP%20Cookie%20check' \
  --data-urlencode "log=$ADMIN_USER" --data-urlencode "pwd=$ADMIN_PASS" --data-urlencode 'wp-submit=Log In' \
  --data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode 'testcookie=1' "$BASE/wp-login.php"
curl -sS -L --max-time 60 -o "$work/admin.html" -b "$jar" "$BASE/wp-admin/"
grep -q 'id="wpadminbar"' "$work/admin.html" || { fail "admin login failed"; exit 1; }
pass "admin login"
if grep -q 'Core needs updating' "$work/admin.html"; then
  pass "wp-admin shows 'Cobble & Candle Core needs updating'"
else
  fail "wp-admin shows no 'Core needs updating' notice for an out-of-date Core"
fi
link="$(grep -oE 'href="[^"]*cobbleandcandle_install_core[^"]*"' "$work/admin.html" | head -1 | sed -E 's/^href="//; s/"$//; s/&#038;/\&/g; s/&amp;/\&/g')"
[[ -n "$link" ]] && pass "the notice has an update button" || fail "the notice has no update button"

echo "== 4. The notice's own button replaces the plugin with the bundled copy"
: > "$WP_PATH/wp-content/debug.log" 2>/dev/null || true
if [[ -n "$link" ]]; then
  [[ "$link" == http* ]] || link="$BASE${link}"
  code="$(curl -sS -L --max-time 180 -o "$work/update.html" -b "$jar" -c "$jar" -w '%{http_code}' "$link")"
  [[ "$code" == 200 ]] && pass "the update request ended on a normal page" || fail "the update request ended with HTTP $code"
  grep -qiE 'critical error|could not be installed|not allowed' "$work/update.html" && fail "the update page reports an error"
fi
after="$(plugin_version)"
bundled="$(unzip -p "$WP_PATH/wp-content/themes/$THEME_SLUG/plugins/$PLUGIN.zip" "$PLUGIN/$PLUGIN.php" 2>/dev/null | grep -oE "COBBLE_CORE_VERSION', '[0-9.]+'" | grep -oE '[0-9]+\.[0-9]+\.[0-9]+')"
echo "      Core plugin: $before -> $after (bundled copy: ${bundled:-unknown})"
if [[ -n "$bundled" && "$after" == "$bundled" ]]; then pass "the plugin is now the bundled version"; else fail "the plugin is '$after', expected the bundled '$bundled'"; fi
wpc plugin is-active "$PLUGIN" && pass "it is still active" || fail "the plugin is not active after the update"

echo "== 5. Afterwards"
curl -sS -L --max-time 60 -o "$work/admin2.html" -b "$jar" "$BASE/wp-admin/"
grep -q 'Core needs updating' "$work/admin2.html" && fail "the update notice is still showing" || pass "the update notice is gone"
visit "Reservations block page" "$BASE/$PAGE_SLUG/"
visit "home page" "$BASE/"
if [[ -s "$WP_PATH/wp-content/debug.log" ]] && grep -E 'PHP (Fatal error|Parse error|Warning|Notice)' "$WP_PATH/wp-content/debug.log" | sort -u | head -5 | grep .; then
  fail "debug.log has PHP errors since the update (above)"
else
  pass "debug.log: no PHP fatals, warnings or notices since the update"
fi

echo
if (( fails > 0 )); then echo "Old-Core test FAILED: $fails problem(s)"; exit 1; fi
echo "Old-Core test passed"
