---
title: logfile.ini [ViewCountSettings]
audience: developer, admin
category: examples
summary: "The settings of [ViewCountSettings] in logfile.ini: SiteAccessList, AllSiteAccesses, MatchSiteAccess, Nodes, NodeName, MirrorDir, PrimaryCommand, RemoteShell ..."
keywords: logfile.ini, ViewCountSettings, INI, setting, SiteAccessList, AllSiteAccesses, MatchSiteAccess, Nodes, NodeName, MirrorDir, PrimaryCommand, RemoteShell, UpdateFollowsCollect, MarkerMaxAge, StateDir, LockTimeout, RotatedSuffixes, MaxLineLength, LineRegexp, ViewModes, Methods, Statuses, SkipExtensions, SkipPathPrefixes, BotUserAgents, SkipEmptyUserAgent
type: generated
generated: exp:help:examples
---
# logfile.ini [ViewCountSettings]

The block `[ViewCountSettings]` of `settings/logfile.ini`, with 22 setting(s).

Never edit `settings/logfile.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/logfile.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/logfile.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/logfile.ini.append.php` in an extension (read when the extension is active).

## SiteAccessList

> Which siteaccesses one run counts. Each reads the access log its own logfile.ini  
> \[AccessLogFileSettings\] names. Empty: only the siteaccess the run is for  
> (runcronjobs.php -s <siteaccess>), as the cronjob always did.  
> Example: SiteAccessList\[\]=site  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "SiteAccessList[]" first replaces the shipped list; without it the items are added
SiteAccessList[]
*/ ?>
```

## AllSiteAccesses

> enabled: count every siteaccess of AvailableSiteAccessList\[\] that has an access log,  
> except the administrations. SiteAccessList\[\] is not read then.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
AllSiteAccesses=disabled
*/ ?>
```

## MatchSiteAccess

> How the lines of a log are given to siteaccesses. auto: by the kernel's siteaccess  
> matching (site.ini \[SiteAccessSettings\] MatchOrder) when more than one counted siteaccess  
> reads the log, else all lines to the one; enabled: always matched, so a log of several sites  
> counts only the lines of the counted siteaccess; disabled: never matched (every siteaccess of  
> a shared log counts every line).  

Default: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
MatchSiteAccess=auto
*/ ?>
```

## Nodes

> The nodes that serve the installation, each with access logs of its own (a cluster behind a  
> load balancer): their names for RemoteShell (ssh), this node's among them. Empty: only this  
> node, whose logs are read where they are, as always. Set: exp:viewcount:collect (cronjob part  
> view\_count\_collect) copies every node's logs to MirrorDir/<node>/<path of the log> on the node  
> that counts, and exp:viewcount:update counts those copies, each from where it stopped.  
> Example: Nodes\[\]=web1  
>          Nodes\[\]=web2  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "Nodes[]" first replaces the shipped list; without it the items are added
Nodes[]
*/ ?>
```

## NodeName

> This node's name in Nodes\[\]. Empty: the short host name (hostname -s).  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
NodeName=
*/ ?>
```

## MirrorDir

> Where the copies of every node's logs are kept. Empty: nodes below StateDir. A relative path is  
> below the installation.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
MirrorDir=
*/ ?>
```

## PrimaryCommand

> A shell command that tells whether this node counts: exit 0 yes, 1 no, anything else no  
> answer (the run fails). Only one node may count at a time; with a load balancer, the node it  
> sends the site to. Empty: this node counts.  
> Example: PrimaryCommand=/usr/local/bin/xsh lb:site:primary www.example.com --is-me -q  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
PrimaryCommand=
*/ ?>
```

## RemoteShell

> How the other nodes are reached, by exp:viewcount:collect and rsync, as the user the run is for.  

Default: `ssh -o BatchMode=yes -o ConnectTimeout=10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
RemoteShell=ssh -o BatchMode=yes -o ConnectTimeout=10
*/ ?>
```

## UpdateFollowsCollect

> enabled: exp:viewcount:update counts where exp:viewcount:collect last copied the logs as the  
> counting node (its note MirrorDir/.collected-by, at most MarkerMaxAge seconds old) instead of  
> running PrimaryCommand itself: for a copy that runs as root and a count as a site user that  
> may not ask the load balancer. disabled: both run PrimaryCommand.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
UpdateFollowsCollect=disabled
*/ ?>
```

## MarkerMaxAge

> How old the note of exp:viewcount:collect may be, in seconds (UpdateFollowsCollect).  

Default: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
MarkerMaxAge=3600
*/ ?>
```

## StateDir

> Where the resume state is kept: one file per log, with each siteaccess's place in it.  
> Empty: viewcount below the VarDir of the run's siteaccess. A relative path is below the  
> installation.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
StateDir=
*/ ?>
```

## LockTimeout

> How long a run waits, in seconds, for another run that reads the same log.  

Default: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
LockTimeout=60
*/ ?>
```

## RotatedSuffixes

> The names of a log's rotated copy, appended to its name. After a rotation the rest of the  
> copy is read first, then the new log from its start. A copy is recognized by its inode or its  
> first line, so a compressed copy (.1.gz) is found too.  

Default: a list of 3: `.1`, `.1.gz`, `.0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "RotatedSuffixes[]" first replaces the shipped list; without it the items are added
RotatedSuffixes[]
RotatedSuffixes[]=.1
RotatedSuffixes[]=.1.gz
RotatedSuffixes[]=.0
*/ ?>
```

## MaxLineLength

> The longest line read, in bytes. Longer lines are skipped.  

Default: `65536`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
MaxLineLength=65536
*/ ?>
```

## LineRegexp

> A log format of its own: a regular expression with named groups time, request, status and,  
> optional, host, ip, agent, referer. Empty: the common, combined and vhost\_combined formats  
> (Apache, nginx, Plesk, Velocity), recognized by each line.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
LineRegexp=
*/ ?>
```

## ViewModes

> The view modes counted for /content/view/<view mode>/<node>. Empty: every view mode.  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "ViewModes[]" first replaces the shipped list; without it the items are added
ViewModes[]
*/ ?>
```

## Methods

> The request methods counted. Empty: every method.  

Default: a list of 1: `GET`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "Methods[]" first replaces the shipped list; without it the items are added
Methods[]
Methods[]=GET
*/ ?>
```

## Statuses

> The response statuses counted. 304 (not modified) is a view of a page the browser had.  
> Empty: every status.  

Default: a list of 2: `200`, `304`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "Statuses[]" first replaces the shipped list; without it the items are added
Statuses[]
Statuses[]=200
Statuses[]=304
*/ ?>
```

## SkipExtensions

> Paths ending in these extensions are files, not page views.  

Default: a list of 33: `css`, `js`, `mjs`, `map`, `png`, `jpg`, `jpeg`, `gif`, `webp`, `avif`, `svg`, `ico` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "SkipExtensions[]" first replaces the shipped list; without it the items are added
SkipExtensions[]
SkipExtensions[]=css
SkipExtensions[]=js
SkipExtensions[]=mjs
SkipExtensions[]=map
SkipExtensions[]=png
SkipExtensions[]=jpg
SkipExtensions[]=jpeg
SkipExtensions[]=gif
SkipExtensions[]=webp
SkipExtensions[]=avif
SkipExtensions[]=svg
SkipExtensions[]=ico
SkipExtensions[]=bmp
SkipExtensions[]=tif
SkipExtensions[]=tiff
SkipExtensions[]=woff
SkipExtensions[]=woff2
SkipExtensions[]=ttf
SkipExtensions[]=otf
SkipExtensions[]=eot
# ... 13 more in the shipped file
*/ ?>
```

## SkipPathPrefixes

> Paths starting with these are not page views: files, services and module views. They are  
> compared with the path as requested and with the path without the siteaccess's part.  

Default: a list of 18: `/var/`, `/design/`, `/extension/`, `/share/`, `/lib/`, `/.well-known/`, `/ezjscore/`, `/api/`, `/user/`, `/layout/`, `/content/search`, `/content/download/` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "SkipPathPrefixes[]" first replaces the shipped list; without it the items are added
SkipPathPrefixes[]
SkipPathPrefixes[]=/var/
SkipPathPrefixes[]=/design/
SkipPathPrefixes[]=/extension/
SkipPathPrefixes[]=/share/
SkipPathPrefixes[]=/lib/
SkipPathPrefixes[]=/.well-known/
SkipPathPrefixes[]=/ezjscore/
SkipPathPrefixes[]=/api/
SkipPathPrefixes[]=/user/
SkipPathPrefixes[]=/layout/
SkipPathPrefixes[]=/content/search
SkipPathPrefixes[]=/content/download/
SkipPathPrefixes[]=/content/edit/
SkipPathPrefixes[]=/content/action
SkipPathPrefixes[]=/notification/
SkipPathPrefixes[]=/shop/
SkipPathPrefixes[]=/rss/
SkipPathPrefixes[]=/Q/
*/ ?>
```

## BotUserAgents

> Requests whose user agent contains one of these (in any case) are robots, not views.  

Default: a list of 24: `bot`, `crawl`, `spider`, `slurp`, `scrap`, `warmer`, `preview`, `monitor`, `uptime`, `pingdom`, `curl/`, `wget/` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
# an empty "BotUserAgents[]" first replaces the shipped list; without it the items are added
BotUserAgents[]
BotUserAgents[]=bot
BotUserAgents[]=crawl
BotUserAgents[]=spider
BotUserAgents[]=slurp
BotUserAgents[]=scrap
BotUserAgents[]=warmer
BotUserAgents[]=preview
BotUserAgents[]=monitor
BotUserAgents[]=uptime
BotUserAgents[]=pingdom
BotUserAgents[]=curl/
BotUserAgents[]=wget/
BotUserAgents[]=python
BotUserAgents[]=java/
BotUserAgents[]=go-http-client
BotUserAgents[]=okhttp
BotUserAgents[]=libwww
BotUserAgents[]=httpclient
BotUserAgents[]=headless
BotUserAgents[]=lighthouse
# ... 4 more in the shipped file
*/ ?>
```

## SkipEmptyUserAgent

> enabled: a request without a user agent is a robot.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/logfile.ini.append.php
[ViewCountSettings]
SkipEmptyUserAgent=enabled
*/ ?>
```

## Related

- [All blocks of logfile.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/logfile.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
