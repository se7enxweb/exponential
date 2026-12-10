# build/x6 - vendoring AntV X6

Developer tool only. It is never run on a server or in CI; the result is committed (D:migrate-workflow-canvas-to-x6/1).

## Prerequisites

`bash`, `curl`, `openssl`, `tar`, `awk`, `perl`, `shasum`. No Node, no npm; nothing from the tarball is executed.

## Pinned

- Package: `@antv/x6` 3.1.8, `https://registry.npmjs.org/@antv/x6/-/x6-3.1.8.tgz`
- Integrity (sha512): `sha512-JVGxBRmjnqDr7W7Ql5XWc6FUtFcy+QlFaV31cv0pHIeVIJmyYnB5rHmdzz93CY5lCS/XcNBtOnNIIq6JVgfZ5w==`
- sha256 of the unpatched `package/dist/x6.min.js`: `0cda942c20b32e3e2b3b8ff11560aefda39008a8c00d43c75295e4a5543593b0`

## Use

```bash
extension/expworkflow/build/x6/fetch.sh                       # downloads
extension/expworkflow/build/x6/fetch.sh --tarball x6-3.1.8.tgz  # offline, same checks
```

The script stops on an integrity or sha256 mismatch and on a patch that does not hit exactly once. It prints the sha256
of the tarball and of the three outputs (under `extension/expworkflow/`):

- `design/admin4/javascript/vendor/x6/x6.min.js` (patched UMD bundle)
- `design/admin4/stylesheets/vendor/x6/x6.css` (`es/style/raw.js` plus `es/plugin/*/style/raw.js`, sorted `LC_ALL=C`;
  the bundle would otherwise inject this as a `<style>` element, which the CSP `style-src 'self'` forbids)
- `design/admin4/javascript/licenses/x6-LICENSE` (MIT)

## The two patches (D2)

1. Style loader: `||Dr())){const n=document.createElement("style")` becomes
   `||Dr()||!jd.autoInsertCSS)){const n=document.createElement("style")`. The plugins (Selection, Snapline, MiniMap, ...)
   then honour `Config.autoInsertCSS = false` as the core sheet already does; the CSS comes from `x6.css`.
2. Arrowhead tool `onMouseDown`: `this.graph.snapToGrid(t.clientX,t.clientY)` becomes
   `this.graph.snapToGrid((t=this.normalizeEvent(t)).clientX,t.clientY)`. Without it a `TouchEvent` yields no
   coordinates and an arrow cannot be reconnected by finger.

## Updating X6

Change the version/URL, `want` (integrity) and `want_js` in `fetch.sh`; run it; if a patch reports
`patch <n>: found <k> times`, re-check the anchor in the new bundle (do not loosen the match). Then update the sums in
the guard test (Task 1.3) and the vendor README under `design/admin4/javascript/vendor/x6/`, and this file.
