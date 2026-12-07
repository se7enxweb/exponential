# Cache: Zustand und Leeren

**Worum es geht.** Der Bereich `cache` ([Funktionsbereiche](funktionsbereiche.md)) zeigt den Zustand der eigenen
HTTP-Caches von Exponential und leert sie nach den Cache-Tags, die Seiten und API senden (`c<Objekt>`, `l<Knoten>`,
`pl<Eltern>`, `p<Pfadknoten>`, `dq`, `ez-all`).

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `cache.status` | `GET /api/content/v1/cache/status` | `cacheStatus` | der rollenbewusste HTTP-Cache (an, Treffer, Fehlschläge, Speicherungen) und der Antwort-Cache der API |
| `cache.purge` | `POST /api/content/v1/cache/purge` | `cachePurge` | `{tags, all, dryRun}`: nach Tags oder alles (`all` oder der Tag `ez-all`) |

**Fehler.** `422 invalid`, wenn die Anfrage weder `tags` noch `all` nennt ("Name the tags to purge, or all: true."),
oder für einen Tag, der nicht zu `^[a-z][a-z0-9_:-]{0,63}$` passt; höchstens 500 Tags in einer Anfrage.

**Was geleert wird.** Der rollenbewusste HTTP-Cache genau die Einträge dieser Tags (`off`, solange er aus ist). Der
Antwort-Cache persistierter GraphQL-Abfragen kennt keine Tags und verfällt bei jedem Leeren ganz. Ein CDN leert wie
bisher anhand der Ereignisse des Journals; dieser Bereich leert, was Exponential selbst hält. Protokolliert wie jedes
Cache-Leeren (`system.cache.clear`).

**Wer.** `setup/managecache`, nie öffentlich. Mit einem API-Schlüssel braucht das Leeren den Scope `cache`.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=cache
```
