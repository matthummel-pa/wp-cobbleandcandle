#!/usr/bin/env bash
# Break an installed copy of the theme on purpose and check the install preflight (preflight.php) copes.
# Called from .github/workflows/zip-smoke.yml with a WordPress site that has the theme zip installed, NOT active,
# a running web server, and an admin user. Cases:
#
#   vendor-missing-on-activate    vendor/ is gone, then an admin activates the theme. Expect: it switches back to the
#                                 previous theme and shows "was not activated" with the reason.
#   vendor-missing-when-active    The theme is active and working, then vendor/ disappears. Expect: wp-admin shows the
#                                 "cannot start" notice, visitors get a plain 503 (not a 500 crash), the theme stays selected.
#   extension-missing             The web server's PHP has no mbstring. Expect: activation is refused, naming mbstring.
#
#   WP_PATH=... BASE=... ADMIN_USER=... ADMIN_PASS=... THEME_SLUG=cobbleandcandle bash preflight-negative.sh <case>
set -uo pipefail

case_name="${1:?usage: preflight-negative.sh <vendor-missing-on-activate|vendor-missing-when-active|extension-missing>}"
: "${WP_PATH:?}" "${BASE:?}" "${ADMIN_USER:?}" "${ADMIN_PASS:?}" "${THEME_SLUG:?}"
BASE="${BASE%/}"
theme_dir="$WP_PATH/wp-content/themes/$THEME_SLUG"

fails=0
work="$(mktemp -d)"
jar="$work/cookies"
trap 'rm -rf "$work"' EXIT

fail() { echo "::error::$*"; fails=$((fails + 1)); }
pass() { echo "ok    $*"; }
wpc() { wp --path="$WP_PATH" "$@"; }

# get <url>: fetch with the admin cookies into $work/out.html and echo the status code.
get() { curl -sS -L --max-time 90 -b "$jar" -o "$work/out.html" -w '%{http_code}' "$1"; }
has() { grep -qF -- "$1" "$work/out.html"; }
active_theme() { wpc option get stylesheet 2>/dev/null | tail -1; }

expect_clean_response() { # <label>: no PHP fatal or WordPress "critical error" in the last response
  if grep -qiE 'There has been a critical error|Fatal error|Parse error|Uncaught |Stack trace:' "$work/out.html"; then
    fail "$1: the response shows a fatal or critical error"
  else
    pass "$1: no fatal or critical error"
  fi
}

login() {
  curl -sS --max-time 60 -o /dev/null -c "$jar" -b "$jar" -H 'Cookie: wordpress_test_cookie=WP%20Cookie%20check' \
    --data-urlencode "log=$ADMIN_USER" --data-urlencode "pwd=$ADMIN_PASS" --data-urlencode 'wp-submit=Log In' \
    --data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode 'testcookie=1' "$BASE/wp-login.php"
  curl -sS --max-time 60 -o "$work/out.html" -b "$jar" "$BASE/wp-admin/"
  has 'id="wpadminbar"' || { fail "admin login failed, cannot continue"; exit 1; }
  pass "admin login"
}

previous="$(active_theme)"
echo "case: $case_name | active theme before: $previous"
[[ "$previous" != "$THEME_SLUG" ]] || { fail "setup problem: $THEME_SLUG is already the active theme"; exit 1; }
[[ -f "$theme_dir/style.css" ]] || { fail "setup problem: the theme zip is not installed"; exit 1; }

login

case "$case_name" in
  vendor-missing-on-activate)
    rm -rf "$theme_dir/vendor"
    wpc theme activate "$THEME_SLUG" >/dev/null 2>&1 || true
    pass "activated from the command line with vendor/ removed (WordPress switches; the check runs on the next admin request)"

    code="$(get "$BASE/wp-admin/themes.php")"
    [[ "$code" == 200 ]] && pass "themes.php answered 200" || fail "themes.php: HTTP $code"
    has 'was not activated' && pass "shows the 'was not activated' message" || fail "no 'was not activated' message"
    has 'missing its libraries' && pass "names the missing vendor folder" || fail "does not explain the missing vendor folder"
    expect_clean_response "themes.php"

    now="$(active_theme)"
    [[ "$now" == "$previous" ]] && pass "switched back to $previous" || fail "active theme is '$now', expected '$previous'"

    code="$(get "$BASE/")"
    [[ "$code" == 200 ]] && pass "front end answers 200 on $previous" || fail "front end: HTTP $code"
    expect_clean_response "front end"
    ;;

  vendor-missing-when-active)
    wpc theme activate "$THEME_SLUG" >/dev/null 2>&1 || { fail "could not activate the theme with vendor/ present"; exit 1; }
    code="$(get "$BASE/wp-admin/themes.php")"   # consumes WordPress's one-shot "theme switched" check while healthy
    [[ "$code" == 200 ]] && ! has 'was not activated' && pass "healthy activation is not refused" || fail "healthy activation was refused (HTTP $code)"

    rm -rf "$theme_dir/vendor"

    code="$(get "$BASE/wp-admin/")"
    [[ "$code" == 200 ]] && pass "wp-admin answers 200 without vendor/" || fail "wp-admin: HTTP $code"
    has 'cannot start on this site' && pass "wp-admin shows the 'cannot start' notice" || fail "no 'cannot start' notice in wp-admin"
    has 'missing its libraries' && pass "the notice names the missing vendor folder" || fail "the notice does not explain the missing vendor folder"
    expect_clean_response "wp-admin"

    # The theme's templates and patterns need functions that never loaded, so rendering is impossible. A visitor must
    # get a plain 503 (temporary), not WordPress's "critical error" 500, and nothing technical.
    code="$(curl -sS -L --max-time 90 -o "$work/out.html" -w '%{http_code}' "$BASE/")"
    [[ "$code" == 503 ]] && pass "a visitor gets HTTP 503, not a 500 crash" || fail "visitor: HTTP $code, expected 503"
    has 'temporarily unavailable' && pass "the visitor page says the site is temporarily unavailable" || fail "visitor page has no friendly message"
    has 'vendor' && fail "the visitor page leaks technical detail ('vendor')" || pass "the visitor page shows nothing technical"
    expect_clean_response "front end (visitor)"

    code="$(get "$BASE/")"
    [[ "$code" == 503 ]] && pass "an admin also gets HTTP 503 on the front end" || fail "admin front end: HTTP $code, expected 503"
    has 'missing its libraries' && pass "the admin sees the reason on the front end" || fail "the admin front end does not explain the problem"
    expect_clean_response "front end (admin)"

    now="$(active_theme)"
    [[ "$now" == "$THEME_SLUG" ]] && pass "the theme stays selected, so the admin can read the notice" || fail "active theme changed to '$now'"
    ;;

  extension-missing)
    if php -m | grep -qi '^mbstring$'; then
      fail "setup problem: the PHP running the site still has mbstring, so this case proves nothing"
      exit 1
    fi
    wpc theme activate "$THEME_SLUG" >/dev/null 2>&1 || true

    code="$(get "$BASE/wp-admin/themes.php")"
    [[ "$code" == 200 ]] && pass "themes.php answered 200" || fail "themes.php: HTTP $code"
    has 'was not activated' && pass "shows the 'was not activated' message" || fail "no 'was not activated' message"
    has 'mbstring' && pass "names the missing mbstring extension" || fail "does not name the missing mbstring extension"
    expect_clean_response "themes.php"

    now="$(active_theme)"
    [[ "$now" == "$previous" ]] && pass "switched back to $previous" || fail "active theme is '$now', expected '$previous'"
    ;;

  *)
    echo "unknown case: $case_name" >&2
    exit 2
    ;;
esac

echo
if (( fails > 0 )); then echo "Preflight case '$case_name' FAILED: $fails problem(s)"; exit 1; fi
echo "Preflight case '$case_name' passed"
