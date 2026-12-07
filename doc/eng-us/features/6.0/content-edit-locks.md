# Content edit locks: one editor per object and language at a time (6.0.15)

Read this page if two editors, or an editor and a headless front end, keep finding out only at publishing time that
they edited the same page, or if you write a tool that should show who is editing an object right now.

## What a lock is

An edit lock says that one user holds a content object in one language for editing. It has an owner, a start and an
end, and it is **advisory**: it tells others and keeps a second editor from opening the edit form by accident, but it
never blocks publishing. Nothing that works without locks stops working with them.

| | |
|---|---|
| Taken | when the edit page of a draft opens, or through `editorial.lock.acquire` |
| Extended | by every request of the edit page: each store, and each autosave of the draft |
| Given back | when the draft is published or discarded, or through `editorial.lock.release` |
| Ends | `Timeout` seconds after its last extension (1800 by default): then anyone may take it |
| Broken | by a user with the policy `content/unlock`, on the edit page or through `editorial.lock.forceRelease` |

One lock per object **and language**: an English and a German editor of the same object do not hold each other up.

The kernel had three kinds of locking before, none with an owner: the object state group `ez_lock` (a state that binds
only users whose policies carry a state limitation), the class editor's lock and the edit conflict check at publishing
time. Edit locks are a fourth thing beside them and change none of them.

## Switching it on

Off by default. With it off, the kernel reads and writes no lock and the lock operations of the API are not listed.

```ini
# settings/override/content.ini.append.php (or a siteaccess)
[EditLockSettings]
Enabled=true
# seconds a lock lasts after its last store or autosave (at least 60)
Timeout=1800
```

The locks live in the table `ezcontentobject_lock` (object id, language, user id, acquired, expires, broken by). New
installations have it; an upgraded one gets it from the upgrade step `6.0.15-content-lock-table`, or from the update SQL
of your database in `update/database/<engine>/6.0/`:

```bash
./console exp:upgrade:scripts --only=6.0.15-content-lock-table           # what it would change (a dry run)
./console exp:upgrade:scripts --only=6.0.15-content-lock-table --apply
```

The cronjob part `unlock` removes the locks that ended. It is not in the default cronjob run
(`cronjob.ini [CronjobSettings] ForbiddenParts[]`): run it when you like, for example nightly. Locks that ended are
free for anyone whether the part runs or not; the part only keeps the table small.

```bash
php runcronjobs.php unlock
```

The part `unlock` also releases the object state `ez_lock/locked`, as it always has.

## On the edit page

- **Nobody else holds the lock**: the form opens as always and the editor holds the lock from now on.
- **Another user holds it**: instead of the form the page says who has been editing since when and until when the lock
  lasts, and offers **View** (the object, read-only). A user with `content/unlock` also gets **Break the lock and
  edit**: the lock is broken, the break is recorded in the audit, and the form opens.
- **The editor's own lock was broken** while they were editing: the next store (or autosave) says so above the fields
  ("Your edit lock was broken by an administrator"), and the editor holds the lock again if nobody else took it.
- **Another user took the lock** after it was broken or ended: the store is kept as always (the draft is the editor's
  own), and the page says who holds the lock now. Publishing is still possible; the edit conflict check at publishing
  time shows versions published meanwhile, as it always has.

The notice above the fields is the template `content/edit/lock_notice.tpl`, included through
`content.ini [EditSettings] AdditionalTemplates[]`; the page instead of the form is `content/edit_locked.tpl`. Both
exist for the standard design and admin4 and can be overridden as any template.

## Who may break a lock

The policy function `content/unlock` (no limitations of its own). Administrator has it through `content/*`; give it
to a chief editor's role (Roles and policies, the role, New policy: module content, function unlock) where they should
be able to take over a page.

Every break is recorded in the audit as `content.object.lock.break` (on by default): the object, the language, the
holder, when they took the lock and when it would have ended, and who broke it.

## In the API

The set `editorial` lists four operations while locks are on ([Versions and editorial](../../headless/versions-and-editorial.md)):

| Operation | REST | Answer |
|---|---|---|
| `editorial.lock.get` | `GET .../editorial/objects/{objectId}/lock?language=` | `held`, the holder (`userId`, `userName`), `acquired`, `expires`, `mine` |
| `editorial.lock.acquire` | `POST .../editorial/objects/{objectId}/lock` | the lock; 409 `locked` with the holder in `lock` while another user holds it |
| `editorial.lock.release` | `POST .../editorial/objects/{objectId}/lock/release` | the lock after giving back one's own |
| `editorial.lock.forceRelease` | `POST .../editorial/objects/{objectId}/lock/force-release` | breaks another user's lock; 403 without `content/unlock` |

The language defaults to the object's main language. An unknown object, or one the requester may not read, answers
404. A headless editor calls `acquire` when it opens its form and again while the editor works (each call extends the
lock), and `release` when it is done.

```bash
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"language":"eng-GB"}' https://www.example.com/api/content/v1/editorial/objects/57/lock
# {"objectId":57,"language":"eng-GB","held":true,"userId":14,"userName":"Jane Editor",
#  "acquired":"2026-12-06T09:00:00Z","expires":"2026-12-06T09:30:00Z","mine":true}
```

Two events go to the event journal (webhooks, GraphQL subscriptions, `events.feed`), bound to the object and to
`content/versionread`, so a front end can show a hold as it happens:

| Kind | Fields |
|---|---|
| `content.lock.acquired` | `language`, `userId` (the holder), `expires` |
| `content.lock.released` | `language`, `userId` (the holder), `forced` (true: broken by an administrator) |

Holders appear by id and name only; nothing else of the account is answered.

## Limits

- The lock is advisory. A user who never opens the edit page (a script, an import, an API client that does not ask
  for the lock) is not held up by it.
- A broken lock is told to its holder only while the note of the break is there: the cronjob part `unlock` removes it
  with the ended locks.
- The class editor keeps its own lock (`content.ini [ClassSettings] DraftTimeout`); classes are not content objects.
