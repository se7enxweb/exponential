## 2026-12-23: The Member role's ezjscore/call is limited to the front end's server functions

### Fixed

- Fixed: the site packages gave the role Member `ezjscore/call` with no limitation, which passes the `Functions[]`
  check of every ezjscore server function group, those meant for editors and administrators included, for every
  member (and, with self-registration, every visitor who registers). The role named Member now has `ezjscore/call`
  limited to `FunctionList` `ezstarrating_rate`, `ezstarrating_user_has_rated` and `loadMore`
  (`expMemberEzjscoreCall`). A new installation is checked after its site package's roles; an installation that
  exists gets the change from the upgrade step `6.0.15-member-ezjscore-call-function-list`. Limited policies,
  `ezjscore/*`, `*/*` and every other role are left alone (doc/eng-us/bc/6.0/member-ezjscore-call.md).
