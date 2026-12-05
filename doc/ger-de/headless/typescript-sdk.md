# Das TypeScript SDK: erste Schritte

**Was das ist.** Ein Leitfaden zum TypeScript SDK `@exponentialcms`: eine Reihe von npm-Paketen, die eine
Exponential-Website über ihre GraphQL-API (`/api/graphql`) lesen und schreiben. Er zeigt eine erste App in fünf
Minuten, die Wahl der Pakete für Ihr Framework, typisierte Abfragen aus dem Schema Ihrer Website, Tests ohne Website
und welche Pakete noch auf eine Kernel-Funktion warten. Der [Headless-Überblick](ueberblick.md#das-typescript-sdk)
listet jedes Paket auf; diese Seite bringt sie in eine Reihenfolge.

**Wann Sie es lesen.** Sie schreiben ein Frontend, eine App oder eine Integration in JavaScript oder TypeScript und
möchten typisierte Antworten, die stabilen Fehlercodes, Cache-Tags und Webhooks, ohne das HTTP selbst zu schreiben.
Alles, was das SDK tut, geht auch mit einfachem `fetch`: Die [GraphQL-API-Referenz](graphql-referenz.md) ist der
Vertrag dahinter.

> **Stand.** Jedes Paket hat die Version 1.0.0 und wird in der CI auf Node 20, 22 und 24 getestet, ist aber **noch
> nicht auf npm veröffentlicht**. Bis dahin installieren Sie von GitHub: `npm install
> github:se7enxweb/exponentialcms-client`, oder Sie lassen das `create-exponentialcms` mit `--sdk-source github`
> erledigen. Jedes Paket hat ein eigenes Repository unter `https://github.com/se7enxweb/exponentialcms-<name>`; sein
> Ordner `docs/` ist die vollständige Referenz (auf Englisch).

## Inhalt

1. [Hello World in fünf Minuten](#hello-world-in-fünf-minuten)
2. [Eine Abfrage von Hand](#eine-abfrage-von-hand)
3. [Full-Stack-Starter](#full-stack-starter)
4. [Pakete wählen](#pakete-wählen)
5. [Typisierte Inhalte: Codegen](#typisierte-inhalte-codegen)
6. [Schlüssel: was wohin gehört](#schlüssel-was-wohin-gehört)
7. [Caching und Webhooks](#caching-und-webhooks)
8. [Rich Text, Bilder und Links](#rich-text-bilder-und-links)
9. [Tests ohne Website: der Mock](#tests-ohne-website-der-mock)
10. [Pakete, die auf Kernel-Funktionen warten](#pakete-die-auf-kernel-funktionen-warten)
11. [Fehlersuche](#fehlersuche)

## Hello World in fünf Minuten

Sie brauchen Node 20.19 oder neuer und Docker (oder Podman).

```sh
# 1. Exponential 6 mit Velocity auf http://localhost:8080, die GraphQL-API eingeschaltet
npx github:se7enxweb/create-exponentialcms server

# 2. Eine React-App, die sie liest (oder --framework vue)
npx github:se7enxweb/create-exponentialcms my-site --sdk-source github --framework react --url http://localhost:8080 --siteaccess site --yes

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

## Eine Abfrage von Hand

Ohne Framework genügt der Client. Er hat keine Laufzeitabhängigkeiten und läuft überall, wo es `fetch` gibt:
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
npx github:se7enxweb/create-exponentialcms my-site --sdk-source github --framework next --url https://www.example.com --siteaccess site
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
```

Der Schlüssel muss einem angemeldeten Benutzer gehören (ein öffentlicher Leseschlüssel kann `contentClasses` nicht
lesen). Führen Sie den Befehl erneut aus, wenn der `schemaHash` einer Antwort von dem `SCHEMA_HASH` abweicht, den das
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
  nehmen ihre Adresse aus `links` desselben Feldes (`body { xml links { urlId nodeId objectId href } }`), sobald die
  Website das anbietet (siehe unten).
- **Bilder**: Fragen Sie die Aliase ab, die Sie zeigen (`variations(aliases: ["medium", "large"])`);
  `imageAttributes` des Clients und die Bildkomponenten von React und Vue liefern ein sicheres `src`, Breite, Höhe und
  `srcset`.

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

## Pakete, die auf Kernel-Funktionen warten

Einige Pakete sind auf der SDK-Seite fertig, nutzen aber API-Funktionen, die für den Kernel vorgeschlagen und noch in
keinem Release sind. Bis dahin werfen sie `KernelPieceMissingError` mit dem Namen der fehlenden Funktion, statt still
zu scheitern. Die Datei `docs/design.md` jedes Repositorys listet die Teile auf.

| Paket | Geht heute | Wartet auf |
|---|---|---|
| `@exponentialcms/layouts` | Layouts, Zonen und Blöcke rendern; den Text von Inhalten in manuellen Sammlungen bearbeiten | Entwurfsbearbeitung und den Layout-Editor über GraphQL (die optionalen Einstellungen `DraftEditing` und `LayoutEditor`, in Prüfung) |
| `@exponentialcms/auth` | Anmeldung über das Webformular der Website (Authorization Code mit PKCE), Token, Abmeldung | Discovery, JWKS und ID-Token, Widerruf von Token, Erkennung wiederverwendeter Refresh-Token |
| `@exponentialcms/forms` | Formulare aus der Klassendefinition rendern, Prüfung im Browser | `submitCollection` (Informationssammlung über die API) und die Felder für Sammler und Einschränkungen in `contentClasses` |
| `@exponentialcms/realtime` | die Abfragen neu laden, die eine veröffentlichte Änderung betrifft, über die Ereignis-Subscription | eine Fortsetzungsposition beim Abonnieren und ein Zurücksetzen, wenn die Position verloren ist |
| `@exponentialcms/commerce` | das typisierte Modell und die Komponenten | Preise, Warenkorb, Kasse, Bestellungen und Geschäftskonten in der API |
| `RichText.links` in den Startern | Rich Text ohne Links in die Website | `RichText.links` im Kernel (in Prüfung) |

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
| `npm install` findet `@exponentialcms/...` nicht | noch nicht auf npm: von GitHub installieren oder `--sdk-source github` verwenden |

Weitere Symptome und Abhilfen: [Betrieb, „Fehlersuche“](betrieb.md#fehlersuche-häufige-fehler-und-abhilfen).
