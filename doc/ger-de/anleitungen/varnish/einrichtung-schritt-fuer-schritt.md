---
title: Varnish für Exponential einrichten, Schritt für Schritt
audience: admin, hosting
summary: Varnish 7 und das xkey-vmod installieren, die mitgelieferte share/varnish/default.vcl einsetzen, den Webserver dahinter verlegen, den HTTP-Cache des Kernels mit TagHeader=xkey einschalten, exp_proxy_purge konfigurieren (ausgeliefert und aktiviert, bis zur Konfiguration ausgeschaltet) und den ersten Treffer und das erste Leeren sehen - jeder Schritt mit seiner Prüfung.
keywords: Varnish installieren, Varnish 7, varnish-modules, xkey, default.vcl, share/varnish, varnishd -C, varnishreload, systemctl edit varnish, -a, -s malloc, Backend-Port 8080, httpcache.ini, Enabled, TagHeader, exp_proxy_purge, ActiveExtensions, Drivers[], Servers[], purge.token, Schritt für Schritt, Einrichtung, install Varnish, backend port, step by step, setup
type: guide
---
# Varnish einrichten, Schritt für Schritt

[Varnish-Anleitung](README.md) · Zurück: [TagHeader und xkey](tagheader-und-xkey.md) · Weiter: [Die VCL erklärt](die-vcl-erklaert.md)

Die folgenden Schritte stellen Varnish vor eine Website, die auf einer Maschine von Apache oder nginx mit PHP-FPM (oder
von Velocity) ausgeliefert wird. Jeder Schritt endet mit einer Prüfung; gehen Sie nicht weiter, solange eine Prüfung
fehlschlägt. Befehle, die den Server ändern, brauchen root.

## Inhalt

1. [Varnish 7 und das xkey-vmod installieren](#1-varnish-7-und-das-xkey-vmod-installieren)
2. [Den Webserver auf einen Backend-Port verlegen](#2-den-webserver-auf-einen-backend-port-verlegen)
3. [Die Referenz-VCL installieren](#3-die-referenz-vcl-installieren)
4. [Varnish auf dem öffentlichen Port starten](#4-varnish-auf-dem-öffentlichen-port-starten)
5. [Varnish in Exponential vertrauen](#5-varnish-in-exponential-vertrauen)
6. [Den HTTP-Cache und seine Tags einschalten](#6-den-http-cache-und-seine-tags-einschalten)
7. [exp_proxy_purge konfigurieren](#7-exp_proxy_purge-konfigurieren)
8. [Einen Treffer und eine Leerung sehen](#8-einen-treffer-und-eine-leerung-sehen)
9. [Danach](#9-danach)

## 1. Varnish 7 und das xkey-vmod installieren

Verwenden Sie Varnish 7.x (die Referenz-VCL wurde mit 7.7.3 kompiliert) und den Build von **varnish-modules**, der
genau dazu passt; ein vmod, das für eine andere Varnish-Version gebaut wurde, lädt nicht.

- Debian und Ubuntu: die Pakete `varnish` und `varnish-modules` der Distribution, oder das Paket-Repository des
  Varnish-Projekts mit varnish-modules aus den Quellen für dieselbe Version gebaut.
- RHEL, AlmaLinux, Rocky: das Paket-Repository des Varnish-Projekts und varnish-modules aus den Quellen gebaut
  (`./bootstrap && ./configure && make && make install` gegen das installierte `varnish-devel`).
- Ein Container: Das offizielle Image `varnish:7.x` enthält varnish-modules, xkey eingeschlossen.

Prüfung:

```bash
varnishd -V                     # varnishd (varnish-7.x ...)
ls "$(pkg-config --variable=vmoddir varnishapi 2>/dev/null || echo /usr/lib64/varnish/vmods)" | grep xkey
# libvmod_xkey.so
```

## 2. Den Webserver auf einen Backend-Port verlegen

Varnish übernimmt den öffentlichen HTTP-Port; der Webserver wandert auf einen Port an Loopback. Die Referenz-VCL
erwartet `127.0.0.1:8080`.

- Apache: `Listen 127.0.0.1:8080` und `<VirtualHost 127.0.0.1:8080>` für die Website.
- nginx: `listen 127.0.0.1:8080;` im `server`-Block der Website.
- Velocity: sein HTTP-Listener auf `127.0.0.1:8080` ([Velocity und Varnish](velocity-und-varnish.md)).

HTTPS bleibt, wo es heute ist (der TLS-Terminator vor Varnish: nginx, HAProxy, hitch oder ein Load Balancer), und leitet
nun an Varnish statt an die Website weiter ([TLS-Terminierung und weitergeleitete Header](tls-terminierung-und-weitergeleitete-header.md)).

Prüfung: `curl -sI -H 'Host: www.example.com' http://127.0.0.1:8080/ | head -1` antwortet `HTTP/1.1 200 OK`.

## 3. Die Referenz-VCL installieren

```bash
install -m 0644 share/varnish/default.vcl /etc/varnish/default.vcl
install -m 0640 -o root -g varnish /dev/null /etc/varnish/purge.token
openssl rand -hex 24 > /etc/varnish/purge.token     # das Purge-Token (optional, empfohlen)
```

Bearbeiten Sie `/etc/varnish/default.vcl` (im Installationsverzeichnis ist es die Datei `share/varnish/default.vcl`):

| Was | Wo | Ändern in |
|---|---|---|
| Backend-Adresse | `backend exponential { .host .port }` | den Webserver aus Schritt 2 |
| Host-Header der Probe | `.probe = { .request = ... "Host: www.example.com" }` | den Host Ihrer Website; eine Website, deren `/` umleitet, braucht das Ziel |
| Absender von Leerungen | `acl purgers` | jeden Webserver und Cron-Host, auf dem Exponential läuft |
| Debug-Betrachter | `acl debuggers` | die Adresse Ihres Büros oder VPN, oder nur Loopback |
| Admin-Host | `if (req.http.Host ~ "^(admin|edit)\.")` | den Host Ihres Administrations-Siteaccess |
| Sitzungs-Cookie | `PHPSESSID` in der Cookie-Regel | den `session.name` Ihres PHP, wenn er nicht PHPSESSID ist |

Prüfung: `varnishd -C -f /etc/varnish/default.vcl > /dev/null && echo PASS` gibt `PASS` aus. Ein Fehler nennt die Zeile.

## 4. Varnish auf dem öffentlichen Port starten

```bash
systemctl edit varnish
```

```ini
[Service]
ExecStart=
ExecStart=/usr/sbin/varnishd -F -a :80 -a 127.0.0.1:6081 -f /etc/varnish/default.vcl -s malloc,1G -p feature=+http2
```

`-a :80` ist die Adresse, mit der sich der TLS-Terminator (oder Besucher über reines HTTP) verbindet; `127.0.0.1:6081`
ist die Adresse, an die `exp_proxy_purge` seine Leerungen sendet. Bemessen Sie `-s malloc` nach den anonymen Seiten und
statischen Dateien, die Sie im Speicher halten wollen.

```bash
systemctl daemon-reload && systemctl restart varnish
```

Prüfung: `curl -sI -H 'Host: www.example.com' http://127.0.0.1/ | head -1` antwortet `200`, und `varnishadm backend.list`
zeigt das Backend als `Healthy`.

Spätere Änderungen der VCL werden ohne Neustart geladen: `varnishreload` (kompiliert, lädt und schaltet auf die neue
VCL um; bei einem Kompilierfehler bleibt die laufende).

## 5. Varnish in Exponential vertrauen

Varnish hängt die Adresse des Besuchers an `X-Forwarded-For` an. Auf derselben Maschine verbindet es sich von
`127.0.0.1`, dem der Kernel standardmäßig vertraut. Unter PHP-FPM sagen Sie dem Kernel, welcher Header die Adresse des
Besuchers enthält:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

Varnish auf einer anderen Maschine muss in `TrustedProxies[]` stehen
([TLS-Terminierung und weitergeleitete Header](tls-terminierung-und-weitergeleitete-header.md)).

## 6. Den HTTP-Cache und seine Tags einschalten

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
TagHeader=xkey
CachedSiteAccesses[]
CachedSiteAccesses[]=site
```

Verwenden Sie den Namen Ihres öffentlichen Siteaccess. Unter Apache oder PHP-FPM binden Sie den Early Exit in
`config.php` ein und legen die Sitzungen dort ab, wo jeder Server sie lesen kann
([Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)). Dann:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
```

Prüfung: `curl -sI -H 'Host: www.example.com' http://127.0.0.1:8080/` (direkt am Backend) zeigt bei der zweiten Anfrage
`xkey:` und `Cache-Control: public, max-age=300`.

## 7. exp_proxy_purge konfigurieren

`exp_proxy_purge` wird mit Exponential ausgeliefert: Die `composer.json` im Wurzelverzeichnis verlangt
`se7enxweb/exp_proxy_purge`, und eine neue Installation (Setup-Assistent, Kickstarter oder jedes Site-Paket) trägt sie
in `ActiveExtensions[]` ein. Sie ist installiert und aktiv, tut aber noch nichts: Ihre eigene Voreinstellung ist
`Enabled=disabled` ohne `Drivers[]`, also verlässt kein Purge die Site, nichts wird gesammelt und nichts in die
Warteschlange gestellt, bis Sie einen Treiber konfigurieren. Warum ausgeschaltet und nicht eingeschaltet ohne Treiber:
Eingeschaltet würde sie jede Änderung sammeln und die großen in `var/exp_proxy_purge/` einreihen, ohne Ziel.

Eine Installation, die angelegt wurde, bevor die Erweiterung zu den Voreinstellungen gehörte, erhält das Paket mit dem
nächsten `composer update` (oder `xne upgrade`); aktivieren Sie sie dort selbst:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=exp_proxy_purge
```

Dann tragen Sie Ihren Varnish-Server ein und schalten sie ein:

```ini
# settings/override/exp_proxy_purge.ini.append.php
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=varnish
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://127.0.0.1:6081
TagMode=xkey
AuthHeaderName=X-Purge-Token
AuthHeaderValueFile=/etc/exponential/varnish-purge.token
```

`AuthHeaderValueFile` ist eine Kopie von `/etc/varnish/purge.token`, Modus 0600, lesbar für den Benutzer, unter dem PHP
läuft. Dann:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-all --allow-root-user
./console ext:exp_proxy_purge:test --dry-run
./console ext:exp_proxy_purge:test
```

Prüfung: Der Test meldet für den Treiber `varnish` kein Problem, und seine Probe-Anfrage gelingt.

Nehmen Sie den Cron-Teil (`php runcronjobs.php exp_proxy_purge`) in einen Timer auf, der jede Minute läuft: Er sendet
große Stapel und wiederholt fehlgeschlagene Sendungen ([Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)).

## 8. Einen Treffer und eine Leerung sehen

Von einer Adresse in der ACL `debuggers`:

```bash
curl -sI -H 'Host: www.example.com' http://127.0.0.1/news | grep -i -E 'x-cache|age|xkey'
curl -sI -H 'Host: www.example.com' http://127.0.0.1/news | grep -i -E 'x-cache|age'
# X-Cache: HIT   Age: 3
```

Veröffentlichen Sie den Artikel in der Administration und rufen Sie ihn erneut ab: `X-Cache: MISS` und der neue Text.
Die Leerung erscheint im Log:

```bash
varnishlog -g request -q 'ReqMethod eq "PURGE"' -i ReqMethod,ReqHeader,RespReason
```

Weitere Prüfungen: [Testen mit curl, varnishlog und varnishstat](testen-mit-curl-varnishlog-varnishstat.md).

## 9. Danach

- Lesen Sie [Sicherheit](sicherheit.md) und engen Sie beide ACLs ein.
- Stellen Sie sicher, dass niemand Port 8080 oder 6081 von außen erreicht (Firewall).
- Entscheiden Sie über [Grace](grace-und-veraltete-inhalte.md) und über
  [ContentChangePurges](einstellungen-in-httpcache-ini.md#contentchangepurges).
- Beobachten Sie die Trefferquote einen Tag lang: `varnishstat -1 -f MAIN.cache_hit -f MAIN.cache_miss -f MAIN.cache_hitpass`.

## Verwandte Seiten

- [Die VCL erklärt](die-vcl-erklaert.md)
- [Fehlersuche](fehlersuche.md)
- [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
