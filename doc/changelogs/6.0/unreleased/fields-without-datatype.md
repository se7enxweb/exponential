## January 2, 2027: a new version keeps the fields Exponential has no datatype for

### Fixed

- Fixed: a field whose datatype is not installed keeps its values in every copy of a version: a new version, a new
  language, the copy of an old version, of an object or of a subtree, and an update by a script. Such a field was left
  out of the copy. On a database shared with Exponential Platform its texts were therefore empty after the content was
  published in Exponential, while the earlier version still had them.
