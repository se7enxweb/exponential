## 2026-12-17: A throwaway test database forgets the collaboration participants of the previous one

### Updated

- Updated: `ezpThrowawayDatabase` also resets the collaboration participant caches
  (`eZCollaborationItemParticipantLinkListCache`, `eZCollaborationItemParticipantLinkCache`). Both are keyed by
  collaboration item id, and a fresh database hands the same ids to other items, so a test class could get the
  previous database's participants back. Test toolkit only.
