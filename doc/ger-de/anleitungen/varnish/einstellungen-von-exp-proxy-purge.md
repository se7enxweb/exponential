---
title: Einstellungen von exp_proxy_purge für Varnish
audience: admin, hosting, developer
summary: Die Einstellungen der Erweiterung exp_proxy_purge, auf die es bei Varnish ankommt - [GeneralSettings] (Enabled, Drivers, ChangePurges, TagHeader, SiteUrls, PathPrefix, RootNodeID, HistoryUrlsPerNode, MaxNodeUrls, QueueThreshold, QueueFailures, MaxQueueAge, LogFile, StatusEntries), [HttpSettings] und [Driver_varnish] (Servers, TagMode, TagMethod, TagRequestHeader, TagsPerRequest, BanMethod, BanHeader, UrlPurges, UrlMethod, AuthHeaderName, AuthHeaderValueFile) - mit dem Cron-Teil und der Konsole.
keywords: exp_proxy_purge, exp_proxy_purge.ini, GeneralSettings, Enabled, Drivers, ChangePurges, inherit, TagHeader, SiteUrls, PathPrefix, RootNodeID, HistoryUrlsPerNode, MaxNodeUrls, QueueThreshold, QueueFailures, MaxQueueAge, LogFile, StatusEntries, HttpSettings, ConnectTimeout, Timeout, Retries, RetryDelayMs, VerifyTLS, Driver_varnish, Type, Servers, TagMode, xkey, ban, none, TagMethod, TagRequestHeader, xkey-purge, TagsPerRequest, BanMethod, BanHeader, X-Ban-Tags, UrlPurges, UrlMethod, AuthHeaderName, AuthHeaderValueFile, X-Purge-Token, Cron, Warteschlange, ext:exp_proxy_purge:test, cron, queue
type: guide
---
# Einstellungen von exp_proxy_purge für Varnish

[Varnish-Anleitung](README.md) · Zurück: [httpcache.ini für Varnish](einstellungen-in-httpcache-ini.md) · Weiter: [Leeren](leeren-tags-urls-und-bans.md)

`exp_proxy_purge` (Paket `se7enxweb/exp_proxy_purge`, GPL v2 oder später) ist der Teil, der Varnish mitteilt, was sich
geändert hat. Seine Einstellungen stehen in `extension/exp_proxy_purge/settings/exp_proxy_purge.ini.append.php`; tragen
Sie Ihre Werte in `settings/override/exp_proxy_purge.ini.append.php` (oder einen Siteaccess) ein, nie in die Datei der
Erweiterung.

Sie wird mit jeder Exponential-Installation ausgeliefert, und eine neue Installation aktiviert sie, ausgeschaltet:
`Enabled=disabled` und keine `Drivers[]`, bis Sie sie setzen. Das ist die sichere Voreinstellung: Nichts wird gesendet,
gesammelt oder eingereiht, und die Statusseite und die Konsolenbefehle der Erweiterung stehen bereit, um die
Konfiguration vorzubereiten. Schalten Sie sie mit `Enabled=enabled` ein, sobald `Drivers[]` eine Gruppe
`[Driver_<name>]` mit ihren `Servers[]` nennt. Lassen Sie sie auf einer Site ohne Proxy davor ausgeschaltet:
Eingeschaltet ohne Treiber würde sie trotzdem Änderungen sammeln und große Stapel ohne Ziel einreihen.

## Inhalt

1. [GeneralSettings](#generalsettings)
2. [HttpSettings](#httpsettings)
3. [Driver_varnish](#driver_varnish)
4. [Welcher TagMode](#welcher-tagmode)
5. [Der Cron-Teil und die Warteschlange](#der-cron-teil-und-die-warteschlange)
6. [Die Konsole und die Statusseite](#die-konsole-und-die-statusseite)

## GeneralSettings

| Einstellung | Voreinstellung | Bedeutung |
|---|---|---|
| `Enabled` | `disabled` | Solange ausgeschaltet, wird nichts gesammelt, gesendet oder eingereiht. |
| `Drivers[]` | keine | Die Treiber, über die gesendet wird, jeweils der Name einer Gruppe `[Driver_<name>]`. |
| `ChangePurges` | `inherit` | `inherit`: was der HTTP-Cache des Kernels leert (`httpcache.ini ContentChangePurges`). `tags`: die geänderten Knoten, Objekte und Elternknoten (Tags `l`, `pl`, `rl`, `c`, `r`, `dq`) und ihre URLs. `all`: jede Seite (Tag `ez-all`) und die URLs. |
| `TagHeader` | `inherit` | Der Header, in dem die Seiten ihre Tags tragen. `inherit` liest `httpcache.ini TagHeader` über den Kernel, sodass die gesendeten Tags die Tags sind, mit denen die Seiten ausgeliefert wurden. |
| `SiteUrls[]` | keine | Öffentliche Basis-URLs (Schema und Host, ohne abschließenden Schrägstrich). URL-Leerungen werden auf jeder aufgebaut. |
| `PathPrefix` | leer | Der Siteaccess-`PathPrefix` der öffentlichen Website, aus URL-Aliassen entfernt. |
| `RootNodeID` | `0` | Der Knoten, der unter `/` angezeigt wird; `0`, wenn der `PathPrefix`-Knoten die Wurzel ist. |
| `HistoryUrlsPerNode` | `5` | Ältere Aliasse jedes Knotens, die mitgeleert werden (Umbenennung oder Verschiebung). Lassen Sie den Wert über 0. |
| `MaxNodeUrls` | `200` | Höchstzahl der Knoten einer Änderung, deren URLs geleert werden. |
| `QueueThreshold` | `50` | Eine Web-Anfrage, deren Stapel mehr Einträge hat, reiht ihn für den Cron-Teil ein. `0` sendet immer sofort. |
| `QueueFailures` | `enabled` | Eine fehlgeschlagene Sendung wird noch einmal eingereiht. |
| `MaxQueueAge` | `86400` | Ältere Einträge der Warteschlange werden verworfen. |
| `LogFile` | `exp_proxy_purge.log` | In `var/log/`; enthält nie ein Token. |
| `StatusEntries` | `30` | Sendungen, die für die Statusseite aufbewahrt werden. |

## HttpSettings

| Einstellung | Voreinstellung | Hinter Varnish im selben Netz |
|---|---|---|
| `ConnectTimeout` | `2` | beibehalten |
| `Timeout` | `3` | beibehalten; eine Leerung antwortet in Millisekunden |
| `Retries` | `2` | beibehalten |
| `RetryDelayMs` | `200` | beibehalten |
| `VerifyTLS` | `enabled` | Varnish wird über reines HTTP an Loopback oder im privaten Netz angesprochen, daher ohne Bedeutung |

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

| Einstellung | Voreinstellung | Bedeutung | Gegenstück in der Referenz-VCL |
|---|---|---|---|
| `Type` | | `varnish` | |
| `Servers[]` | | Jeder Varnish-Server als `http://host:port`; jeder bekommt jede Anfrage. | die ACL `purgers` muss den Absender enthalten |
| `TagMode` | `xkey` | `xkey`, `ban` oder `none` | Zweig `xkey-purge`, Zweig `X-Ban-Tags` |
| `TagMethod` | `PURGE` | Methode der Tag-Leerungen | `req.method == "PURGE"` |
| `TagRequestHeader` | `xkey-purge` | Header, der die Tags trägt, durch Leerzeichen getrennt | `req.http.xkey-purge` (oder `xkey-softpurge` für weiches Leeren) |
| `TagsPerRequest` | `50` | Tags pro Anfrage; mehr werden aufgeteilt | |
| `BanMethod` | `BAN` | Methode der Bans (TagMode=ban, Präfixe, "alles" mit TagMode=none) | `req.method == "BAN"` |
| `BanHeader` | `X-Ban-Tags` | Header mit dem regulären Ausdruck für die Tags; `X-Ban-Header` nennt den Tag-Header | `req.http.X-Ban-Tags` |
| `UrlPurges` | `enabled` | Zusätzlich jede geänderte URL mit `PURGE` leeren | der URL-Zweig |
| `UrlMethod` | `PURGE` | Methode der URL-Leerungen | |
| `AuthHeaderName` | leer | Header mit dem gemeinsamen Geheimnis | `X-Purge-Token` |
| `AuthHeaderValueFile` | leer | Datei (Modus 0600) mit dem Geheimnis, nie das Geheimnis selbst | `/etc/varnish/purge.token` enthält denselben Wert |

Kopieren Sie die Gruppe in Ihre Override-Datei und tragen Sie ihren Namen in `Drivers[]` ein. Der Gruppenname ist frei
(`[Driver_edge]`, `[Driver_varnish_eu]`); `Type=varnish` macht sie zu einem Varnish-Treiber.

## Welcher TagMode

| `TagMode` | Braucht | Kosten pro Leerung | Wählen, wenn |
|---|---|---|---|
| `xkey` | das xkey-vmod | eine Index-Abfrage, Objekte sofort entfernt | immer, wenn sich das vmod installieren lässt |
| `ban` | nichts | ein Eintrag in der Ban-Liste, vom Lurker gegen die Objekte geprüft | das vmod lässt sich nicht installieren |
| `none` | nichts | nur URL-Leerungen; "alles" wird zu einem Ban auf `^/` pro Host | die Seiten tragen keine Tags (HTTP-Cache aus) |

Halten Sie bei `ban` die Ban-Liste kurz: `varnishadm ban.list` sollte nicht auf Tausende Einträge anwachsen. Die
Referenz-VCL schreibt Bans, die der Lurker abarbeiten kann.

## Der Cron-Teil und die Warteschlange

Eine Web-Anfrage sendet ihren Stapel an ihrem Ende. Stapel, die größer als `QueueThreshold` sind, und fehlgeschlagene
Sendungen (`QueueFailures=enabled`) kommen in eine Warteschlange, die der Cron-Teil sendet:

```bash
php runcronjobs.php exp_proxy_purge
```

Lassen Sie ihn jede Minute über einen systemd-Timer laufen, als der Benutzer, unter dem PHP läuft. `MaxQueueAge`
verwirft Einträge, die einen Tag lang nicht gesendet werden konnten.

## Die Konsole und die Statusseite

```bash
./console ext:exp_proxy_purge:test --dry-run        # die Anfragen, die jeder Treiber senden würde
./console ext:exp_proxy_purge:test                  # Einstellungen geprüft, eine harmlose Probe gesendet
./console ext:exp_proxy_purge:purge --node=62       # was eine Änderung an Knoten 62 leert
./console ext:exp_proxy_purge:purge --tag=c57,l62 --driver=varnish
./console ext:exp_proxy_purge:purge --all --dry-run
./console ext:exp_proxy_purge:status
./console ext:exp_proxy_purge:queue
```

Die Administrationsseite `/exp_proxy_purge/status` (nur lesend) zeigt die Treiber, ihre Prüfungen, die Warteschlange,
die letzten Sendungen und das Log. Die Treiberprüfung meldet unter anderem einen `TagMode` außer `none`, solange der
Kernel keinen Tag-Header sendet.

Skripte, die Inhalte veröffentlichen, müssen `expProxyPurge::registerListeners()` aufrufen, damit auch ihre Änderungen
geleert werden.

## Verwandte Seiten

- [Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md)
- [Mehrere Varnish-Server und Cluster](mehrere-server-und-cluster.md)
- [Sicherheit](sicherheit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
