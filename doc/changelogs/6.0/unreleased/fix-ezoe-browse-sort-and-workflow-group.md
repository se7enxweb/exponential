## 2026-12-23: ezoe's browse list sorts by node fields only; the workflow designer's ezjscore group is its own

### Fixed

- Fixed: `ezoe::browse` takes from the request's `SortBy` only the plain sort fields of a node (`published`,
  `name`, `priority` ...) with a boolean direction, one field, a pair or up to five pairs
  (`ezoeServerFunctions::browseSortBy()`); anything else sorts by the parent node's own order.
- Fixed: the group `[ezjscServer_expworkflow]` was shipped twice, by expservices (the kernel's workflows, no
  `Functions[]`) and by the expworkflow extension (the designer, `Functions[]=expworkflow`). The two blocks merged:
  the class of the extension loaded last won. The expservices group is now `[ezjscServer_expkernelworkflow]`
  (`ezjscore/call/expkernelworkflow::<method>`, domain `kernelworkflow` in the services catalog); the group
  `expworkflow` is the designer's alone. A test keeps every group with a class shipped once.

### Upgrade note

- A script that called the expservices workflow services as `expworkflow::list`, `::view`, `::events` or
  `::triggers` calls `expkernelworkflow::<method>` now.
