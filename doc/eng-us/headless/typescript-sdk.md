# The TypeScript SDK: getting started

**What this is.** A guide to the `@exponentialcms` TypeScript SDK: a set of npm packages that read and write an
Exponential site through its GraphQL API (`/api/graphql`), its content REST API (`/api/content/v1`) and the feature
sets of its API contract. It covers a first app in five minutes, picking the
packages for your framework, typed queries generated from your site's schema, tests without a site, and which
packages still wait for a kernel feature. The [Headless overview](overview.md#the-typescript-sdk) lists every
package; this page puts them in order.

**When to read it.** You write a front end, an app or an integration in JavaScript or TypeScript and want typed
answers, the stable error codes, cache tags and webhooks without writing the HTTP by hand. Everything the SDK does
also works with plain `fetch`: the [GraphQL API reference](graphql-reference.md) is the contract behind it.

> **Packages.** All 38 packages are released on npm as `@exponentialcms/<name>`: 1.0.3, and 1.0.4 for
> `@exponentialcms/api` and `@exponentialcms/mock`, each published from GitHub Actions with npm provenance. Install them
> with `npm install @exponentialcms/client` and so on. [The released packages](#the-released-packages) lists every one
> with its purpose, version, npm page and GitHub repository. They work with an Exponential 6.0.15 site, or Exponential
> main on GitHub, with the API switched on; nothing on the server needs Node.js.

## Contents

1. [The released packages](#the-released-packages)
2. [Hello World in five minutes](#hello-world-in-five-minutes)
3. [The packages and how to install them](#the-packages-and-how-to-install-them)
4. [A query by hand](#a-query-by-hand)
5. [Full-stack starters](#full-stack-starters)
6. [Choosing packages](#choosing-packages)
7. [Typed content: codegen](#typed-content-codegen)
8. [Keys: what goes where](#keys-what-goes-where)
9. [Caching and webhooks](#caching-and-webhooks)
10. [Rich text, images and links](#rich-text-images-and-links)
11. [The feature sets: @exponentialcms/api](#the-feature-sets-exponentialcmsapi)
12. [Forms, commerce and layouts](#forms-commerce-and-layouts)
13. [Tests without a site: the mock](#tests-without-a-site-the-mock)
14. [Which kernel features each package uses](#which-kernel-features-each-package-uses)
15. [Site packages: sevenx_themes_react](#site-packages-sevenx_themes_react)
16. [Troubleshooting](#troubleshooting)

## The released packages

All 38 packages of the SDK are released on npm under the `@exponentialcms` scope. Install them with npm, pnpm, yarn
or bun like any other dependency; nothing comes from GitHub at install time. Each package needs Node.js 20 or later
(`engines`) where it runs on Node.js, and an Exponential 6.0.15 site (or Exponential main on GitHub) with the API
switched on; nothing on the server needs Node.js.

```sh
npm install @exponentialcms/client                      # the client, enough for any script or server
npm install @exponentialcms/react @exponentialcms/client # plus a UI binding or framework adapter
```

| Package | Purpose | Version | npm | GitHub |
|---|---|---|---|---|
| `@exponentialcms/client` | the dependency-free GraphQL client: queries, mutations, keys and tokens, retries, errors, cache tags, webhooks, Server-Sent Events | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client) |
| `@exponentialcms/query` | a typed query builder: a node by id, remote id, path or URL alias, children, subtree, search | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query) |
| `@exponentialcms/write` | typed mutations: create, update, translate, publish drafts, preview tokens, move, hide, delete | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write) |
| `@exponentialcms/codegen` | TypeScript types per content class from the GraphQL schema, the SDL or the OpenAPI document | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/codegen) | [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen) |
| `@exponentialcms/datatypes` | the field value types and write formats of every datatype | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/datatypes) | [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes) |
| `@exponentialcms/richtext` | rich text (ezxmltext) as a typed tree; HTML, text or Markdown | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext) |
| `@exponentialcms/api` | a typed client of every feature set, generated from the kernel's operations OpenAPI document | 1.0.4 | [npm](https://www.npmjs.com/package/@exponentialcms/api) | [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api) |
| `@exponentialcms/layouts` | pages of Exponential Layouts in React, Vue, Svelte and Astro; live editing | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts) |
| `@exponentialcms/forms` | information collection forms: definitions, Zod and Valibot schemas, validation, submit | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/forms) | [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms) |
| `@exponentialcms/commerce` | money, prices, basket, checkout, orders | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/commerce) | [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce) |
| `@exponentialcms/auth` | sign-in through the site's web form (authorization code with PKCE), tokens | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/auth) | [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth) |
| `@exponentialcms/realtime` | live updates over SSE or WebSocket, cache-tag invalidation, resumed with `Last-Event-ID` | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/realtime) | [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime) |
| `@exponentialcms/react` | React: provider, query hooks, rich text and image components | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react) |
| `@exponentialcms/vue` | Vue 3: plugin, query composable, rich text and image components | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/vue) | [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue) |
| `@exponentialcms/angular` | Angular: provider, TransferState queries, purge tags | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/angular) | [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular) |
| `@exponentialcms/solid` | SolidJS and SolidStart | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/solid) | [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid) |
| `@exponentialcms/qwik` | Qwik City | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/qwik) | [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik) |
| `@exponentialcms/lit` | Lit: a reactive query controller, rich text and image templates | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/lit) | [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit) |
| `@exponentialcms/ember` | Ember: template helpers and a tag-invalidated store | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/ember) | [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember) |
| `@exponentialcms/web-components` | `<exp-node>`, `<exp-richtext>`, `<exp-image>` without a framework | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/web-components) | [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components) |
| `@exponentialcms/next` | Next.js App Router: revalidation by cache tag, previews, webhook route | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/next) | [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next) |
| `@exponentialcms/nuxt` | Nuxt: query composable, Nitro cache tag index, webhook handler | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/nuxt) | [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt) |
| `@exponentialcms/sveltekit` | SvelteKit: load functions with purge tags, webhook route, previews | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/sveltekit) | [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit) |
| `@exponentialcms/astro` | Astro: content loader, webhook end point, components | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/astro) | [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro) |
| `@exponentialcms/react-router` | React Router 7 and Remix: loaders with purge tags, webhook and preview routes | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/react-router) | [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router) |
| `@exponentialcms/deno-fresh` | Fresh 2 (Deno) | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/deno-fresh) | [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh) |
| `@exponentialcms/node` | Express, Fastify, Hono, NestJS: webhook route, previews, CDN tags | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/node) | [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node) |
| `@exponentialcms/edge` | Cloudflare Workers, Vercel and Netlify edge, Deno Deploy | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/edge) | [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge) |
| `@exponentialcms/gatsby` | a Gatsby 5 source plugin | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/gatsby) | [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby) |
| `@exponentialcms/eleventy` | Eleventy 3 data, filters and collections | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/eleventy) | [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy) |
| `@exponentialcms/docusaurus` | Docusaurus 3 plugin and Markdown exporter | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/docusaurus) | [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus) |
| `@exponentialcms/vitepress` | VitePress data loaders | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/vitepress) | [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress) |
| `@exponentialcms/expo` | Expo and React Native | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/expo) | [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo) |
| `@exponentialcms/electron` | Electron, the key kept in the main process | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/electron) | [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron) |
| `@exponentialcms/tauri` | Tauri, the key in the OS keyring | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/tauri) | [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri) |
| `@exponentialcms/ai-tools` | typed tools for AI agents, including the tron catalogue (MCP) | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/ai-tools) | [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools) |
| `@exponentialcms/mock` | an in-memory mock of the GraphQL API for tests | 1.0.4 | [npm](https://www.npmjs.com/package/@exponentialcms/mock) | [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock) |
| `@exponentialcms/devtools` | a request log and overlay for debugging | 1.0.3 | [npm](https://www.npmjs.com/package/@exponentialcms/devtools) | [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools) |

The npm link opens the package page with its README; the GitHub link is the repository the package's
`repository.url` names, with the source, the `CHANGELOG.md`, the issues and, where the package has one, the full API
reference in `docs/api-reference.md`. There is no separate documentation site. Pin with a caret (`^1.0.2`) so that
patch and minor releases of the 1.x line reach you.

**Release notes.** Every package records its changes in `CHANGELOG.md`, shipped in the npm tarball and kept in its
repository. 1.0.2 is the first version on npm of every package; GitHub tags before it mark earlier states of the work
and were never published to npm.

**Provenance.** 1.0.3 of every package, 1.0.4 of `@exponentialcms/api` and `@exponentialcms/mock`, and 1.0.1 of
`create-exponentialcms` are published from GitHub Actions on a GitHub-hosted runner through npm trusted publishing, and
carry an npm provenance attestation: the package page on npmjs.com links the source commit and the workflow run that
built the tarball, and `npm audit signatures` verifies it together with the registry's signatures. The earlier
versions (1.0.2, and 1.0.3 of api and mock) were staged from a build host and carry no attestation; a range such as
`^1.0.2` resolves to the attested versions.

**The project generator.** `create-exponentialcms` is on npm (1.0.1, with provenance):
`npm create exponentialcms@latest <dir> ...`, or `npx create-exponentialcms <dir> ...`. Its repository is
[se7enxweb/create-exponentialcms](https://github.com/se7enxweb/create-exponentialcms). The projects it writes take the
`@exponentialcms` packages from npm (`^1.0.0`, which resolves to the versions above).

### A minimal example

This program runs as it stands with `npm install @exponentialcms/client @exponentialcms/mock` (save it as
`news.mts` and run it with `npx tsx news.mts`, or compile it with `tsc`). It reads a folder and its children through
the client; the mock answers in memory, so it needs no site. To read your own site, drop the mock and the `fetch`
option and set `url` to the site's address.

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

It was checked against the published `@exponentialcms/client` 1.0.2 and `@exponentialcms/mock` 1.0.3: it
type-checks with TypeScript 5.9 in strict mode and prints the lines in the comments.

## Hello World in five minutes

You need Node 20.19 or later and Docker (or Podman).

```sh
# 1. Exponential 6 with Velocity on http://localhost:8080, the GraphQL API switched on
npm create exponentialcms@latest -- server

# 2. A React app that reads it (or --framework vue); its @exponentialcms packages come from npm
npm create exponentialcms@latest -- my-site --framework react --url http://localhost:8080 --siteaccess site --yes

# 3. Run it, then open http://localhost:5173
cd my-site && npm install && npm run dev
```

The page shows the name of the site's front page as a heading and the content below it as a list. The first start
of the container installs the site and takes a minute or two; the command waits and prints the lines for
`.env.local`. The administration is at http://localhost:8080/admin (user `admin`); the generated password stays in
the container: `docker exec exponential-dev cat var/log/initial-admin-password`.

The whole app is one component, `src/App.tsx`:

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

Already have a site? Skip step 1 and pass its address to `--url`. The API must be switched on in the siteaccess
([Operations, "Switching the API on"](operations.md#switching-the-api-on)), and a browser app needs its origin in the
CORS list ([CORS, rate limits and the request shield](cors-rate-limits-and-shield.md)).

## The packages and how to install them

Every package is installed from npm ([the released packages](#the-released-packages) links each npm page); peers
(React, Vue, the framework) are those your project already has.

| Package | Install | What it is for |
|---|---|---|
| [`@exponentialcms/client`](https://github.com/se7enxweb/exponentialcms-client#readme) | `npm install @exponentialcms/client` | the dependency-free GraphQL client: queries, mutations, persisted queries, uploads, subscriptions, keys and tokens, retries, errors, cache tags, webhook verification |
| [`@exponentialcms/query`](https://github.com/se7enxweb/exponentialcms-query#readme) | `npm install @exponentialcms/query @exponentialcms/client` | a typed query builder |
| [`@exponentialcms/write`](https://github.com/se7enxweb/exponentialcms-write#readme) | `npm install @exponentialcms/write @exponentialcms/client` | typed mutations, drafts, publishing |
| [`@exponentialcms/codegen`](https://github.com/se7enxweb/exponentialcms-codegen#readme) | `npm install -D @exponentialcms/codegen` | types per content class from the GraphQL schema, the SDL or the OpenAPI document |
| [`@exponentialcms/datatypes`](https://github.com/se7enxweb/exponentialcms-datatypes#readme) | `npm install @exponentialcms/datatypes` | the field value types and write formats of every datatype |
| [`@exponentialcms/richtext`](https://github.com/se7enxweb/exponentialcms-richtext#readme) | `npm install @exponentialcms/richtext` | rich text as a tree; HTML, text, Markdown |
| [`@exponentialcms/api`](https://github.com/se7enxweb/exponentialcms-api#readme) | `npm install @exponentialcms/api` | a typed client of every feature set, generated from the kernel's operations OpenAPI document |
| [`@exponentialcms/layouts`](https://github.com/se7enxweb/exponentialcms-layouts#readme) | `npm install @exponentialcms/layouts @exponentialcms/client @exponentialcms/query` | pages of Exponential Layouts in React, Vue, Svelte and Astro; live editing |
| [`@exponentialcms/forms`](https://github.com/se7enxweb/exponentialcms-forms#readme) | `npm install @exponentialcms/forms @exponentialcms/client` | information collection forms: definitions, validation, submit |
| [`@exponentialcms/commerce`](https://github.com/se7enxweb/exponentialcms-commerce#readme) | `npm install @exponentialcms/commerce @exponentialcms/api @exponentialcms/client` | money, prices, basket, checkout, orders |
| [`@exponentialcms/auth`](https://github.com/se7enxweb/exponentialcms-auth#readme) | `npm install @exponentialcms/auth` | sign-in through the site's web form (authorization code with PKCE), tokens |
| [`@exponentialcms/realtime`](https://github.com/se7enxweb/exponentialcms-realtime#readme) | `npm install @exponentialcms/realtime @exponentialcms/client` | live updates over subscriptions, resumed with `Last-Event-ID` |
| [`@exponentialcms/react`](https://github.com/se7enxweb/exponentialcms-react#readme), [`vue`](https://github.com/se7enxweb/exponentialcms-vue#readme), [`angular`](https://github.com/se7enxweb/exponentialcms-angular#readme), [`solid`](https://github.com/se7enxweb/exponentialcms-solid#readme), [`qwik`](https://github.com/se7enxweb/exponentialcms-qwik#readme), [`lit`](https://github.com/se7enxweb/exponentialcms-lit#readme), [`ember`](https://github.com/se7enxweb/exponentialcms-ember#readme), [`web-components`](https://github.com/se7enxweb/exponentialcms-web-components#readme) | `npm install @exponentialcms/react @exponentialcms/client` (likewise for the others) | UI bindings |
| [`@exponentialcms/next`](https://github.com/se7enxweb/exponentialcms-next#readme), [`nuxt`](https://github.com/se7enxweb/exponentialcms-nuxt#readme), [`sveltekit`](https://github.com/se7enxweb/exponentialcms-sveltekit#readme), [`astro`](https://github.com/se7enxweb/exponentialcms-astro#readme), [`react-router`](https://github.com/se7enxweb/exponentialcms-react-router#readme), [`deno-fresh`](https://github.com/se7enxweb/exponentialcms-deno-fresh#readme) | `npm install @exponentialcms/next @exponentialcms/client` (likewise) | full-stack adapters: revalidation by cache tag, previews, webhook routes |
| [`@exponentialcms/node`](https://github.com/se7enxweb/exponentialcms-node#readme), [`edge`](https://github.com/se7enxweb/exponentialcms-edge#readme) | `npm install @exponentialcms/node @exponentialcms/client` | servers (Express, Fastify, Hono) and edge runtimes |
| [`@exponentialcms/gatsby`](https://github.com/se7enxweb/exponentialcms-gatsby#readme), [`eleventy`](https://github.com/se7enxweb/exponentialcms-eleventy#readme), [`docusaurus`](https://github.com/se7enxweb/exponentialcms-docusaurus#readme), [`vitepress`](https://github.com/se7enxweb/exponentialcms-vitepress#readme) | `npm install @exponentialcms/gatsby @exponentialcms/client` (likewise) | static site generators |
| [`@exponentialcms/expo`](https://github.com/se7enxweb/exponentialcms-expo#readme), [`electron`](https://github.com/se7enxweb/exponentialcms-electron#readme), [`tauri`](https://github.com/se7enxweb/exponentialcms-tauri#readme) | `npm install @exponentialcms/expo @exponentialcms/client` (likewise) | mobile and desktop apps |
| [`@exponentialcms/ai-tools`](https://github.com/se7enxweb/exponentialcms-ai-tools#readme) | `npm install @exponentialcms/ai-tools @exponentialcms/client` | typed tools for AI agents, including the tron catalogue |
| [`@exponentialcms/mock`](https://github.com/se7enxweb/exponentialcms-mock#readme), [`devtools`](https://github.com/se7enxweb/exponentialcms-devtools#readme) | `npm install -D @exponentialcms/mock @exponentialcms/devtools` | tests and debugging |
| [`create-exponentialcms`](https://github.com/se7enxweb/create-exponentialcms) | `npm create exponentialcms@latest -- <dir>` | the project generator and the local server |

Each package's README names its peers and the kernel features it uses.

## A query by hand

Without a framework, the client is all you need (`npm install @exponentialcms/client`). It has no runtime dependencies and runs wherever `fetch` does:
Node.js, Bun, Deno, edge runtimes and browsers.

```ts
import { createClient, gql } from '@exponentialcms/client';

const client = createClient({ url: 'https://www.example.com', siteaccess: 'site' });

const About = gql<{ node: { name: string; url: string | null } | null }>`
  { node(urlAlias: "about") { name url } }
`;

const result = await client.execute(About);
result.data.node?.name;  // 'About'
result.cacheTags;        // ['ez-all', 'c58', 'l60', ...]: tag your cache with them
result.schemaHash;       // '19deb36636de': regenerate your types when it changes
result.requestId;        // quote it when you ask the site's administrators
```

`client.request(About)` returns only the data. Every failure is a typed error with the server's stable code
(`FORBIDDEN`, `NOT_FOUND`, `BAD_USER_INPUT`, `RATE_LIMITED` ...); queries are retried safely on network errors and
on 502, 503 and 504, mutations never unless you ask.

## Full-stack starters

`create-exponentialcms` also writes complete server-rendered projects:

```sh
npm create exponentialcms@latest -- my-site --framework next --url https://www.example.com --siteaccess site
```

| `--framework` | What you get |
|---|---|
| `react`, `vue` | a single-page app on Vite: the Hello World above |
| `next` | Next.js App Router; pages render with `@exponentialcms/react/server` in server components |
| `nuxt` | Nuxt 4 with server routes and the Nitro cache |
| `sveltekit` | SvelteKit with load functions on the server |
| `astro` | Astro with server rendering and the content loader |

Each full-stack starter has a catch-all content route by URL alias, the generated types of your site (`npm run
codegen`), cache tags on every answer, a webhook route that verifies the signature and purges exactly those tags,
draft previews with preview tokens and a 404 page. The project's README lists the steps and the
security notes. `--ai-tools` adds typed tools for AI agents.

## Choosing packages

Start with the client and add what your project uses:

| You build | Packages |
|---|---|
| any program, script or worker | `@exponentialcms/client`, optionally `@exponentialcms/query` (a typed query builder) |
| content changes from a program (imports, sync) | `@exponentialcms/write` (typed mutations, drafts, publishing) |
| a React or Vue front end | `@exponentialcms/react` or `@exponentialcms/vue` (provider, query hooks, rich text and image components) |
| Next.js, Nuxt, SvelteKit, Astro, React Router | the adapter of the same name: revalidation, cache tags, previews, webhooks |
| Angular, Solid, Qwik, Lit, Ember, web components | the adapter of the same name |
| a server with Express, Fastify or Hono; an edge function | `@exponentialcms/node`, `@exponentialcms/edge` |
| a static site (Gatsby, Eleventy, Docusaurus, VitePress) | the adapter of the same name |
| a mobile or desktop app | `@exponentialcms/expo`, `@exponentialcms/electron`, `@exponentialcms/tauri` |
| pages built with Exponential Layouts, live editing | `@exponentialcms/layouts` |
| the feature sets of the API contract (search, media, taxonomy, SEO ...) | `@exponentialcms/api` |
| tests and debugging | `@exponentialcms/mock`, `@exponentialcms/devtools` |

The [Headless overview](overview.md#the-typescript-sdk) has the full table with links to every repository.

## Typed content: codegen

The server owns the contract: the types of your content classes come from the schema of your site, never written by
hand. `@exponentialcms/codegen` reads `contentClasses` and writes a TypeScript module with one type per class and the
schema hash it was made from:

```sh
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --url https://www.example.com --siteaccess site --out src/exponential/types.ts
# or from the contract documents the site serves (see "The content REST API and the contract")
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
EXPONENTIAL_API_KEY=expk_... npx exponential-codegen --sdl https://www.example.com/api/graphql/schema.graphql --out src/exponential-graphql.ts
```

The key must belong to a signed-in user: `contentClasses`, the OpenAPI document and the SDL follow
`graphql.ini [GraphQLSettings] Introspection` and `rest.ini [ContentApiSettings] SchemaAccess` (signed-in requests by
default). Add `--check` in CI to fail when the generated file is out of date. Run it again when the
`schemaHash` of an answer differs from the `SCHEMA_HASH` the module records.

## Keys: what goes where

| Key or token | Where it lives | What it may do |
|---|---|---|
| none (anonymous) | anywhere | what the Anonymous role may read |
| public read key | browser code, a mobile app | read only, limited to the siteaccesses it names |
| personal API key of an integration user | the server only (environment variable) | what that user's roles allow; use a user with only the rights the site needs |
| OAuth token per person | the browser or app, from the sign-in | what that person may do |

Never ship a key that can write to a browser. The starters keep the server key in server-only modules and test that
no browser bundle names a server variable. Details: [Authentication](authentication.md).

## Caching and webhooks

Every answer carries **cache tags** (`c58` content, `l60` location, `p2` path, `ct1` class ...). Store the answer in
your framework's cache under those tags, and set up a **webhook** in the site's administration that calls your
revalidation route when content changes. The route verifies the HMAC-SHA-256 signature over the raw body and purges
the tags the event names:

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

The receiver verifies the signature, drops duplicate deliveries and calls `invalidate` with the tags.

Each framework adapter wires this to its own cache (Next.js `revalidateTag`, the Nitro cache, SvelteKit, Astro) and
can send the tags as `Cache-Tag` or `Surrogate-Key` headers for Cloudflare, Fastly, Netlify or Akamai.
More: [Cache tags and invalidation](caching.md), [Events, webhooks and subscriptions](events-and-webhooks.md).

## Rich text, images and links

- **Rich text**: ask for `xml`, render it with `@exponentialcms/richtext` (`toHtml`, `toText`, `toMarkdown`) or the
  `RichText` component of React or Vue. Every text and attribute is escaped and only safe link addresses are kept.
  Links stored as `url_id`, `node_id` or `object_id` take their address from `links` of the same field
  (`body { xml links { urlId nodeId objectId href } }`; in the REST answers `links` of the rich text value).
- **Images**: ask for the aliases you show (`variations(aliases: ["medium", "large"])`); `imageAttributes` of the
  client and the image components of React and Vue give a safe `src`, width, height and `srcset`.

## The feature sets: @exponentialcms/api

The operations of the [feature sets](feature-sets.md) (search, media, forms, commerce, webhooks, cache, health ...)
have a typed client generated from an OpenAPI document; no line of it is written by hand.

```ts
import { createContentApi } from '@exponentialcms/api';
import { createSearchApi } from '@exponentialcms/api/search';   // one entry point per set

const api = createContentApi({ baseUrl: 'https://www.example.com', apiKey: process.env.EXPONENTIAL_API_KEY });
const ready = await api.healthReady();                               // GET /api/content/v1/health/ready
const { hits, facets } = await createSearchApi({ baseUrl: 'https://www.example.com' })
  .searchQuery({ q: 'fitness', facets: ['class'] });               // GET /api/content/v1/search/query
```

**How the types are made.** The kernel exports one OpenAPI document of every operation of every set an installation
with all shipped extensions offers: `./console exp:api:operations:export --output=exponential-operations.openapi.json`.
The package commits it as `reference/exponential-operations.openapi.json` and generates `src/generated/` from it with
`@exponentialcms/codegen --openapi --split-by-set`; its CI fails when the generated client differs from the document.
A site answers only the sets it switched on (`rest.ini [ApiOperationSettings] EnabledSetList[]`), and other calls
answer 404 (`ExponentialApiError`). For a client of exactly what one site serves, generate it from that site:

```sh
npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
```

The site's `/api/openapi.json` contains its classes and the operations of its switched-on sets, readable by
every request by default (each sees the classes it may read) ([The content REST API and the contract](rest-and-openapi.md#generating-clients)).

### How the kernel lines up with @exponentialcms/api 1.0.3

The SDK talks to three parts of the kernel, and only one of them is pinned to a kernel commit:

| Kernel part | Packages | How they line up |
|---|---|---|
| GraphQL API (`/api/graphql`) | `client`, `query`, `write`, `codegen` and every UI binding and framework adapter | not pinned: queries run against the schema your site serves. `@exponentialcms/codegen` writes the types from that schema, and every answer's `schemaHash` tells you when to run it again. |
| Content REST API and the site's contract (`/api/content/v1`, `/api/openapi.json`) | `codegen --openapi` | not pinned: the document describes the classes and the switched-on sets of that one site. |
| Feature sets of the API contract (the operations catalogue) | `api`, and `commerce` through it | pinned: the typed client is generated from a reference document exported from the kernel. |

`@exponentialcms/api` 1.0.3 is generated from the reference document exported with `./console exp:api:operations:export`
from Exponential main at kernel commit `f1b658ad98` (pull request #555, which keeps the operations catalogue's own
problem codes at every status an operation names): 849 operations in 45 sets, schema `f833290cbf05`, with the
extensions shipped with the kernel switched on. The package exports that schema as `SCHEMA_HASH` and the version of
the document as `API_VERSION` (`1.0.0+f833290cbf05`), and ships the document itself as
`@exponentialcms/api/reference.openapi.json`. Compared with 1.0.2 only problem codes were added (403
`insufficient_scope` and `forbidden`, 500 `contract_violation` and `internal`, 404 `not_found`, 422 `invalid`, 400
`bad_request`); no operation, parameter or answer schema changed. The API reference of the kernel in these documents
([Feature sets](feature-sets.md), [The content REST API and the contract](rest-and-openapi.md)) is generated from
the same kernel main, so it and `@exponentialcms/api` 1.0.3 describe the same operations and codes. To compare your
own installation, run the export there and compare the file with the package's reference document.

## Forms, commerce and layouts

- **Forms** ([Forms](forms.md)): the kernel's set `forms` gives a form's fields and JSON Schema (`formsDefinition`),
  takes a submission as the form view does (`formsSubmit`, `POST /api/content/v1/forms/forms/{nodeId}/submissions`)
  and lists submissions for editors. `@exponentialcms/forms` renders and validates forms from the class definition.
- **Commerce** ([Commerce](commerce.md)): the set `commerce` has products with prices and options, the basket (a
  signed token for anonymous buyers, `X-Exponential-Basket`), checkout through the shop's operations and payment
  gateways, orders and the wish list. `@exponentialcms/commerce` uses it through `@exponentialcms/api`; its server
  part keeps the basket token on the server.
- **Layouts** ([Layouts](layouts.md)): `layout(urlAlias:)` reads a page of Exponential Layouts with its zones and
  blocks; the opt-in `LayoutEditor` adds drafts, block changes, publishing and previews. `@exponentialcms/layouts`
  maps blocks to components and drives live editing.

## Tests without a site: the mock

`@exponentialcms/mock` runs real GraphQL against a site's schema in memory, with an example site (folders, articles,
images, a layout, a shop) or your own fixtures. Use it in unit tests and as the target of end-to-end tests:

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

`mock.fetch` never touches the network. `exampleSite()` is a ready site to test against, and `startMockServer()`
serves a mock over HTTP for a browser or a whole app. `@exponentialcms/devtools` records every
request (operation, status, duration, retries, cache tags) for a debug panel or a log.

## Which kernel features each package uses

All of these are in the 6.0.15 kernel; most are off until a site switches them on. A package that calls a feature the
site has not switched on gets the server's error (`DISABLED`, or 404 for a set that is off), never a silent failure.

| Package | Kernel features | Switched on by |
|---|---|---|
| `@exponentialcms/client`, `query`, framework adapters | `/api/graphql`, cache tags, persisted queries | `exp:graphql:enable` |
| `@exponentialcms/write` | the mutations; `updateDraft` and `discardDraft` | `MutationsEnabled` (on with the API); `DraftEditing=enabled` (`--draft-editing`) |
| `@exponentialcms/layouts` | `layout`, `Location.layout`; with editing: `layoutDraft`, the layout mutations, `layoutPreview` | explayouts active; editing: `LayoutEditor=enabled` (`--layout-editor`) |
| `@exponentialcms/forms` | `contentClasses`; the set `forms` | `EnabledSetList[]=forms` |
| `@exponentialcms/commerce` | the set `commerce` (products, basket, checkout, orders, wish list) | `EnabledSetList[]=commerce` and a configured shop; business accounts are not in the kernel |
| `@exponentialcms/api` | every feature set | `EnabledSetList[]` per set |
| `@exponentialcms/auth` | the OAuth server with PKCE and `state`, the policy `oauth/authorize` | an OAuth application in Setup > oAuth admin |
| `@exponentialcms/realtime` | subscriptions at `/api/graphql/subscribe` (SSE) or WebSocket through Velocity | the API; `AnonymousSubscriptions` for anonymous use |
| `@exponentialcms/ai-tools` | the tron tool catalogue (set `tron`) and tron's MCP end point | `EnabledSetList[]=tron`, the tron extension |
| rich text links | `RichText.links` (GraphQL and REST) | always there |

Where a package README still names a kernel piece as missing, the package raises `KernelPieceMissingError` for it
until its next release wires the kernel feature listed here.

Two-factor sign-in is only ever done on the site's web form: no API (GraphQL, REST, SOAP) asks for a second factor,
and `@exponentialcms/auth` sends people to that form.

## Site packages: sevenx_themes_react

Site packages consume the SDK from npm like any other project. The React theme
[sevenx_themes_react](https://github.com/se7enxweb/sevenx_themes_react) (Composer package
`se7enxweb/sevenx-themes-react`) renders its pages in a Node.js service whose dependencies are listed in
`extension/sevenx_themes_react/ssr/package.json`. Since release 0.0.1.16 that file names six packages with caret
ranges, and `ssr/package-lock.json` resolves every one of them from `registry.npmjs.org`, with no `github:` source:

| Package | Range in `ssr/package.json` | npm | GitHub |
|---|---|---|---|
| `@exponentialcms/client` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client) |
| `@exponentialcms/layouts` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts) |
| `@exponentialcms/query` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query) |
| `@exponentialcms/react` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react) |
| `@exponentialcms/richtext` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext) |
| `@exponentialcms/write` | `^1.0.2` | [npm](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write) |

A site gets the theme through Composer as usual; the installer of the site package (or `npm run deps && npm run
build` in `ssr/`) installs these packages from npm. Nothing extra is needed: no GitHub access at build time, no token
and no registry entry for the scope. A server without npm uses the [prebuilt bundle](react/prebuilt-bundle.md) of the
release instead. The details of the service are in [React: building the SSR service](react/building-the-ssr-service.md).

A site package of your own does the same: list the `@exponentialcms` packages it uses in its `package.json` with a
caret range (`^1.0.2`), commit the lock file, and let Composer deliver the package and npm its dependencies.

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| `DISABLED`, HTTP 404 from `/api/graphql` | the API is off in that siteaccess: `exp:graphql:enable` ([Operations](operations.md#switching-the-api-on)) |
| the browser reports a CORS error | the app's origin is not in the siteaccess's CORS list ([CORS](cors-rate-limits-and-shield.md)) |
| `FORBIDDEN` on a field that the administration shows | the key's user lacks `content/read` there; check its roles ([Authentication](authentication.md)) |
| `Cannot query field` for a field the class has | the field is in `HiddenFieldList[]` or the class in `ExcludedClassList[]` of `graphql.ini`: both are left out of the schema |
| `ExponentialShieldChallengeError` | the request shield asked for a browser check: add the API path to the shield's exceptions |
| types no longer match the answers | the schema hash changed: run codegen again |
| `npm install` cannot find `@exponentialcms/...` | check the name (`@exponentialcms/<name>`, see [the package table](#the-packages-and-how-to-install-them)) and your registry settings (`.npmrc`) |
| a feature-set call answers 404 | the set is not in `rest.ini [ApiOperationSettings] EnabledSetList[]` of that siteaccess ([Feature sets](feature-sets.md)) |

More symptoms and fixes: [Operations, "Troubleshooting"](operations.md#troubleshooting-common-errors-and-fixes).
