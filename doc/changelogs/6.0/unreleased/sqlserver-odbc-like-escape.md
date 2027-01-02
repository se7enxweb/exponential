## 2027-01-02: LIKE with an escape character on SQL Server over PDO_ODBC
### Fixed
- Fixed: On SQL Server over PDO_ODBC, a query with a LIKE, its ESCAPE character and another text in the condition failed (error 402, "The data types varchar and text are incompatible"), for example the filter of the audit by a group of events. The character after ESCAPE is part of the statement now and no longer a parameter; a character beyond ASCII works, too.
