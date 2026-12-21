## 2026-12-16: Every action button of admin4's own templates shows its icon, from an action table of 60 rows

### Updated

- Updated: The action table of the admin4 styling guide grows from 29 to 60 rows, one icon per action (for example
  View/open `box-arrow-in-right` rather than `eye`, which is Preview; Clear `eraser`; Retry, Test, Stop, Install,
  Uninstall, Assign, Grant access, Switch on/off, Select all/none, Sign out, Compare, Notify, Rename, Unlock, Revoke,
  Hide, Repair, Print). [admin4 styling](../../../eng-us/bc/6.0/admin4-styling.md) and its German page show the full
  table and the rule for admin4's own templates.
- Updated: In `design/admin4/templates` 831 action buttons carry the icon of their row as first child (811 added, 20
  wrong icons corrected), and 65 `<input class="a4-btn">` became `<button>` elements with the same type, name, value,
  id, title and data attributes, so posted values are unchanged. The policy order buttons of the role editor use
  `arrow-up` and `arrow-down` instead of arrow characters. The templates of `design/admin` that were identical to the
  admin4 ones stay identical.
- Added: Sixteen icons from Bootstrap Icons 1.13.2 (`box-arrow-in-right`, `clipboard-check`, `arrow-repeat`,
  `bell-slash`, `box-arrow-in-down`, `box-arrow-up`, `chevron-left`, `eraser`, `file-diff`, `shield-check`,
  `slash-circle`, `stop-fill`, `three-dots`, `toggle-off`, `toggle-on`, `unlock`), each with its rule in both copies of
  `components.css` and its `IconList[]` line in `settings/design.ini`. Labels are unchanged (the icons are
  `aria-hidden`), so no translation work arises.
