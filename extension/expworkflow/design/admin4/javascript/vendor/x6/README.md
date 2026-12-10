# AntV X6 (vendored)

- Version: 3.1.8 (MIT)
- Source: https://registry.npmjs.org/@antv/x6/-/x6-3.1.8.tgz
- Integrity (sha512): `sha512-JVGxBRmjnqDr7W7Ql5XWc6FUtFcy+QlFaV31cv0pHIeVIJmyYnB5rHmdzz93CY5lCS/XcNBtOnNIIq6JVgfZ5w==`
- Tarball sha256: `e690310b9b82774cbd824a76667ac506fbfbdb4ff78f5206cafec23882dc004a`
- Status: patched (2)
- Reproduced by `build/x6/fetch.sh` (developer tool, never run on a server or in CI); it checks the integrity, the
  unpatched sha256 and that each patch hits exactly once.

| File here | Origin in the tarball | sha256 |
|---|---|---|
| `x6.min.js` (unpatched) | `package/dist/x6.min.js` | `0cda942c20b32e3e2b3b8ff11560aefda39008a8c00d43c75295e4a5543593b0` |
| `x6.min.js` (patched, as committed) | the same, with the two patches below | `faf497998dbddf72fcc8a56906e5a1f888675b39f9e3ebabd1cb1d4c10b5410c` |
| `../../../stylesheets/vendor/x6/x6.css` | `package/es/style/raw.js` and `package/es/plugin/*/style/raw.js`, extracted | `a471b30573f1741c9827a079d7d7a14c7997f56918e1cdd4a95f294e3aff77b7` |
| `../../licenses/x6-LICENSE` | `package/LICENSE` | `d23f100d7fdde91467f13cf7ba97ae25191a2b28584f3961aaeea80f51ed30ab` |

## The two patches

Each string is found exactly once in the unpatched script.

1. **`autoInsertCSS`** — the core graph already honours `Config.autoInsertCSS = false`; the plugins (Selection,
   Snapline, MiniMap, …) did not and wrote a `<style>` element, which the admin CSP does not allow. The editor sets the
   flag and loads `x6.css` as a file; the patch makes the style loader of the plugins honour the flag too.

   - before: `||Dr())){const n=document.createElement("style")`
   - after: `||Dr()||!jd.autoInsertCSS)){const n=document.createElement("style")`

2. **`normalizeEvent`** — the arrow-head tool read `clientX`/`clientY` from the raw event, which a `TouchEvent` does not
   carry; without the patch an arrow cannot be reconnected by finger. The patch reads them from the normalised event.

   - before: `snapToGrid(t.clientX,t.clientY),i=e.prepareArrowheadDrag`
   - after: `snapToGrid((t=this.normalizeEvent(t)).clientX,t.clientY),i=e.prepareArrowheadDrag`

## Hazard counts

`expWorkflowX6VendorTest` holds the three file hashes and the counts of a static read of the patched script: `cssText` 0,
`setAttribute("style"` 0, `eval(` 0, `new Function` 0, `Function("` 1, `insertAdjacentHTML` 0, `innerHTML` 6,
`document.createElement("style")` 1 (the one patch 1 guards).

## Updating

Change version, integrity and unpatched sha256 in `build/x6/fetch.sh`, re-check both anchors (a patch that no longer
hits exactly once stops the script), run it, re-measure the counts, then update the hashes and counts in the test and
this file, and re-run the browser measurement.

## Browser measurement under the enforced admin CSP

Not yet done (task 6.2, needs a browser).
