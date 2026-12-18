## 2026-12-17: App sign-in without a scope no longer loops on the consent page

### Fixed

- Fixed: An app that asked for authorization without a `scope` (the Exponential App does) saw the consent page again after every Authorize. The consent form posts an empty scope back, and the key that binds the form to its request was computed from "no scope" on the way in and from "empty scope" on the way back, so the two never matched. Both now use the parameters as the form carries them.
