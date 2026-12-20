## 2026-12-20: Faults found while writing the documentation are fixed in the kernel, its templates and its documentation

### Fixed

- Fixed: Several server calls in one ezjscore/call request work again. The jQuery plugin (`$.ez`) joined the calls with `@SEPERATOR$` while ezjscore/call split on `@SEPARATOR$`, so the request arrived as one call with a broken name and failed. Both sides read `ezjscServerRouter::CALL_SEPARATOR` now, and `ezjscServerRouter::splitCallList()` still accepts the old spelling from a page or packed script cached before the update.
