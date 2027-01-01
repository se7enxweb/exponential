## 2027-01-01: The built-in lock group of object states is recognized under both of its names

### Fixed

- Fixed: in a database made by the installer of Exponential Platform the built-in lock group is called `ibexa_lock`
  instead of `ez_lock`. Exponential now treats both the same: locked content is shown as locked in the "Locked" column
  and in the status badge, the group is not edited or removed, its states are not assigned by hand, and roles,
  workflows, the moderation, the GraphQL API and migrations do not use it. Other groups whose identifier starts with
  `ibexa_` stay groups of the site. Nothing has to be run: a stored list of role limits is read without the group.
  A role that is already limited to states of the group keeps that limit, also when it is edited; the same for the
  states of the group in the limit "NewState" of a policy.
  Databases with `ez_lock` work as before.
- Fixed: on Windows a template that is named by its full path (`file:D:/site/x.tpl`, or `D:/site/x.tpl` when a template
  is checked or compiled) is found. The name was cut at the colon after the drive letter, and nothing was shown.
