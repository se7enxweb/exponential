# Lesezeichen

**Worum es geht.** Der Bereich `bookmarks` ([Funktionsbereiche](funktionsbereiche.md)) gibt einem angemeldeten Benutzer
seine Lesezeichen von Inhalten ("Meine Lesezeichen" der Administration) und ihre Ordner.

| Operation | REST (unter `/api/content/v1/bookmarks`) | GraphQL | Was |
|---|---|---|---|
| `bookmarks.list` | `GET /bookmarks[?folderId=&limit=&offset=]` | `bookmarksList` | alle Lesezeichen oder die eines Ordners (0: oberste Ebene) |
| `bookmarks.folders` | `GET /folders` | `bookmarksFolders` | die Ordner |
| `bookmarks.add` | `POST /bookmarks` | `bookmarksAdd` | `{nodeId, folderId}`: ein lesbarer Knoten; doppelt ergibt das vorhandene Lesezeichen |
| `bookmarks.remove` | `DELETE /bookmarks/{id}` | `bookmarksRemove` | entfernt eines |

**Wer.** Angemeldete Benutzer, nur die eigenen (fremde ergeben 404), nie öffentlich; Änderungen brauchen nur den Scope
`read`. Ein nicht mehr lesbarer Knoten erscheint mit `readable: false` und ohne Adresse.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=bookmarks
```
