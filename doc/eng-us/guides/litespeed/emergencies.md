---
title: LiteSpeed Cache emergencies
audience: admin, hosting
summary: What to do when LSCache misbehaves - the kill switch (one command or one button: everything purged, every answer no-cache at once, on every runtime), the automatic cross-user check that throws it, failed purges queued and retried with an alert after five failures, and taking LiteSpeed caching off one virtual host in one step.
keywords: kill switch, litespeed.off, --kill, --revive, cross-user check, CheckUrls, CheckMarkers, /user/logout, Check=enabled, AlertAfterFailures, queue, retry, cron part exp_proxy_purge, disable per vhost, --config=ols --disable, Enabled=disabled, rollback, status page
type: guide
---
# Emergencies

[LiteSpeed guide](README.md) · Previous: [Runtimes](runtimes.md) · Next: [Testing](testing.md)

## Contents

1. [The kill switch](#the-kill-switch)
2. [The cross-user check](#the-cross-user-check)
3. [Purges that fail](#purges-that-fail)
4. [Taking LiteSpeed caching off a virtual host](#taking-litespeed-caching-off-a-virtual-host)

## The kill switch

```bash
./console ext:exp_proxy_purge:litespeed --kill="pages of members seen by visitors"
./console ext:exp_proxy_purge:litespeed --revive
```

or the button **Kill switch: stop caching now** in the LiteSpeed Cache section of the status page
(`exp_proxy_purge/status`, Setup). It purges everything LSCache holds for the virtual host (`X-LiteSpeed-Purge: *`) and
writes `var/<site>/litespeed.off`; from then on every answer goes out `X-LiteSpeed-Cache-Control: no-cache`, rendered
or from the kernel's cache, under every runtime. The file is outside the cache directory, so clearing caches does not
undo it. The status page shows it on, with the reason and who threw it; **Kill switch off** (or `--revive`) ends it.

## The cross-user check

With `exp_proxy_purge.ini [LiteSpeedSettings] Check=enabled` (the default), every run of the cron part
`exp_proxy_purge` asks each `CheckUrls[]` page (default: the front page of every `SiteUrls[]` entry) twice without any
cookie, through LiteSpeed. When a text of `CheckMarkers[]` (default `/user/logout`, the sign-out link) is in an answer,
a signed-in page reached an anonymous visitor: the kill switch goes on at once, the log gets an `ALERT` line and the
error log an entry. It also reports any `X-LiteSpeed-*` header that reached the visitor. Run it by hand with
`./console ext:exp_proxy_purge:litespeed --check` (`--dry-run` reports without acting). Add markers that only your
members' pages carry.

## Purges that fail

Publishing never waits for a purge. A send that fails (an HTTP purge answered with an error, a timeout) is queued and
retried by the cron part. After `[GeneralSettings] AlertAfterFailures` sends in a row failed for one driver (default
5), the log gets an `ALERT` line and the status page an **Alert** section, until a send works again.

## Taking LiteSpeed caching off a virtual host

In one step:

1. Write the disabled server configuration and reload gracefully:
   `./console ext:exp_proxy_purge:litespeed --config=ols --disable` (or `--config=lsws --disable`): the same block with
   `ls_enabled 0`, `checkPublicCache 0`, `checkPrivateCache 0` (`CacheLookup off` on Enterprise).
2. Set `httpcache.ini [LiteSpeedSettings] Enabled=disabled` and clear the INI cache: the kernel sends no LiteSpeed
   header any more.

To return, write the normal configuration and set `Enabled` back. The status page names both steps.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
