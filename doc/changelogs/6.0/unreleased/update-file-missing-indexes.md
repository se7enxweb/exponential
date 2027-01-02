## 2027-01-01: The update file creates five indexes a database made from the SQL files lacks

### Fixed

- Fixed: The update files for MySQL, MariaDB and PostgreSQL (`dbupdate-6.0.0-6.0.15.sql`) create five indexes that the
  installer makes and the SQL files of 6.0.0 to 6.0.14 left out: `ezcontentclass_identifier`,
  `ezcontentobject_tree_remote_id`, `ezcontobj_version_obj_status`, `ezpolicy_role_id` and
  `ezpolicy_limit_value_limit_id`. Each only when it is missing. Without them
  the database reads the whole table where Exponential searches by these columns.
- Fixed: On PostgreSQL the unique index of `ezgeneral_digest_user_settings` has the name `ezgeneral_digest_user_id`, as on
  every other database and after an installation in the browser. The update file renames it. The database check listed it
  as one index missing and one too many.

The guides say that the update file is for one run only: `doc/eng-us/install/11-upgrading.md`.
