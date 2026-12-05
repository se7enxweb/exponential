# Feeds als JSON Feed

**Worum es geht.** Der Bereich `feeds` ([Funktionsbereiche](funktionsbereiche.md)) liefert die RSS-Exporte der
Installation (Setup > RSS, `rss/feed/<name>`) als JSON Feed 1.1 für Frontends, Apps und statische Builds.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `feeds.list` | `GET /api/content/v1/feeds/feeds` | `feedsList` | die aktiven Feeds mit Format und öffentlicher Adresse |
| `feeds.items` | `GET /api/content/v1/feeds/feeds/{name}` | `feedsItems` | ein Feed als JSON Feed 1.1 |

**Dieselben Einträge.** Der Feed wird vom Code seiner öffentlichen Adresse erzeugt (als Atom) und in JSON Feed gelesen:
Titel, Links, Texte und Daten können nicht abweichen. Eine Feedliste (OPML) hat keine Einträge (409), ein unbekannter
Feed 404. Öffentlich, wie `rss/feed`.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=feeds
```
