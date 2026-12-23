## 2026-12-23: Node lists of users with an object state limitation join no state tables

### Fixed

- Fixed: A content/read policy with an object state limitation (`StateGroup_<group>`) joined three tables to every
  node list and count of the user (`ezcobj_state_link`, `ezcobj_state_group`, `ezcobj_state`), so PostgreSQL planned
  a list of seven tables at each request: 45 to 110 ms of planning for a statement that ran in 1 to 19 ms, the
  anonymous visitor's lists included. `eZContentObjectTreeNode::createPermissionCheckingSQL()` now reads the ids of
  the group's states once per request (`permissionStateIDList()`) and writes `EXISTS` conditions on the state link
  instead of the joins: the same nodes in the same order (the list keeps DISTINCT), planned in 6 to 18 ms (a count
  in 2 to 3 ms). With `site.ini [RoleSettings] PermissionSQLOptimization=disabled`, or when the states cannot be
  read, the three tables are joined as before.
