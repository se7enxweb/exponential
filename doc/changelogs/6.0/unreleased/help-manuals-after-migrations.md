## 2027-01-01: An installation queues the help's manuals after the migrations

### Fixed

- Fixed: a new installation could end with "1 failed" for the migration `6.0.15-review-hold`. The worker that builds the
  help's manuals in the background created content while the migration gave every object its state, and the new objects
  were left without one. The manuals are now queued after the migrations and the one-node cluster, on every database.
