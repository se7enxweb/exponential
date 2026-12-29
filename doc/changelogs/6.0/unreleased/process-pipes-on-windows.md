## 29 December 2026: The encryption tools give their whole output on Windows

### Fixed

- Fixed: On Windows a few bytes of the output of `gpg` or another encryption tool could be missing when the tool wrote it
  in several steps, although the tool reported success. A text encrypted this way could not be decrypted ("Checksum
  error").
- Fixed: On Windows the output of `age`, `openssl` or another tool could be cut off when the input was longer than 4096
  bytes, although the tool reported success: a tool that ends right after its last write took back what the server had
  not read yet. The output now always comes through a pipe, which keeps it.
- Fixed: When the output of an encryption tool cannot be read to its end, the operation fails with "the output of ...
  ended early". Before, the part that was read counted as the result.
- Fixed: When an encryption tool reports success without having taken its whole input, the operation fails with "did not
  take its whole input", on every system. Before, a text encrypted only in part could count as the result.
  An `UnwrapCommand[]` of `encryption.ini [KmsCommandSettings]` may still ignore its input.
