## 2026-12-29: New installations of Exponential Platform Legacy 2.5 on MySQL and MariaDB work again

### Fixed

- Fixed: Exponential Platform Legacy 2.5 makes the tables of the kernel from `share/db_schema.dba` and does not know the
  index lengths of `settings/dbschema.ini`. The index `exp_urlalias_text` over a long text stopped a new installation on
  MariaDB with "Specified key was too long" and on MySQL with "BLOB/TEXT column 'text' used in key specification without
  a key length". The table `exp_urlalias` no longer has this index, on any engine. The upgrade step
  `6.0.15-extra-language-tables` removes it from a MySQL, MariaDB, PostgreSQL, SQLite or Oracle database that has it
  already. Where languages beyond the 62nd are switched on, the search for addresses with a wildcard and the content
  finder take longer on sites with very many addresses in these languages.
