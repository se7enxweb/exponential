---
title: Setting up LiteSpeed Cache for Exponential, step by step
audience: admin, hosting
summary: Write the LSCache part of the OpenLiteSpeed or LiteSpeed Enterprise virtual host from the console, switch on the kernel's LiteSpeed headers in httpcache.ini, configure exp_proxy_purge's litespeed driver with a 0600 token file, and see the first hit and the first purge - each step with its check; why .htaccess is only a fallback.
keywords: install LSCache, OpenLiteSpeed, LiteSpeed Enterprise, vhconf.conf, module cache, enableCache 0, checkPublicCache, CacheKeyModify, extraHeaders, accessControl, trusted T, httpcache.ini, LiteSpeedSettings, Enabled=auto, exp_proxy_purge, Driver_litespeed, TokenFile, Servers[], PurgePath, SiteUrls[], .htaccess fallback, step by step, setup
type: guide
---
# Setting up LiteSpeed Cache, step by step

[LiteSpeed guide](README.md) · Next: [Signed-in users](signed-in-users.md)

The steps below take a site served by OpenLiteSpeed or LiteSpeed Enterprise (with LSAPI PHP, or with PHP-FPM or
Velocity behind it, see [Runtimes](runtimes.md)) and switch LSCache on for it. Each step ends with a check.

## Contents

1. [What the installers do](#what-the-installers-do)
2. [Step 1: the server configuration](#step-1-the-server-configuration)
3. [Step 2: the kernel's headers](#step-2-the-kernels-headers)
4. [Step 3: exp_proxy_purge and its token](#step-3-exp_proxy_purge-and-its-token)
5. [Step 4: the first hit and the first purge](#step-4-the-first-hit-and-the-first-purge)
6. [The .htaccess fallback, and why to avoid it](#the-htaccess-fallback-and-why-to-avoid-it)

## What the installers do

A new installation made under LiteSpeed sets LSCache up by itself, whatever the site package. The setup wizard
(and with it the kickstarter and `exp:install`) recognizes LiteSpeed by its own request (`PHP_SAPI` `litespeed`, or
`SERVER_SOFTWARE` LiteSpeed); on the command line, set `EXP_INSTALL_LITESPEED=1`. It then writes to
`settings/override`:

- `httpcache.ini`: `[LiteSpeedSettings] Enabled=auto` and `CachedSiteAccesses[]=site`, `[HttpCacheSettings]
  TagHeader=X-LiteSpeed-Tag`. With `auto` the kernel sends LSCache's headers only while PHP answers through
  LiteSpeed; moved to Apache or nginx, the site sends none.
- `exp_proxy_purge.ini`: `Enabled=enabled`, `Drivers[]=litespeed`, `SiteUrls[]` with the site's address, and
  `[Driver_litespeed]` with `Delivery=header` and a `TokenFile`.
- `settings/override/litespeed-purge.token`: a new random token, mode 0600.

Installed anywhere else, nothing of this is written. The server configuration (step 1) belongs in the virtual host,
the recommended place; the hosting tools write it there. On an existing site, follow the steps by hand.

## Step 1: the server configuration

Print the configuration for your edition and put it in the virtual host:

```bash
./console ext:exp_proxy_purge:litespeed --config=ols --purge-from=127.0.0.1    # OpenLiteSpeed: vhconf.conf
./console ext:exp_proxy_purge:litespeed --config=lsws --purge-from=127.0.0.1   # LiteSpeed Enterprise: virtual host directives
```

What it holds, and why:

- **`module cache` with `enableCache 0` and `enablePrivateCache 0`**, `checkPublicCache 1`, `checkPrivateCache 1`:
  nothing is kept unless Exponential's `X-LiteSpeed-Cache-Control` says so for that answer.
- **`CacheKeyModify -qs:utm*`**, `-qs:gclid`, `-qs:fbclid`, `-qs:msclkid`, `-qs:mc_*`: tracking parameters are left
  out of the cache key, so `/news?utm_source=x` is answered from the copy of `/news` (tested).
- **`extraHeaders` with `unset X-LiteSpeed-Tag`**, `unset X-LiteSpeed-Cache-Control`, `unset X-LiteSpeed-Vary`:
  OpenLiteSpeed 1.9.6 removes these from an answer served from the cache, but passes them on with an answer that was
  not (tested). The unset hides them and caching and purges still work. Add it to every context that serves the site
  (the PHP context, or the proxy context for PHP-FPM or Velocity).
- **`accessControl { allow ALL, 127.0.0.1T }`** at server level (OpenLiteSpeed) or the Allowed List (Enterprise): the
  trailing `T` marks a trusted address, the only kind LiteSpeed accepts a `PURGE` request from. Every other address
  gets `405` (tested). Add the cron host if it is another machine.

Reload the server gracefully. **Check:** the site still answers; `curl -sI https://www.example.com/` shows no
`X-LiteSpeed-Tag` header.

## Step 2: the kernel's headers

In `settings/override/httpcache.ini.append.php`:

```ini
[LiteSpeedSettings]
# auto under LSAPI; enabled when PHP-FPM or Velocity run behind LiteSpeed
Enabled=auto
SignedIn=private
PrivateMaxAge=120
PublicMaxAge=300
TagPrefix=auto
# empty: [HttpCacheSettings] CachedSiteAccesses[]; never the admin siteaccess
CachedSiteAccesses[]
CachedSiteAccesses[]=site
```

The kernel's own HTTP cache (`[HttpCacheSettings] Enabled`) may be on or off. On is recommended: LSCache answers
first, and what it does not hold (a purged page, an expired one, a signed-in visitor's page) is answered by the
kernel's cache instead of a full render; its answers carry the same LSCache headers. Set
`[HttpCacheSettings] TagHeader=X-LiteSpeed-Tag` so the kernel cache and `exp_proxy_purge` name the same tags.

Public copies are made for HTTPS only (`PublicSchemes[]`, default `https`), because LSCache does not key on
`X-Forwarded-Proto` (see [Security](security.md)).

Clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini`) and reload PHP. **Check:** a second request for the
front page answers `X-LiteSpeed-Cache: hit`.

## Step 3: exp_proxy_purge and its token

Install the extension (`composer require se7enxweb/exp_proxy_purge`), activate it, and create the token file, owned by
the user PHP runs as:

```bash
openssl rand -hex 32 > /etc/exponential/litespeed-purge.token
chown <php-user> /etc/exponential/litespeed-purge.token
chmod 600 /etc/exponential/litespeed-purge.token
```

In `settings/override/exp_proxy_purge.ini.append.php`:

```ini
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=litespeed
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_litespeed]
Type=litespeed
Delivery=header
Servers[]
Servers[]=http://127.0.0.1:80
PurgePath=/exp_proxy_purge/lspurge
TokenFile=/etc/exponential/litespeed-purge.token
```

The driver refuses a token file that others can read (mode other than `0600` or `0400`). The token is never in an
INI file, a log line or the status page. **Check:** `./console ext:exp_proxy_purge:status` says `Driver litespeed
(litespeed): ready`, and `./console ext:exp_proxy_purge:litespeed` shows the kernel headers, the tag prefix and the
kill switch `off`.

## Step 4: the first hit and the first purge

1. Ask a page twice: the first answer says `X-LiteSpeed-Cache: miss`, the second `hit` ([Testing](testing.md)).
2. Edit and publish that page in the admin. The publish's own answer carries `X-LiteSpeed-Purge`; LiteSpeed removes it
   and drops the page.
3. Ask the page again: `miss`, with the new text. Then `hit`.
4. From the console: `./console ext:exp_proxy_purge:purge --node=2` purges through the endpoint and prints `200`.

## The .htaccess fallback, and why to avoid it

Where the virtual host cannot be changed (some shared hosting), `./console ext:exp_proxy_purge:litespeed --config=htaccess`
prints the smallest block for `.htaccess`: `CacheLookup on` inside `<IfModule LiteSpeed>`, nothing else. The kernel's
headers do the rest.

It is a fallback, and a poor one for production: LiteSpeed looks for, reads and applies `.htaccess` files per
directory on every request, which is real load on a busy site, and rules there can be changed by anyone who can write
the document root, which makes the cache hard to reason about and hard to administer. Write the virtual host
configuration whenever you can. Never add a rule that sets the cache-control environment
(`[E=cache-control:max-age=...]`) for every answer: on OpenLiteSpeed 1.9.6 it kept answers that set cookies and answers
to requests with cookies (tested). The older guide [Page caching with LiteSpeed (rewrite rules)](../litespeed-page-cache.md)
describes that approach for sites without the kernel's headers.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
