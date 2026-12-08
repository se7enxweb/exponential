# Several web nodes and load balancers
> Exponential React · developer and operations guide · [All pages](README.md)

How to run the React design on an installation served by more than one web node behind a load balancer: one SSR
service per node, shared API answers in Valkey, purges that reach every node, identical builds, and how to tell
which node answered.

## One service per node

Each web node runs its own SSR service on its own loopback address and its own route with the PHP fallback. The
services do not talk to each other; each has its own page cache in memory and in `EXP_SSR_CACHE_DIR`. A node whose
service is down serves PHP media, so a load balancer needs no special health rule for Node.

| Shared between nodes | Per node |
|---|---|
| the content, the database, the kernel's caches as configured | the SSR process and its page cache |
| the API answer cache, when every service uses the same `EXP_SSR_VALKEY_URL` and `EXP_SSR_VALKEY_PREFIX` | `ssr/dist` (must be the same build everywhere) |
| `ssr/site.config.json`, when the installation tree is synchronized | the systemd unit or vcc's `vcc-node@<site>` |

## Shared API answers

```bash
EXP_SSR_VALKEY_URL=redis://10.0.0.5:6379/0
EXP_SSR_VALKEY_PREFIX=expssr:site:
```

An answer fetched on one node is a hit on the others; a purge on one node drops it everywhere. Keep the Valkey
address on a private network.

## Purges that reach every node

The kernel's webhook end point names one address. Two ways:

1. **One end point per node.** Register an end point for each node at an address the host running the cron part
   `graphqlwebhooks` can reach. The service then listens on that private address:

   ```bash
   EXP_SSR_LISTEN=10.0.0.11:7390
   EXP_SSR_ALLOW_PUBLIC=1        # required for any address that is not loopback
   ```

   ```bash
   ./console exp:graphql:webhooks --add=react_ssr_node1 --url=http://10.0.0.11:7390/_ssr/webhook \
       --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
   ```

   Close that address to the outside: `/_ssr/purge` has no authentication and relies on not being reachable.

2. **One end point, the other nodes purged from the first.** Register the webhook for one node and forward its purge
   to the others with `POST /_ssr/purge` (same tags) from a trusted script on the private network.

The API answers in Valkey need only one purge in either case; the page caches need one per node.

## Identical builds

A different `ssr/dist` on two nodes produces two versions of the same page, and the parity checks become
unpredictable. Deploy a new build to every node, then restart every service:

```bash
vcc node restart <site>                         # vcc, on each node
systemctl restart exp-react-ssr@<site user>     # systemd, on each node
```

`GET /_ssr/health` gives `version`; compare it across nodes after a deploy. The prebuilt bundle of a release is the
same file everywhere (its SHA-256 is pinned in `ssr/bundle.sha256`).

## Which node answered

The service's own headers do not name the node. Add a node header in your front (for example `X-Exp-Node`), and
use `X-Request-Id`, which the service writes into its log line, to find the request in that node's log.

```bash
for i in 1 2 3 4 5 6; do curl -sI https://www.example.com/react/ | grep -iE '^(x-exp-node|x-exp-render|x-exp-ssr-cache)'; done
```

## Clocks

The request shield's `X-Exp-Self` signature carries its time and is valid for two minutes. Keep NTP running on every
node, or signatures are refused and the shield treats the service as a visitor.

## Sessions

Pages drawn for one session read the kernel's session through the session end point. Every node must see the same
sessions (a shared session store), as the PHP site already requires behind a load balancer.

## See also

- [The API answer cache](api-answer-cache.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [Running with vcc](running-with-vcc.md)
- [Health and monitoring](health-and-monitoring.md)
- [Deploy checklist](deploy-checklist.md)
