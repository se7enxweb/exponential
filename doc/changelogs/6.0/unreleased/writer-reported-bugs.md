## 2026-12-20: Faults found while writing the documentation are fixed in the kernel, its templates and its documentation

### Fixed

- Fixed: Several server calls in one ezjscore/call request work again. The jQuery plugin (`$.ez`) joined the calls with `@SEPERATOR$` while ezjscore/call split on `@SEPARATOR$`, so the request arrived as one call with a broken name and failed. Both sides read `ezjscServerRouter::CALL_SEPARATOR` now, and `ezjscServerRouter::splitCallList()` still accepts the old spelling from a page or packed script cached before the update.
- Fixed: The `maketime` and `makedate` template operators no longer stop the page with an ArgumentCountError when their `dst` parameter is given. It was passed on to `mktime()` as a seventh argument, which PHP removed in 7.0. `dst` is still accepted and is ignored (the time zone decides daylight saving time), interpreted and compiled templates share `eZTemplateLocaleOperator::makeTimestamp()`'s rules, and the compiler's code date is raised so compiled templates with the old call are compiled again.
