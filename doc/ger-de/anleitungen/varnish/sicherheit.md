---
title: Varnish vor Exponential absichern
audience: admin, hosting
summary: Die Sicherheitsregeln für Varnish mit Exponential - Leeren und Bannen nur aus der ACL purgers und mit einem Token, das in Dateien liegt, die Purge-Tags (xkey) und die Debug-Header des Caches nie Besuchern zeigen, persönliche Antworten nie zwischenspeichern, das Backend nicht an Varnish vorbei erreichbar machen, Purge-Methoden am TLS-Terminator sperren und die VCL in der Konfigurationsverwaltung führen.
keywords: Sicherheit, Purge-ACL, acl purgers, acl debuggers, Purge-Token, X-Purge-Token, purge.token, AuthHeaderValueFile, std.fileread, xkey-Header verborgen, interne IDs, X-Exp-Cache, BAN, Erlaubnisliste für X-Ban-Header, Firewall, Backend-Port, TLS-Terminator, PURGE gesperrt, persönliche Daten, Cache-Control private, Cache Poisoning, Host-Header, security, purge ACL, purge token, firewall, personal data, cache poisoning
type: guide
---
# Sicherheit

[Varnish-Anleitung](README.md) · Zurück: [Fehlersuche](fehlersuche.md) · Weiter: [Mehrere Server und Cluster](mehrere-server-und-cluster.md)

## Inhalt

1. [Wer leeren darf](#wer-leeren-darf)
2. [Was Besucher nicht sehen dürfen](#was-besucher-nicht-sehen-dürfen)
3. [Was nie gespeichert werden darf](#was-nie-gespeichert-werden-darf)
4. [Das Backend hinter Varnish](#das-backend-hinter-varnish)
5. [Der TLS-Terminator](#der-tls-terminator)
6. [Betrieb](#betrieb)

## Wer leeren darf

- **`acl purgers`** enthält die Webserver und Cron-Hosts, auf denen Exponential läuft, sonst nichts. Eine Leerung von
  anderswo wird mit `403` beantwortet. Ein offenes Leeren erlaubt jedem, den Cache nach Belieben zu leeren, und macht
  jeden Besuch zu einem vollständigen Rendern: ein Denial of Service mit einer einzigen Anfrage.
- **Ein Token zusätzlich zur ACL.** Adressen können geteilt sein (ein NAT, ein Container-Netz). Legen Sie einen
  Zufallswert in `/etc/varnish/purge.token` (Modus 0640, Gruppe `varnish`) und denselben Wert in die Datei, die
  `[Driver_varnish] AuthHeaderValueFile` nennt (Modus 0600, Eigentümer ist der Benutzer, unter dem PHP läuft). Der Wert
  steht nie in einer INI-Datei, nie in der VCL und nie in einer Protokollzeile: Die VCL entfernt `X-Purge-Token` vor
  allem anderen, und das Protokoll von `exp_proxy_purge` enthält ihn nie.
- **Bans sind begrenzt.** Ein Purger darf nach Tags nur auf `xkey`, `Surrogate-Key` oder `Cache-Tag` bannen, und der
  Ausdruck darf weder Leerzeichen noch andere Operatoren enthalten, die ihn ausweiten würden.

## Was Besucher nicht sehen dürfen

- Der Header `xkey` nennt interne IDs von Knoten, Objekten, Klassen und Sektionen. Der Kernel sendet ihn nur, wenn
  `TagHeader` gesetzt ist, und die Referenz-VCL entfernt ihn für jeden Client außerhalb von `acl debuggers`. Dasselbe
  gilt für `Surrogate-Key`, `Cache-Tag`, `X-Exp-Cache`, `X-Varnish` und `Via`.
- Beschränken Sie `acl debuggers` auf Loopback und die Adressen Ihrer Administratoren. Ein CDN vor Varnish verbindet sich
  von seinen eigenen Adressen; tragen Sie diese nie in `debuggers` ein.
- `X-Cache` und `X-Cache-Hits` werden nur für Debugger hinzugefügt.

## Was nie gespeichert werden darf

- Antworten an Besucher mit einer Sitzung oder mit `is_logged_in` (in `vcl_recv` durchgereicht).
- Antworten mit `Set-Cookie`, `private`, `no-store`, `no-cache` (in `vcl_backend_response` als nicht speicherbar
  markiert).
- Modulansichten, die einem einzelnen Besucher gehören (`user`, `shop`, `content/edit`, ...), und der
  Administrations-Host.

Jede Regel allein würde Seiten preisgeben, wenn eine andere entfernt würde; behalten Sie alle drei. Wer eine davon
ändert, ändert auch die `varnishtest`-Dateien ([Die VCL erklärt](die-vcl-erklaert.md)).

Der Cache-Schlüssel enthält den `Host`-Header. Lassen Sie den TLS-Terminator nur die Namen Ihrer Website annehmen (ein
`server_name` ohne Auffangregel, oder ein Standard-Server, der mit `421` antwortet), damit eine Anfrage mit gefälschtem
`Host` den Cache nicht mit Seiten unter Namen füllen kann, die Sie gar nicht ausliefern.

## Das Backend hinter Varnish

- Der Webserver lauscht nur auf Loopback (`127.0.0.1:8080`) oder in einem privaten Netz. Eine Firewall-Regel sperrt ihn
  von außen. Sonst kann ein Besucher den Cache und die Sicherheits-Header des Terminators umgehen.
- Der Purge-Listener von Varnish (`127.0.0.1:6081` in der Einrichtungsanleitung) ist von außen ebenfalls nicht
  erreichbar.
- Vertrauen Sie Varnish in `TrustedProxies[]` über seine genaue Adresse, nie über einen öffentlichen Bereich.

## Der TLS-Terminator

Anfragen vom Terminator erreichen Varnish von `127.0.0.1`, einer Adresse in `purgers`. **Sperren Sie `PURGE` und `BAN`
am Terminator**, damit die Leerung eines Besuchers nie von einer vertrauenswürdigen Adresse ankommt:

```nginx
if ($request_method !~ ^(GET|HEAD|POST|PUT|PATCH|DELETE|OPTIONS)$) { return 405; }
```

HAProxy: `http-request deny if { method PURGE BAN }`. Mit dem Token würde eine weitergereichte Leerung zwar trotzdem
abgewiesen; sperren Sie sie dennoch.

## Betrieb

- Führen Sie `/etc/varnish/default.vcl` in der Konfigurationsverwaltung; vergleichen Sie sie nach jedem Kernel-Update
  mit `share/varnish/default.vcl`.
- Laden Sie Änderungen mit `varnishreload`; eine VCL, die nicht kompiliert, wird nie aktiviert.
- Schränken Sie `varnishadm` ein (die Geheimnisdatei `/etc/varnish/secret`, nur root).

## Verwandte Seiten

- [Die VCL erklärt](die-vcl-erklaert.md)
- [Angemeldete Benutzer und der rollenbewusste Cache](angemeldete-benutzer-und-rollenbewusster-cache.md)
- [Sicherheit und Audit](../sicherheit-und-audit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
