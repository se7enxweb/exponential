## 2026-12-28: Signing in on MongoDB finds a login in any case

### Fixed

- Fixed: Signing in on MongoDB finds a login in any case, as on the other databases. The same holds for the e-mail address
  where `[UserSettings] AuthenticateMatch` allows it. When two logins differ only in case, each password signs in its own
  account, the exact spelling is tried first, and wrong passwords count for the account spelled as typed.
