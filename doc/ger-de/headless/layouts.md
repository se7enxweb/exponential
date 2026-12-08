# Layouts: Seiten von Exponential Layouts über die API

**Was das ist.** Wie ein Headless-Frontend die mit Exponential Layouts (dem Page Builder: explayouts) gebauten Seiten
liest und sie auf Wunsch an Ort und Stelle bearbeitet: das veröffentlichte Layout einer Seite mit seinen Zonen und
Blöcken, geteilte Layouts und verknüpfte Zonen, Cache-Tags und den optionalen Layout-Editor (Entwürfe, Blockänderungen,
Veröffentlichen, Vorschauen). Jedes hier genannte Feld gehört zur GraphQL-API unter `/api/graphql`; die
[GraphQL-API-Referenz](graphql-referenz.md#tags-layouts-migrationen-und-die-website-seitenleiste) führt sie mit dem
übrigen Schema auf, und [die Funktionsseite zu GraphQL](../funktionen/6.0/graphql.md#layouts-ändern-entwürfe-blöcke-veröffentlichen)
enthält jede Regel des Editors.

**Wann Sie es brauchen.** Die Seiten Ihrer Website sind mit Exponential Layouts gebaut und Sie rendern sie in Ihrem
eigenen Frontend, oder Sie bauen einen Live-Editor, der eine Seite dort ändert, wo sie angezeigt wird.

**Eine erste Anfrage** (anonym; das Layout der Startseite):

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' \
  -d '{"query":"{ layout(urlAlias: \"\") { id name zones { identifier blocks { definition viewType items { name url } } } } }"}'
```

`layout` ist `null`, wenn keine Regel von Exponential Layouts der Seite ein Layout gibt. Die Felder gibt es nur,
solange explayouts im Siteaccess aktiv ist.

## Ein Layout lesen

| Feld | Argumente | Was |
|---|---|---|
| `layout` | genau eines von `id`, `identifier`, `urlAlias` | das veröffentlichte Layout: `id`, `identifier`, `name`, `zones`, `zone(identifier:)` |
| `Location.layout` | | das Layout, das die Regeln der Seite dieses Knotens geben |
| `LayoutZone` | | `identifier`, `linkedLayoutId`, `linkedZone`, `sourceLayoutId`, `sourceZone`, `blocks` |
| `LayoutBlock` | | `id`, `uuid`, `definition`, `viewType`, `itemViewType`, `name`, `position`, `placeholder`, `parameters { name value }`, `parameter(name:)`, `collectionType` (`manual`, `dynamic` oder `null`), `totalCount`, `items`, `children` |

- **Geteilte Layouts und verknüpfte Zonen.** Eine Zone, die mit einer Zone eines geteilten Layouts verknüpft ist (eine
  Kopfzeile, eine Fußzeile), zeigt die Blöcke dieser Zone. `sourceLayoutId` und `sourceZone` nennen das Ende der
  Verknüpfungskette; eine Zone mit eigenen Blöcken nennt ihr eigenes Layout und sich selbst.
- **Identität eines Blocks.** Die `uuid` eines Blocks bleibt im Entwurf und nach dem Veröffentlichen dieselbe; seine
  `id` ändert sich mit jeder Kopie. Schlüsseln Sie Ihre Komponenten nach `uuid`.
- **Elemente.** `items` listet die Inhalte der Sammlung eines Blocks als `Content` (fragen Sie die Felder ab, die Ihre
  Komponente braucht): die von Hand gesetzten Inhalte (innerhalb von Offset und Limit der Sammlung, wie die Seite sie zeigt) oder das Ergebnis der Abfrage einer dynamischen Sammlung, wie die
  klassische Seite sie rendert; `collectionType` sagt, welche Art ein Block hat. Bei `layout(urlAlias:)` und `Location.layout` läuft eine dynamische Sammlung für diese Seite, also antworten eine Liste der eigenen Kinder der Seite, eine Liste ohne die Seite selbst und die Inhalte zum Thema der Seite wie auf der Seite; `layout(id:)` und `layout(identifier:)` nennen keine Seite. `totalCount` ist die Zahl der Einträge der ganzen Sammlung (alle Ergebnisse der Abfrage einer dynamischen Sammlung, von denen `items` eine Seite ist), zum Blättern; null bei einem Block ohne Sammlung.
- **Rendern.** Die API liefert Daten: Ordnen Sie `definition` (und `viewType`) Ihren eigenen Komponenten zu und
  halten Sie einen Ersatz für Definitionen bereit, die Sie nicht kennen.

```graphql
query LayoutPage($alias: String!) {
  layout(urlAlias: $alias) {
    id name
    zones {
      identifier sourceLayoutId
      blocks {
        uuid definition viewType name
        parameters { name value }
        items { name url ... on ng_article { title } }
        children { uuid definition }
      }
    }
  }
}
```

## Cache-Tags

Eine Antwort mit einem veröffentlichten Layout nennt das Purge-Tag `lay<id>` dieses Layouts und jedes geteilten
Layouts, das es zeigt, neben den Inhalts-Tags der Elemente (`c<object>`, `l<node>` ...). Ist der Layout-Editor
eingeschaltet, schreibt ein Veröffentlichen das Ereignis `layout.publish` in das Ereignisjournal, sodass ein Webhook
oder eine Subscription, die danach fragt, `lay<id>` leeren kann ([Cache-Tags und Invalidierung](caching-und-invalidierung.md),
[Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md)). Ohne eingeschalteten Layout-Editor wird kein
Ereignis `layout.publish` geschrieben: Halten Sie Layout-Antworten nur kurz vor, oder leeren Sie nach einer
Layoutänderung `ez-all`.

## Der Layout-Editor über die API (optional)

Standardmäßig aus. Schalten Sie ihn je Siteaccess ein, und zwar auch in dem Siteaccess, in dem Layouts veröffentlicht
werden (dem der Administration), damit das Veröffentlichen dort `layout.publish` vermerkt:

```bash
./console exp:graphql:enable --layout-editor --apply                      # jeder Siteaccess
./console exp:graphql:enable --layout-editor --siteaccess=site --apply    # einer
```

Das setzt `graphql.ini [GraphQLSettings] LayoutEditor=enabled` und braucht explayouts_core. Ausgeschaltet sind die
Felder unten und die Ereignisart `layout.publish` nicht im Schema (eine Abfrage danach ergibt `VALIDATION`). Jedes
braucht die Richtlinie `explayouts_ui_api/edit` (ohne sie `FORBIDDEN`); die Mutationen folgen den Regeln jeder
Mutation (`POST`, angemeldet, der Scope `graphql:write` für einen API-Schlüssel, das Formular-Token für eine Session,
das Audit).

| Feld | Bewirkt |
|---|---|
| `layoutDraft(id \| identifier)` | den Entwurf eines Layouts (`LayoutDraft`: die Felder von `Layout` und `publishedId`) oder null |
| `createLayoutDraft(id \| identifier)` | legt den Entwurf aus dem veröffentlichten Layout an oder gibt den vorhandenen zurück (`LayoutDraftPayload`) |
| `updateLayoutBlock(layoutId, blockId \| uuid, parameters, viewType, itemViewType, name)` | ändert einen Block des Entwurfs; ein Parameterwert null entfernt ihn |
| `publishLayout(id)` | veröffentlicht den Entwurf; vermerkt `layout.publish` |
| `discardLayoutDraft(id)` | entfernt den Entwurf |
| `createLayoutPreviewToken(layoutId, contents, ttl)` | ein Token (Präfix `expl1`) für `layoutPreview`, das bis zu 50 Inhaltsversionen nennt, die der Benutzer lesen darf |
| `layoutPreview(token, language)` | den Entwurf (sonst das veröffentlichte Layout) mit diesen Inhaltsversionen; keine Anmeldung nötig, nie für einen geteilten Cache |

Ein Block einer verknüpften Zone gehört dem geteilten Layout und wird hier abgelehnt (`FORBIDDEN`): Ändern Sie ihn im
Entwurf des geteilten Layouts. Ein View-Typ, den die Blockdefinition nicht aufführt, ein ungültiger Parametername, mehr
als 100 Parameter oder ein Wert über 64 KiB ergeben `BAD_USER_INPUT`.

```graphql
mutation { createLayoutDraft(identifier: "home") { status layout { id publishedId } } }
mutation {
  updateLayoutBlock(layoutId: 29, uuid: "9f0c2f4e-5b1a-4d43-8a43-1f0b8f1c1e2a",
                    parameters: [{ name: "title", value: "Spring" }]) { status block { uuid parameters { name value } } }
}
mutation { publishLayout(id: 29) { status published { id } } }
```

Eine Installation, die explayouts auf 1.4.58 aktualisiert, führt die Datenbankaktualisierung dieses Release und
einmal `php bin/php/ezexec.php extension/explayouts/bin/php/backfill_block_uuids.php` aus, damit die Blöcke bestehender
Entwürfe die uuids der Blöcke bekommen, von denen sie kopiert wurden.

## Mit dem TypeScript SDK

`@exponentialcms/layouts` (auf npm als `@exponentialcms/layouts` verfügbar) liest ein Layout, ordnet Blöcke Ihren
Komponenten in React, Vue, Svelte oder Astro zu (mit Ersatz), folgt Zonenverknüpfungen, liefert die Cache-Tags und
steuert mit `@exponentialcms/layouts/edit` den Live-Editor über die Mutationen oben:

```sh
npm install @exponentialcms/layouts @exponentialcms/client @exponentialcms/query
```

```ts
import { createClient } from '@exponentialcms/client';
import { createBlockRegistry, fetchLayout } from '@exponentialcms/layouts';

const client = createClient({ url: 'https://www.example.com', siteaccess: 'site' });
const { layout, cacheTags } = await fetchLayout(client, { urlAlias: '' }, { items: 'name url' });
```

Siehe [Das TypeScript SDK](typescript-sdk.md) und die README des Pakets.

## Andere Wege

- Die Dienste-Brücke stellt die Serverfunktionen `explayout` von expservices als typisierte Operationen bereit, wenn
  eine Website sie erlaubt ([Die Dienste-Brücke](dienste-bruecke.md)).
- Die klassische Seite eines Knotens rendert das Layout mit den Templates der Website; nichts hier ändert daran etwas.

## Verwandte Seiten

- [GraphQL-API-Referenz](graphql-referenz.md) · [Rezepte, „Seiten des Page Builders“](rezepte.md#12-seiten-des-page-builders-layouts)
- [Authentifizierung](authentifizierung.md#benötigte-rollen-und-richtlinien) · [Betrieb, „Die API einschalten“](betrieb.md#die-api-einschalten)
