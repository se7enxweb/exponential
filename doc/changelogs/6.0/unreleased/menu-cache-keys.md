## 2026-12-29: The menus of two designs are cached for each set of rights

### Fixed

- Fixed: The menu `simplified_treemenu` and the path and the menu of the design `plain` are cached for users with the same
  roles and limitations, as the menus of the other designs. Overrides of `simplified_treemenu/simplified_treemenu.tpl`
  and of the page layout of `plain` need the same keys: `role_id_list` and `limited_assignment_value_list` of the
  current user.
