## 2026-12-13: The node view of an object without a main location

### Fixed

- Fixed: `eZNodeviewfunctions::generateNodeViewData()` no longer fails with "Call to a member function canRead() on
  null" when a node that is not the main location belongs to an object whose main location is gone (a removed main
  node, or one not published yet). `main_node_url_alias` stays `false` then, as for a main node the visitor may not
  read. A site carried this check in its own copy of the file; it is in the kernel now.
