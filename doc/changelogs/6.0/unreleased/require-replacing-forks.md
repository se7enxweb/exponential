## 2026-12-20: The kernel requires the enhancedselection2 and ngclasslist releases that replace the netgen packages

### Updated

- Updated: `composer.json` requires `se7enxweb/enhancedselection2` `~2.1.12` (was `~2.1.11`) and
  `se7enxweb/ngclasslist` `~1.1.7` (was `~1.1.6`). 2.1.12 and 1.1.7 are the first releases of the 7x forks that
  replace `netgen/enhancedselection2` and `netgen/ngclasslist`. With the older constraints a fresh resolve could
  settle on a release that does not replace the upstream names and then install the upstream netgen package next to
  it; the constraints now start at the replacing releases.
