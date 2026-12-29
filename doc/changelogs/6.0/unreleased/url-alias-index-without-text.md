## 2026-12-29: New installations of Exponential Platform Legacy 2.5 on MySQL and MariaDB work again

### Fixed

- Fixed: Exponential Platform Legacy 2.5 makes the tables of the kernel from `share/db_schema.dba` and does not know the
  index lengths of `settings/dbschema.ini`. The index `exp_urlalias_text` over a long text stopped a new installation on
  MariaDB with "Specified key was too long". The table `exp_urlalias` no longer has this index, on any engine. The
  upgrade step `6.0.15-extra-language-tables` removes it from a database that has it already.
