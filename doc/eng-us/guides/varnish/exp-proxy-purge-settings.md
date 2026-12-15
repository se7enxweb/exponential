---
title: exp_proxy_purge settings for Varnish
audience: admin, hosting, developer
summary: The settings of the exp_proxy_purge extension that matter for Varnish - [GeneralSettings] (Enabled, Drivers, ChangePurges, TagHeader, SiteUrls, PathPrefix, RootNodeID, HistoryUrlsPerNode, MaxNodeUrls, QueueThreshold, QueueFailures, MaxQueueAge, LogFile, StatusEntries), [HttpSettings] and [Driver_varnish] (Servers, TagMode, TagMethod, TagRequestHeader, TagsPerRequest, BanMethod, BanHeader, UrlPurges, UrlMethod, AuthHeaderName, AuthHeaderValueFile) - with the cron part and the console.
keywords: exp_proxy_purge, exp_proxy_purge.ini, GeneralSettings, Enabled, Drivers, ChangePurges, inherit, TagHeader, SiteUrls, PathPrefix, RootNodeID, HistoryUrlsPerNode, MaxNodeUrls, QueueThreshold, QueueFailures, MaxQueueAge, LogFile, StatusEntries, HttpSettings, ConnectTimeout, Timeout, Retries, RetryDelayMs, VerifyTLS, Driver_varnish, Type, Servers, TagMode, xkey, ban, none, TagMethod, TagRequestHeader, xkey-purge, TagsPerRequest, BanMethod, BanHeader, X-Ban-Tags, UrlPurges, UrlMethod, AuthHeaderName, AuthHeaderValueFile, X-Purge-Token, cron, queue, ext:exp_proxy_purge:test
type: guide
---
# exp_proxy_purge settings for Varnish

[Varnish guide](README.md) · Previous: [httpcache.ini for Varnish](httpcache-ini-settings.md) · Next: [Purging](purging-tags-urls-and-bans.md)

`exp_proxy_purge` (package `se7enxweb/exp_proxy_purge`, GPL v2 or later) is the part that tells Varnish what changed.
Its settings live in `extension/exp_proxy_purge/settings/exp_proxy_purge.ini.append.php`; put your values in
`settings/override/exp_proxy_purge.ini.append.php` (or a siteaccess), never in the extension's file.

It ships with every Exponential installation and a new installation activates it, switched off: `Enabled=disabled`
and no `Drivers[]` until you set them. That is the safe default: nothing is sent, collected or queued, and the
extension's status page and console commands are there to prepare the configuration. Switch it on with
`Enabled=enabled` once `Drivers[]` names a `[Driver_<name>]` group with its `Servers[]`. Leave it switched off on a
site with no proxy in front: switched on without a driver it would still collect changes and queue large batches with
nowhere to send them.

## Contents

1. [GeneralSettings](#generalsettings)
2. [HttpSettings](#httpsettings)
3. [Driver_varnish](#driver_varnish)
4. [Which TagMode](#which-tagmode)
5. [The cron part and the queue](#the-cron-part-and-the-queue)
6. [The console and the status page](#the-console-and-the-status-page)

## GeneralSettings

| Setting | Default | Meaning |
|---|---|---|
| `Enabled` | `disabled` | While disabled nothing is collected, sent or queued. |
| `Drivers[]` | none | The drivers to send through, each the name of a `[Driver_<name>]` group. |
| `ChangePurges` | `inherit` | `inherit`: what the kernel's HTTP cache purges (`httpcache.ini ContentChangePurges`). `tags`: the changed nodes, objects and parents (tags `l`, `pl`, `rl`, `c`, `r`, `dq`) and their URLs. `all`: every page (tag `ez-all`) and the URLs. |
| `TagHeader` | `inherit` | The header the pages carry their tags in. `inherit` reads `httpcache.ini TagHeader` through the kernel, so the tags sent are the tags the pages were served with. |
| `SiteUrls[]` | none | Public base URLs (scheme and host, no trailing slash). URL purges are built on each. |
| `PathPrefix` | empty | The siteaccess `PathPrefix` of the public site, removed from URL aliases. |
| `RootNodeID` | `0` | The node shown at `/`; `0` when the `PathPrefix` node is the root. |
| `HistoryUrlsPerNode` | `5` | Older aliases of each node purged too (a rename or a move). Keep it above 0. |
| `MaxNodeUrls` | `200` | Most nodes of one change whose URLs are purged. |
| `QueueThreshold` | `50` | A web request whose batch has more items is queued for the cron part. `0` always sends at once. |
| `QueueFailures` | `enabled` | A failed send is queued once more. |
| `MaxQueueAge` | `86400` | Older queue entries are dropped. |
| `LogFile` | `exp_proxy_purge.log` | In `var/log/`; never contains a token. |
| `StatusEntries` | `30` | Sends kept for the status page. |

## HttpSettings

| Setting | Default | Behind Varnish on the same network |
|---|---|---|
| `ConnectTimeout` | `2` | keep |
| `Timeout` | `3` | keep; a purge answers in milliseconds |
| `Retries` | `2` | keep |
| `RetryDelayMs` | `200` | keep |
| `VerifyTLS` | `enabled` | Varnish is spoken to over plain HTTP on loopback or the private network, so this does not apply |

## Driver_varnish

```ini
[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://127.0.0.1:6081
TagMode=xkey
TagMethod=PURGE
TagRequestHeader=xkey-purge
TagsPerRequest=50
BanMethod=BAN
BanHeader=X-Ban-Tags
UrlPurges=enabled
UrlMethod=PURGE
AuthHeaderName=X-Purge-Token
AuthHeaderValueFile=/etc/exponential/varnish-purge.token
```

| Setting | Default | Meaning | Matches in the reference VCL |
|---|---|---|---|
| `Type` | | `varnish` | |
| `Servers[]` | | Every Varnish server, as `http://host:port`; each gets every request. | the `purgers` ACL must hold the sender |
| `TagMode` | `xkey` | `xkey`, `ban` or `none` | `xkey-purge` branch, `X-Ban-Tags` branch |
| `TagMethod` | `PURGE` | Method of tag purges | `req.method == "PURGE"` |
| `TagRequestHeader` | `xkey-purge` | Header that carries the tags, space-separated | `req.http.xkey-purge` (or `xkey-softpurge` for soft purges) |
| `TagsPerRequest` | `50` | Tags per request; more are split | |
| `BanMethod` | `BAN` | Method of bans (TagMode=ban, prefixes, "everything" with TagMode=none) | `req.method == "BAN"` |
| `BanHeader` | `X-Ban-Tags` | Header with the tag regular expression; `X-Ban-Header` names the tag header | `req.http.X-Ban-Tags` |
| `UrlPurges` | `enabled` | Also `PURGE` each changed URL | the URL branch |
| `UrlMethod` | `PURGE` | Method of URL purges | |
| `AuthHeaderName` | empty | Header with the shared secret | `X-Purge-Token` |
| `AuthHeaderValueFile` | empty | File (mode 0600) holding the secret, never the secret itself | `/etc/varnish/purge.token` holds the same value |

Copy the group into your override and add its name to `Drivers[]`. The group name is free (`[Driver_edge]`,
`[Driver_varnish_eu]`); `Type=varnish` makes it a Varnish driver.

## Which TagMode

| `TagMode` | Needs | Cost per purge | Choose when |
|---|---|---|---|
| `xkey` | the xkey vmod | an index lookup, objects removed at once | always, if the vmod can be installed |
| `ban` | nothing | a ban in the ban list, tested against objects by the lurker | the vmod cannot be installed |
| `none` | nothing | URL purges only; "everything" becomes a ban of `^/` per host | the pages carry no tags (HTTP cache off) |

With `ban`, keep the ban list short: `varnishadm ban.list` should not grow into thousands of entries. The reference VCL
writes bans the lurker can process.

## The cron part and the queue

A web request sends its batch at its end. Batches larger than `QueueThreshold`, and sends that failed
(`QueueFailures=enabled`), go to a queue, which the cron part sends:

```bash
php runcronjobs.php exp_proxy_purge
```

Run it every minute from a systemd timer as the user PHP runs as. `MaxQueueAge` drops entries that could not be sent
for a day.

## The console and the status page

```bash
./console ext:exp_proxy_purge:test --dry-run        # the requests each driver would send
./console ext:exp_proxy_purge:test                  # settings checked, a harmless probe sent
./console ext:exp_proxy_purge:purge --node=62       # what a change of node 62 purges
./console ext:exp_proxy_purge:purge --tag=c57,l62 --driver=varnish
./console ext:exp_proxy_purge:purge --all --dry-run
./console ext:exp_proxy_purge:status
./console ext:exp_proxy_purge:queue
```

The administration page `/exp_proxy_purge/status` (read only) shows the drivers, their checks, the queue, the last sends
and the log. The driver check reports, among other things, a `TagMode` other than `none` while the kernel sends no
tag header.

Scripts that publish content must call `expProxyPurge::registerListeners()` so their changes are purged too.

## Related pages

- [Purging: tags, URLs and bans](purging-tags-urls-and-bans.md)
- [Several Varnish servers and clusters](several-servers-and-clusters.md)
- [Security](security.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
