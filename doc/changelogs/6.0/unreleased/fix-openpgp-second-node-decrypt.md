## 2026-12-17: Encryption programs keep their output when a signal arrives

### Fixed

- Fixed: The runner of gpg, openssl and ssh-keygen stopped waiting for the program when a signal reached the PHP process (any signal with a handler installed, for example an alarm). It dropped the rest of the program's output and input, so a decryption that worked returned nothing. It now waits again after an interrupted wait.
- Fixed: A node that imports an OpenPGP key from its secret part no longer ignores a failed import. The failure is reported with gpg's message, and the OpenPGP driver's lastError() says why the last decryption returned nothing.
