---
title: The GraphQL API for the React siteaccess
audience: admin, website-creator
category: hosting
order: 84
summary: The SSR service reads every page over the GraphQL API of the siteaccess it renders - switch it on with exp:graphql:enable, what the site package writes, the search set for the search page, and how to check that the API answers.
keywords: GraphQL, API, exp:graphql:enable, graphql.ini, GraphQLSettings, Enabled, SiteAccessList, siteaccess, rest.ini, ApiOperationSettings, EnabledSetList, search set, view resolve, API contract, X-Siteaccess
type: help
---
# The GraphQL API for the React siteaccess

The service reads pages only through the public API contract of the kernel, over GraphQL, in the siteaccess it
renders. The API must be switched on there.

## Switch it on

```bash
./console exp:graphql:enable --siteaccess=react            # dry run
./console exp:graphql:enable --siteaccess=react --apply
```

The site package `sevenx_multisite_react` does it at install for every siteaccess on `react_media`, by writing
`graphql.ini.append.php` with `[GraphQLSettings] Enabled=enabled` in the siteaccess's settings. Clear the INI cache
(`--clear-tag=ini`) after any change by hand.

## The search page

React's search page needs the API's `search` set: the siteaccess lists `search` in
`rest.ini [ApiOperationSettings] EnabledSetList[]`. Without it the search page is served by PHP.

## Check it

On the server, the service's health and a page:

```bash
curl -s http://127.0.0.1:7390/_ssr/health
curl -sI http://127.0.0.1:7390/react/ | grep -i '^x-exp'
```

A page that answers `X-Exp-SSR-Reason: error` and log lines about GraphQL usually mean the API is off for the
siteaccess, or the shield refuses the service's requests (check that `self.key` is readable by the site's user).

## Related pages

- [Permissions and what React shows](permissions-and-what-react-shows.md)
- [The request shield and React](the-request-shield-and-react.md)
