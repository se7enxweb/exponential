## 2026-12-19: The kernel accepts symfony/yaml 3.4, so it installs next to the Symfony 3.4 of Exponential Platform Legacy 2.5

### Updated

- Updated: `composer.json` allows `symfony/yaml` `^3.4` as well as `^5.4 || ^6.4 || ^7.0 || ^8.0`. Exponential Platform
  Legacy 2.5 runs on Symfony 3.4, which replaces `symfony/yaml` at 3.4, so since the YAML migrations required 5.4 or
  later the 2.5 line could not install the kernel's development line, nor a 6.0.15 release made from it.
  `expMigrationYamlParser` reads migrations the same way on 3.4: a duplicate key, which 3.4 only reports as a
  deprecation, is refused with the same error as on 4.0 and later (`YAML, line N: Duplicate key "a" detected`), and
  the install hint names the full constraint. A new PHPUnit leg pins `symfony/yaml` 3.4 and runs the YAML migration
  tests (`expMigrationYamlTest`, `expMigrationYamlSqliteTest`) on it.
