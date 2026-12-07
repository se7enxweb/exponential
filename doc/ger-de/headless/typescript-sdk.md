# Das TypeScript SDK: erste Schritte

**Was das ist.** Ein Leitfaden zum TypeScript SDK `@exponentialcms`: eine Reihe von npm-Paketen, die eine
Exponential-Website über ihre GraphQL-API (`/api/graphql`), ihre Content-REST-API (`/api/content/v1`) und die
Funktionsbereiche ihres API-Vertrags lesen und schreiben. Er zeigt eine erste App in fünf
Minuten, die Wahl der Pakete für Ihr Framework, typisierte Abfragen aus dem Schema Ihrer Website, Tests ohne Website
und welche Pakete noch auf eine Kernel-Funktion warten. Der [Headless-Überblick](ueberblick.md#das-typescript-sdk)
listet jedes Paket auf; diese Seite bringt sie in eine Reihenfolge.

**Wann Sie es lesen.** Sie schreiben ein Frontend, eine App oder eine Integration in JavaScript oder TypeScript und
möchten typisierte Antworten, die stabilen Fehlercodes, Cache-Tags und Webhooks, ohne das HTTP selbst zu schreiben.
Alles, was das SDK tut, geht auch mit einfachem `fetch`: Die [GraphQL-API-Referenz](graphql-referenz.md) ist der
Vertrag dahinter.

> **Pakete.** Jedes Paket ist auf npm als `@exponentialcms/<name>` verfügbar (Version 1.0.0, in der CI auf Node 20,
> 22 und 24 getestet) und hat ein eigenes Repository. Seine Dokumentation beginnt unter
> `https://github.com/se7enxweb/exponentialcms-<name>#readme`; wo das Paket eine hat, steht die vollständige
> API-Referenz unter `https://github.com/se7enxweb/exponentialcms-<name>/blob/main/docs/api-reference.md` (auf
> Englisch). Eine eigene Dokumentationsseite gibt es nicht. Der Projektgenerator heißt `create-exponentialcms`. Die
> Pakete brauchen eine Website mit Exponential 6.0.15 und eingeschalteter API; nichts auf dem Server braucht Node.js.

## Inhalt

1. [Hello World in fünf Minuten](#hello-world-in-fünf-minuten)
2. [Die Pakete und ihre Installation](#die-pakete-und-ihre-installation)
3. [Eine Abfrage von Hand](#eine-abfrage-von-hand)
4. [Full-Stack-Starter](#full-stack-starter)
5. [Pakete wählen](#pakete-wählen)
6. [Typisierte Inhalte: Codegen](#typisierte-inhalte-codegen)
7. [Schlüssel: was wohin gehört](#schlüssel-was-wohin-gehört)
8. [Caching und Webhooks](#caching-und-webhooks)
9. [Rich Text, Bilder und Links](#rich-text-bilder-und-links)
10. [Die Funktionsbereiche: @exponentialcms/api](#die-funktionsbereiche-exponentialcmsapi)
11. [Formulare, Handel und Layouts](#formulare-handel-und-layouts)
12. [Tests ohne Website: der Mock](#tests-ohne-website-der-mock)
13. [Welche Kernel-Funktionen jedes Paket nutzt](#welche-kernel-funktionen-jedes-paket-nutzt)
14. [Fehlersuche](#fehlersuche)

## Hello World in fünf Minuten

Sie brauchen Node 20.19 oder neuer und Docker (oder Podman).

```sh
# 1. Exponential 6 mit Velocity auf http://localhost:8080, die GraphQL-API eingeschaltet
npx create-exponentialcms@latest server

# 2. Eine React-App, die sie liest (oder --framework vue)
npm create exponentialcms@latest my-site -- --framework react --url http://localhost:8080 --siteaccess site --yes

# 3. Starten, dann http://localhost:5173 öffnen
cd my-site && npm install && npm run dev
```

Die Seite zeigt den Namen der Startseite als Überschrift und die Inhalte darunter als Liste. Der erste Start des
Containers installiert die Website und dauert ein bis zwei Minuten; der Befehl wartet und gibt die Zeilen für
`.env.local` aus. Die Administration liegt unter http://localhost:8080/admin (Benutzer `admin`); das erzeugte
Passwort bleibt im Container: `docker exec exponential-dev cat var/log/initial-admin-password`.

Die ganze App ist eine Komponente, `src/App.tsx`:

```tsx
import { gql } from '@exponentialcms/client';
import { useQuery } from '@exponentialcms/react';

type Item = { id: number; name: string };
const Home = gql<{ node: (Item & { children: { nodes: Item[] } }) | null }, { alias: string }>`
  query Home($alias: String) { node(urlAlias: $alias) { id name children { nodes { id name } } } }`;

export default function App() {
  const { data, loading, error } = useQuery(Home, { alias: '' });
  if (loading && !data) return <p>Loading</p>;
  if (error || !data?.node) return <p>Could not load the page: {error?.message ?? 'not found'}</p>;
  return (
    <main>
      <h1>{data.node.name}</h1>
      <ul>{data.node.children.nodes.map((child) => <li key={child.id}>{child.name}</li>)}</ul>
    </main>
  );
}
```

Sie haben schon eine Website? Lassen Sie Schritt 1 aus und geben Sie ihre Adresse bei `--url` an. Die API muss im
Siteaccess eingeschaltet sein ([Betrieb, „Die API einschalten“](betrieb.md#die-api-einschalten)), und eine
Browser-App braucht ihren Origin in der CORS-Liste ([CORS, Ratenlimits und der Request
Shield](cors-ratenlimits-und-request-shield.md)).

## Die Pakete und ihre Installation

Jedes Paket wird von npm installiert; Peers (React, Vue, das Framework) sind die, die Ihr Projekt schon hat.

| Paket | Installation | Wofür |
|---|---|---|
| [`@exponentialcms/client`](https://github.com/se7enxweb/exponentialcms-client#readme) | `npm install @exponentialcms/client` | der GraphQL-Client ohne Abhängigkeiten: Abfragen, Mutationen, gespeicherte Abfragen, Uploads, Subscriptions, Schlüssel und Token, Wiederholungen, Fehler, Cache-Tags, Prüfung von Webhooks |
| [`@exponentialcms/query`](https://github.com/se7enxweb/exponentialcms-query#readme) | `npm install @exponentialcms/query @exponentialcms/client` | ein typisierter Query Builder |
| [`@exponentialcms/write`](https://github.com/se7enxweb/exponentialcms-write#readme) | `npm install @exponentialcms/write @exponentialcms/client` | typisierte Mutationen, Entwürfe, Veröffentlichen |
| [`@exponentialcms/codegen`](https://github.com/se7enxweb/exponentialcms-codegen#readme) | `npm install -D @exponentialcms/codegen` | Typen je Inhaltsklasse aus dem GraphQL-Schema, der SDL oder dem OpenAPI-Dokument |
| [`@exponentialcms/datatypes`](https://github.com/se7enxweb/exponentialcms-datatypes#readme) | `npm install @exponentialcms/datatypes` | die Werttypen und Schreibformate jedes Datentyps |
| [`@exponentialcms/richtext`](https://github.com/se7enxweb/exponentialcms-richtext#readme) | `npm install @exponentialcms/richtext` | Rich Text als Baum; HTML, Text, Markdown |
| [`@exponentialcms/api`](https://github.com/se7enxweb/exponentialcms-api#readme) | `npm install @exponentialcms/api` | ein typisierter Client jedes Funktionsbereichs, generiert aus dem OpenAPI-Dokument der Operationen des Kernels |
| [`@exponentialcms/layouts`](https://github.com/se7enxweb/exponentialcms-layouts#readme) | `npm install @exponentialcms/layouts @exponentialcms/client @exponentialcms/query` | Seiten von Exponential Layouts in React, Vue, Svelte und Astro; Live-Bearbeitung |
| [`@exponentialcms/forms`](https://github.com/se7enxweb/exponentialcms-forms#readme) | `npm install @exponentialcms/forms @exponentialcms/client` | Formulare der Informationssammlung: Definitionen, Prüfung, Absenden |
| [`@exponentialcms/commerce`](https://github.com/se7enxweb/exponentialcms-commerce#readme) | `npm install @exponentialcms/commerce @exponentialcms/api @exponentialcms/client` | Geldbeträge, Preise, Warenkorb, Kasse, Bestellungen |
| [`@exponentialcms/auth`](https://github.com/se7enxweb/exponentialcms-auth#readme) | `npm install @exponentialcms/auth` | Anmeldung über das Webformular der Website (Authorization Code mit PKCE), Token |
| [`@exponentialcms/realtime`](https://github.com/se7enxweb/exponentialcms-realtime#readme) | `npm install @exponentialcms/realtime @exponentialcms/client` | Live-Aktualisierungen über Subscriptions, fortgesetzt mit `Last-Event-ID` |
| [`@exponentialcms/react`](https://github.com/se7enxweb/exponentialcms-react#readme), [`vue`](https://github.com/se7enxweb/exponentialcms-vue#readme), [`angular`](https://github.com/se7enxweb/exponentialcms-angular#readme), [`solid`](https://github.com/se7enxweb/exponentialcms-solid#readme), [`qwik`](https://github.com/se7enxweb/exponentialcms-qwik#readme), [`lit`](https://github.com/se7enxweb/exponentialcms-lit#readme), [`ember`](https://github.com/se7enxweb/exponentialcms-ember#readme), [`web-components`](https://github.com/se7enxweb/exponentialcms-web-components#readme) | `npm install @exponentialcms/react @exponentialcms/client` (entsprechend für die anderen) | UI-Anbindungen |
| [`@exponentialcms/next`](https://github.com/se7enxweb/exponentialcms-next#readme), [`nuxt`](https://github.com/se7enxweb/exponentialcms-nuxt#readme), [`sveltekit`](https://github.com/se7enxweb/exponentialcms-sveltekit#readme), [`astro`](https://github.com/se7enxweb/exponentialcms-astro#readme), [`react-router`](https://github.com/se7enxweb/exponentialcms-react-router#readme), [`deno-fresh`](https://github.com/se7enxweb/exponentialcms-deno-fresh#readme) | `npm install @exponentialcms/next @exponentialcms/client` (entsprechend) | Full-Stack-Adapter: Revalidierung nach Cache-Tag, Vorschauen, Webhook-Routen |
| [`@exponentialcms/node`](https://github.com/se7enxweb/exponentialcms-node#readme), [`edge`](https://github.com/se7enxweb/exponentialcms-edge#readme) | `npm install @exponentialcms/node @exponentialcms/client` | Server (Express, Fastify, Hono) und Edge-Laufzeiten |
| [`@exponentialcms/gatsby`](https://github.com/se7enxweb/exponentialcms-gatsby#readme), [`eleventy`](https://github.com/se7enxweb/exponentialcms-eleventy#readme), [`docusaurus`](https://github.com/se7enxweb/exponentialcms-docusaurus#readme), [`vitepress`](https://github.com/se7enxweb/exponentialcms-vitepress#readme) | `npm install @exponentialcms/gatsby @exponentialcms/client` (entsprechend) | Generatoren statischer Websites |
| [`@exponentialcms/expo`](https://github.com/se7enxweb/exponentialcms-expo#readme), [`electron`](https://github.com/se7enxweb/exponentialcms-electron#readme), [`tauri`](https://github.com/se7enxweb/exponentialcms-tauri#readme) | `npm install @exponentialcms/expo @exponentialcms/client` (entsprechend) | Mobil- und Desktop-Apps |
| [`@exponentialcms/ai-tools`](https://github.com/se7enxweb/exponentialcms-ai-tools#readme) | `npm install @exponentialcms/ai-tools @exponentialcms/client` | typisierte Werkzeuge für KI-Agenten, einschließlich des tron-Katalogs |
| [`@exponentialcms/mock`](https://github.com/se7enxweb/exponentialcms-mock#readme), [`devtools`](https://github.com/se7enxweb/exponentialcms-devtools#readme) | `npm install -D @exponentialcms/mock @exponentialcms/devtools` | Tests und Fehlersuche |
| [`create-exponentialcms`](https://github.com/se7enxweb/create-exponentialcms) | `npm create exponentialcms@latest <dir>` | der Projektgenerator und der lokale Server |

Das README jedes Pakets nennt seine Peers und die Kernel-Funktionen, die es nutzt.

## Eine Abfrage von Hand

Ohne Framework genügt der Client (`npm install @exponentialcms/client`). Er hat keine Laufzeitabhängigkeiten und läuft überall, wo es `fetch` gibt:
Node.js, Bun, Deno, Edge-Laufzeiten und Browser.

```ts
import { createClient, gql } from '@exponentialcms/client';

const client = createClient({ url: 'https://www.example.com', siteaccess: 'site' });

const About = gql<{ node: { name: string; url: string | null } | null }>`
  { node(urlAlias: "about") { name url } }
`;

const result = await client.execute(About);
result.data.node?.name;  // 'About'
result.cacheTags;        // ['ez-all', 'c58', 'l60', ...]: versehen Sie Ihren Cache damit
result.schemaHash;       // '19deb36636de': erzeugen Sie Ihre Typen neu, wenn er sich ändert
result.requestId;        // nennen Sie ihn, wenn Sie die Administratoren der Website fragen
```

`client.request(About)` gibt nur die Daten zurück. Jeder Fehler ist ein typisierter Fehler mit dem stabilen Code des
Servers (`FORBIDDEN`, `NOT_FOUND`, `BAD_USER_INPUT`, `RATE_LIMITED` ...); Abfragen werden bei Netzwerkfehlern und bei
502, 503 und 504 sicher wiederholt, Mutationen nie, außer Sie verlangen es.

## Full-Stack-Starter

`create-exponentialcms` schreibt auch vollständige, serverseitig gerenderte Projekte:

```sh
npm create exponentialcms@latest my-site -- --framework next --url https://www.example.com --siteaccess site
```

| `--framework` | Was Sie bekommen |
|---|---|
| `react`, `vue` | eine Single-Page-App auf Vite: das Hello World oben |
| `next` | Next.js App Router; die Seiten rendern mit `@exponentialcms/react/server` in Server Components |
| `nuxt` | Nuxt 4 mit Server-Routen und dem Nitro-Cache |
| `sveltekit` | SvelteKit mit Load-Funktionen auf dem Server |
| `astro` | Astro mit Server-Rendering und dem Content Loader |

Jeder Full-Stack-Starter hat eine Catch-all-Route für Inhalte nach URL-Alias, die erzeugten Typen Ihrer Website
(`npm run codegen`), Cache-Tags an jeder Antwort, eine Webhook-Route, die die Signatur prüft und genau diese Tags
leert, Entwurfsvorschauen mit Vorschau-Token und eine 404-Seite. Das README des Projekts nennt die Schritte und die
Sicherheitshinweise. `--ai-tools` fügt typisierte Werkzeuge für KI-Agenten hinzu.

## Pakete wählen

Beginnen Sie mit dem Client und ergänzen Sie, was Ihr Projekt braucht:

| Sie bauen | Pakete |
|---|---|
| ein Programm, ein Skript, einen Worker | `@exponentialcms/client`, wahlweise `@exponentialcms/query` (ein typisierter Query Builder) |
| Inhaltsänderungen aus einem Programm (Importe, Abgleich) | `@exponentialcms/write` (typisierte Mutationen, Entwürfe, Veröffentlichen) |
| ein React- oder Vue-Frontend | `@exponentialcms/react` oder `@exponentialcms/vue` (Provider, Query-Hooks, Komponenten für Rich Text und Bilder) |
| Next.js, Nuxt, SvelteKit, Astro, React Router | den Adapter gleichen Namens: Revalidierung, Cache-Tags, Vorschauen, Webhooks |
| Angular, Solid, Qwik, Lit, Ember, Web Components | den Adapter gleichen Namens |
| einen Server mit Express, Fastify oder Hono; eine Edge-Funktion | `@exponentialcms/node`, `@exponentialcms/edge` |
| eine statische Website (Gatsby, Eleventy, Docusaurus, VitePress) | den Adapter gleichen Namens |
| eine Mobil- oder Desktop-App | `@exponentialcms/expo`, `@exponentialcms/electron`, `@exponentialcms/tauri` |
| Seiten aus Exponential Layouts, Live-Bearbeitung | `@exponentialcms/layouts` |
| die Feature-Sets des API-Vertrags (Suche, Medien, Taxonomie, SEO ...) | `@exponentialcms/api` |
| Tests und Fehlersuche | `@exponentialcms/mock`, `@exponentialcms/devtools` |

Der [Headless-Überblick](ueberblick.md#das-typescript-sdk) hat die vollständige Tabelle mit Links zu jedem
Repository.

## Typisierte Inhalte: Codegen

Der Server besitzt den Vertrag: Die Typen Ihrer Inhaltsklassen kommen aus dem Schema Ihrer Website und werden nie von
Hand geschrieben. `@exponentialcms/codegen` liest `contentClasses` und schreibt ein TypeScript-Modul mit einem Typ je
Klasse und dem Schema-Hash, aus dem es entstand:

```sh
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --url https://www.example.com --siteaccess site --out src/exponential/types.ts
# oder aus den Vertragsdokumenten, die die Website ausliefert (siehe „Die Content-REST-API und der Vertrag“)
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --sdl https://www.example.com/api/graphql/schema.graphql --out src/exponential-graphql.ts
```

Der Schlüssel muss einem angemeldeten Benutzer gehören: `contentClasses`, das OpenAPI-Dokument und die SDL folgen
`graphql.ini [GraphQLSettings] Introspection` und `rest.ini [ContentApiSettings] SchemaAccess` (standardmäßig
angemeldete Anfragen). Fügen Sie in der CI `--check` hinzu, damit sie fehlschlägt, wenn die erzeugte Datei veraltet
ist. Führen Sie den Befehl erneut aus, wenn der `schemaHash` einer Antwort von dem `SCHEMA_HASH` abweicht, den das
Modul festhält.

## Schlüssel: was wohin gehört

| Schlüssel oder Token | Wo er liegt | Was er darf |
|---|---|---|
| keiner (anonym) | überall | was die Rolle Anonymous lesen darf |
| öffentlicher Leseschlüssel | Browser-Code, eine Mobil-App | nur lesen, beschränkt auf die Siteaccesses, die er nennt |
| persönlicher API-Schlüssel eines Integrationsbenutzers | nur auf dem Server (Umgebungsvariable) | was die Rollen dieses Benutzers erlauben; nehmen Sie einen Benutzer mit nur den Rechten, die die Website braucht |
| OAuth-Token je Person | im Browser oder in der App, aus der Anmeldung | was diese Person darf |

Liefern Sie nie einen Schlüssel, der schreiben darf, an einen Browser aus. Die Starter halten den Serverschlüssel in
reinen Servermodulen und prüfen, dass kein Browser-Bundle eine Servervariable nennt. Einzelheiten:
[Authentifizierung](authentifizierung.md).

## Caching und Webhooks

Jede Antwort trägt **Cache-Tags** (`c58` Inhalt, `l60` Ort, `p2` Pfad, `ct1` Klasse ...). Speichern Sie die Antwort
im Cache Ihres Frameworks unter diesen Tags und richten Sie in der Administration der Website einen **Webhook** ein,
der Ihre Revalidierungsroute aufruft, wenn sich Inhalte ändern. Die Route prüft die HMAC-SHA-256-Signatur über den
rohen Body und leert die Tags, die das Ereignis nennt:

```ts
import { revalidateTag } from 'next/cache';
import { createWebhookReceiver, webhookResponse } from '@exponentialcms/client';

const receive = createWebhookReceiver({
  secret: process.env['EXPONENTIAL_WEBHOOK_SECRET'] ?? 'set-me',
  invalidate: (tags) => tags.forEach(revalidateTag), // c58, l60, pl2 ...
});

export async function POST(incoming: Request): Promise<Response> {
  return webhookResponse(await receive(incoming));
}
```

Der Empfänger prüft die Signatur, verwirft doppelte Zustellungen und ruft `invalidate` mit den Tags auf.

Jeder Framework-Adapter verbindet das mit seinem eigenen Cache (Next.js `revalidateTag`, der Nitro-Cache, SvelteKit,
Astro) und kann die Tags als Header `Cache-Tag` oder `Surrogate-Key` für Cloudflare, Fastly, Netlify oder Akamai
senden. Mehr: [Cache-Tags und Invalidierung](caching-und-invalidierung.md), [Ereignisse, Webhooks und
Subscriptions](ereignisse-und-webhooks.md).

## Rich Text, Bilder und Links

- **Rich Text**: Fragen Sie `xml` ab und rendern Sie es mit `@exponentialcms/richtext` (`toHtml`, `toText`,
  `toMarkdown`) oder der Komponente `RichText` von React oder Vue. Jeder Text und jedes Attribut wird maskiert, und
  nur sichere Link-Adressen bleiben erhalten. Links, die als `url_id`, `node_id` oder `object_id` gespeichert sind,
  nehmen ihre Adresse aus `links` desselben Feldes (`body { xml links { urlId nodeId objectId href } }`; in den
  REST-Antworten `links` des Rich-Text-Werts).
- **Bilder**: Fragen Sie die Aliase ab, die Sie zeigen (`variations(aliases: ["medium", "large"])`);
  `imageAttributes` des Clients und die Bildkomponenten von React und Vue liefern ein sicheres `src`, Breite, Höhe und
  `srcset`.

## Die Funktionsbereiche: @exponentialcms/api

Die Operationen der [Funktionsbereiche](funktionsbereiche.md) (Suche, Medien, Formulare, Handel, Webhooks, Cache,
Zustand ...) haben einen typisierten Client, der aus einem OpenAPI-Dokument generiert wird; keine Zeile davon ist von
Hand geschrieben.

```ts
import { createContentApi } from '@exponentialcms/api';
import { createSearchApi } from '@exponentialcms/api/search';   // ein Einstiegspunkt je Bereich

const api = createContentApi({ baseUrl: 'https://www.example.com', apiKey: process.env.EXPONENTIAL_API_KEY });
const ready = await api.healthReady();                               // GET /api/content/v1/health/ready
const { hits, facets } = await createSearchApi({ baseUrl: 'https://www.example.com' })
  .searchQuery({ q: 'fitness', facets: ['class'] });               // GET /api/content/v1/search/query
```

**Wie die Typen entstehen.** Der Kernel exportiert ein OpenAPI-Dokument aller Operationen aller Bereiche, die eine
Installation mit allen mitgelieferten Erweiterungen anbietet:
`./console exp:api:operations:export --output=exponential-operations.openapi.json`. Das Paket legt es als
`reference/exponential-operations.openapi.json` ab und generiert daraus `src/generated/` mit
`@exponentialcms/codegen --openapi --split-by-set`; seine CI schlägt fehl, wenn der generierte Client vom Dokument
abweicht. Eine Website beantwortet nur die Bereiche, die sie eingeschaltet hat (`rest.ini [ApiOperationSettings]
EnabledSetList[]`), andere Aufrufe antworten mit 404 (`ExponentialApiError`). Für einen Client genau dessen, was eine
Website ausliefert, generieren Sie ihn von dieser Website:

```sh
npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
```

Das `/api/openapi.json` der Website enthält ihre Klassen und die Operationen ihrer eingeschalteten Bereiche und ist
standardmäßig für angemeldete Anfragen lesbar ([Die Content-REST-API und der Vertrag](rest-und-openapi.md#clients-generieren)).

## Formulare, Handel und Layouts

- **Formulare** ([Formulare](formulare.md)): Der Bereich `forms` des Kernels liefert die Felder und das JSON Schema
  eines Formulars (`formsDefinition`), nimmt eine Einsendung so an wie die Formularansicht (`formsSubmit`,
  `POST /api/content/v1/forms/forms/{nodeId}/submissions`) und listet Einsendungen für Redakteure.
  `@exponentialcms/forms` rendert und prüft Formulare aus der Klassendefinition.
- **Handel** ([Handel](handel.md)): Der Bereich `commerce` hat Produkte mit Preisen und Optionen, den Warenkorb (ein
  signiertes Token für anonyme Käufer, `X-Exponential-Basket`), die Kasse über die Operationen und Zahlungs-Gateways
  des Shops, Bestellungen und die Wunschliste. `@exponentialcms/commerce` nutzt ihn über `@exponentialcms/api`; sein
  Serverteil hält das Warenkorb-Token auf dem Server.
- **Layouts** ([Layouts](layouts.md)): `layout(urlAlias:)` liest eine Seite von Exponential Layouts mit ihren Zonen
  und Blöcken; der optionale `LayoutEditor` fügt Entwürfe, Blockänderungen, Veröffentlichen und Vorschauen hinzu.
  `@exponentialcms/layouts` ordnet Blöcke Komponenten zu und steuert die Live-Bearbeitung.

## Tests ohne Website: der Mock

`@exponentialcms/mock` führt echtes GraphQL gegen das Schema einer Website im Speicher aus, mit einer Beispielsite
(Ordner, Artikel, Bilder, ein Layout, ein Shop) oder eigenen Fixtures. Nutzen Sie ihn in Unit-Tests und als Ziel von
End-to-End-Tests:

```ts
import { createClient } from '@exponentialcms/client';
import { createMockServer, mockSite } from '@exponentialcms/mock';

const mock = createMockServer({
  site: mockSite().folder({ name: 'News' }, (news) => news.article({ title: 'Hello', intro: 'The first story.' })),
});
const client = createClient({ url: 'https://www.example.com', fetch: mock.fetch });

const data = await client.request<{ node: { children: { nodes: { name: string }[] } } }>(
  '{ node(urlAlias: "news") { children { nodes { name } } } }',
);
// data.node.children.nodes: [{ name: 'Hello' }]
```

`mock.fetch` geht nie ins Netz. `exampleSite()` ist eine fertige Website zum Testen, und `startMockServer()` stellt
einen Mock über HTTP bereit, für einen Browser oder eine ganze App. `@exponentialcms/devtools` zeichnet jede Anfrage
auf (Operation, Status, Dauer, Wiederholungen, Cache-Tags), für ein Debug-Panel oder ein Log.

## Welche Kernel-Funktionen jedes Paket nutzt

Alle diese Funktionen sind im Kernel 6.0.15 enthalten; die meisten sind aus, bis eine Website sie einschaltet. Ein
Paket, das eine Funktion aufruft, die die Website nicht eingeschaltet hat, bekommt den Fehler des Servers
(`DISABLED`, oder 404 für einen ausgeschalteten Bereich), nie ein stilles Scheitern.

| Paket | Kernel-Funktionen | Eingeschaltet durch |
|---|---|---|
| `@exponentialcms/client`, `query`, Framework-Adapter | `/api/graphql`, Cache-Tags, gespeicherte Abfragen | `exp:graphql:enable` |
| `@exponentialcms/write` | die Mutationen; `updateDraft` und `discardDraft` | `MutationsEnabled` (mit der API an); `DraftEditing=enabled` (`--draft-editing`) |
| `@exponentialcms/layouts` | `layout`, `Location.layout`; beim Bearbeiten: `layoutDraft`, die Layout-Mutationen, `layoutPreview` | explayouts aktiv; Bearbeiten: `LayoutEditor=enabled` (`--layout-editor`) |
| `@exponentialcms/forms` | `contentClasses`; der Bereich `forms` | `EnabledSetList[]=forms` |
| `@exponentialcms/commerce` | der Bereich `commerce` (Produkte, Warenkorb, Kasse, Bestellungen, Wunschliste) | `EnabledSetList[]=commerce` und ein eingerichteter Shop; Geschäftskonten gibt es im Kernel nicht |
| `@exponentialcms/api` | jeder Funktionsbereich | `EnabledSetList[]` je Bereich |
| `@exponentialcms/auth` | der OAuth-Server mit PKCE und `state`, die Richtlinie `oauth/authorize` | eine OAuth-Anwendung in Setup > oAuth admin |
| `@exponentialcms/realtime` | Subscriptions unter `/api/graphql/subscribe` (SSE) oder WebSocket über Velocity | die API; `AnonymousSubscriptions` für anonyme Nutzung |
| `@exponentialcms/ai-tools` | der tron-Werkzeugkatalog (Bereich `tron`) und der MCP-Endpunkt von tron | `EnabledSetList[]=tron`, die Erweiterung tron |
| Links im Rich Text | `RichText.links` (GraphQL und REST) | immer vorhanden |

Wo das README eines Pakets ein Kernel-Teil noch als fehlend nennt, wirft das Paket dafür `KernelPieceMissingError`,
bis sein nächstes Release die hier genannte Kernel-Funktion anbindet.

Die Anmeldung mit zweitem Faktor geschieht immer nur im Webformular der Website: Keine API (GraphQL, REST, SOAP)
fragt nach einem zweiten Faktor, und `@exponentialcms/auth` schickt die Personen zu diesem Formular.

## Fehlersuche

| Symptom | Ursache und Abhilfe |
|---|---|
| `DISABLED`, HTTP 404 von `/api/graphql` | die API ist in diesem Siteaccess aus: `exp:graphql:enable` ([Betrieb](betrieb.md#die-api-einschalten)) |
| der Browser meldet einen CORS-Fehler | der Origin der App steht nicht in der CORS-Liste des Siteaccess ([CORS](cors-ratenlimits-und-request-shield.md)) |
| `FORBIDDEN` bei einem Feld, das die Administration zeigt | dem Benutzer des Schlüssels fehlt dort `content/read`; prüfen Sie seine Rollen ([Authentifizierung](authentifizierung.md)) |
| `Cannot query field` bei einem Feld, das die Klasse hat | das Feld steht in `HiddenFieldList[]` oder die Klasse in `ExcludedClassList[]` von `graphql.ini`: beide fehlen im Schema |
| `ExponentialShieldChallengeError` | der Request Shield verlangt eine Browserprüfung: nehmen Sie den API-Pfad in die Ausnahmen des Shields auf |
| die Typen passen nicht mehr zu den Antworten | der Schema-Hash hat sich geändert: führen Sie Codegen erneut aus |
| `npm install` findet `@exponentialcms/...` nicht | prüfen Sie den Namen (`@exponentialcms/<name>`, siehe [die Pakettabelle](#die-pakete-und-ihre-installation)) und Ihre Registry-Einstellungen (`.npmrc`) |
| ein Aufruf eines Funktionsbereichs antwortet mit 404 | der Bereich steht in diesem Siteaccess nicht in `rest.ini [ApiOperationSettings] EnabledSetList[]` ([Funktionsbereiche](funktionsbereiche.md)) |

Weitere Symptome und Abhilfen: [Betrieb, „Fehlersuche“](betrieb.md#fehlersuche-häufige-fehler-und-abhilfen).
