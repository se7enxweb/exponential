#!/usr/bin/env bash
# Developer tool: vendors AntV X6 into design/admin4 from the pinned npm tarball (never run on a server or in CI).
# Usage: fetch.sh [--tarball <path>]. Needs bash, curl, openssl, tar, awk, perl; no Node, nothing is executed.
# Pinned version and integrity are checked before unpacking, two exact patches are applied. D:migrate-workflow-canvas-to-x6/1, /2
#
# Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
set -euo pipefail

url='https://registry.npmjs.org/@antv/x6/-/x6-3.1.8.tgz'
want='sha512-JVGxBRmjnqDr7W7Ql5XWc6FUtFcy+QlFaV31cv0pHIeVIJmyYnB5rHmdzz93CY5lCS/XcNBtOnNIIq6JVgfZ5w=='
want_js='0cda942c20b32e3e2b3b8ff11560aefda39008a8c00d43c75295e4a5543593b0'

here="$(cd "$(dirname "$0")" && pwd)"
design="$here/../../design/admin4"
tarball=''
case "${1:-}" in
    --tarball) tarball="${2:?--tarball needs a path}" ;;
    '') ;;
    *) echo "usage: $0 [--tarball <path>]" >&2; exit 2 ;;
esac

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

if [ -z "$tarball" ]; then
    tarball="$work/x6.tgz"
    curl -fsS -o "$tarball" "$url"
fi
got="sha512-$(openssl dgst -sha512 -binary "$tarball" | openssl base64 -A)"
if [ "$got" != "$want" ]; then
    echo "integrity mismatch for $tarball" >&2
    echo "  want $want" >&2
    echo "  got  $got" >&2
    exit 1
fi
mkdir "$work/x6"
tar -xzf "$tarball" -C "$work/x6"
js="$work/x6/package/dist/x6.min.js"

got_js="$(shasum -a 256 "$js" | awk '{print $1}')"
if [ "$got_js" != "$want_js" ]; then
    echo "unpatched x6.min.js sha256 mismatch: want $want_js, got $got_js" >&2
    exit 1
fi

count() { grep -o -F -- "$2" "$1" | wc -l | tr -d ' '; }

patch_once() { # file n from to
    local file="$1" n="$2" from="$3" to="$4" k
    k="$(count "$file" "$from")"
    if [ "$k" != 1 ]; then
        echo "patch $n: found $k times" >&2
        exit 1
    fi
    FROM="$from" TO="$to" perl -0pi -e 's/\Q$ENV{FROM}\E/$ENV{TO}/' "$file"
    k="$(count "$file" "$to")"
    if [ "$k" != 1 ]; then
        echo "patch $n: result found $k times" >&2
        exit 1
    fi
}

# 1: plugin style loader honours Config.autoInsertCSS (CSP style-src 'self')
patch_once "$js" 1 \
    '||Dr())){const n=document.createElement("style")' \
    '||Dr()||!jd.autoInsertCSS)){const n=document.createElement("style")'
# 2: arrowhead tool takes touch events
patch_once "$js" 2 \
    'const n=this.graph.snapToGrid(t.clientX,t.clientY),i=e.prepareArrowheadDrag' \
    'const n=this.graph.snapToGrid((t=this.normalizeEvent(t)).clientX,t.clientY),i=e.prepareArrowheadDrag'

# Stylesheet: core sheet, then the plugin sheets (they inject theirs unconditionally), from es/**/style/raw.js
css="$work/x6.css"
raws=("$work/x6/package/es/style/raw.js")
while IFS= read -r f; do raws+=("$f"); done < <(printf '%s\n' "$work/x6/package/es/plugin/"*/style/raw.js | LC_ALL=C sort)
for raw in "${raws[@]}"; do
    awk 'f && /^`;/ {exit} f {print} /^export const content = `/ {sub(/^export const content = `/, ""); print; f=1}' "$raw"
done > "$css"
if [ "$(wc -c < "$css")" -lt 10000 ] || ! grep -q -F '.x6-graph' "$css"; then
    echo "x6.css looks wrong (under 10000 bytes or no .x6-graph)" >&2
    exit 1
fi

mkdir -p "$design/javascript/vendor/x6" "$design/stylesheets/vendor/x6" "$design/javascript/licenses"
cp "$js" "$design/javascript/vendor/x6/x6.min.js"
cp "$css" "$design/stylesheets/vendor/x6/x6.css"
cp "$work/x6/package/LICENSE" "$design/javascript/licenses/x6-LICENSE"

shasum -a 256 "$tarball" | awk '{print $1 "  tarball"}'
for f in javascript/vendor/x6/x6.min.js stylesheets/vendor/x6/x6.css javascript/licenses/x6-LICENSE; do
    shasum -a 256 "$design/$f" | awk -v p="design/admin4/$f" '{print $1 "  " p}'
done
