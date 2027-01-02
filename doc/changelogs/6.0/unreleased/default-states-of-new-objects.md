## 2027-01-01: A new object gets the default states that exist at that moment

### Fixed

- Fixed: a process that runs for long (a worker, a long cronjob) read the default object states once. When an upgrade
  added a state group meanwhile, such as the review hold, the objects this process created afterwards had no state of it,
  and a policy limited to a state of that group did not apply to them. The default states are now read for every new
  object, with one more query each. `./console exp:adddefaultstates` lists per group how many existing objects have no
  state, and `./console exp:adddefaultstates --apply` gives them the default.
- Fixed: the upgrade step `6.0.15-review-hold` failed when another process stored an object while it ran. It now looks
  again, at most three times, and gives these objects the state too.
