## 2026-12-16: Publishing from the edit conflict page keeps the attribute cache, and the saved search alert counts one hit right

### Fixed

- Fixed: `eZContentObject::storeInput()` ended with `unset( $this->ContentObjectAttributes )`. Once a declared
  property is unset, PHP treats it as undeclared and `eZPersistentObject::__get()` answers it by value, so the next
  write of the attribute cache raised "Indirect modification of overloaded property
  eZContentObject::$ContentObjectAttributes has no effect" and the cache stayed empty for the rest of the request. Seen
  when publishing from the edit conflict page ("Publish data"). The cache is now emptied with `= array()`.
  `ContentObjectDeclaredPropertiesTest` fails if a declared property of `eZContentObject` is unset again.
- Fixed: The saved search alert read "1 new hits were published since the last look". One hit has a sentence of its
  own, and the five texts of the alert are in the German translation (`kernel/usernotification`).
  `expSearchAlertTextsTest` checks both.
