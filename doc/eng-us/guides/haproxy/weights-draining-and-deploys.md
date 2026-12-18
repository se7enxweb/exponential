---
title: Weights, draining and zero-downtime deploys with HAProxy and Exponential
audience: admin, hosting
summary: Running an Exponential cluster behind HAProxy without downtime - weights and backup servers, changing them at runtime through the stats socket, draining and maintenance, the last-server rule that never lets the last serving node leave, weights that follow a node the server depends on, graceful reloads that keep runtime state, and the order of a deploy (drain, exp:velocity deploy, check, ready) one node at a time.
keywords: HAProxy, weight, backup, set weight, set server state drain, maint, ready, stats socket, socat, server-state-file, load-server-state-from-file, show servers state, graceful reload, systemctl reload haproxy, haproxy -c, zero downtime, rolling deploy, drain, maintenance, last server, exp:velocity deploy, PHP-FPM reload, maintenance mode, dependency weight, hysteresis
type: guide
---
# Weights, draining and deploys

[HAProxy guide](README.md) · Previous: [Health checks](health-checks.md) · Next: [Sessions, files and caches](sessions-files-and-caches.md)

## Contents

1. [Weights and backup servers](#weights-and-backup-servers)
2. [Changing state at runtime](#changing-state-at-runtime)
3. [The last-server rule](#the-last-server-rule)
4. [Weights that follow a dependency](#weights-that-follow-a-dependency)
5. [Reloading HAProxy without losing anything](#reloading-haproxy-without-losing-anything)
6. [Maintenance one node at a time](#maintenance-one-node-at-a-time)
7. [A zero-downtime deploy](#a-zero-downtime-deploy)
8. [Exponential Platform](#exponential-platform)

## Weights and backup servers

```haproxy
backend be_example_https
    balance roundrobin
    server node1 10.0.0.11:9444 send-proxy-v2 check weight 100
    server node2 10.0.0.12:9444 send-proxy-v2 check weight 100
    server node3 10.0.0.13:9444 send-proxy-v2 check weight 30
    server standby 10.0.0.14:9444 send-proxy-v2 check backup inter 30s
```

- A server receives traffic in proportion to its weight (1 to 256): here 100 : 100 : 30.
- Weight 0 receives no new traffic, like a drain, but the server stays UP for the checks.
- `backup` servers receive traffic only when no regular server can; `inter 30s` checks a standby less often.
- Weigh by what a node can take next to its other work, not by its size alone. A node that also runs a database
  serves at a lower weight in production.
- `balance roundrobin` suits page requests; `balance leastconn` suits backends with long requests (exports, imports,
  the administration of a busy site).

## Changing state at runtime

The stats socket (`stats socket /var/lib/haproxy/stats mode 600 level admin` in `global`) changes servers without a
reload:

```bash
S=/var/lib/haproxy/stats
echo "show servers state be_example_https" | socat stdio $S
echo "set server be_example_https/node1 state drain" | socat stdio $S   # no new connections
echo "set server be_example_https/node1 state maint" | socat stdio $S   # out, even for checks
echo "set server be_example_https/node1 state ready" | socat stdio $S   # back in
echo "set weight be_example_https/node3 10" | socat stdio $S            # runtime weight
```

- **drain**: existing connections and persistent sessions finish, new ones go elsewhere. Use it before work on a node.
- **maint**: the server is out at once and its checks stop. Use it when the node will be unreachable.
- Change a site's HTTP and HTTPS backends together (or make the HTTPS servers `track` the HTTP ones so they follow).
- Runtime changes are lost on a reload unless the server state file is used (below).

## The last-server rule

Most outages behind a load balancer in production were not caused by a node failing but by a node being drained
while the other one was failing its checks, or by two drains of different nodes overlapping in one backend. The rule
that fixed it:

> A server may leave a backend (drain, maintenance, a restart of the engine behind it) only while **every other
> server of that backend** is UP, has a weight above 0, and answers the backend's own health check right now.

- Check it immediately before the change, under a lock on the load balancer, so two operators or two scripts can never
  both pass.
- Check the other servers with the backend's own check (PROXY header, TLS, SNI, URI, `Host`, expected answer), not with
  a different request.
- Keep watching while the server is drained, and put it back at once if the others stop serving.
- Last-resort servers ([Health checks](health-checks.md#a-floor-so-a-backend-is-never-empty)) do not count as
  "other servers".
- One implementation used by every tool that drains (deploy scripts, engine restarts, maintenance), and a lint that
  flags scripts that write `set server ... state drain` to the socket themselves.

## Weights that follow a dependency

A web node can be only as fast as another node it depends on: a node whose database primary or shared file store
lives on a busy neighbor becomes slower than the neighbor itself. Production lowers such a node's weight (50 to 5,
never 0) after two readings in a row of the neighbor's load above a threshold, and restores it after five readings
below a lower threshold. The gap between the two thresholds (hysteresis) keeps the weight from flapping; a missing
reading never changes anything; the last-server rule applies. Do not combine this with an agent check on the same
server: both would set its weight.

## Reloading HAProxy without losing anything

```haproxy
global
    server-state-file /var/lib/haproxy/server-state
defaults
    load-server-state-from-file global
```

```bash
haproxy -c -f /etc/haproxy/haproxy.cfg                                   # check first, always
echo "show servers state" | socat stdio /var/lib/haproxy/stats > /var/lib/haproxy/server-state
systemctl reload haproxy                                                 # graceful
```

- A reload starts new processes with the new configuration; old processes finish their connections. No visitor
  connection is dropped.
- Saving `show servers state` to the state file right before the reload carries drains, maintenance and runtime
  weights over to the new processes (add an `ExecReload` step or do it in your apply tool). Without it, a reload resets
  every server to what the file says, which can put a node back in service in the middle of its deploy.
- A server disabled at runtime stays disabled across reloads when the state file carries it, which includes agents
  disabled with `disable agent`; re-enable them with `enable agent <backend>/<server>`.
- Change one site's backends at a time, check, apply, compare the runtime state before and after, and keep a dated copy
  of every configuration you replace.
- If a tool generates parts of `haproxy.cfg`, it must keep per-server options (weights, agent options, `disabled`) when
  it runs again; mark generated blocks so nobody edits them by hand.

## Maintenance one node at a time

1. Drain the node in every backend of the site (last-server rule first).
2. Wait for its connections to finish: `show servers conn` or the `scur` column of `show stat` reaching 0, or a fixed
   time longer than your slowest request.
3. Do the work: update, restart, reboot. Exponential's maintenance mode answers `503` with `Retry-After` on that node
   if visitors could still reach it directly.
4. Check the node on its own address (`curl --resolve www.example.com:443:10.0.0.11 https://www.example.com/`), then the
   health route.
5. Set it `ready`, watch it take traffic, then the next node.

## A zero-downtime deploy

For a PHP change on a cluster of Exponential nodes:

```bash
# on the load balancer: node1 out (refused if node2 is not serving)
echo "set server be_example_http/node1 state drain"  | socat stdio /var/lib/haproxy/stats
echo "set server be_example_https/node1 state drain" | socat stdio /var/lib/haproxy/stats

# on node1: the code, then every step that makes the running PHP see it
git pull --ff-only                                    # or your deploy tool
./console exp:velocity deploy --allow-root-user       # autoloads, INI cache, template caches, PHP-FPM reload, Velocity restart

# check node1 directly, then back in
curl -s -o /dev/null -w '%{http_code}\n' --resolve www.example.com:443:10.0.0.11 https://www.example.com/api/content/v1/health/ready
echo "set server be_example_http/node1 state ready"  | socat stdio /var/lib/haproxy/stats
echo "set server be_example_https/node1 state ready" | socat stdio /var/lib/haproxy/stats
# then node2 the same way
```

- `exp:velocity deploy` runs the steps in order and stops at the first failure
  ([Velocity engines](../../bc/6.0/velocity-engines.md)); a PHP-FPM `reload` (not `restart`) finishes running
  requests.
- **Database migrations** that the new code needs run once, at the switch: either the migration is compatible with the
  old code (add columns first, use them in the next release), or the site goes into maintenance mode for the switch.
- **Caches on the shared disk** (DFS) are cleared once; caches local to each node (Velocity's response cache, the HTTP
  cache directory, an nginx microcache) are cleared on each node after its deploy.
- Keep the nodes on the same code: a request may reach either node, and a form rendered by the new code may be posted
  to the old one while the deploy runs. Keep a deploy short and avoid changing form fields and their handling in the
  same release.

## Exponential Platform

The same sequence applies. On a node: the code, `composer install --no-dev` only if the lock file changed (from a
build, not on a serving node if you can avoid it), `php bin/console cache:clear --env=prod` (warm-up included), then a
graceful PHP-FPM reload. The Symfony cache is local to each node, so clear it on each. Platform's HTTP cache purges
must reach every node's cache, or use a shared Varnish
([Sessions, files and caches](sessions-files-and-caches.md#exponential-platform)).

## Related pages

- [Deploying (guide)](../deploying.md)
- [Deploying changes (hosting)](../../help/hosting/operations/deploying-changes.md)
- [Maintenance mode](../maintenance-mode.md)
- [Upgrading](../upgrading.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
