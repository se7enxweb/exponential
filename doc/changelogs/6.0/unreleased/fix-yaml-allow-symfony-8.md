## 2026-12-18: The kernel accepts symfony/yaml 8, so it installs next to Symfony 8 and 7x Synergy 8

### Updated

- Updated: `composer.json` allows `symfony/yaml` `^8.0` as well as `^5.4 || ^6.4 || ^7.0`. The kernel only uses
  the stable `Yaml::parse()` and `Yaml::dump()` API, which Symfony 8 keeps. Before this, no Exponential Platform 6.x
  installation (Ibexa 6 with Symfony 8 or 7x Synergy 8) could install the Exponential 6 kernel next to the
  Platform kernel through Legacy Bridge 6.x. `symfony/notifier` already allowed `^8.0`; no other Symfony
  requirement of the kernel stops below 8.
