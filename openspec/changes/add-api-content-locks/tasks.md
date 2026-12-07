# Tasks

- [x] 1 inventory of the kernel's locking (ez_lock state, class edit lock, edit conflict check); none has an owner
- [x] 2 review: option B (the advisory edit lock); an expired or broken lock warns its holder at the next store;
      `content/unlock` is a new function
- [x] 3 table and update SQL on every engine (upgrade step 6.0.15-content-lock-table), expContentLock, content/unlock,
      cronjob part unlock removes ended locks
- [x] 4 edit page notice (content/edit_locked.tpl), read-only choice (View), break the lock with content/unlock;
      every store and autosave extends the lock, publishing and discarding give it back
- [x] 5 editorial.lock.get, acquire, release, forceRelease; events content.lock.acquired/released; audit
      content.object.lock.break; docs EN and DE (doc/eng-us/features/6.0/content-edit-locks.md)
