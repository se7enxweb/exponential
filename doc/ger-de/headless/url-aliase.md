# URL-Aliase und Platzhalter

**Was das ist.** Der Funktionsbereich `urlaliases` ([Funktionsbereiche](funktionsbereiche.md)) liest und verwaltet die
Adressen der Site so, wie es die URL-Alias-Seiten der Administration tun: die erzeugte Adresse eines Knotens in jeder
Sprache, seine eigenen Aliase (hinzufügen, entfernen) und die URL-Platzhalter (auflisten, anlegen, entfernen). Jede
Änderung läuft durch den Code dieser Seiten: dieselbe Bereinigung des Textes, dieselben geleerten Caches, dasselbe
Audit-Ereignis `content.urlalias.change`. Für Weiterleitungen alter Adressen siehe [SEO und Routing](seo-und-routing.md)
(`seo.redirects`); wohin eine Adresse führt, sagt `seo.resolve`.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `urlaliases.node` | `GET /api/content/v1/urlaliases/nodes/{nodeId}` | `urlaliasesNode` | `names` (die erzeugte Adresse je Sprache) und die eigenen `aliases` (`key`, `path`, `language`, `redirects`), seitenweise |
| `urlaliases.node.add` | `POST /api/content/v1/urlaliases/nodes/{nodeId}/aliases` | `urlaliasesNodeAdd` | fügt einen eigenen Alias hinzu: `alias`, `language` (ein Locale), `atRoot`, `redirects` |
| `urlaliases.node.remove` | `DELETE /api/content/v1/urlaliases/nodes/{nodeId}/aliases/{key}` | `urlaliasesNodeRemove` | entfernt einen eigenen Alias dieses Knotens |
| `urlaliases.wildcards` | `GET /api/content/v1/urlaliases/wildcards` | `urlaliasesWildcards` | Platzhalter nach Text (`q`) und Art (`kind`: `all`, `redirect`, `direct`), seitenweise |
| `urlaliases.wildcards.add` | `POST /api/content/v1/urlaliases/wildcards` | `urlaliasesWildcardsAdd` | legt einen Platzhalter an: `source` (`*` ist beliebiger Text), `destination` (`{n}` ist der n-te `*`), `redirect` |
| `urlaliases.wildcards.remove` | `DELETE /api/content/v1/urlaliases/wildcards/{id}` | `urlaliasesWildcardsRemove` | entfernt einen Platzhalter |

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=urlaliases
```

## Beispiele

```bash
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"alias":"Sommerangebot","language":"ger-DE","atRoot":true}' https://www.example.com/api/content/v1/urlaliases/nodes/60/aliases
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"source":"alter-shop/*","destination":"shop/{1}","redirect":true}' https://www.example.com/api/content/v1/urlaliases/wildcards
```

```graphql
{ urlaliasesNode(nodeId: 60) { names { path language } total aliases { key path language redirects } } }
```

```ts
import { urlaliasesNode, urlaliasesNodeRemove } from '@exponentialcms/api/urlaliases';
const { aliases } = await urlaliasesNode(client, { nodeId: 60 });
await urlaliasesNodeRemove(client, { nodeId: 60, key: aliases[0].key });
```

Der Text eines neuen Alias wird wie auf der Seite bereinigt (`Summer Sale Ünïcode` wird mit der Standard-Umwandlung zu
`summer-sale-uenicode`); `path` nennt den gespeicherten Text und `cleanedFrom` den angefragten, wenn sie sich
unterscheiden. Ohne `atRoot` steht der Alias unter dem Elternknoten des Knotens, wie auf der Seite. `redirects: true`
lässt den Alias auf die Adresse des Knotens weiterleiten, statt ihn dort zu zeigen. Ein eigener Alias wird über seinen
`key` benannt (`<parent>.<text md5>.<locale>`, der Wert der Kontrollkästchen der Seite); entfernt wird nur ein Schlüssel
der eigenen Aliase dieses Knotens. „Alle entfernen“ (Aliase oder Platzhalter) gibt es nicht: das bleibt eine
Schaltfläche der Administration. Ein Platzhalter mit einem `{n}` ohne n-ten `*` im Muster wird abgelehnt, bevor etwas
gespeichert wird, wie auf der Seite.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle sechs | `content/urltranslator`; Änderungen brauchen einen API-Schlüssel mit dem Scope `edit`; ein Knoten muss für den Anfragenden lesbar sein | nie (intern) |

## Ereignisse

Keine im Ereignis-Feed; jede Änderung schreibt das Audit-Ereignis `content.urlalias.change` (siehe [Analyse und Audit](analyse-und-audit.md)).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter außerhalb seines Schemas; ein Alias, Muster oder Ziel, das nach dem Trimmen leer ist |
| 400 | `invalid_language` | das Locale ist keine Sprache der Installation |
| 400 | `invalid_placeholder` | das Ziel nutzt `{n}`, aber das Muster hat weniger `*` |
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | nicht angemeldet; kein `content/urltranslator`; ein Schlüssel ohne `edit` ändert |
| 404 | `not_found` | ein Knoten, den es nicht gibt oder der nicht gelesen werden darf; ein Schlüssel, der kein eigener Alias des Knotens ist; eine unbekannte Platzhalter-Kennung; der Bereich ist aus |
| 409 | `alias_taken` / `wildcard_exists` | die Adresse gehört einem anderen Knoten oder Modul; für das Muster gibt es schon einen Platzhalter |

## Tests

`tests/tests/kernel/classes/api/expApiUrlAliasOperationsTest.php`: gültige Deskriptoren, die ihre Probleme nennen, der
Bereich registriert und aus, nur `content/urltranslator` und nie öffentlich, die Form eines Platzhalters, jede Antwort
der Seiten als Problem oder Erfolg, die Platzhalter-Prüfung der Seite selbst. `expUrlAdminPagesTest` deckt die Seiten ab,
deren Aktionen nun die gemeinsamen Funktionen `Urlalias::addAlias()`, `removeAliases()`, `audit()` und
`UrlaliasWildcard::createWildcard()`, `removeWildcards()`, `audit()` sind.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [SEO und Routing](seo-und-routing.md)
