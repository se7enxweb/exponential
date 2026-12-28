## 28 December 2026: The encryption tools work on Windows

### Fixed

- Fixed: On Windows `gpg`, `openssl` and the KMS command could hang for ever, with no time limit that ended them: the
  server waited for the output of a program that was still waiting for the end of its input. The server now writes and
  reads at the same time there too, and the time limit holds.
- Fixed: On Windows a background process that a tool leaves behind, such as `gpg-agent`, no longer holds up the request.
- Fixed: On Windows the `gpg` that comes with Git for Windows is passed over: it cannot use a home directory with a
  drive letter. Install Gpg4win; `exp:encryption:status` says so when only the other one is there.

### Updated

- Updated: The Windows test run checks the encryption system against GnuPG, OpenSSH and OpenSSL, and a fault there
  fails the run. Before, that step ran into its time limit each time and counted as passed.
