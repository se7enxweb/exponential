# Exponential headless mit Astro und React in 10 Minuten

**Was Sie erhalten.** Eine React-App und eine Astro-Site, die den Inhalt einer Exponential-Site über deren REST-API
lesen, vollständig typisiert, mit Typen, die aus der Site selbst generiert werden. Sie schreiben keine Inhaltstypen von
Hand: Das OpenAPI-Dokument der Site beschreibt jede Inhaltsklasse, und der Generator macht daraus TypeScript.

**Was Sie brauchen.**

- Eine Exponential-6.0.15-Site, auf der Sie `./console` ausführen können (oder einen Site-Betreiber, der Schritt 1 für
  Sie übernimmt).
- Node.js auf Ihrem eigenen Rechner, so wie die Frontend-Werkzeuge es verlangen (das aktuelle Vite braucht 20.19 oder
  neuer, das aktuelle Astro 22.23 oder neuer; Node 24 LTS deckt beides ab). Node wird nur zum Bauen des Frontends
  verwendet; die Exponential-Website braucht es nie.

Ersetzen Sie unten überall `https://www.example.com` durch Ihre Site.

## 0. Der schnellste Weg: der Starter

`create-exponentialcms` legt ein fertiges React- oder Astro-Projekt für Ihre Site an, mit den Typen, die aus ihrem
Vertrag generiert sind. Es geht dieselben Schritte wie diese Seite, in einem Befehl:

```bash
npm create exponentialcms@latest -- my-site --framework react --url https://www.example.com --siteaccess site --yes
# or: --framework astro
cd my-site && npm install && npm run dev
```

Lesen Sie weiter, um Schritt für Schritt zu sehen, was er tut. Der [Headless-Vertrag](headless-vertrag.md) erklärt,
woraus die Typen generiert werden.

## 1. Die Site vorbereiten (einmalig, auf der Site, etwa 1 Minute)

Headless ist in 6.0.15 standardmäßig eingeschaltet: Die GraphQL-API, die REST-API und der Vertrag antworten in jedem
Siteaccess, und anonyme Anfragen lesen den öffentlichen Vertrag. Ein Befehl erlaubt Ihren lokalen Frontends den Aufruf
aus einem Browser (CORS) und erzeugt einen API-Schlüssel für den Codegenerator:

```bash
./console exp:graphql:enable --siteaccess=site \
  --origin=http://localhost:5173,http://localhost:4321 \
  --key-for=admin --key-name=codegen --apply
```

Er gibt den Schlüssel (`expk_...`) einmalig aus. Bewahren Sie ihn auf Ihrem Rechner auf: Er ist für den Generator und
für Builds gedacht, **niemals** für Code, der in einem Browser läuft. Die Browser-App unten liest anonym, mit den
Rechten des anonymen Benutzers.

Prüfen Sie von Ihrem Rechner aus:

```bash
export EXPONENTIAL_URL=https://www.example.com
export EXPONENTIAL_API_KEY=expk_...           # the key of step 1
curl -s "$EXPONENTIAL_URL/api/content/v1/version"
```

Sie sehen die API-Version, die Anzahl der Klassen und den Schema-Hash.

## 2. React mit Vite (etwa 4 Minuten)

```bash
npm create vite@latest exp-react -- --template react-ts
cd exp-react
npm install
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts
echo "VITE_EXPONENTIAL_URL=$EXPONENTIAL_URL" > .env.local
```

`src/exponential.ts` enthält nun einen Typ für jede Inhaltsklasse Ihrer Site (`Article`, `Folder` ...), die Union
`Content` und `createContentApi()`, einen typisierten Client mit einer Methode je Operation. Ersetzen Sie
`src/App.tsx` durch:

```tsx
import { useEffect, useState } from 'react';
import { createContentApi, isClass, type ContentPage } from './exponential';

const api = createContentApi({ baseUrl: import.meta.env.VITE_EXPONENTIAL_URL });

export default function App() {
  const [page, setPage] = useState<ContentPage | null>(null);
  const [error, setError] = useState('');

  useEffect(() => {
    api.resolvePath({ path: '/' })
      .then((root) => api.listChildren({ locationId: root.location?.id ?? root.mainLocationId ?? 2, limit: 10 }))
      .then(setPage, (e: unknown) => setError(String(e)));
  }, []);

  if (error) return <p>{error}</p>;
  if (!page) return <p>Loading...</p>;
  return (
    <main>
      <h1>{page.total} items</h1>
      <ul>
        {page.items.map((item) => (
          <li key={item.id}>
            <a href={item.url ?? '#'}>{item.name}</a> <small>{item.className}</small>
            {isClass(item, 'folder') && item.fields.short_description ? ' (folder with a description)' : ''}
          </li>
        ))}
      </ul>
    </main>
  );
}
```

```bash
npm run dev          # http://localhost:5173
npx tsc -b           # the types check: a field that does not exist is a compile error
```

`isClass(item, 'folder')` verengt `item` auf den Typ des Ordners, sodass `item.fields` genau die Felder des Ordners
anbietet. Hat Ihre Site keine Klasse `folder`, sagt TypeScript das: Verwenden Sie eine Ihrer eigenen Klassen.

## 3. Astro (etwa 4 Minuten)

Astro rendert zur Build-Zeit: Die Site wird während des Bauens gelesen, und das Ergebnis ist statisches HTML. Node
läuft nur während des Builds.

```bash
npm create astro@latest exp-astro -- --template minimal --install --no-git --yes
cd exp-astro
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts
echo "EXPONENTIAL_URL=$EXPONENTIAL_URL" > .env
```

Ersetzen Sie `src/pages/index.astro` durch:

```astro
---
import { createContentApi } from '../exponential';

const api = createContentApi({ baseUrl: import.meta.env.EXPONENTIAL_URL });
const root = await api.resolvePath({ path: '/' });
const page = await api.listChildren({ locationId: root.location?.id ?? root.mainLocationId ?? 2, limit: 20 });
---
<html lang="en">
  <head><meta charset="utf-8" /><title>{root.name}</title></head>
  <body>
    <h1>{root.name}</h1>
    <ul>
      {page.items.map((item) => <li><a href={item.url ?? '#'}>{item.name}</a> <small>{item.className}</small></li>)}
    </ul>
  </body>
</html>
```

```bash
npm run build        # reads the site, writes dist/
npm install -D @astrojs/check typescript && npx astro check    # die Typen prüfen
npm run preview      # http://localhost:4321
```

## 4. Die Typen mit der Site im Gleichschritt halten

Das generierte Modul kennt den Schema-Hash, aus dem es stammt (`SCHEMA_HASH`); jede Antwort der API trägt den
aktuellen (`X-Exponential-Schema`). Ändert sich auf der Site eine Klasse, generieren Sie erneut. In der CI:

```bash
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts --check
```

beendet sich mit 1, wenn `src/exponential.ts` veraltet ist. Zur Laufzeit meldet es `createContentApi({ onSchemaDrift })`.

## Wie es weitergeht

- [Die Content-REST-API und der Vertrag](rest-und-openapi.md): jede Route, jeder Parameter, jeder Header und jeder
  Fehler; Veraltung und die Vertragsprüfung; welche Klassen ein Schema zeigt.
- GraphQL statt REST: `--sdl "$EXPONENTIAL_URL/api/graphql/schema.graphql"` schreibt typisierte GraphQL-Dokumente je
  Klasse für `@exponentialcms/client` ([Referenz der GraphQL-API](graphql-referenz.md)).
- Bilder, Rich Text, Vorschauen, Webhooks für Neubauten: [Rezepte](rezepte.md),
  [Ereignisse und Webhooks](ereignisse-und-webhooks.md).
