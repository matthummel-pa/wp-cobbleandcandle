#!/usr/bin/env bash
# Checks for a host like the one that answered "413 Request Entity Too Large": nginx with its default 1 MB request
# limit and no .htaccess, with PHP behind it. Called from .github/workflows/zip-smoke.yml (job nginx-host).
#
#   nginx-host-test.sh refuse   The theme zip is refused by the web server before WordPress sees it, while a small body
#                               still passes, so the limit really is in force and the checks after it prove something.
#   nginx-host-test.sh core-auto  With the theme just activated, the first wp-admin page an administrator opens installs
#                               and activates the bundled Core plugin by itself and lands in the setup wizard.
#   nginx-host-test.sh core     With the theme installed by extracting it (File Manager / SFTP), the notice's button
#                               installs the Core plugin bundled inside the theme. That runs on the server, so the
#                               limit does not apply to it.
#
#   ZIP=cobbleandcandle.zip WP_PATH=... BASE=http://127.0.0.1:8080 ADMIN_USER=... ADMIN_PASS=... bash nginx-host-test.sh <phase>
set -uo pipefail

phase="${1:?usage: nginx-host-test.sh <refuse|core-auto|core>}"
: "${WP_PATH:?}" "${BASE:?}"
BASE="${BASE%/}"
fails=0
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail() { echo "::error::$*"; fails=$((fails + 1)); }
pass() { echo "ok    $*"; }

case "$phase" in
  refuse)
    : "${ZIP:?}"
    size="$(wc -c < "$ZIP" | tr -d ' ')"
    echo "zip is $size bytes; nginx's default limit is 1048576"
    (( size > 1048576 )) && pass "the theme zip is bigger than the 1 MB limit, so a browser upload is a real test" \
                         || fail "the zip is no longer bigger than 1 MB: update this check, the assumption behind it changed"

    # The upload endpoint WordPress itself uses (Appearance -> Themes -> Add New -> Upload Theme).
    head="$(curl -s -o "$work/big.html" -D "$work/big.headers" -w '%{http_code}' -F "themezip=@$ZIP" "$BASE/wp-admin/update.php?action=upload-theme")"
    if [[ "$head" == 413 ]]; then pass "uploading the zip is refused with 413"; else fail "uploading the zip answered HTTP $head, expected 413"; fi
    grep -qi '^server: nginx' "$work/big.headers" && pass "...and it is nginx that refuses it, before WordPress" || fail "the 413 did not come from nginx"
    grep -qi 'wordpress\|wp-login' "$work/big.html" && fail "the 413 page looks like WordPress, so the limit is not at the web server"

    head -c 524288 /dev/urandom > "$work/small.bin"
    small="$(curl -s -o /dev/null -w '%{http_code}' -F "themezip=@$work/small.bin" "$BASE/wp-admin/update.php?action=upload-theme")"
    if [[ "$small" != 413 ]]; then pass "a 512 KB body is let through (HTTP $small), so only large bodies are refused"; else fail "even a 512 KB body was refused"; fi

    [[ ! -e "$WP_PATH/.htaccess" ]] && pass "there is no .htaccess in the WordPress folder (nginx would ignore it, as on the host)" || fail "an .htaccess exists, so this is not a faithful copy of the host"
    ;;

  core-auto)
    : "${ADMIN_USER:?}" "${ADMIN_PASS:?}"
    jar="$work/cookies"
    wp --path="$WP_PATH" plugin is-active cobbleandcandle-core 2>/dev/null && { fail "setup problem: Core is already active"; exit 1; }
    curl -sS --max-time 60 -o /dev/null -c "$jar" -b "$jar" -H 'Cookie: wordpress_test_cookie=WP%20Cookie%20check'       --data-urlencode "log=$ADMIN_USER" --data-urlencode "pwd=$ADMIN_PASS" --data-urlencode 'wp-submit=Log In'       --data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode 'testcookie=1' "$BASE/wp-login.php"
    # One request, no click: the admin page itself installs Core and redirects to the setup wizard.
    final="$(curl -sS -L --max-time 240 -o "$work/auto.html" -b "$jar" -c "$jar" -w '%{url_effective} %{http_code}' "$BASE/wp-admin/")"
    echo "ended on: $final"
    grep -q 'id="wpadminbar"' "$work/auto.html" && pass "admin login" || { fail "admin login failed"; exit 1; }
    if wp --path="$WP_PATH" plugin is-active cobbleandcandle-core 2>/dev/null; then
      pass "Core was installed and activated by the first wp-admin page, with no button clicked"
    else
      fail "Core is not active after the first wp-admin page"
    fi
    [[ "$final" == *"page=cobble-setup"* ]] && pass "...and it landed in the setup wizard" || fail "did not land in the setup wizard"
    # The step list sits in the left menu of Theme Settings (class cobble-nav-steps since the sidebar layout).
    grep -q 'class="cobble-nav-steps"' "$work/auto.html" && pass "the wizard's step list is on the page" || fail "the wizard did not render"
    wp --path="$WP_PATH" option get cobbleandcandle_autoinstall_core >/dev/null 2>&1 && fail "the install is still queued, so it would run again" || pass "the queued install was used up (it will not run again)"
    ;;

  core)
    : "${ADMIN_USER:?}" "${ADMIN_PASS:?}"
    jar="$work/cookies"
    curl -sS --max-time 60 -o /dev/null -c "$jar" -b "$jar" -H 'Cookie: wordpress_test_cookie=WP%20Cookie%20check' \
      --data-urlencode "log=$ADMIN_USER" --data-urlencode "pwd=$ADMIN_PASS" --data-urlencode 'wp-submit=Log In' \
      --data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode 'testcookie=1' "$BASE/wp-login.php"
    curl -sS -L --max-time 60 -o "$work/admin.html" -b "$jar" "$BASE/wp-admin/"
    grep -q 'id="wpadminbar"' "$work/admin.html" || { fail "admin login failed"; exit 1; }
    pass "admin login"

    wp --path="$WP_PATH" plugin is-active cobbleandcandle-core 2>/dev/null && { fail "setup problem: Core is already active"; exit 1; }
    link="$(grep -oE 'href="[^"]*cobbleandcandle_install_core[^"]*"' "$work/admin.html" | head -1 | sed -E 's/^href="//; s/"$//; s/&#038;/\&/g; s/&amp;/\&/g')"
    [[ -n "$link" ]] && pass "the notice offers to install Cobble & Candle Core" || { fail "no 'Install & activate Core' button in wp-admin"; exit 1; }

    [[ "$link" == http* ]] || link="$BASE$link"
    code="$(curl -sS -L --max-time 180 -o "$work/install.html" -b "$jar" -c "$jar" -w '%{http_code}' "$link")"
    [[ "$code" == 200 ]] && pass "the install request ended on a normal page" || fail "the install request ended with HTTP $code"
    if wp --path="$WP_PATH" plugin is-active cobbleandcandle-core 2>/dev/null; then
      pass "the bundled Core plugin installed and activated from inside the theme (nothing uploaded)"
    else
      fail "Core is not active after using the notice's button"
    fi
    ;;

  *) echo "unknown phase: $phase" >&2; exit 2 ;;
esac

echo
if (( fails > 0 )); then echo "nginx-host '$phase' FAILED: $fails problem(s)"; exit 1; fi
echo "nginx-host '$phase' passed"
