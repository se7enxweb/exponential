# Der Werkzeugkatalog von tron

**Worum es geht.** tron, der MCP-Server einer Installation, bietet Agenten Werkzeuge an: jedes mit einem Namen, einem
JSON Schema seiner Argumente, oft einem JSON Schema seiner Antwort, Merkmalen (schreibt, zerstörend, idempotent,
Probelauf) und der Exponential-Richtlinie, die ein Aufrufer braucht. Der Bereich `tron`
([Funktionsbereiche](funktionsbereiche.md)) stellt diesen Katalog auf den API-Vertrag, so dass Agenten-Frameworks und
generierte Clients ihn über einfaches HTTP oder GraphQL lesen und genau erkennen, wann sich ein Werkzeug geändert hat:
jedes Werkzeug hat einen Hash, und der Katalog auch.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `tron.tools` | `GET /api/content/v1/tron/tools[?program=&write=]` | `tronTools(program, write)` | die Werkzeuge, die der Anfragende ausführen darf, der Katalog-Hash, die Programme |
| `tron.tool` | `GET /api/content/v1/tron/tools/{name}` | `tronTool(name)` | eines davon (404, wenn es keines gibt, das der Anfragende ausführen darf) |
| `tron.catalogueHash` | `GET /api/content/v1/tron/hash` | `tronCatalogueHash` | nur Hash und Anzahl, um auf Änderungen zu prüfen |

Den Bereich gibt es nur, wo die Erweiterung tron installiert ist (ihre Klassen `tronRegistry`, `tronTool`,
`tronFactory` und `tronKernel`). Er liest trons eigene Registry: die Programme, die tron lädt, ohne die in
Setup > tron abgeschalteten. Nichts an einem Werkzeug wird doppelt beschrieben.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=tron
```

Die Content-API muss ebenfalls an sein (`rest.ini [ContentApiSettings] Enabled`).

## Den Katalog lesen

```bash
curl -s -H 'Authorization: Bearer expk_...' 'https://www.example.com/api/content/v1/tron/tools?program=content'
```

```json
{"hash":"ded0be33c176df0c","count":2,"programs":["content"],
 "tools":[{"name":"content_node_read","title":"Read a node","description":"One node with its fields.",
           "program":"content",
           "inputSchema":{"type":"object","required":["nodeId"],"properties":{"nodeId":{"type":"integer","minimum":1}}},
           "outputSchema":null,"write":false,"destructive":false,"idempotent":true,"limitedOk":true,"dryRun":false,
           "policy":{"module":"content","function":"read"},"hash":"e0197be71ef1b617"}]}
```

```graphql
{ tronTools(write: true) { hash count tools { name program destructive dryRun hash inputSchema } } }
```

`inputSchema` und `outputSchema` sind JSON Schemas; in GraphQL haben sie den Skalar `JSONValue`.

## Die Hashes

- Ein **Werkzeug-Hash** sind die ersten 16 Hexadezimalziffern des SHA-256 des Eintrags ohne `hash`, als kanonisches
  JSON: Objektschlüssel nach Bytes sortiert, ohne Leerraum, Schrägstriche und Unicode nicht maskiert.
- Der **Katalog-Hash** ist der SHA-256 (16 Ziffern) der Zeilen `<name> <hash>` der gelisteten Werkzeuge, nach Namen
  sortiert und mit Zeilenvorschub verbunden.

Ein Client kann beide allein aus dem JSON nachrechnen; `@exponentialcms/ai-tools` tut das in seinen Tests. Der
Katalog-Hash gilt für die *gelisteten* Werkzeuge: zwei Benutzer mit verschiedenen Richtlinien sehen verschiedene
Hashes, und ein Filter (`program`, `write`) ändert ihn ebenfalls.

## Der exportierte Katalog und das SDK

```bash
./console exp:tron:catalogue:export --output=tron-catalogue.json   # schreibt tron-catalogue.json und tron-catalogue.json.sha
./console exp:tron:catalogue:export --check=<hash>                 # Exit 1, wenn sich der Katalog geändert hat
```

Der Export enthält jedes Werkzeug der Installation (unabhängig davon, was ein Benutzer ausführen darf), mit `format`
(`exponential-tron-catalogue`) und `version` (1) vorne. `@exponentialcms/ai-tools` legt eine solche Datei im Repository
ab und generiert daraus seine Werkzeugtypen (`exponential-tron-types --catalogue tron-catalogue.json`); seine CI schlägt
fehl, wenn Typen und Katalog auseinanderlaufen. Eine Site generiert ihre eigenen aus ihrem eigenen Export oder aus
`/api/content/v1/tron/tools`.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage (anonym, öffentlicher Leseschlüssel) |
|---|---|---|
| alle drei | `tron/use` | nie (intern) |

Ein Werkzeug wird nur gelistet, wenn der Anfragende auch dessen eigene Richtlinie hat, dieselbe Entscheidung, die tron
für `tools/list` trifft: `yes`, oder `limited`, wo das Werkzeug `limitedOk` angibt. Ein Werkzeug ohne Richtlinie wird
jedem mit `tron/use` gelistet. Ein API-Schlüssel braucht den Scope `read` (oder `graphql:read`).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 404 | `not_found` | `tron.tool`: kein Werkzeug dieses Namens, das der Anfragende ausführen darf; oder der Bereich ist aus oder tron nicht installiert |
| 401 / 403 | `unauthorized` / `forbidden` | ohne `tron/use` |
| 503 | `unavailable` | tron ist installiert, startet aber nicht (Einstellungen oder Audit-Log); das Fehlerprotokoll sagt warum |

## Cache

Antworten tragen den Cache-Tag `exp-tron-catalogue`. Angemeldete Antworten sind privat, ein geteilter Cache behält sie
nicht.

## Tests

`tests/tests/kernel/classes/api/expApiTronOperationsTest.php`: gültige Deskriptoren, interne Operationen, Werkzeuge
gefiltert wie trons `tools/list` (limited nur mit `limitedOk`), Antworten passend zu ihren Schemas, festgeschriebene
Hashes (auch in `@exponentialcms/ai-tools` festgeschrieben), ein Eintrag aus einem echten `tronTool`, wenn tron
installiert ist.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- Die Dokumentation der Erweiterung tron (`extension/tron/doc/`): Programme, Werkzeuge, Tokens und das Audit-Log
