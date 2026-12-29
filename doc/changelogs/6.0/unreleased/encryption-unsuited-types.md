## 2026-12-29: Encrypt is offered only for datatypes that were made for it

### Updated

- Updated: **Encrypt** can't be turned on any more for authors, matrix, option, object relation list, price and user account
  attributes (`ezauthor`, `ezmatrix`, `ezoption`, `ezmultioption`, `ezmultioption2`, `ezrangeoption`,
  `ezobjectrelationlist`, `ezprice`, `ezmultiprice`, `ezuser`), also when a site lists them in
  `encryption.ini [ContentSettings] StringBackedDatatypes[]`. The class editor says so. See
  [which datatypes can be encrypted](../../../eng-us/guides/encryption/README.md#which-datatypes-can-be-encrypted).
- Updated: Attributes of these datatypes that have Encrypt on already keep it, and their values stay encrypted and readable.
  `exp:encryption:reencrypt` encrypts no more plain values of them, says how many there are and ends with exit code 1.

### Fixed

- Fixed: For the listed datatypes except `ezuser`, a form saved by a user without `encryption/decrypt` keeps the stored value.
- Fixed: A value that is still stored encrypted after Encrypt was turned off stays when such a user saves an empty field.
- Fixed: An encrypted value isn't stored decrypted when a site takes its datatype off `StringBackedDatatypes[]`.
- Fixed: The relations of an encrypted object relation list stay when a user who may not see the list saves the form or
  another translation.
- Fixed: The draft of a user account that is stored encrypted takes effect when a user without `encryption/decrypt`
  publishes it.
