## Fixed

- ezjscore: packing at level 2 or higher no longer warns ("foreach() argument must be of type array|object") when
  `CssOptimizer[]` or `JavaScriptOptimizer[]` is not set, which happens when the packer runs while the extension's
  `ezjscore.ini` is not read (the extension not active, or a test run); the files are packed without an optimizer.
