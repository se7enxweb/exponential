## 2026-12-21: PHP 8.0 projects on GraphQL 0.13 install the kernel again

### Fixed

- Fixed: `composer.json` and `composer.json.dist` accept `se7enxweb/exponential-php-floor` `~1.1.16` again instead of `~1.1.19`. Floor 1.1.18 and later bring se7enxweb/exponential-graphql (webonyx/graphql-php 15), which cannot be installed next to se7enxweb/graphql-php 0.13, so Exponential Platform Nexus 1.1 and Legacy 3.3 on PHP 8.0 could not resolve once 1.1.16 and 1.1.17 were excluded. Those floor releases accept se7enxweb/twig 3.19.4 as well, and Composer installs the newest fork release.
