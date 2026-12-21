## 2026-12-20: The kernel no longer requires or activates sevenx_smarty

### Removed

- Removed: `composer.json` and `composer.json.dist` no longer require `se7enxweb/sevenx_smarty`, the setup wizard (and kickstart) no longer adds it to `ActiveExtensions`, and `.autoloadignore` no longer names its folder. Smarty templates are a kernel feature: the engine is `lib/smarty` (the `expSmarty*` classes, `[SmartySettings]` of `smarty.ini`) with `smarty/smarty` from Composer, and the extension shipped only its package files on 6.0.15. An installation that lists `ActiveExtensions[]=sevenx_smarty` can drop the entry; the package stays available on Packagist for installations whose kernel has no Smarty feature of its own. `eZAutoloadGeneratorTest` now checks that the kernel's own engine serves Smarty without an extension. `SUPPORTED_EXTENSIONS.md` (English and German) is updated.
