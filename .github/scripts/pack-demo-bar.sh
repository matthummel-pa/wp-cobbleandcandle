#!/usr/bin/env bash
# Pack the Demo Bar plugin (plugins/cobbleandcandle-demo-bar) for the demo site.
#   bash .github/scripts/pack-demo-bar.sh [out.zip]
# The zip's top folder is cobbleandcandle-demo-bar. It is for the demo site only: attached to GitHub releases and to
# theme-latest, never put into the theme zip and never uploaded to Freemius.
set -euo pipefail

root="$(pwd)"
src="$root/plugins/cobbleandcandle-demo-bar"
out="${1:-$root/cobbleandcandle-demo-bar.zip}"
[[ "$out" == /* ]] || out="$root/$out"
[[ -f "$src/cobbleandcandle-demo-bar.php" ]] || { echo "plugins/cobbleandcandle-demo-bar is missing" >&2; exit 1; }

rm -f "$out"
(cd "$root/plugins" && zip -rq "$out" cobbleandcandle-demo-bar -x '*.DS_Store')
unzip -Z1 "$out" | grep -qx 'cobbleandcandle-demo-bar/cobbleandcandle-demo-bar.php' || { echo "The plugin file is not in the zip" >&2; exit 1; }
(cd "$(dirname "$out")" && sha256sum "$(basename "$out")" > "$out.sha256")
echo "Wrote $out ($(du -h "$out" | awk '{print $1}'))"
