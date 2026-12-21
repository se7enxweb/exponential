## 2026-12-17: The collaboration pages of admin4 show their breadcrumb once

### Fixed

- Fixed: Every admin4 collaboration page (the group list, approval items, expworkflow tasks) showed the breadcrumb
  "Collaboration / <title>" and, right under it, a second line "Collaboration / <type>" (`a4-collaboration-crumb`).
  The inner line is removed from `collaboration/group/view/list.tpl`, `collaboration/handlers/view/full/ezapprove.tpl`
  and expworkflow's task template; the CSS rule stays for packages that still use the class. The design test
  `AdminCollaborationCrumbTest` reads the admin4 collaboration templates of the kernel and of every extension.
