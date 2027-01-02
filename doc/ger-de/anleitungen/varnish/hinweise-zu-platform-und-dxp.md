---
title: Varnish unter Exponential 6.x im Vergleich mit den Linien Platform und DXP
audience: admin, hosting, developer
summary: Wie sich Varnish mit dem Kernel von Exponential 6.x von den Symfony-basierten Linien Platform und DXP unterscheidet (FOSHttpCache, ibexa/http-cache, se7enxweb/ezplatform-http-cache) - Purge-Client, VCL-Dateien je Linie, User Context Hash, Namen der Sitzungscookies, Tag-Namen, Umgebungsvariablen und was getrennt bleiben muss, wenn beide hinter einem Varnish laufen.
keywords: Platform, DXP, Nexus, FOSHttpCache, FOSHttpCacheBundle, ibexa/http-cache, ezplatform-http-cache, se7enxweb/http-cache, HTTPCACHE_PURGE_TYPE, HTTPCACHE_PURGE_SERVER, HTTPCACHE_DEFAULT_TTL, HTTPCACHE_VARNISH_INVALIDATE_TOKEN, APP_HTTP_CACHE, SYMFONY_HTTP_CACHE, User Context Hash, X-User-Context-Hash, /_fos_user_context_hash, xkey-softpurge, PURGEKEYS, IBX_SESSION_ID, eZSESSID, varnish6.vcl, varnish7.vcl, ez-all, Tags, Legacy Bridge, user context hash, tags, legacy bridge
type: guide
---
# Hinweise zu Platform und DXP

[Varnish-Anleitung](README.md) · Zurück: [Cloudflare vor Varnish](cloudflare-vor-varnish.md) · Weiter: [Migration älterer Setups](migration-aelterer-varnish-setups.md)

Die Symfony-basierten Linien (Platform 3.2, Nexus, DXP 4.6 und 5.x) cachen mit FOSHttpCache und dem `http-cache`-Bundle
ihrer Linie und bringen ihre eigene VCL mit. Der Kernel von Exponential 6.x, den diese Anleitung beschreibt, verwendet
keines davon. Die Tag-Namen sind absichtlich dieselben (die Purge-Tags des Kernels folgen dem Ibexa-Schema: `l`, `pl`,
`rl`, `c`, `r`, `ez-all`), die Ideen lassen sich also übertragen; die Dateien, der Purge-Client und der Umgang mit
angemeldeten Benutzern nicht.

## Inhalt

1. [Nebeneinander](#nebeneinander)
2. [Der User Context Hash](#der-user-context-hash)
3. [Verwenden Sie die VCL der Linie, die Sie betreiben](#verwenden-sie-die-vcl-der-linie-die-sie-betreiben)
4. [Beide hinter einem Varnish](#beide-hinter-einem-varnish)

## Nebeneinander

| | Kernel von Exponential 6.x | DXP 4.6 und 5.x, Platform 3.2, Nexus |
|---|---|---|
| Tags in Seiten | `httpcache.ini [HttpCacheSettings] TagHeader=xkey` | `xkey`, immer, vom http-cache-Bundle |
| Purge-Client | `exp_proxy_purge`, `[Driver_varnish]` | FOSHttpCache, `HTTPCACHE_PURGE_TYPE=varnish`, `HTTPCACHE_PURGE_SERVER` |
| Purge-Anfrage | `PURGE` mit `xkey-purge` (oder `xkey-softpurge`), URL-`PURGE`, `BAN` | `PURGEKEYS` mit `xkey-softpurge` (DXP 4.6, 5.x, 3.2); `PURGE` mit `key` (Nexus) |
| Berechtigung zum Leeren | `acl purgers` plus `X-Purge-Token` | ACL `invalidators`, optional `HTTPCACHE_VARNISH_INVALIDATE_TOKEN` |
| Angemeldete Besucher | von Varnish durchgereicht; je Rolle vom eigenen HTTP-Cache des Kernels beantwortet | in Varnish je User Context Hash gespeichert |
| Sitzungscookie | `eZSESSID...` oder `PHPSESSID`, dazu `is_logged_in` | `IBX_SESSION_ID` (DXP 5.x), `eZSESSID` (DXP 4.6, 3.2, Nexus) |
| Standard-Lebensdauer | `max-age=300` vom Kernel | `HTTPCACHE_DEFAULT_TTL=86400` |
| VCL | `share/varnish/default.vcl` (Varnish 7.x) | `vendor/ibexa/http-cache/docs/varnish/vcl/` (DXP 4.6, 5.x), `vendor/se7enxweb/ezplatform-http-cache/docs/varnish/vcl/` (3.2, Nexus) |
| Symfony-Proxy, der hinter Varnish abgeschaltet wird | keiner | `APP_HTTP_CACHE=0` (3.2, Nexus 1.1 und neuer), `SYMFONY_HTTP_CACHE=0` (Nexus 1.0 und 2.5) |

Die Einstellungen auf der DXP-Seite beschreibt [HTTP-Cache und Varnish](../../hilfe/dxp-entwickler/http-cache-und-varnish.md).

## Der User Context Hash

Die VCLs von Platform und DXP fragen die Anwendung nach einem Hash der Rollen des Besuchers (`/_fos_user_context_hash`,
angefragt mit `Accept: application/vnd.fos.user-context-hash`) und speichern Seiten in Varnish je Hash
(`X-User-Context-Hash`). Der Kernel von Exponential 6.x erreicht dieselbe Wirkung eine Schicht weiter innen: Sein
rollenbewusster HTTP-Cache verschlüsselt jede Seite nach einem Berechtigungskontext und beantwortet sie, bevor der Kernel
startet, während Varnish nur anonyme Seiten hält. Eine Hash-Route ist nicht nötig, und ein Varnish außerhalb der
Anwendung hält nie die Seite eines Mitglieds.

## Verwenden Sie die VCL der Linie, die Sie betreiben

Die VCL jeder Linie passt zu ihrem Purge-Client und ihren Routen. Eine DXP-VCL vor Exponential 6.x würde nach einer
User-Context-Hash-Route fragen, die der Kernel nicht hat; `share/varnish/default.vcl` vor einer DXP würde ihr
`PURGEKEYS` nie beantworten. Führen Sie jede kopierte VCL in der Konfigurationsverwaltung und vergleichen Sie sie nach
jedem Update mit ihrer Quelle.

## Beide hinter einem Varnish

Wenn sich eine DXP und eine Website mit Exponential 6.x einen Varnish teilen (eine Legacy Bridge, oder zwei Produkte auf
einem Host), geben Sie jeder ihre eigene VCL und verteilen Sie nach Host mit `vcl.label`:

```bash
varnishadm vcl.load exp /etc/varnish/exponential.vcl
varnishadm vcl.label label_exp exp
varnishadm vcl.load dxp /etc/varnish/dxp.vcl
varnishadm vcl.label label_dxp dxp
# a small top-level VCL: if (req.http.host == "www.example.com") { return (vcl(label_exp)); }
```

Beide verwenden dieselben Tag-Namen, und der xkey-Index gehört zur Varnish-Instanz, nicht zu einer VCL: Ein
`xkey-purge: ez-all` der einen Website, oder `l2` der einen Website, entfernt auch die Objekte der anderen Website mit
diesem Tag. Betreiben Sie eine eigene Varnish-Instanz je Produkt (`varnishd -n <name>` mit eigenem Port und Speicher),
wenn das wichtig ist; Labels allein halten die Tags nicht auseinander.

## Verwandte Seiten

- [HTTP-Cache und Varnish auf der DXP](../../hilfe/dxp-entwickler/http-cache-und-varnish.md)
- [TagHeader und xkey](tagheader-und-xkey.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
