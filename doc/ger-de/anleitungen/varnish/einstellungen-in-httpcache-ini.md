---
title: Einstellungen in httpcache.ini hinter Varnish
audience: admin, hosting, developer
summary: Jede Einstellung von settings/httpcache.ini [HttpCacheSettings] und der Wert, den sie haben sollte, wenn Varnish davor steht - Enabled, CachedSiteAccesses, Scope, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader, APCu, MaxBodySize, SharedStateDir, SharedStateCacheTime, QueryStringParameters, ContentChangePurges - und die Einstellungen in site.ini, auf die Varnish angewiesen ist.
keywords: httpcache.ini, HttpCacheSettings, Enabled, CachedSiteAccesses, Scope, all, anonymous, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader, ProxyHeaders, APCu, MaxBodySize, SharedStateDir, SharedStateCacheTime, QueryStringParameters, ContentChangePurges, HTTPHeaderSettings, CustomHeader, OnlyForAnonymous, TrustedProxies, ClientIpByCustomHTTPHeader, SessionNameHandler, SessionNamePrefix, SessionNamePerSiteAccess, Einstellungen, settings
type: guide
---
# Einstellungen in httpcache.ini hinter Varnish

[Varnish-Anleitung](README.md) · Zurück: [Die VCL erklärt](die-vcl-erklaert.md) · Weiter: [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)

Tragen Sie Ihre Werte in `settings/override/httpcache.ini.append.php` ein, nie in `settings/httpcache.ini`. Nach einer
Änderung: `php bin/php/ezcache.php --clear-tag=ini --allow-root-user`.

## Inhalt

1. [Die Einstellungen](#die-einstellungen)
2. [ContentChangePurges](#contentchangepurges)
3. [Scope](#scope)
4. [Einstellungen in site.ini, auf die Varnish angewiesen ist](#einstellungen-in-siteini-auf-die-varnish-angewiesen-ist)
5. [Ohne den HTTP-Cache](#ohne-den-http-cache)
6. [Ein vollständiges Beispiel](#ein-vollständiges-beispiel)

## Die Einstellungen

Block `[HttpCacheSettings]`:

| Einstellung | Voreinstellung | Hinter Varnish |
|---|---|---|
| `Enabled` | `disabled` | `enabled`. Ohne sie gibt es keine Tags, und anonyme Seiten gehen mit `no-cache` hinaus. |
| `CachedSiteAccesses[]` | `site` | Die öffentlichen Siteaccesses, die Varnish cacht. Erkannt über den Host, über die URI (`element`, `map`) oder `host_uri`. |
| `Scope` | `all` | `all` hält angemeldete Mitglieder im Kernel schnell; `anonymous` für Websites mit persönlichen Kopfzeilen ([unten](#scope)). Varnish cacht in beiden Fällen anonyme Besucher. |
| `MaxAge` | `3600` | Die eigene Lebensdauer einer Seite im Kernel. Die Lebensdauer in Varnish kommt aus dem `max-age` der Antwort (300 Sekunden). |
| `StaleWhileRevalidate` | `60` | Das eigene Zeitfenster des Kernels für veraltete Seiten. Die Referenz-VCL nutzt dieselben 60 Sekunden (`req.grace`). |
| `ClientStaleWhileRevalidate` | `0` | Fügt öffentlichen Antworten `stale-while-revalidate=<n>` hinzu. Varnish 7 übernimmt es als Grace des Objekts; die Referenz-VCL setzt ihre eigene Grace, also lassen Sie `0`, außer ein CDN davor soll es nutzen. |
| `ClientStaleIfError` | `0` | Fügt `stale-if-error=<n>` hinzu. Für ein CDN davor; die Grace von Varnish deckt ein krankes Backend schon ab. |
| `TagHeader` | `disabled` | `xkey`. `Surrogate-Key` oder `Cache-Tag` nur, wenn etwas anderes sie lesen muss ([TagHeader und xkey](tagheader-und-xkey.md)). |
| `APCu` | `enabled` | Beibehalten. |
| `MaxBodySize` | `2097152` | Beibehalten; größere Seiten speichert der Kernel nicht (Varnish speichert sie trotzdem, wenn die Antwort es erlaubt). |
| `SharedStateDir` | leer | Mehrere Webserver: siehe [Mehrere Varnish-Server und Cluster](mehrere-server-und-cluster.md). |
| `SharedStateCacheTime` | `2` | Beibehalten. |
| `QueryStringParameters[]` | keine | Parameter, die eine gecachte Seite tragen darf. Eine Seite mit einem anderen Parameter speichert der Kernel nicht, und sie geht mit `no-cache` hinaus, also speichert auch Varnish sie nicht. |
| `ContentChangePurges` | `all` | `all` oder `tags` ([unten](#contentchangepurges)); `exp_proxy_purge` folgt ihr mit `ChangePurges=inherit`. |

Der kommentierte Hinweis am Ende von `settings/httpcache.ini` beschreibt Modulansichten, die eine Seite für die Sitzung
eines Benutzers aufbewahren dürfen (`ezpHttpCacheListener::noteModuleView()`); solche Antworten sind privat und
gelangen nie in den Speicher von Varnish.

## ContentChangePurges

- `all`: Jede Änderung leert jede Seite, im Kernel und (mit `exp_proxy_purge`) in Varnish, über das Tag `ez-all`.
  Sicher, was auch immer die Templates tun. Auf einer Website, die alle paar Sekunden veröffentlicht, sinkt die
  Trefferquote von Varnish entsprechend.
- `tags`: nur Seiten, die mit den geänderten Objekten, ihren Knoten und Elternknoten getaggt sind, und Seiten mit
  Abfragelisten (`dq`). Verwenden Sie es, wenn Ihre Templates Inhalte über `fetch()` und Layout-Blöcke holen, die die
  Seite taggen; Operatoren, die Inhalte auf anderem Weg lesen, werden nicht getaggt. Änderungen im Layout-Editor leeren
  immer jede Seite.

## Scope

- `all` (Voreinstellung): Der Kernel speichert Seiten für jeden Berechtigungskontext. Varnish sieht angemeldete Seiten
  ohnehin nie; der Kernel beantwortet sie aus seinem Speicher.
- `anonymous`: Ein angemeldeter Besucher wird nie aus dem Speicher des Kernels bedient, und für ihn gerenderte Seiten
  gehen mit `Cache-Control: private, no-store` hinaus. Wählen Sie es, wenn Seiten die eigenen Daten des Mitglieds
  zeigen. Varnish verhält sich gleich.

## Einstellungen in site.ini, auf die Varnish angewiesen ist

| Einstellung | Warum |
|---|---|
| `[Session] SessionNameHandler`, `SessionNamePrefix`, `SessionNamePerSiteAccess` | Der Name des Sitzungs-Cookies, nach dem die VCL sucht: `custom` ergibt `eZSESSID` plus einen Digest pro Siteaccess; `default` ergibt PHPs `session.name` (`PHPSESSID`). |
| `[HTTPHeaderSettings] TrustedProxies[]` | Varnish (oder dem TLS-Terminator) muss für `X-Forwarded-For` und `X-Forwarded-Proto` vertraut werden. Loopback ist standardmäßig vertrauenswürdig. |
| `[HTTPHeaderSettings] ClientIpByCustomHTTPHeader` | `X-Forwarded-For` unter PHP-FPM, damit die Adresse des Besuchers verwendet wird (Anmeldesperre, Logs, Audit). |

## Ohne den HTTP-Cache

Wenn der HTTP-Cache des Kernels ausgeschaltet bleiben muss, kann Varnish anonyme Seiten trotzdem für eine feste Zeit
aufbewahren, mit den älteren Seiten-Headern (keine Tags, Leeren nur per URL):

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
CustomHeader=enabled
OnlyForAnonymous=enabled
OnlyForContent=enabled
HeaderList[]
HeaderList[]=Cache-Control
Cache-Control[]
Cache-Control[/]=public, max-age=60
```

([HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md).) Halten Sie die Zeit kurz: Nur URL-Leerungen
erreichen Varnish (`[Driver_varnish] TagMode=none`).

## Ein vollständiges Beispiel

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
CachedSiteAccesses[]
CachedSiteAccesses[]=site
CachedSiteAccesses[]=ger
Scope=all
TagHeader=xkey
ContentChangePurges=all
*/ ?>
```

## Verwandte Seiten

- [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)
- [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)
- [Angemeldete Benutzer und der rollenbewusste Cache](angemeldete-benutzer-und-rollenbewusster-cache.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
