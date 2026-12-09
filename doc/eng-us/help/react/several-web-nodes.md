---
title: React on several web nodes
audience: admin, hosting
category: hosting
order: 88
summary: Run Exponential React behind a load balancer - one SSR service per node, the same ssr/dist and site.config.json everywhere, Valkey to share API answers, one webhook end point per node for the page caches, and how to tell which node answered.
keywords: several nodes, cluster, load balancer, HAProxy, web nodes, Valkey, shared cache, webhook per node, EXP_SSR_ALLOW_PUBLIC, private network, X-Exp-Node, deploy, ssr/dist
type: help
---
# React on several web nodes

## One service per node

Each web node runs its own SSR service on its own loopback address, with the same build and the same settings:

- the same `extension/sevenx_themes_react/ssr/dist` (deploy it to every node, then restart each service);
- the same `site.config.json` (or the same file named by `EXP_SSR_SITE_CONFIG`);
- the same environment, apart from anything node-specific.

If a node's service is down, that node serves PHP; the other nodes are not affected.

## Share the API answers

Point every service at the same Valkey with the same prefix (`EXP_SSR_VALKEY_URL`, `EXP_SSR_VALKEY_PREFIX`). An
answer fetched on one node is then a hit on all, and one purge drops it everywhere.

## Purge every page cache

Each node's page cache is its own. Either:

- register one webhook end point per node, at an address the host running the cron part can reach: the service then
  listens on the node's private address (`EXP_SSR_LISTEN`) with `EXP_SSR_ALLOW_PUBLIC=1`, and that address is closed
  to the outside; or
- purge the other nodes from the first one with `POST /_ssr/purge`.

## Which node answered

Let the front add a header that names the node (for example `X-Exp-Node`), and read it next to `X-Exp-Render`.

## Related pages

- [Purging with the webhook](purging-with-the-webhook.md)
- [The API answer cache and Valkey](the-api-answer-cache-and-valkey.md)
