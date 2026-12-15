---
title: Several Varnish servers and Exponential clusters
audience: admin, hosting
summary: Purges that reach every Varnish server (Servers[] of the Varnish driver), one Varnish in front of several web servers (directors, round robin, health), the kernel's HTTP cache in a cluster (SharedStateDir, SharedStateCacheTime), and the order of purges across the layers.
keywords: cluster, several Varnish servers, Servers[], directors, round_robin, fallback, health probe, load balancer, several web servers, SharedStateDir, SharedStateCacheTime, eZDFSFileHandler, MountPointPath, purgers ACL, private network, queue, cron
type: guide
---
# Several Varnish servers and clusters

[Varnish guide](README.md) · Previous: [Security](security.md) · Next: [Velocity and Varnish](velocity-and-varnish.md)

## Contents

1. [Several Varnish servers](#several-varnish-servers)
2. [One Varnish, several web servers](#one-varnish-several-web-servers)
3. [The kernel's HTTP cache in a cluster](#the-kernels-http-cache-in-a-cluster)
4. [Checklist](#checklist)

## Several Varnish servers

Every Varnish keeps its own copies, so every purge must reach every Varnish. `exp_proxy_purge` sends each request to
each entry of `Servers[]`:

```ini
[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://10.0.0.11:6081
Servers[]=http://10.0.0.12:6081
TagMode=xkey
AuthHeaderName=X-Purge-Token
AuthHeaderValueFile=/etc/exponential/varnish-purge.token
```

- Each Varnish lists every web server and cron host in `acl purgers`, and holds the same token.
- A Varnish that cannot be reached gets its purge from the queue later (`QueueFailures=enabled`, the cron part every
  minute). Until then it may serve old pages: watch `./console ext:exp_proxy_purge:status`.
- Two Varnish servers in a row (an edge Varnish in front of a shield Varnish) are both listed; purge order does not
  matter as long as both receive the purge.

## One Varnish, several web servers

Use a director instead of a single backend:

```vcl
import directors;

backend web1 { .host = "10.0.0.21"; .port = "8080"; .probe = { ... } }
backend web2 { .host = "10.0.0.22"; .port = "8080"; .probe = { ... } }

sub vcl_init {
    new web = directors.round_robin();
    web.add_backend(web1);
    web.add_backend(web2);
}

sub vcl_recv {
    set req.backend_hint = web.backend();
    ...
}
```

Replace `set req.backend_hint = exponential;` in the reference VCL. `std.healthy(req.backend_hint)` then reports the
director healthy while one web server is. List every web server in `acl purgers`, and Varnish's address in each web
server's `TrustedProxies[]`.

## The kernel's HTTP cache in a cluster

Each web server keeps its own HTTP cache store. A publish on one server must purge the store of all of them, or
Varnish refetches the old page from another server. That is what `SharedStateDir` does:

| `SharedStateDir` | Behavior |
|---|---|
| empty (default) | with the DFS cluster handler (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) the folder `exphttpcache` on its shared disk (`[eZDFSClusteringSettings] MountPointPath`); one server: nothing changes |
| `<path>` | a folder on a disk every server mounts |
| `disabled` | each server's purges stay its own: wrong behind a shared Varnish |

`SharedStateCacheTime=2` lets each server keep the shared state for two seconds in APCu. A purge made on another server
reaches this one within that time, so a Varnish fetch less than two seconds after a publish may still see the old page
from another server. With `xkey-softpurge` this does not matter; with hard purges keep it at `2` or lower it to `0`.

## Checklist

- [ ] Every Varnish in `Servers[]`; every sender in each `acl purgers`; one token everywhere.
- [ ] The cron part runs on one server every minute.
- [ ] `SharedStateDir` reaches every web server.
- [ ] Every web server trusts every Varnish address.

## Related pages

- [exp_proxy_purge settings](exp-proxy-purge-settings.md)
- [The role-aware HTTP cache, "Several web servers"](../../bc/6.0/httpcache.md#several-web-servers-a-cluster)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
