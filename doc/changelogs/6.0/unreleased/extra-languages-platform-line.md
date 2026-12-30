## 2026-12-29: Switching on more than 62 languages always asks about other software on the database

### Updated

- Updated: A Platform that knows languages beyond the 62nd has to note its line and version, such as "6.x 6.0.1". The release
  alone is refused, because the lines from 4.6 to 6.x all note "4.6".
- Updated: The second run of `./console exp:language:extra enable` always needs `--confirm-other-software`. The command names
  the Platform that noted itself and says that another one on the same database would not be noticed.
  `--platform-cache-cleared` is still accepted, but not enough on its own.
