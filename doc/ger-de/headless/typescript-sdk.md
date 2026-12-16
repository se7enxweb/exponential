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

> **Pakete.** Alle 38 Pakete sind auf npm als `@exponentialcms/<name>` veröffentlicht: 1.0.3, und 1.0.4 bei
> `@exponentialcms/api` und `@exponentialcms/mock`, jeweils aus GitHub Actions mit npm-Provenance veröffentlicht. Sie
> installieren sie mit `npm install @exponentialcms/client` und so weiter. [Die veröffentlichten
> Pakete](#die-veröffentlichten-pakete) listet jedes mit Zweck, Version, npm-Seite und GitHub-Repository. Sie arbeiten
> mit einer Website mit Exponential 6.0.15 oder Exponential main auf GitHub und eingeschalteter API; nichts auf dem
> Server braucht Node.js.

## Inhalt

1. [Die veröffentlichten Pakete](#die-veröffentlichten-pakete)
2. [Hello World in fünf Minuten](#hello-world-in-fünf-minuten)
3. [Die Pakete und ihre Installation](#die-pakete-und-ihre-installation)
4. [Eine Abfrage von Hand](#eine-abfrage-von-hand)
5. [Full-Stack-Starter](#full-stack-starter)
6. [Pakete wählen](#pakete-wählen)
7. [Typisierte Inhalte: Codegen](#typisierte-inhalte-codegen)
8. [Schlüssel: was wohin gehört](#schlüssel-was-wohin-gehört)
9. [Caching und Webhooks](#caching-und-webhooks)
10. [Rich Text, Bilder und Links](#rich-text-bilder-und-links)
11. [Die Funktionsbereiche: @exponentialcms/api](#die-funktionsbereiche-exponentialcmsapi)
12. [Formulare, Handel und Layouts](#formulare-handel-und-layouts)
13. [Tests ohne Website: der Mock](#tests-ohne-website-der-mock)
14. [Welche Kernel-Funktionen jedes Paket nutzt](#welche-kernel-funktionen-jedes-paket-nutzt)
15. [Seitenpakete: sevenx_themes_react](#seitenpakete-sevenx_themes_react)
16. [Fehlersuche](#fehlersuche)

## Die veröffentlichten Pakete

Alle 38 Pakete des SDK sind auf npm im Scope `@exponentialcms` veröffentlicht. Sie installieren sie mit npm, pnpm,
yarn oder bun wie jede andere Abhängigkeit; bei der Installation kommt nichts von GitHub. Jedes Paket braucht Node.js
20 oder neuer (`engines`), wo es auf Node.js läuft, und eine Website mit Exponential 6.0.15 (oder Exponential main auf
GitHub) mit eingeschalteter API; nichts auf dem Server braucht Node.js.

```sh
npm install @exponentialcms/client                      # der Client, genug für jedes Skript und jeden Server
npm install @exponentialcms/react @exponentialcms/client # dazu eine UI-Anbindung oder ein Framework-Adapter
```

| Paket | Zweck | Version | npm | GitHub |
|---|---|---|---|---|
| `@exponentialcms/client` | der abhängigkeitsfreie GraphQL-Client: Abfragen, Mutationen, Schlüssel und Token, Wiederholungen, Fehler, Cache-Tags, Webhooks, Server-Sent Events | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client) |
| `@exponentialcms/query` | ein typisierter Abfrage-Builder: ein Knoten nach ID, Remote-ID, Pfad oder URL-Alias, Kinder, Teilbaum, Suche | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query) |
| `@exponentialcms/write` | typisierte Mutationen: anlegen, ändern, übersetzen, Entwürfe veröffentlichen, Vorschau-Token, verschieben, verbergen, löschen | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write) |
| `@exponentialcms/codegen` | TypeScript-Typen pro Inhaltsklasse aus dem GraphQL-Schema, der SDL oder dem OpenAPI-Dokument | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/codegen) | [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen) |
| `@exponentialcms/datatypes` | die Typen der Feldwerte und die Schreibformate jedes Datentyps | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/datatypes) | [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes) |
| `@exponentialcms/richtext` | Rich Text (ezxmltext) als typisierter Baum; HTML, Text oder Markdown | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext) |
| `@exponentialcms/api` | ein typisierter Client jedes Funktionsbereichs, erzeugt aus dem OpenAPI-Dokument der Operationen des Kernels | 1.0.4 | [npm](https://www.npmjs.com/package/@exponentialcms/api) | [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api) |
| `@exponentialcms/layouts` | Seiten von Exponential Layouts in React, Vue, Svelte und Astro; Live-Bearbeitung | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts) |
| `@exponentialcms/forms` | Formulare der Informationssammlung: Definitionen, Zod- und Valibot-Schemas, Prüfung, Absenden | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/forms) | [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms) |
| `@exponentialcms/commerce` | Geldbeträge, Preise, Warenkorb, Kasse, Bestellungen | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/commerce) | [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce) |
| `@exponentialcms/auth` | Anmeldung über das Webformular der Website (Authorization Code mit PKCE), Token | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/auth) | [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth) |
| `@exponentialcms/realtime` | Live-Aktualisierungen über SSE oder WebSocket, Invalidierung nach Cache-Tag, fortgesetzt mit `Last-Event-ID` | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/realtime) | [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime) |
| `@exponentialcms/react` | React: Provider, Query-Hooks, Rich-Text- und Bildkomponenten | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react) |
| `@exponentialcms/vue` | Vue 3: Plugin, Query-Composable, Rich-Text- und Bildkomponenten | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/vue) | [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue) |
| `@exponentialcms/angular` | Angular: Provider, Abfragen mit TransferState, Purge-Tags | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/angular) | [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular) |
| `@exponentialcms/solid` | SolidJS und SolidStart | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/solid) | [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid) |
| `@exponentialcms/qwik` | Qwik City | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/qwik) | [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik) |
| `@exponentialcms/lit` | Lit: ein reaktiver Abfrage-Controller, Rich-Text- und Bild-Templates | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/lit) | [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit) |
| `@exponentialcms/ember` | Ember: Template-Helper und ein nach Tags invalidierter Store | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/ember) | [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember) |
| `@exponentialcms/web-components` | `<exp-node>`, `<exp-richtext>`, `<exp-image>` ohne Framework | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/web-components) | [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components) |
| `@exponentialcms/next` | Next.js App Router: Revalidierung nach Cache-Tag, Vorschauen, Webhook-Route | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/next) | [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next) |
| `@exponentialcms/nuxt` | Nuxt: Query-Composable, Tag-Index für den Nitro-Cache, Webhook-Handler | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/nuxt) | [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt) |
| `@exponentialcms/sveltekit` | SvelteKit: Load-Funktionen mit Purge-Tags, Webhook-Route, Vorschauen | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/sveltekit) | [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit) |
| `@exponentialcms/astro` | Astro: Content-Loader, Webhook-Endpunkt, Komponenten | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/astro) | [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro) |
| `@exponentialcms/react-router` | React Router 7 und Remix: Loader mit Purge-Tags, Webhook- und Vorschau-Routen | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/react-router) | [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router) |
| `@exponentialcms/deno-fresh` | Fresh 2 (Deno) | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/deno-fresh) | [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh) |
| `@exponentialcms/node` | Express, Fastify, Hono, NestJS: Webhook-Route, Vorschauen, CDN-Tags | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/node) | [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node) |
| `@exponentialcms/edge` | Cloudflare Workers, Vercel- und Netlify-Edge, Deno Deploy | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/edge) | [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge) |
| `@exponentialcms/gatsby` | ein Gatsby-5-Source-Plugin | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/gatsby) | [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby) |
| `@exponentialcms/eleventy` | Eleventy-3-Daten, Filter und Collections | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/eleventy) | [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy) |
| `@exponentialcms/docusaurus` | Docusaurus-3-Plugin und Markdown-Exporter | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/docusaurus) | [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus) |
| `@exponentialcms/vitepress` | VitePress-Data-Loader | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/vitepress) | [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress) |
| `@exponentialcms/expo` | Expo und React Native | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/expo) | [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo) |
| `@exponentialcms/electron` | Electron, der Schlüssel bleibt im Hauptprozess | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/electron) | [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron) |
| `@exponentialcms/tauri` | Tauri, der Schlüssel im Schlüsselbund des Betriebssystems | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/tauri) | [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri) |
| `@exponentialcms/ai-tools` | typisierte Werkzeuge für KI-Agenten, einschließlich des tron-Katalogs (MCP) | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/ai-tools) | [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools) |
| `@exponentialcms/mock` | ein Mock der GraphQL-API im Speicher, für Tests | 1.0.4 | [npm](https://www.npmjs.com/package/@exponentialcms/mock) | [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock) |
| `@exponentialcms/devtools` | ein Anfrageprotokoll und Overlay zur Fehlersuche | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/devtools) | [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools) |

Der npm-Link öffnet die Paketseite mit dem README; der GitHub-Link ist das Repository, das `repository.url` des
Pakets nennt, mit den Quellen, dem `CHANGELOG.md`, den Issues und, wo das Paket eine hat, der vollständigen
API-Referenz in `docs/api-reference.md` (auf Englisch). Eine eigene Dokumentationsseite gibt es nicht. Pinnen Sie mit
einem Caret (`^1.0.2`), damit Patch- und Minor-Releases der Linie 1.x bei Ihnen ankommen.

**Versionshinweise.** Jedes Paket führt seine Änderungen in `CHANGELOG.md`, das im npm-Tarball mitkommt und in seinem
Repository liegt. 1.0.2 ist bei jedem Paket die erste Version auf npm; GitHub-Tags davor markieren frühere Stände der
Arbeit und wurden nie auf npm veröffentlicht.

**Provenance.** 1.0.3 jedes Pakets, 1.0.4 von `@exponentialcms/api` und `@exponentialcms/mock` sowie 1.0.1 von
`create-exponentialcms` sind aus GitHub Actions auf einem GitHub-gehosteten Runner über npm Trusted Publishing
veröffentlicht und tragen eine npm-Provenance-Attestierung: Die Paketseite auf npmjs.com verlinkt den Quell-Commit und
den Workflow-Lauf, der den Tarball gebaut hat, und `npm audit signatures` prüft sie zusammen mit den Signaturen der
Registry. Die früheren Versionen (1.0.2, und 1.0.3 bei api und mock) wurden von einem Build-Host bereitgestellt und
tragen keine Attestierung; ein Bereich wie `^1.0.2` löst auf die attestierten Versionen auf.

**Der Projektgenerator.** `create-exponentialcms` ist auf npm (1.0.1, mit Provenance):
`npm create exponentialcms@latest <verzeichnis> ...` oder `npx create-exponentialcms <verzeichnis> ...`. Sein
Repository ist [se7enxweb/create-exponentialcms](https://github.com/se7enxweb/create-exponentialcms). Die Projekte, die
er schreibt, nehmen die `@exponentialcms`-Pakete von npm (`^1.0.0`, das auf die Versionen oben auflöst).

### Ein minimales Beispiel

Dieses Programm läuft so, wie es ist, mit `npm install @exponentialcms/client @exponentialcms/mock` (speichern Sie es
als `news.mts` und starten Sie es mit `npx tsx news.mts`, oder übersetzen Sie es mit `tsc`). Es liest einen Ordner und
seine Kinder über den Client; der Mock antwortet im Speicher, es braucht also keine Website. Um Ihre eigene Website zu
lesen, lassen Sie den Mock und die Option `fetch` weg und setzen `url` auf die Adresse der Website.

```ts
import { createClient, gql } from '@exponentialcms/client';
import { createMockServer, mockSite } from '@exponentialcms/mock';

const mock = createMockServer({
  site: mockSite().folder({ name: 'News' }, (news) => news.article({ title: 'Hello', intro: 'The first story.' })),
});
const client = createClient({ url: 'https://www.example.com', siteaccess: 'site', fetch: mock.fetch });

const News = gql<{ node: { name: string; children: { nodes: { name: string }[] } } | null }, { alias: string }>`
  query News($alias: String) { node(urlAlias: $alias) { name children { nodes { name } } } }
`;

const result = await client.execute(News, { alias: 'news' });
console.log(result.data.node?.children.nodes.map((child) => child.name)); // [ 'Hello' ]
console.log(result.cacheTags.length > 0);                                 // true
```

Es wurde gegen die veröffentlichten Pakete `@exponentialcms/client` 1.0.2 und `@exponentialcms/mock` 1.0.3 geprüft:
Es besteht die Typprüfung mit TypeScript 5.9 im Strict-Modus und gibt die Zeilen in den Kommentaren aus.

## Hello World in fünf Minuten

Sie brauchen Node 20.19 oder neuer und Docker (oder Podman).

```sh
# 1. Exponential 6 mit Velocity auf http://localhost:8080, die GraphQL-API eingeschaltet
npm create exponentialcms@latest -- server

# 2. Eine React-App, die sie liest (oder --framework vue); ihre @exponentialcms-Pakete kommen von npm
npm create exponentialcms@latest -- my-site --framework react --url http://localhost:8080 --siteaccess site --yes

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

Jedes Paket wird von npm installiert ([die veröffentlichten Pakete](#die-veröffentlichten-pakete) verlinken jede
npm-Seite); Peers (React, Vue, das Framework) sind die, die Ihr Projekt schon hat.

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
| [`create-exponentialcms`](https://github.com/se7enxweb/create-exponentialcms) | `npm create exponentialcms@latest -- <dir>` | der Projektgenerator und der lokale Server |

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
npm create exponentialcms@latest -- my-site --framework next --url https://www.example.com --siteaccess site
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
standardmäßig für jede Anfrage lesbar (jede sieht die Klassen, die sie lesen darf) ([Die Content-REST-API und der Vertrag](rest-und-openapi.md#clients-generieren)).

### Wie der Kernel zu @exponentialcms/api 1.0.3 passt

Das SDK spricht mit drei Teilen des Kernels, und nur einer davon ist an einen Kernel-Commit gebunden:

| Teil des Kernels | Pakete | Wie sie zusammenpassen |
|---|---|---|
| GraphQL-API (`/api/graphql`) | `client`, `query`, `write`, `codegen` und jede UI-Anbindung und jeder Framework-Adapter | nicht gebunden: Abfragen laufen gegen das Schema, das Ihre Website ausliefert. `@exponentialcms/codegen` schreibt die Typen aus diesem Schema, und der `schemaHash` jeder Antwort sagt Ihnen, wann Sie es erneut ausführen. |
| Content-REST-API und der Vertrag der Website (`/api/content/v1`, `/api/openapi.json`) | `codegen --openapi` | nicht gebunden: Das Dokument beschreibt die Klassen und die eingeschalteten Bereiche genau dieser Website. |
| Funktionsbereiche des API-Vertrags (der Operationskatalog) | `api` und darüber `commerce` | gebunden: Der typisierte Client wird aus einem Referenzdokument erzeugt, das aus dem Kernel exportiert wurde. |

`@exponentialcms/api` 1.0.3 ist aus dem Referenzdokument erzeugt, das mit `./console exp:api:operations:export` aus
Exponential main beim Kernel-Commit `f1b658ad98` exportiert wurde (Pull Request #555, der die eigenen Problemcodes des
Operationskatalogs bei jedem Status behält, den eine Operation nennt): 849 Operationen in 45 Bereichen, Schema
`f833290cbf05`, mit den Erweiterungen eingeschaltet, die mit dem Kernel kommen. Das Paket exportiert dieses Schema als
`SCHEMA_HASH` und die Version des Dokuments als `API_VERSION` (`1.0.0+f833290cbf05`) und liefert das Dokument selbst
als `@exponentialcms/api/reference.openapi.json` aus. Gegenüber 1.0.2 kamen nur Problemcodes hinzu (403
`insufficient_scope` und `forbidden`, 500 `contract_violation` und `internal`, 404 `not_found`, 422 `invalid`, 400
`bad_request`); keine Operation, kein Parameter und kein Antwortschema hat sich geändert. Die API-Referenz des Kernels
in diesen Dokumenten ([Funktionsbereiche](funktionsbereiche.md), [Die Content-REST-API und der
Vertrag](rest-und-openapi.md)) wird aus demselben Kernel-main erzeugt, sie und `@exponentialcms/api` 1.0.3 beschreiben
also dieselben Operationen und Codes. Um Ihre eigene Installation zu vergleichen, führen Sie dort den Export aus und
vergleichen die Datei mit dem Referenzdokument des Pakets.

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

## Seitenpakete: sevenx_themes_react

Seitenpakete beziehen das SDK von npm wie jedes andere Projekt. Das React-Theme
[sevenx_themes_react](https://github.com/se7enxweb/sevenx_themes_react) (Composer-Paket
`se7enxweb/sevenx-themes-react`) rendert seine Seiten in einem Node.js-Dienst, dessen Abhängigkeiten in
`extension/sevenx_themes_react/ssr/package.json` stehen. Seit Release 0.0.1.16 nennt diese Datei sechs Pakete mit
Caret-Bereichen, und `ssr/package-lock.json` löst jedes davon aus `registry.npmjs.org` auf, ohne eine `github:`-Quelle:

| Paket | Bereich in `ssr/package.json` | npm | GitHub |
|---|---|---|---|
| `@exponentialcms/client` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client) |
| `@exponentialcms/layouts` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts) |
| `@exponentialcms/query` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query) |
| `@exponentialcms/react` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react) |
| `@exponentialcms/richtext` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext) |
| `@exponentialcms/write` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write) |

Eine Website bekommt das Theme wie gewohnt über Composer; der Installer des Seitenpakets (oder `npm run deps && npm
run build` in `ssr/`) installiert diese Pakete von npm. Mehr braucht es nicht: keinen GitHub-Zugang beim Bauen, kein
Token und keinen Registry-Eintrag für den Scope. Ein Server ohne npm nutzt stattdessen das [vorgebaute
Paket](react/vorgebautes-paket.md) des Release. Die Einzelheiten des Dienstes stehen in [React: den SSR-Dienst
bauen](react/ssr-dienst-bauen.md).

Ein eigenes Seitenpaket macht es genauso: Es nennt die `@exponentialcms`-Pakete, die es nutzt, in seiner
`package.json` mit einem Caret-Bereich (`^1.0.2`), committet die Lock-Datei und lässt Composer das Paket und npm seine
Abhängigkeiten liefern.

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
