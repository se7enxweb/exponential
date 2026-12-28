## 28 December 2026: Approval and multiplexer events for every content language

### Fixed

- Fixed: An approval or multiplexer event can be limited to a content language from the 31st place on. Its column has 32
  bits: PostgreSQL and MySQL in strict mode refused to store the event, and MySQL without strict mode stored 2147483647
  instead of the choice. Such a language is stored by its code in `data_text5` now (`expWorkflowEventLanguages`). Events
  with languages of the first 30 places are stored as before.
- Fixed: `./console exp:language:purge-leftovers` lists the events that were stored as 2147483647. What was chosen cannot
  be read from that number, so they are not changed: choose their languages in the workflow again.
- Fixed: An approval or multiplexer event that is limited to a removed content language keeps the place of that language.
  Before, the next language added could take the place, and the event then applied to it.
  `./console exp:language:purge-leftovers` takes the removed language out of such an event. An event that is limited to
  removed languages only stays and is listed, because without a language it would apply to every one.
- Fixed: The standard design's forms of the approval and multiplexer events sent the languages under a name nobody read, so
  that a choice there was lost.
