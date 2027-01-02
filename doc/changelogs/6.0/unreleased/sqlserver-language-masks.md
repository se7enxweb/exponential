## 2027-01-02: SQL Server: content in several languages

### Fixed

- Fixed: On SQL Server, a page that uses a content language from the 31st place on ended with "The data types bigint and
  numeric are incompatible in the '&' operator". T-SQL reads a whole number above 2147483647 as `NUMERIC`. The driver now
  sends such numbers as `BIGINT` in every statement with a bit operator.
- Fixed: The choice of the language a content is shown in (`eZContentLanguage::sqlFilter()`) used the operators `<<` and
  `>>`, which SQL Server has only since version 2022. It multiplies and divides now, as on Oracle.
- Fixed: On SQL Server, the time of the database could not be read for the switch that allows more than 62 content
  languages: the statement was written for MySQL.
