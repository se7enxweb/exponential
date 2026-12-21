## 2026-12-21: PHP 7.4 projects on Ibexa GraphQL install the kernel again

### Fixed

- Fixed: `composer.json` and `composer.json.dist` accept `se7enxweb/exponential-php-floor` `~1.0.9` again instead of `~1.0.11`. Floor 1.0.10 and later bring se7enxweb/exponential-graphql (webonyx/graphql-php 15), which cannot be installed next to the graphql-php 14 that Exponential Platform Legacy 4.6 uses on PHP 7.4 (overblog/graphql-bundle 0.14), so Legacy 4.6 could not resolve on PHP 7.4. Floor 1.0.9 accepts se7enxweb/twig 2.16.7 and 3.11.7 as well, and Composer installs the newest fork release.
