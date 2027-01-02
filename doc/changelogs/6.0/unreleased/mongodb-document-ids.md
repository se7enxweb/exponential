## 2027-01-02: MongoDB: new documents get an id that does not depend on the host name

### Fixed

- Fixed: Two containers with the same host name and the same process ids could give a new document the same internal
  `_id`, when they saved at the same moment. MongoDB then refused one of the two saves. Exponential now gives every new
  document an `_id` with a random part.
