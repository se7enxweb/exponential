# Links

**Was das ist.** Der Funktionsbereich `links` ([Funktionsbereiche](funktionsbereiche.md)) gibt einem Redaktionswerkzeug,
was die URL-Verwaltung (Setup > URL-Verwaltung) zeigt: die externen Links veröffentlichter Inhalte, ob die Link-Prüfung
sie als defekt gefunden hat, wann sie zuletzt geprüft hat und welche Inhalte jeden verwenden. Ein Frontend baut daraus
einen Link-Bericht, ein Dashboard-Element „12 defekte Links“ oder eine Liste zum Beheben.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `links.list` | `GET /api/content/v1/links` | `linksList` | Links veröffentlichter Inhalte: `total`, `items` (`id`, `url`, `valid`, `lastChecked`, `modified`) |
| `links.get` | `GET /api/content/v1/links/{id}` | `linksGet` | ein Link mit `usages` (veröffentlichte Inhalte, die darauf verweisen) und `hiddenUsages` |
| `links.setValid` | `PATCH /api/content/v1/links/{id}` | `linksSetValid` | markiert ihn gültig oder ungültig, wie „Gültig setzen“ und „Ungültig setzen“ der URL-Verwaltung |

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=links
```

## links.list

| Parameter | Was |
|---|---|
| `valid` | `true`: nur gültige Links; `false`: nur defekte |
| `checked` | `never`: Links, die die Link-Prüfung noch nicht gesehen hat; `checked`: die anderen |
| `q` | Text, den die Adresse enthält, ohne Rücksicht auf Groß- und Kleinschreibung |
| `sort` | `address` (Standard), `checked` (zuletzt geprüfte zuerst), `modified`, `id` |
| `limit`, `offset` | 1 bis 200 (Standard 50); ab 0 |

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/links?valid=false&limit=20'
```

```graphql
{ linksList(valid: false, limit: 20) { total items { id url lastChecked } } }
```

```ts
import { linksList, linksGet } from '@exponentialcms/api/links';
const broken = await linksList(client, { valid: false, limit: 20 });
const where = await linksGet(client, { id: broken.items[0].id });
```

## links.get und links.setValid

`usages` nennt bis zu 100 veröffentlichte Versionen, die auf die Adresse verweisen, jede mit `contentId`, `version`,
`name`, `nodeId` und `urlAlias` (der Hauptknoten), aber nur Inhalte, die der Anfragende lesen darf; die übrigen werden
in `hiddenUsages` gezählt, nie genannt. `links.setValid` mit `{"valid": false}` oder `true` setzt den Zustand und die
Zeit der Änderung; der nächste Lauf der Link-Prüfung (`linkcheck.php`, `[LinkCheckSettings]`) kann ihn nach ihrem
Befund wieder setzen.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle drei | `url/*` (das Modul der URL-Verwaltung); `links.setValid` braucht bei einem API-Schlüssel zusätzlich den Scope `edit` | nie (intern) |

Die Adressen sind die der URL-Verwaltung, die jedem, der sie benutzen darf, alle Links der Site zeigt; ein Link in einem
vor der API verborgenen Feld (`graphql.ini HiddenFieldList[]`) steht hier trotzdem, weil die Richtlinie dieselbe wie für
die Liste der Administration ist. Namen von Inhalten nur mit `content/read`.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter außerhalb seines Schemas (mit `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | nicht angemeldet; kein `url/*`; ein Schlüssel ohne Scope `edit` bei `links.setValid` |
| 404 | `not_found` | eine Link-Kennung, die es nicht gibt; der Bereich ist aus |

## Einstellungen

Keine eigenen; die Link-Prüfung wird wie bisher in `site.ini [LinkCheckSettings]` eingestellt.

## Tests

`tests/tests/kernel/classes/api/expApiLinkOperationsTest.php`: gültige Deskriptoren, die ihre Probleme nennen, der
Bereich registriert und aus, nur `url/*` und nie öffentlich, die Form eines Links, die Parameter der Liste.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
