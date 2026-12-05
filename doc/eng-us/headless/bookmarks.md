# Bookmarks

**What this is.** The feature set `bookmarks` ([Feature sets](feature-sets.md)) gives a signed-in user their bookmarks
of content ("My bookmarks" of the administration and of content/browse) and their folders.

| Operation | REST (below `/api/content/v1/bookmarks`) | GraphQL | What |
|---|---|---|---|
| `bookmarks.list` | `GET /bookmarks[?folderId=&limit=&offset=]` | `bookmarksList` | all bookmarks, or those of one folder (0: the top level); each with `id`, `kind` (`node` or `view`: a system page), `nodeId`, `name`, `folderId`, `readable`, `url` |
| `bookmarks.folders` | `GET /folders` | `bookmarksFolders` | the folders: `id`, `name`, `parentId` |
| `bookmarks.add` | `POST /bookmarks` | `bookmarksAdd` | `{nodeId, folderId}`: a node the user may read; the same node in the same folder twice answers the existing bookmark |
| `bookmarks.remove` | `DELETE /bookmarks/{id}` | `bookmarksRemove` | removes one; answers the list |

**Who.** Signed-in users, their own bookmarks only (another user's answers 404), never a public request. The changes
need only the key scope `read`: they touch nothing but the user's own list. A bookmark of a node the user may no longer
read is answered with `readable: false` and without its address. Folders are kept in the administration (and by the
ezjscore functions `expbookmark::*`); saved searches belong to the set `search`.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=bookmarks
```

Tests: `tests/tests/kernel/classes/api/expApiBookmarkOperationsTest.php` (no database).
