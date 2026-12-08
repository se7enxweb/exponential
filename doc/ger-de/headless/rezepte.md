# Rezepte: vollständige Anleitungen für headless Exponential

**Worum es geht.** Dreißig vollständige Rezepte für die Aufgaben, denen Headless-Projekte immer wieder begegnen:
Listen, Seiten nach URL, Menüs, Breadcrumbs, Bilder, Rich Text, Suche, Formulare, Vorschauen, Tags, Layouts, Sprachen,
Multisite, statische Builds, Sitemaps, Feeds, Webhooks für Neubauten, CDN-Purges und Suchindizes, Live-Aktualisierungen,
Importe, Uploads, Workflows, Typerzeugung und Überwachung.

**Wann Sie es brauchen.** Kopieren Sie das Rezept, das Ihrer Aufgabe am nächsten kommt, und ersetzen Sie die
Klassenbezeichner und Knoten-IDs durch Ihre eigenen.

**Kurzes Beispiel**: Rezept 1 in einer Zeile.

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' \
  -d '{"query":"{ children(parentId: 2, depth: 10, classes: [\"ng_article\"], limit: 10, sortField: PUBLISHED, sortOrder: DESC) { totalCount nodes { name url published } } }"}'
```

**Konventionen aller Rezepte.**

- Die Klassenbezeichner sind die der Media-Site (`ng_article`, `ng_recipe`, `ng_category`, `ng_landing_page`,
  `ng_frontpage`): Listen Sie Ihre mit `./console exp:graphql:schema --format=summary` auf.
- `EXP` ist die Adresse der Site (`EXP=https://www.example.com`); das JavaScript verwendet `const EXP =
  'https://www.example.com'` oder `process.env.EXP`.
- `@exponentialcms/client` ist der SDK-Client ([exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme));
  jedes Rezept funktioniert auch mit einfachem `fetch`, wie Rezept 1 zeigt.
- Serverseitiger Code verwendet einen Leseschlüssel in `EXPONENTIAL_API_KEY` (Scope `graphql:read`) und für
  Schreibzugriffe einen Schlüssel in `EXPONENTIAL_WRITE_KEY` (`graphql:read,graphql:write`); siehe
  [Authentifizierung](authentifizierung.md).
- Knoten-IDs unterscheiden sich zwischen Installationen: Schlagen Sie sie über den URL-Alias oder die Remote-ID nach
  (`node(urlAlias: "blog") { location { id } }`), und kodieren Sie sie nie umgebungsübergreifend fest.

## Rezepte

1. [Eine Blog-Liste mit Seitenumbruch](#1-eine-blog-liste-mit-seitenumbruch)
2. [Eine Seite über ihre URL (Catch-all-Route)](#2-eine-seite-über-ihre-url-catch-all-route)
3. [Ein Navigationsmenü](#3-ein-navigationsmenü)
4. [Breadcrumbs](#4-breadcrumbs)
5. [Responsive Bilder mit Bildaliasen](#5-responsive-bilder-mit-bildaliasen)
6. [Rich Text rendern](#6-rich-text-rendern)
7. [Eine Suchseite](#7-eine-suchseite)
8. [Ein Kontaktformular, das Inhalte anlegt](#8-ein-kontaktformular-das-inhalte-anlegt)
9. [Entwurfsvorschau im Frontend](#9-entwurfsvorschau-im-frontend)
10. [Verwandte Inhalte und Autoren](#10-verwandte-inhalte-und-autoren)
11. [Tag-Seiten](#11-tag-seiten)
12. [Seiten des Page Builders (Layouts)](#12-seiten-des-page-builders-layouts)
13. [Ein Sprachumschalter](#13-ein-sprachumschalter)
14. [Multisite: ein Frontend, mehrere Siteaccesses](#14-multisite-ein-frontend-mehrere-siteaccesses)
15. [Eine statische Site: jede Seite durchlaufen](#15-eine-statische-site-jede-seite-durchlaufen)
16. [Eine XML-Sitemap](#16-eine-xml-sitemap)
17. [Eine statische Site bei Webhooks neu bauen](#17-eine-statische-site-bei-webhooks-neu-bauen)
18. [Next.js: nach Cache-Tags revalidieren](#18-nextjs-nach-cache-tags-revalidieren)
19. [Ein CDN nach Tag leeren](#19-ein-cdn-nach-tag-leeren)
20. [Ein Suchindex aus Webhooks mit Abfrage-Nutzdaten](#20-ein-suchindex-aus-webhooks-mit-abfrage-nutzdaten)
21. [Live-Aktualisierungen im Browser](#21-live-aktualisierungen-im-browser)
22. [Gespeicherte Abfragen im Deployment](#22-gespeicherte-abfragen-im-deployment)
23. [Inhalte idempotent importieren](#23-inhalte-idempotent-importieren)
24. [Bilder hochladen](#24-bilder-hochladen)
25. [Ein redaktioneller Workflow mit Objektzuständen](#25-ein-redaktioneller-workflow-mit-objektzuständen)
26. [Ein JSON-Feed](#26-ein-json-feed)
27. [Typen aus dem Schema und eine Schemaprüfung in der CI](#27-typen-aus-dem-schema-und-eine-schemaprüfung-in-der-ci)
28. [Ein PHP-Client ohne das SDK](#28-ein-php-client-ohne-das-sdk)
29. [Ein Python-Exportskript](#29-ein-python-exportskript)
30. [Robuste Clients: Wiederholungen, Timeouts und Fehlerbehandlung](#30-robuste-clients-wiederholungen-timeouts-und-fehlerbehandlung)

## 1. Eine Blog-Liste mit Seitenumbruch

**Ziel:** die neuesten Artikel unterhalb des Blogs, zehn pro Seite, mit Titel, Teaser, Bild und Autor.

```graphql
query BlogPage($parent: Int!, $limit: Int!, $offset: Int!) {
  children(parentId: $parent, depth: 10, classes: ["ng_article"], limit: $limit, offset: $offset,
           sortField: PUBLISHED, sortOrder: DESC) {
    totalCount
    nodes {
      id name url published
      ... on ng_article {
        teaser_title
        teaser_intro { excerpt(length: 200) }
        teaser_image { url(alias: "medium") width(alias: "medium") height(alias: "medium") alt }
        authors { name url }
      }
    }
  }
}
```

**Einfaches fetch:**

```js
const EXP = 'https://www.example.com';
const QUERY = `query BlogPage($parent: Int!, $limit: Int!, $offset: Int!) {
  children(parentId: $parent, depth: 10, classes: ["ng_article"], limit: $limit, offset: $offset, sortField: PUBLISHED, sortOrder: DESC) {
    totalCount
    nodes { id name url published ... on ng_article { teaser_title teaser_intro { excerpt(length: 200) }
      teaser_image { url(alias: "medium") width(alias: "medium") height(alias: "medium") alt } authors { name url } } }
  }
}`;

export async function blogPage(parent, page = 1, perPage = 10) {
  const res = await fetch(`${EXP}/api/graphql`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ query: QUERY, variables: { parent, limit: perPage, offset: (page - 1) * perPage } }),
  });
  const { data, errors } = await res.json();
  if (errors) throw new Error(errors[0].extensions?.code + ': ' + errors[0].message);
  const { totalCount, nodes } = data.children;
  return { items: nodes, page, pages: Math.max(1, Math.ceil(totalCount / perPage)) };
}
```

**SDK:**

```ts
import { createClient } from '@exponentialcms/client';
const client = createClient({ url: process.env.EXP!, siteaccess: 'site' });

type Article = { id: number; name: string; url: string; published: string; teaser_title?: string | null };
export async function blogPage(parent: number, page = 1, perPage = 10) {
  const { children } = await client.request<{ children: { totalCount: number; nodes: Article[] } }>(QUERY,
    { parent, limit: perPage, offset: (page - 1) * perPage });
  return { items: children.nodes, pages: Math.max(1, Math.ceil(children.totalCount / perPage)) };
}
```

Hinweise: `depth: 10` findet auch Artikel in Unterordnern (die Antwort trägt das Tag `p<parent>`; leeren Sie es bei
jeder Änderung darunter). Für „Mehr laden“-Schaltflächen verwenden Sie `first`/`after` (Rezept 15).

## 2. Eine Seite über ihre URL (Catch-all-Route)

**Ziel:** eine Route `/*`, die den Inhalt, der unter dem Pfad liegt, je nach Klasse rendert.

```graphql
query PageByAlias($alias: String!) {
  node(urlAlias: $alias) {
    id name classIdentifier url language
    location { id pathString }
    ... on ng_article { title full_intro { html } body { html } image { url(alias: "large") alt } }
    ... on ng_landing_page { title full_intro { html } }
    ... on ng_category { title }
  }
}
```

```ts
// Express (jeder Router funktioniert genauso)
import express from 'express';
import { createClient } from '@exponentialcms/client';

const client = createClient({ url: process.env.EXP!, siteaccess: 'site' });
const app = express();
app.get('*', async (req, res) => {
  const alias = decodeURIComponent(req.path.replace(/^\/+|\/+$/g, ''));   // '' ist die Startseite
  const { node } = await client.request<{ node: { classIdentifier: string; name: string } | null }>(PAGE_QUERY, { alias });
  if (!node) return res.status(404).send('Not found');
  res.send(render(node));          // ein Template anhand von node.classIdentifier wählen
});
app.listen(3000);
```

Hinweise: Ein Alias, den der Benutzer nicht lesen darf, liefert `null` wie ein fehlender: Senden Sie in beiden Fällen
404. Aliase sind die des Siteaccess, der antwortet. Die `url` der Antwort ist die kanonische Adresse: Leiten Sie um, wenn
die Anfrage eine andere verwendet hat.

## 3. Ein Navigationsmenü

**Ziel:** die Seiten der obersten Ebene und ihre Kinder, in der Reihenfolge, die Redakteure festgelegt haben (Priorität).

```graphql
query Menu($root: Int!) {
  children(parentId: $root, classes: ["ng_category", "ng_landing_page"], sortField: PRIORITY, sortOrder: ASC, limit: 12) {
    nodes {
      name url location { id }
      children(classes: ["ng_category", "ng_landing_page"], sortField: PRIORITY, sortOrder: ASC, limit: 12) {
        nodes { name url }
      }
    }
  }
}
```

```ts
const { siteaccess } = await client.request<{ siteaccess: { rootNodeId: number } }>('{ siteaccess { rootNodeId } }');
const { children } = await client.request<{ children: { nodes: { name: string; url: string; children: { nodes: { name: string; url: string }[] } }[] } }>(
  MENU_QUERY, { root: siteaccess.rootNodeId });
const menu = children.nodes.map((n) => ({ label: n.name, href: n.url, items: n.children.nodes.map((c) => ({ label: c.name, href: c.url })) }));
```

Hinweise: Die Komplexität ist 12 × (Felder + 12 × Felder): weit unter 1000. Speichern Sie sie als gespeicherte Abfrage
(`menu`) und cachen Sie sie; ihre Tags sind das `pl` der Wurzel und jeder Seite der obersten Ebene, sodass das
Hinzufügen einer Seite sie leert.

## 4. Breadcrumbs

**Ziel:** der Pfad von der Wurzel der Site bis zur aktuellen Seite.

```ts
// 1. der Pfad der Seite
const { node } = await client.request<{ node: { location: { pathString: string } } | null }>(
  'query($a: String!) { node(urlAlias: $a) { location { pathString } } }', { alias: 'recipes/power-up-smoothie' });
const { siteaccess } = await client.request<{ siteaccess: { rootNodeId: number } }>('{ siteaccess { rootNodeId } }');

// 2. jeder Knoten des Pfads ab der Wurzel der Site, in einer Anfrage mit Aliasen
const ids = node!.location.pathString.split('/').filter(Boolean).map(Number);
const fromRoot = ids.slice(ids.indexOf(siteaccess.rootNodeId));
const query = `{ ${fromRoot.map((id, i) => `n${i}: node(id: ${id}) { name url }`).join(' ')} }`;
const data = await client.request<Record<string, { name: string; url: string } | null>>(query);
const crumbs = fromRoot.map((_, i) => data[`n${i}`]).filter(Boolean);
```

Hinweise: Knoten, die der Besucher nicht lesen darf, sind `null` und werden weggelassen. Die IDs sind Ganzzahlen aus der
API, daher ist das Zusammensetzen des Abfrage-Strings hier sicher; setzen Sie nie Benutzereingaben in einen
Abfrage-String: Verwenden Sie Variablen.

## 5. Responsive Bilder mit Bildaliasen

**Ziel:** ein `<img>` mit `srcset`, `width` und `height` aus den Bildaliasen von `image.ini`.

```graphql
query Hero($alias: String!) {
  node(urlAlias: $alias) {
    ... on ng_article {
      image { alt variations(aliases: ["small", "medium", "large"]) { alias url width height } }
    }
  }
}
```

```ts
import { imageAttributes } from '@exponentialcms/client';

const { node } = await client.request<any>(HERO_QUERY, { alias: 'fitness/ten-minutes-a-day' });
const attrs = imageAttributes(node.image, 'medium', { srcSetAliases: ['small', 'medium', 'large'], sizes: '(min-width: 800px) 50vw, 100vw' });
// attrs: { src, width, height, alt, srcset, sizes } -> <img {...attrs} loading="lazy">
```

Ohne das SDK:

```js
function img(image, sizes = '100vw') {
  if (!image) return '';
  const v = image.variations.filter((x) => x.url && x.width);
  const main = v.find((x) => x.alias === 'medium') ?? v[0];
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const srcset = v.map((x) => `${esc(x.url)} ${x.width}w`).join(', ');
  return `<img src="${esc(main.url)}" width="${main.width}" height="${main.height}" alt="${esc(image.alt ?? '')}" srcset="${srcset}" sizes="${sizes}" loading="lazy">`;
}
```

Hinweise: Aliase werden bei der ersten Anfrage erzeugt; um eine langsame erste Ansicht zu vermeiden, lassen Sie die
Job-Warteschlange sie nach dem Veröffentlichen erzeugen (`image.alias.generate`). Verwenden Sie die URLs so, wie sie
geliefert werden (sie können signiert sein). Fügen Sie eigene Aliase in `image.ini` hinzu und nennen Sie sie in
`ImageAliasList[]`, um sie zu den Standard-`variations` zu machen.

## 6. Rich Text rendern

**Ziel:** Rich Text sicher anzeigen.

```graphql
query Body($alias: String!) { node(urlAlias: $alias) { ... on ng_article { body { html text xml } } } }
```

| Bedarf | Verwenden Sie |
|---|---|
| das eigene Markup der Site ist in Ordnung | `html` (gerendert von den Templates des Siteaccess) |
| volle Kontrolle (ein Designsystem, eine native App) | `xml` mit [@exponentialcms/richtext](https://github.com/se7enxweb/exponentialcms-richtext#readme) (in einen Baum parsen, HTML, Text oder Markdown mit eigenen Link- und Embed-Handlern rendern) |
| Meta-Beschreibung, Suchausschnitt, Sprachausgabe | `text` oder `excerpt(length:)` |

```tsx
// React: html so, wie es ist (es stammt von Ihren eigenen Redakteuren; bereinigen Sie es, wenn andere Quellen Rich Text schreiben können)
export function Body({ html }: { html: string | null }) {
  return html ? <div className="rich-text" dangerouslySetInnerHTML={{ __html: html }} /> : null;
}
```

Hinweise: Links in `html` sind Site-Adressen des antwortenden Siteaccess; schreiben Sie sie auf die Routen Ihres
Frontends um, wenn sie sich unterscheiden (oder rendern Sie aus `xml`).

## 7. Eine Suchseite

**Ziel:** ein Suchfeld mit Seitenumbruch.

```graphql
query Search($q: String!, $after: String) {
  search(text: $q, classes: ["ng_article", "ng_recipe"], first: 10, after: $after) {
    totalCount
    nodes { name url classIdentifier ... on ng_article { teaser_intro { excerpt(length: 160) } } }
    pageInfo { hasNextPage endCursor }
  }
}
```

```ts
export async function search(q: string, after: string | null = null) {
  if (q.trim().length < 2) return { totalCount: 0, nodes: [], pageInfo: { hasNextPage: false, endCursor: null } };
  const { search } = await client.request<any>(SEARCH_QUERY, { q, after });
  return search;
}
// GET /search?q=smoothie&after=ZXhwOjk=
```

Hinweise: `text` wird so, wie der Besucher es eingegeben hat, an die Suchmaschine der Installation übergeben, als
Variable (nie in die Abfrage hineinverkettet). Facetten brauchen Solr (`facets: ["class"]`). Suchantworten tragen das
Tag `dq`: Cachen Sie sie nur kurz oder leeren Sie `dq` bei jedem Ereignis.

## 8. Ein Kontaktformular, das Inhalte anlegt

**Ziel:** die Nachricht eines Besuchers als Inhalt gespeichert, ohne einen Schreibschlüssel preiszugeben.

**Einmalig, auf dem Server:** eine Klasse `contact_message` (`ezstring` name, `ezemail` email, `eztext` message), ein
Ordner „Messages“ (etwa Knoten 5012) in einer Sektion, die die Öffentlichkeit nicht lesen kann, ein Benutzer
`form-writer`, dessen Rolle nur `content/create` von `contact_message` unterhalb dieses Ordners und `content/read` dort
erlaubt, und ein Schlüssel dafür:

```bash
./console exp:graphql:keys --create --for=form-writer --name='Contact form' --scope=graphql:read,graphql:write --days=365 --apply
```

**Die Serverroute des Frontends** (der Schlüssel erreicht nie den Browser):

```ts
import { apiKey, createClient, ExponentialGraphQLError } from '@exponentialcms/client';
const writer = createClient({ url: process.env.EXP!, auth: apiKey(process.env.EXPONENTIAL_WRITE_KEY!) });

export async function POST(request: Request) {
  const form = await request.formData();
  const name = String(form.get('name') ?? '').slice(0, 200);
  const email = String(form.get('email') ?? '').slice(0, 200);
  const message = String(form.get('message') ?? '').slice(0, 5000);
  if (!name || !email.includes('@') || !message) return new Response('Please fill in every field.', { status: 400 });
  try {
    await writer.request(
      `mutation($f: [FieldInput!]!) { createContent(parentId: 5012, classIdentifier: "contact_message", fields: $f) { status } }`,
      { f: [{ identifier: 'name', value: name }, { identifier: 'email', value: email }, { identifier: 'message', value: message }] },
    );
  } catch (e) {
    if (e instanceof ExponentialGraphQLError && e.hasCode('BAD_USER_INPUT')) return new Response('Invalid input.', { status: 400 });
    throw e;
  }
  return Response.redirect(new URL('/contact/thanks', request.url), 303);
}
```

Hinweise: Fügen Sie in dieser Route Ihren eigenen Spamschutz hinzu (ein Captcha, ein Ratenlimit je Besucher). Workflows
der Klasse laufen wie gewohnt (eine Benachrichtigung an Redakteure). Eine Alternative ohne Server:
`AnonymousMutations=enabled` auf einem eigenen Siteaccess, dessen Rolle *Anonymous* dort nur `contact_message` anlegen
darf; dann ist die Richtlinie der einzige Schutz.

## 9. Entwurfsvorschau im Frontend

**Ziel:** Ein Redakteur klickt auf „Vorschau“ und sieht den Entwurf, vom Frontend gerendert.

1. **Ein Token erzeugen** (serverseitig, mit einem Schlüssel, dessen Besitzer Entwürfe lesen darf, oder aus dem eigenen
   Werkzeug eines Redakteurs):

   ```graphql
   mutation($id: Int!, $version: Int) { createPreviewToken(id: $id, version: $version, ttl: 1800) { token expires } }
   ```

2. **Die Vorschau-Routen** (SDK, jedes Framework mit Web Requests):

   ```ts
   import { createClient, createPreviewHandler, createPreviewExitHandler, previewTokenFromRequest } from '@exponentialcms/client';
   const client = createClient({ url: process.env.EXP! });
   export const preview = createPreviewHandler({ client, secure: true });   // GET /api/preview?token=...&to=/fitness/ten-minutes-a-day
   export const exitPreview = createPreviewExitHandler();                     // GET /api/preview/exit?to=/
   ```

3. **Den Entwurf rendern**, solange das Cookie vorhanden ist:

   ```ts
   const token = previewTokenFromRequest(request);
   const page = token
     ? (await client.request<any>('query($t: String!) { preview(token: $t) { name ... on ng_article { title body { html } } } }', { t: token })).preview
     : (await client.request<any>(PAGE_QUERY, { alias })).node;
   // Vorschau-Antworten mit Cache-Control: private, no-store senden (makePrivate(headers))
   ```

Hinweise: Das Token liest eine Version in einer Sprache, bis es abläuft, ohne Anmeldung: Behandeln Sie die
Vorschau-URL wie ein Passwort. Cachen Sie Vorschauseiten nie in einem gemeinsam genutzten Cache (`makePrivate()`). Das
Rotieren des geheimen Schlüssels der Installation beendet jedes Token.

## 10. Verwandte Inhalte und Autoren

```graphql
query Article($alias: String!) {
  node(urlAlias: $alias) {
    name
    ... on ng_article {
      authors { name url ... on ng_article { teaser_image { url(alias: "small") } } }
      related_content { name url classIdentifier ... on ng_recipe { teaser_image { url(alias: "small") alt } } }
    }
  }
}
```

Hinweise: Relationen, die der Besucher nicht lesen darf, werden weggelassen. Sie werden gebündelt abgerufen, sodass
eine Liste von 50 Artikeln mit ihren verwandten Inhalten eine Handvoll Datenbankabfragen kostet. Verwenden Sie
Inline-Fragmente je Klasse der verwandten Elemente.

## 11. Tag-Seiten

**Ziel:** `/tags/<path>` listet Inhalte auf, die mit einem Tag versehen sind (eztags aktiv).

```graphql
query TagPage($path: String!, $after: String) {
  tag(path: $path) {
    keyword url childrenCount
    children(limit: 20) { keyword url }
    content(first: 20, after: $after, classes: ["ng_article", "ng_recipe"]) {
      totalCount nodes { name url } pageInfo { hasNextPage endCursor }
    }
  }
}
```

```ts
const { tag } = await client.request<any>(TAG_QUERY, { path: 'food/pasta', after: null });
if (!tag) return notFound();
```

Hinweise: `content` schließt Inhalte ein, die mit einem Synonym versehen sind. Eine Tag-Wolke: `tags(parentId: 0,
limit: 50) { keyword url childrenCount }`.

## 12. Seiten des Page Builders (Layouts)

**Ziel:** eine mit Exponential Layouts erstellte Seite in Ihrem eigenen Frontend rendern.

```graphql
query LayoutPage($alias: String!) {
  layout(urlAlias: $alias) {
    name type
    zones {
      identifier
      blocks {
        definition viewType itemViewType name position
        parameters { name value }
        collectionType
        items { name url ... on ng_article { teaser_image { url(alias: "medium") alt } } }
        children { definition viewType parameters { name value } items { name url } }
      }
    }
  }
}
```

```ts
const { layout } = await client.request<any>(LAYOUT_QUERY, { alias: '' });   // '' die Startseite
const components: Record<string, (block: any) => string> = {
  title: (b) => `<h2>${escapeHtml(b.parameters.find((p: any) => p.name === 'title')?.value ?? '')}</h2>`,
  list: (b) => `<ul>${b.items.map((i: any) => `<li><a href="${escapeHtml(i.url)}">${escapeHtml(i.name)}</a></li>`).join('')}</ul>`,
};
const html = layout.zones.map((z: any) => z.blocks.map((b: any) => (components[b.definition] ?? (() => ''))(b)).join('')).join('');
```

Hinweise: `items` sind die von Hand platzierten Elemente oder bei einer **dynamischen** Sammlung
(`collectionType: "dynamic"`) das Ergebnis ihrer Abfrage, so wie die klassische Seite sie rendert (Offset, Limit und
angeheftete Elemente, so wie der Leser sie lesen darf; die Antwort trägt dann den Tag `dq`). Die Abfrage läuft für die Seite von `urlAlias`, also antworten Sammlungen, die der
Seite folgen (ihre Kinder, ohne sie selbst, ihr Thema), wie auf der Seite; `totalCount` nennt die Zahl aller Einträge
zum Blättern. Versehen Sie die Seite mit den Tags der Antwort (`lay<id>` des Layouts und der
geteilten Layouts, die es zeigt) und leeren Sie sie beim Ereignis `layout.publish`; der Entwurf eines Layouts, seine
Blöcke und eine Layout-Vorschau stehen auf
[der GraphQL-Seite](../funktionen/6.0/graphql.md#layouts-ändern-entwürfe-blöcke-veröffentlichen).

## 13. Ein Sprachumschalter

**Ziel:** auf jeder Seite Links zum selben Inhalt in den anderen Sprachen.

**Einrichtung:** ein Siteaccess je Sprache (`site` Englisch, `site_de` Deutsch), jeder mit seinen Sprachen und
URL-Aliasen.

```ts
const SITEACCESSES = [{ code: 'eng-GB', siteaccess: 'site', label: 'English' }, { code: 'ger-DE', siteaccess: 'site_de', label: 'Deutsch' }];

export async function languageLinks(objectId: number) {
  const { content } = await client.request<{ content: { languages: string[] } | null }>(
    'query($id: Int!) { content(id: $id) { languages } }', { id: objectId });
  const available = new Set(content?.languages ?? []);
  return Promise.all(SITEACCESSES.filter((s) => available.has(s.code)).map(async (s) => {
    const data = await client.with({ siteaccess: s.siteaccess }).request<{ content: { url: string } | null }>(
      'query($id: Int!) { content(id: $id) { url } }', { id: objectId });
    return { label: s.label, href: data.content?.url ?? null, hreflang: s.code };
  }));
}
```

Hinweise: `client.with({ siteaccess })` sendet `X-Siteaccess`, sodass `url` die Adresse in diesem Siteaccess ist (sein
Host oder Präfix und seine Aliase). Stattdessen ein Siteaccess mit mehreren Sprachen: Lesen Sie mit `language:` und
bauen Sie URLs auf Ihre eigene Weise. Fügen Sie `<link rel="alternate" hreflang>` aus denselben Daten hinzu.

## 14. Multisite: ein Frontend, mehrere Siteaccesses

**Ziel:** Ein Deployment bedient `brand-a.example` und `brand-b.example`, jedes mit eigenem Siteaccess und eigenem Baum.

```ts
import { createClient } from '@exponentialcms/client';

const SITES: Record<string, { siteaccess: string }> = {
  'brand-a.example': { siteaccess: 'brand_a' },
  'brand-b.example': { siteaccess: 'brand_b' },
};
const base = createClient({ url: process.env.EXP!, auth: undefined });

export function clientFor(host: string) {
  const site = SITES[host];
  if (!site) throw new Error(`unknown site ${host}`);
  return base.with({ siteaccess: site.siteaccess });
}
// in einem Request-Handler: const client = clientFor(request.headers.get('host')!); const root = (await client.request('{ siteaccess { rootNodeId } }')).siteaccess.rootNodeId;
```

Hinweise: Jeder Siteaccess hat seinen eigenen Wurzelknoten, seine Sprachen, Aliase und anonymen Rechte; der
Antwort-Cache bildet seine Schlüssel je Siteaccess. Ein auf Siteaccesses beschränkter Schlüssel
(`--key-siteaccess=brand_a,brand_b`) kann nur diese lesen. Webhooks je Site: `SiteAccessList[]=brand_a` an einem
eigenen Endpunkt, sodass jede Site nur ihre eigenen Seiten leert. Versehen Sie CDN-Tags je Site mit einem Präfix
(Rezept 19).

## 15. Eine statische Site: jede Seite durchlaufen

**Ziel:** zur Build-Zeit jede Seite der Site einmal abrufen.

```ts
import { apiKey, createClient } from '@exponentialcms/client';
const client = createClient({ url: process.env.EXP!, auth: apiKey(process.env.EXPONENTIAL_API_KEY!), siteaccess: 'site' });

const WALK = `query Walk($root: Int!, $after: String) {
  children(parentId: $root, depth: 20, first: 100, after: $after, sortField: NODE_ID) {
    totalCount
    nodes { id remoteId name classIdentifier url urlAlias modified location { id parentId } }
    pageInfo { hasNextPage endCursor }
  }
}`;

export async function allPages() {
  const { siteaccess } = await client.request<{ siteaccess: { rootNodeId: number } }>('{ siteaccess { rootNodeId } }');
  const seen = new Map<number, any>();
  let after: string | null = null;
  do {
    const { children } = await client.request<any>(WALK, { root: siteaccess.rootNodeId, after });
    for (const n of children.nodes) seen.set(n.location.id, n);
    after = children.pageInfo.hasNextPage ? children.pageInfo.endCursor : null;
  } while (after);
  return [...seen.values()];
}
```

Hinweise: `NODE_ID` hält den Durchlauf stabil, während Redakteure veröffentlichen (neue Inhalte landen am Ende);
entfernen Sie Duplikate anhand der Knoten-ID. 100 pro Seite ist `MaxListLimit`. Ein Durchlauf von 20 000 Seiten sind
200 Anfragen: innerhalb der Standard-Ratenlimits; der Client wartet bei `429` von selbst. Rufen Sie dann die
vollständigen Felder jeder Seite nach Klasse ab, oder nehmen Sie sie mit Inline-Fragmenten in den Durchlauf auf (achten
Sie auf die Komplexität).

## 16. Eine XML-Sitemap

```graphql
query Sitemap($root: Int!, $after: String) {
  children(parentId: $root, depth: 20, first: 100, after: $after, sortField: NODE_ID) {
    nodes {
      url modified
      ... on ng_article { metadata { sitemapUse priority change } }
      ... on ng_landing_page { metadata { sitemapUse priority change } }
    }
    pageInfo { hasNextPage endCursor }
  }
}
```

```ts
export async function sitemapXml(root: number) {
  const urls: string[] = [];
  let after: string | null = null;
  const esc = (s: string) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  do {
    const { children } = await client.request<any>(SITEMAP_QUERY, { root, after });
    for (const n of children.nodes) {
      if (!n.url || n.metadata?.sitemapUse === false) continue;
      urls.push(`<url><loc>${esc(n.url)}</loc>${n.modified ? `<lastmod>${n.modified}</lastmod>` : ''}` +
        `${n.metadata?.change ? `<changefreq>${esc(n.metadata.change)}</changefreq>` : ''}` +
        `${n.metadata?.priority ? `<priority>${esc(n.metadata.priority)}</priority>` : ''}</url>`);
    }
    after = children.pageInfo.hasNextPage ? children.pageInfo.endCursor : null;
  } while (after);
  return `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${urls.join('')}</urlset>`;
}
```

Hinweise: Führen Sie es anonym aus (nur öffentliche Inhalte gehören in eine Sitemap) oder mit einem Leseschlüssel,
dessen Besitzer genau die öffentlichen Inhalte liest. Teilen Sie bei 50 000 URLs pro Datei auf. `modified` ist ISO 8601
mit Offset, was Sitemaps akzeptieren.

## 17. Eine statische Site bei Webhooks neu bauen

**Ziel:** Ein statischer Host (Netlify, Vercel, Cloudflare Pages, Ihre CI) baut nach Inhaltsänderungen neu, höchstens
einmal alle paar Minuten.

**Server:**

```bash
./console exp:graphql:webhooks --add=static --url=https://hooks.example.com/exponential-rebuild \
    --events=publish,update,trash,delete,move,hide,reveal --siteaccess=site --apply
```

**Ein kleiner Empfänger**, der Ereignisse gebündelt an den Build-Hook weitergibt (Node.js 20+, keine Abhängigkeiten
außer dem SDK):

```ts
import { createServer } from 'node:http';
import { verifyWebhook } from '@exponentialcms/client';

const SECRET = process.env.EXPONENTIAL_WEBHOOK_SECRET!;
const BUILD_HOOK = process.env.BUILD_HOOK_URL!;          // der Build-Hook des Hosts
const QUIET_MS = 120_000;                                // 2 Minuten nach der letzten Änderung bauen
let timer: NodeJS.Timeout | null = null;

createServer(async (req, res) => {
  if (req.method !== 'POST') { res.writeHead(405).end(); return; }
  const chunks: Buffer[] = [];
  for await (const c of req) chunks.push(c as Buffer);
  const body = Buffer.concat(chunks);
  const check = await verifyWebhook({ secret: SECRET, timestamp: req.headers['x-exponential-timestamp'] as string,
    signature: req.headers['x-exponential-signature'] as string, body: new Uint8Array(body) });
  if (!check.ok) { res.writeHead(401).end(check.reason); return; }
  res.writeHead(204).end();
  if (req.headers['x-exponential-event'] === 'ping') return;
  if (timer) clearTimeout(timer);
  timer = setTimeout(async () => { timer = null; await fetch(BUILD_HOOK, { method: 'POST' }); }, QUIET_MS);
}).listen(8787);
```

Hinweise: Eine Migration mit `events: summary` sendet ein Ereignis für Tausende von Änderungen. Wenn der Build-Host
selbst eine HMAC prüfen kann, richten Sie den Webhook direkt auf ihn; die meisten Build-Hooks können das nicht, daher
prüft dieser Empfänger sie.

## 18. Next.js: nach Cache-Tags revalidieren

**Ziel:** Seiten werden von Next.js gecacht und genau dann verworfen, wenn sich ihr Inhalt ändert.

```ts
// lib/exponential.ts
import { apiKey, createClient } from '@exponentialcms/client';
export const client = createClient({ url: process.env.EXP!, auth: apiKey(process.env.EXPONENTIAL_API_KEY!), siteaccess: 'site' });

// app/[[...path]]/page.tsx
import { unstable_cache } from 'next/cache';
import { client } from '@/lib/exponential';

async function load(alias: string) {
  const result = await client.execute<any>(PAGE_QUERY, { alias });
  return { node: result.data.node, tags: result.cacheTags };
}
export default async function Page({ params }: { params: Promise<{ path?: string[] }> }) {
  const alias = ((await params).path ?? []).join('/');
  const first = await load(alias);                                   // die Tags einmal ermitteln
  const cached = unstable_cache(() => load(alias), ['page', alias], { tags: first.tags });
  const { node } = await cached();
  if (!node) return <h1>Not found</h1>;
  return <article><h1>{node.name}</h1></article>;
}

// app/api/revalidate/route.ts
import { revalidateTag } from 'next/cache';
import { createWebhookReceiver, webhookResponse } from '@exponentialcms/client';
const receive = createWebhookReceiver({
  secret: process.env.EXPONENTIAL_WEBHOOK_SECRET!,
  invalidate: (tags) => { for (const tag of tags) revalidateTag(tag); },   // tagsForEvent(): c, l, pl, p der Pfade, dq
});
export async function POST(request: Request) { return webhookResponse(await receive(request)); }
```

Hinweise: [@exponentialcms/next](https://github.com/se7enxweb/exponentialcms-next#readme) verpackt dieses Muster (Tags für
gecachte Funktionen, die Webhook-Route, Vorschauen). Die Tags eines Ereignisses enthalten `p<ancestor>` der Pfade des
Inhalts und `dq`, sodass auch Teilbaumlisten und Suchseiten neu validiert werden.

## 19. Ein CDN nach Tag leeren

**Ziel:** Im CDN gecachte HTML-Seiten tragen die Tags der Antworten, die sie verwendet haben; Webhooks leeren sie.

```ts
import { applyCacheTags, createWebhookReceiver, webhookResponse } from '@exponentialcms/client';

// beim Rendern einer Seite
const headers = new Headers({ 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'public, s-maxage=86400' });
applyCacheTags(headers, page.cacheTags, { cdn: 'cloudflare', prefix: 'site1-' });
applyCacheTags(headers, menu.cacheTags, { cdn: 'cloudflare', prefix: 'site1-' });   // zu einem Cache-Tag-Header zusammengeführt

// die Webhook-Route
const receive = createWebhookReceiver({
  secret: process.env.EXPONENTIAL_WEBHOOK_SECRET!,
  tagPrefix: 'site1-',
  invalidate: async (tags) => {
    for (let i = 0; i < tags.length; i += 30) {
      const res = await fetch(`https://api.cloudflare.com/client/v4/zones/${process.env.CF_ZONE}/purge_cache`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${process.env.CF_TOKEN}`, 'Content-Type': 'application/json' },
        body: JSON.stringify({ tags: tags.slice(i, i + 30) }),
      });
      if (!res.ok) throw new Error(`purge ${res.status}`);              // der Webhook wird wiederholt
    }
  },
});
export async function POST(request: Request) { return webhookResponse(await receive(request)); }
```

Hinweise: `applyCacheTags` lässt private Antworten und Antworten außerhalb von 2xx ohne Tags und behandelt einen
Überlauf (zu viele Tags), indem es die Seite `no-store` macht. Ein Werfen in `invalidate` beantwortet die Anfrage mit
einem Fehler, sodass die Installation die Zustellung wiederholt. Andere CDNs: die Option `cdn` (`fastly`, `netlify`,
`akamai`) und deren Purge-APIs.

## 20. Ein Suchindex aus Webhooks mit Abfrage-Nutzdaten

**Ziel:** Eine externe Suchmaschine (Meilisearch, Elasticsearch, Algolia) hält jeden Artikel; jede Änderung kommt mit
dem vollständigen Dokument an.

**Die Abfrage** (`queries/article_for_index.graphql`):

```graphql
query ArticleForIndex($objectId: Int!, $language: String) {
  content(id: $objectId, language: $language) {
    id remoteId name url published modified language languages
    location { pathString }
    ... on ng_article { title teaser_intro { text } body { text } tags { keyword } }
  }
}
```

**Server:**

```bash
./console exp:graphql:persist queries/article_for_index.graphql --apply
./console exp:graphql:webhooks --add=search --url=https://indexer.example.com/hook --payload=query \
    --query=article_for_index --as=indexer --classes=ng_article --events=publish,update,trash,delete,move,hide,reveal --apply
```

**Empfänger** (PHP):

```php
<?php
$secret = getenv( 'EXPONENTIAL_WEBHOOK_SECRET' );
$body = file_get_contents( 'php://input' );
$ts = $_SERVER['HTTP_X_EXPONENTIAL_TIMESTAMP'] ?? '';
if ( !ctype_digit( $ts ) || abs( time() - (int)$ts ) > 300
     || !hash_equals( 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $body, $secret ), $_SERVER['HTTP_X_EXPONENTIAL_SIGNATURE'] ?? '' ) )
{
    http_response_code( 401 );
    exit;
}
$payload = json_decode( $body, true );
$event = $payload['extensions']['event'];
$doc = $payload['data']['content'] ?? null;
$index = 'https://search.example.com/indexes/articles/documents';
if ( $doc === null || in_array( $event['event'], array( 'trash', 'delete' ), true ) )
    $request = array( 'DELETE', $index . '/' . rawurlencode( (string)$event['objectId'] ), null );
else
    $request = array( 'POST', $index, json_encode( array( array(
        'id' => $doc['id'], 'title' => $doc['title'] ?? $doc['name'], 'url' => $doc['url'], 'text' => $doc['body']['text'] ?? '',
        'tags' => array_column( $doc['tags'] ?? array(), 'keyword' ), 'published' => $doc['published'] ) ) ) );
$ch = curl_init( $request[1] );
curl_setopt_array( $ch, array( CURLOPT_CUSTOMREQUEST => $request[0], CURLOPT_POSTFIELDS => $request[2], CURLOPT_RETURNTRANSFER => true,
                               CURLOPT_HTTPHEADER => array( 'Content-Type: application/json', 'Authorization: Bearer ' . getenv( 'SEARCH_KEY' ) ) ) );
curl_exec( $ch );
$status = curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
http_response_code( $status >= 200 && $status < 300 ? 204 : 502 );     // 502: Exponential wiederholt
```

Hinweise: Die Abfrage läuft als `indexer` (ein Benutzer, der nur liest): Was er nicht lesen darf, kommt als `null` an
und wird aus dem Index entfernt, sodass verborgene oder eingeschränkte Inhalte nie in die öffentliche Suche gelangen.
Befüllen Sie den Index einmal mit einem Durchlauf (Rezept 15). `location { pathString }` liefert die Vorfahren für
Teilbaum-Facetten.

## 21. Live-Aktualisierungen im Browser

**Ziel:** Ein Hinweis „neue Artikel“ erscheint ohne Neuladen.

**Server:** Erlauben Sie anonyme Subscriptions auf dem öffentlichen Siteaccess (jeder offene Tab hält einen
PHP-Prozess: dimensionieren Sie `MaxSubscriptions`), oder abonnieren Sie von Ihrem eigenen Server aus und verteilen Sie
weiter:

```ini
# settings/siteaccess/site/graphql.ini.append.php
[GraphQLSettings]
AnonymousSubscriptions=enabled
MaxSubscriptionsPerAddress=3
```

**Browser:**

```html
<span id="badge" hidden></span>
<script type="module">
  const url = new URL('https://www.example.com/api/graphql/subscribe');
  url.searchParams.set('query', 'subscription { contentPublished(classes: ["ng_article"]) { event objectId content { name url } } }');
  const source = new EventSource(url);
  let count = 0;
  source.addEventListener('next', (e) => {
    const { data } = JSON.parse(e.data);
    if (data?.contentPublished?.event !== 'publish') return;      // nur neue Artikel, keine Bearbeitungen
    document.getElementById('badge').textContent = `${++count} new`;
    document.getElementById('badge').hidden = false;
  });
</script>
```

Hinweise: `EventSource` verbindet sich mit `Last-Event-ID` von selbst neu. Für angemeldete Subscriptions verwenden Sie
`client.subscribe()` des SDK (es sendet Header, was `EventSource` nicht kann). CORS muss den Origin der Seite erlauben.
Hinter nginx sendet die API `X-Accel-Buffering: no`; prüfen Sie, dass andere Proxys nicht puffern.

## 22. Gespeicherte Abfragen im Deployment

**Ziel:** Das Frontend liefert `.graphql`-Dateien aus; das Deployment speichert sie; die Produktion akzeptiert von
anonymen Besuchern nichts anderes.

```
front-end/queries/
  menu.graphql
  page.graphql
  article-list.graphql
```

```bash
# auf dem Server, als Teil des Deployments des Frontends (oder per ssh aus der CI)
./console exp:graphql:persist /srv/front-end/queries/ --siteaccess=site            # nur prüfen; Exit 1, wenn eine nicht passt
./console exp:graphql:persist /srv/front-end/queries/ --siteaccess=site --apply    # speichern
```

```ini
# settings/siteaccess/site/graphql.ini.append.php
[GraphQLSettings]
PersistedQueriesOnly=anonymous
```

```ts
const menu = await client.persisted('menu');                         // GET /api/graphql?id=menu
const list = await client.persisted('article-list', { limit: 10, offset: 0 });
```

Hinweise: Die Namen sind die Dateinamen ohne `.graphql`. Speichern Sie, bevor das neue Frontend live geht (alte und
neue Abfragen können nebeneinander bestehen: Namen sind unabhängig). Entfernen Sie ausgemusterte mit
`--remove=<name> --apply`. Eine Erweiterung kann Abfragen in einem Verzeichnis von `PersistedQueryDirectoryList[]`
mitliefern (nur lesend, kein Speichern nötig).

## 23. Inhalte idempotent importieren

**Ziel:** jede Nacht Produkte aus einer CSV-Datei ohne Duplikate importieren.

```ts
import { readFile } from 'node:fs/promises';
import { apiKey, createClient, ExponentialGraphQLError } from '@exponentialcms/client';

const writer = createClient({ url: process.env.EXP!, auth: apiKey(process.env.EXPONENTIAL_WRITE_KEY!) });
const PARENT = 3100;   // der Produktordner (in echtem Code über den URL-Alias nachschlagen)

for (const line of (await readFile('products.csv', 'utf8')).trim().split('\n').slice(1)) {
  const [sku, title, price] = line.split(';');
  const remoteId = `erp-product-${sku}`;
  const fields = [{ identifier: 'title', value: title }, { identifier: 'price', value: `${price}|1|1` }];
  const { content } = await writer.request<{ content: { id: number } | null }>(
    'query($r: String!) { content(remoteId: $r) { id } }', { r: remoteId });
  try {
    if (content) {
      await writer.request('mutation($id: Int!, $f: [FieldInput!]!) { updateContent(id: $id, fields: $f) { status } }', { id: content.id, f: fields });
    } else {
      await writer.request(
        'mutation($p: Int!, $r: String!, $f: [FieldInput!]!) { createContent(parentId: $p, classIdentifier: "product", remoteId: $r, fields: $f) { status } }',
        { p: PARENT, r: remoteId, f: fields });
    }
  } catch (e) {
    if (e instanceof ExponentialGraphQLError) console.error(sku, e.codes, e.message); else throw e;
  }
}
```

Hinweise: Die aus der Quelle abgeleitete Remote-ID macht den Import idempotent: Ein erneuter Lauf aktualisiert, statt
zu duplizieren, und ein nach einem Timeout wiederholtes Anlegen wird abgelehnt („The remote id ... is taken.“), statt zu
duplizieren. Das Preisformat ist `<price>|<VAT type>|<1 included>` ([Datentypen](datentypen.md#felder-schreiben)). Für
Tausende von Objekten ziehen Sie eine Migration (`exp:migration:*`) mit `events: summary` vor; Mutationen
veröffentlichen eins nach dem anderen, mit Workflows.

## 24. Bilder hochladen

**Ziel:** eine Datei aus einem serverseitigen Skript in die Medienbibliothek hochladen.

```bash
curl -s "$EXP/api/graphql" -H "Authorization: Bearer $EXPONENTIAL_WRITE_KEY" \
  -F operations='{"query":"mutation($file: Upload!, $alt: String) { uploadImage(file: $file, parentId: 51, alt: $alt) { status contentId nodeId } }","variables":{"file":null,"alt":"A green smoothie"}}' \
  -F map='{"0":["variables.file"]}' \
  -F 0=@smoothie.jpg
```

```ts
import { readFile } from 'node:fs/promises';
const file = new Blob([await readFile('smoothie.jpg')], { type: 'image/jpeg' });
const { uploadImage } = await writer.request<any>(
  'mutation($file: Upload!, $alt: String) { uploadImage(file: $file, parentId: 51, alt: $alt) { status contentId } }',
  { file, alt: 'A green smoothie' });
// dann verknüpfen: updateContent(id: <article>, fields: [{ identifier: "related_multimedia", value: "<contentId>" }])
```

Von einem erlaubten Host, ohne vorher herunterzuladen: `uploadFromUrl(url: "https://images.example.com/a.jpg",
parentId: 51)` (nur Hosts aus `UploadFromUrlHostList[]`).

Hinweise: Das Limit ist `MaxUploadSize` sowie die Upload-Limits von PHP. Upload-Prüfungen (`UploadCheckList[]`, ein
Virenscanner) laufen für jede Datei. Browser sollten auf Ihren Server hochladen, nicht mit einem Schreibschlüssel an die
API.

## 25. Ein redaktioneller Workflow mit Objektzuständen

**Ziel:** Ein externes Review-Werkzeug gibt Inhalte frei; nur freigegebene Inhalte sind öffentlich.

**Einrichtung:** eine Zustandsgruppe `review` mit `draft`, `approved`; die Rolle *Anonymous* liest nur Inhalte im
Zustand `review/approved` (eine Zustandseinschränkung auf `content/read`); der Benutzer des Werkzeugs darf in dieser
Gruppe `state/assign`.

```graphql
mutation Approve($id: Int!) { setObjectStates(id: $id, states: ["review/approved"]) { status } }
```

```graphql
query Queue($root: Int!) {
  children(parentId: $root, depth: 20, classes: ["ng_article"], first: 50, sortField: MODIFIED, sortOrder: DESC) {
    nodes { id name modified url }
  }
}
```

Hinweise: Führen Sie die Warteschlangen-Abfrage als Prüfer aus (er sieht jeden Zustand); anonyme Besucher bekommen
freigegebene Inhalte erst, wenn der Zustand gesetzt ist. Zustandsänderungen führen die Operation
`content/updateobjectstate` und ihre Workflows aus. Um freigegebene Inhalte zusätzlich in eine öffentliche Sektion zu
verschieben: `assignSection(nodeId: ..., sectionId: ..., scope: "subtree")`.

## 26. Ein JSON-Feed

**Ziel:** ein JSON Feed (jsonfeed.org) der neuesten Artikel.

```ts
export async function GET() {
  const result = await client.execute<any>(`{
    children(parentId: 2, depth: 10, classes: ["ng_article"], limit: 20, sortField: PUBLISHED, sortOrder: DESC) {
      nodes { id url name published modified ... on ng_article { teaser_intro { text } } }
    }
  }`);
  const feed = {
    version: 'https://jsonfeed.org/version/1.1',
    title: 'Example news',
    home_page_url: 'https://www.example.com/',
    feed_url: 'https://www.example.com/feed.json',
    items: result.data.children.nodes.map((n: any) => ({
      id: String(n.id), url: n.url, title: n.name, summary: n.teaser_intro?.text ?? undefined,
      date_published: n.published, date_modified: n.modified,
    })),
  };
  return new Response(JSON.stringify(feed), { headers: { 'Content-Type': 'application/feed+json', 'Cache-Control': 'public, max-age=300' } });
}
```

Hinweise: Der Kernel liefert auch selbst RSS aus (`rss/feed`); dieses Rezept ist für Frontends gedacht, die ein eigenes
Format wollen.

## 27. Typen aus dem Schema und eine Schemaprüfung in der CI

**Ziel:** TypeScript-Typen je Klasse und ein Build, der fehlschlägt, wenn sich das Schema des Servers geändert hat.

```bash
# das Schema, von der Konsole auf dem Server (oder per angemeldeter Introspection-Anfrage)
./console exp:graphql:schema --siteaccess=site --output=schema.graphql
./console exp:graphql:query '{ siteaccess { schemaHash } }' --format=table
```

```ts
// scripts/check-schema.ts: in der CI vor dem Build ausführen
import { apiKey, createClient } from '@exponentialcms/client';
const client = createClient({ url: process.env.EXP!, auth: apiKey(process.env.EXPONENTIAL_API_KEY!), siteaccess: 'site' });
const expected = (await import('../src/generated/schema-hash.json', { with: { type: 'json' } })).default.hash;
const { schemaHash } = await client.execute('{ __typename }');
if (schemaHash !== expected) {
  console.error(`The schema changed (${expected} -> ${schemaHash}): regenerate the types.`);
  process.exit(1);
}
```

Hinweise: Erzeugen Sie die Typen mit [@exponentialcms/codegen](https://github.com/se7enxweb/exponentialcms-codegen#readme) (es
liest `contentClasses`, was eine angemeldete Anfrage braucht) oder mit graphql-codegen aus `schema.graphql`; schreiben
Sie den Hash daneben. Führen Sie `exp:graphql:persist queries/` (nur prüfen) auf Staging als zweites Gate aus.

## 28. Ein PHP-Client ohne das SDK

**Ziel:** Eine andere PHP-Anwendung (ein Shop, ein CRM) liest Inhalte.

```php
<?php
final class ExponentialClient
{
    public function __construct( private string $endpoint, private ?string $key = null, private ?string $siteaccess = null ) {}

    public function query( string $query, array $variables = [] ): array
    {
        $headers = [ 'Content-Type: application/json', 'Accept-Language: en' ];
        if ( $this->key !== null ) $headers[] = 'Authorization: Bearer ' . $this->key;
        if ( $this->siteaccess !== null ) $headers[] = 'X-Siteaccess: ' . $this->siteaccess;
        for ( $attempt = 1; ; $attempt++ )
        {
            $ch = curl_init( $this->endpoint );
            curl_setopt_array( $ch, [ CURLOPT_POST => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
                                      CURLOPT_TIMEOUT => 30, CURLOPT_HEADER => true,
                                      CURLOPT_POSTFIELDS => json_encode( [ 'query' => $query, 'variables' => (object)$variables ] ) ] );
            $raw = curl_exec( $ch );
            if ( $raw === false ) throw new RuntimeException( curl_error( $ch ) );
            $status = curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
            $head = substr( $raw, 0, curl_getinfo( $ch, CURLINFO_HEADER_SIZE ) );
            $body = substr( $raw, curl_getinfo( $ch, CURLINFO_HEADER_SIZE ) );
            if ( $status === 429 && $attempt < 3 && preg_match( '/^Retry-After:\s*(\d+)/mi', $head, $m ) )
            {
                sleep( min( 30, (int)$m[1] ) );
                continue;
            }
            $answer = json_decode( $body, true );
            if ( !is_array( $answer ) ) throw new RuntimeException( "HTTP $status" );
            if ( !empty( $answer['errors'] ) )
                throw new RuntimeException( $answer['errors'][0]['extensions']['code'] . ': ' . $answer['errors'][0]['message'] );
            return $answer['data'];
        }
    }
}

$client = new ExponentialClient( 'https://www.example.com/api/graphql', getenv( 'EXPONENTIAL_API_KEY' ) ?: null, 'site' );
$data = $client->query( 'query($a: String!) { node(urlAlias: $a) { name url } }', [ 'a' => 'recipes' ] );
echo $data['node']['name'], "\n";
```

## 29. Ein Python-Exportskript

**Ziel:** jedes Rezept in eine CSV-Datei exportieren.

```python
#!/usr/bin/env python3
import csv, os, sys, time
import requests

EXP = os.environ.get('EXP', 'https://www.example.com')
HEADERS = {'Content-Type': 'application/json'}
if os.environ.get('EXPONENTIAL_API_KEY'):
    HEADERS['Authorization'] = 'Bearer ' + os.environ['EXPONENTIAL_API_KEY']

QUERY = '''query Recipes($after: String) {
  children(parentId: 2, depth: 20, classes: ["ng_recipe"], first: 100, after: $after, sortField: NODE_ID) {
    nodes { id remoteId name url published ... on ng_recipe { title } }
    pageInfo { hasNextPage endCursor }
  }
}'''

def graphql(query, variables):
    for attempt in range(5):
        r = requests.post(f'{EXP}/api/graphql', json={'query': query, 'variables': variables}, headers=HEADERS, timeout=30)
        if r.status_code == 429:
            time.sleep(int(r.headers.get('Retry-After', '5')))
            continue
        answer = r.json()
        if answer.get('errors'):
            sys.exit(f"{answer['errors'][0]['extensions']['code']}: {answer['errors'][0]['message']}")
        return answer['data']
    sys.exit('rate limited')

writer = csv.writer(sys.stdout)
writer.writerow(['id', 'remote_id', 'title', 'url', 'published'])
after = None
while True:
    page = graphql(QUERY, {'after': after})['children']
    for n in page['nodes']:
        writer.writerow([n['id'], n['remoteId'], n.get('title') or n['name'], n['url'], n['published']])
    if not page['pageInfo']['hasNextPage']:
        break
    after = page['pageInfo']['endCursor']
```

```bash
EXP=https://www.example.com python3 export_recipes.py > recipes.csv
```

## 30. Robuste Clients: Wiederholungen, Timeouts und Fehlerbehandlung

**Ziel:** ein Client, der Ratenlimits, Deployments und kurze Netzwerkaussetzer übersteht und andernfalls klar
fehlschlägt.

```ts
import {
  createClient, apiKey, ExponentialGraphQLError, ExponentialRateLimitError, ExponentialShieldChallengeError,
  ExponentialHttpError, ExponentialNetworkError, ExponentialTimeoutError,
} from '@exponentialcms/client';

export const client = createClient({
  url: process.env.EXP!,
  auth: apiKey(process.env.EXPONENTIAL_API_KEY!),
  siteaccess: 'site',
  timeoutMs: 10_000,
  retry: { attempts: 4, baseDelayMs: 250, maxDelayMs: 8_000, retryMutations: false },
  middleware: [{
    onResponse: ({ status, headers, durationMs }) => { if (status >= 500) console.warn('exponential', status, durationMs, headers.get('X-Request-Id')); },
  }],
});

export async function safeRequest<T>(query: string, variables?: Record<string, unknown>): Promise<T | null> {
  try {
    return await client.request<T>(query, variables);
  } catch (e) {
    if (e instanceof ExponentialGraphQLError) {
      if (e.hasCode('NOT_FOUND')) return null;
      if (e.hasCode('VALIDATION') || e.hasCode('PARSE')) throw new Error(`query does not fit the schema: ${e.message}`);
    }
    if (e instanceof ExponentialRateLimitError) throw new Error(`rate limited, retry in ${e.retryAfterMs} ms`);
    if (e instanceof ExponentialShieldChallengeError) throw new Error('the request shield wants a browser check: exempt /api/**');
    if (e instanceof ExponentialHttpError && e.status === 401) throw new Error('the API key is invalid, revoked or expired');
    if (e instanceof ExponentialNetworkError || e instanceof ExponentialTimeoutError) throw new Error('Exponential is unreachable');
    throw e;
  }
}
```

| Situation | Wiederholen? |
|---|---|
| `429` mit `Retry-After` | ja, nach so vielen Sekunden |
| `502`, `503`, `504`, Netzwerkfehler, Timeout | ja, mit Backoff, bei Abfragen |
| `401` | einmal nach dem Erneuern eines OAuth-Tokens; nie mit einem Schlüssel |
| `400`, `PARSE`, `VALIDATION`, `BAD_USER_INPUT`, `FORBIDDEN`, `NOT_FOUND` | nein: Korrigieren Sie die Anfrage oder die Rechte |
| `INTERNAL` | höchstens einmal; melden Sie die Request-ID |
| eine Mutation | nein, es sei denn, sie ist idempotent (eine Aktualisierung auf feste Werte, ein Anlegen mit einer Remote-ID) |

Hinweise: Die Antwort des Servers trägt bei jedem Fehler `extensions.requestId`; protokollieren Sie sie mit dem Fehler,
dann können die Betreiber die Anfrage finden ([Betrieb](betrieb.md#eine-anfrage-anhand-ihrer-id-finden)).

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [GraphQL-API-Referenz](graphql-referenz.md) · [Datentypen](datentypen.md) ·
  [Cache-Tags und Invalidierung](caching-und-invalidierung.md) · [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md)
- Das SDK: [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme) und die Framework-Pakete im
  [Überblick](ueberblick.md#das-typescript-sdk)
- Die Starter-Projekte: `./console exp:graphql:starter --list`
