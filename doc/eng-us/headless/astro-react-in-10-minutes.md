# Exponential headless with Astro and React in 10 minutes

**What you get.** A React app and an Astro site that read an Exponential site's content through its REST API, fully
typed, with types generated from the site itself. You write no content types by hand: the site's OpenAPI document
describes every content class, and the generator turns it into TypeScript.

**What you need.**

- An Exponential 6.0.15 site you can run `./console` on (or a site owner who does step 1 for you).
- Node.js on your own machine, as the front-end tools ask for it (current Vite needs 20.19 or newer, current Astro
  22.23 or newer; Node 24 LTS covers both). Node is used only to build the front end; the Exponential site never
  needs it.

Replace `https://www.example.com` with your site everywhere below.

## 0. The fastest way: the starter

`create-exponentialcms` makes a ready React or Astro project for your site, with the types generated from its
contract. It walks through the same steps as this page, in one command:

```bash
npm create exponentialcms@latest -- my-site --framework react --url https://www.example.com --siteaccess site --yes
# or: --framework astro
cd my-site && npm install && npm run dev
```

Read on to see what it does, step by step. The [headless contract](headless-contract.md) explains what the types are
generated from.

## 1. Prepare the site (once, on the site, about 1 minute)

Headless is on by default in 6.0.15: the GraphQL API, the REST API and the contract answer in every siteaccess, and
anonymous requests read the public contract. One command allows your local front ends to call it from a browser
(CORS) and makes an API key for the code generator:

```bash
./console exp:graphql:enable --siteaccess=site \
  --origin=http://localhost:5173,http://localhost:4321 \
  --key-for=admin --key-name=codegen --apply
```

It prints the key (`expk_...`) once. Keep it on your machine: it is for the generator and builds, **never** for code
that runs in a browser. The browser app below reads anonymously, with the rights of the anonymous user.

Check from your machine:

```bash
export EXPONENTIAL_URL=https://www.example.com
export EXPONENTIAL_API_KEY=expk_...           # the key of step 1
curl -s "$EXPONENTIAL_URL/api/content/v1/version"
```

You see the API version, the number of classes and the schema hash.

## 2. React with Vite (about 4 minutes)

```bash
npm create vite@latest exp-react -- --template react-ts
cd exp-react
npm install
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts
echo "VITE_EXPONENTIAL_URL=$EXPONENTIAL_URL" > .env.local
```

`src/exponential.ts` now holds a type for every content class of your site (`Article`, `Folder` ...), the `Content`
union, and `createContentApi()`, a typed client with one method per operation. Replace `src/App.tsx` with:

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

`isClass(item, 'folder')` narrows `item` to the folder type, so `item.fields` offers exactly the folder's fields. If
your site has no class `folder`, TypeScript says so: use one of yours.

## 3. Astro (about 4 minutes)

Astro renders at build time: the site is read while building, and the result is static HTML. Node runs only during
the build.

```bash
npm create astro@latest exp-astro -- --template minimal --install --no-git --yes
cd exp-astro
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts
echo "EXPONENTIAL_URL=$EXPONENTIAL_URL" > .env
```

Replace `src/pages/index.astro` with:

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
npm install -D @astrojs/check typescript && npx astro check    # the types check
npm run preview      # http://localhost:4321
```

## 4. Keep the types in step with the site

The generated module knows the schema hash it came from (`SCHEMA_HASH`); every answer of the API carries the current
one (`X-Exponential-Schema`). When a class changes on the site, generate again. In CI:

```bash
npx -y -p @exponentialcms/codegen exponential-codegen --openapi "$EXPONENTIAL_URL/api/openapi.json" --out src/exponential.ts --check
```

exits 1 when `src/exponential.ts` is out of date. At run time, `createContentApi({ onSchemaDrift })` tells you.

## Where next

- [The content REST API and the contract](rest-and-openapi.md): every route, parameter, header and error; deprecation
  and the contract check; which classes a schema shows.
- GraphQL instead of REST: `--sdl "$EXPONENTIAL_URL/api/graphql/schema.graphql"` writes typed GraphQL documents per class
  for `@exponentialcms/client` ([GraphQL API reference](graphql-reference.md)).
- Images, rich text, previews, webhooks for rebuilds: [Cookbook](cookbook.md),
  [Events and webhooks](events-and-webhooks.md).
