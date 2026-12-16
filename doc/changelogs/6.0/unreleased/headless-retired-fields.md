## 2026-12-15: A field removed from a class stays in the API contract for one version, and the class edit warns (#16906)

### Added

- Added: when an attribute is removed from a class of the API contract, the field stays in the OpenAPI document and
  the GraphQL schema with its type, marked deprecated, reading null (or the empty value of a type without null), until
  the installation runs its next release (`expContentApiRetiredFields`, one row `exp_api_retired_fields` in
  `ezsite_data`). `exp:api:contract:check` then accepts the removal because the field was deprecated in the baseline.
- Added: the class edit (designs admin, admin4 and standard) warns while its draft lacks fields of a class the APIs
  show: "Removing fields changes the API contract." (EN, DE).
