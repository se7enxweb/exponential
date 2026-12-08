# Switching on GraphQL and the feature sets (rest.ini EnabledSetList)

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service needs the GraphQL API in the React siteaccess, and two feature sets of the API contract for its error
and search pages. Everything is off by default in Exponential, and each switch is per siteaccess. This page lists
every switch, the command that sets it, and how to check that it took effect.

## 1. The GraphQL API

```bash
./console exp:graphql:enable --siteaccess=react            # dry run: shows what would change
./console exp:graphql:enable --siteaccess=react --apply    # writes it
```

The command sets `graphql.ini [GraphQLSettings] Enabled=enabled` and adds the siteaccess to `SiteAccessList[]`.
Useful options of the same command:

| Option | Meaning |
|---|---|
| `--siteaccess=` | the siteaccesses it answers in, comma separated (default: every siteaccess) |
| `--origin=` | a front end allowed to call it from a browser (CORS) |
| `--key-for=<login> --key-public` | a public read key a front end may ship (only `graphql:read`, the siteaccesses of `--siteaccess`, an owner who only reads) |
| `--layout-editor` | the layout editor: `layoutDraft`, `layoutPreview`, its mutations, the event `layout.publish` |
| `--draft-editing` | `updateDraft` and `discardDraft` |

The content REST API follows: `rest.ini [ContentApiSettings] Enabled=graphql` (the default) means "on wherever
GraphQL is on".

## 2. The feature sets

```ini
# settings/siteaccess/react/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view       # view.resolve: React draws media's 404 pages (shipped by sevenx_themes_react)
EnabledSetList[]=search     # search.page: React draws the search page
```

`sevenx_themes_react` ships the first line in its own `settings/siteaccess/react/rest.ini.append.php`:

```ini
# react_media asks view.resolve why an address has no content, to draw media's error page for it with
# its status (the 404 of an address that matches nothing). Without the set the page comes from PHP media.
[ApiOperationSettings]
EnabledSetList[]=view
```

Add `search` in the siteaccess's own settings when you switch the search page on (`enabledModules`
`content/search` in `site.config.json`). Every set is optional: without it, PHP media draws that page.

## 3. The session end point for the user pages

The sign-in page reads `accountForms` from `<prefix>/graphql/query` as the visitor. A visitor who is not signed in
uses the Anonymous role, which needs the policy **`graphql/query`**, limited to the React siteaccess. Add it in the
administration (Roles, Anonymous, New policy, module `graphql`, function `query`, limitation SiteAccess).
The policies `user/login` and `oauth/authorize` of the Anonymous role must also list the React siteaccess, as for
any public siteaccess.

## 4. Clear the caches

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=graphql --allow-root-user
```

On a web server that keeps PHP workers (PHP-FPM, Velocity), reload them afterwards (`exp:velocity deploy` does both;
see [exp:velocity deploy](velocity-deploy.md)).

## 5. Check

```bash
# GraphQL answers in the siteaccess
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ siteaccess { name languages } }"}'
# the sets that are on
curl -s -H 'X-Siteaccess: react' https://www.example.com/api/content/v1/operations | head -c 600
# view.resolve
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
```

| Answer | Meaning |
|---|---|
| `{"errors":[{"message":"The GraphQL API is switched off in this siteaccess." ... "code":"DISABLED"}]}`, 404 | step 1 is missing for this siteaccess |
| 404 `not_found` from `/view/resolve` | the set `view` is off in this siteaccess |
| `kernelError` missing in the answer | a kernel from before PR 482: update the kernel |

## What each switch gives React

| Switch | Pages React draws with it | Without it |
|---|---|---|
| GraphQL on | every content page | every page from PHP (`error` declines) |
| `view` | the 404 pages (kernel errors 20 and 3) | 404 pages from PHP |
| `search` | `content/search` and its view parameters | search from PHP |
| Anonymous `graphql/query` | `user/login` | sign-in page from PHP |

## See also

- [The content API the SSR service uses](api-overview.md)
- [view.resolve in the SSR service](view-resolve-in-react.md)
- [search.page](search-page-operation.md)
- [accountForms](account-forms.md)
- [Feature sets](../feature-sets.md)
- [Operations: switching the API on](../operations.md)
