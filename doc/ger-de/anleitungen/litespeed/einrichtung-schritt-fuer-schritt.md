---
title: LiteSpeed Cache für Exponential einrichten, Schritt für Schritt
audience: admin, hosting
summary: Den LSCache-Teil des virtuellen Hosts von OpenLiteSpeed oder LiteSpeed Enterprise von der Konsole schreiben, die LiteSpeed-Header des Kernels in httpcache.ini einschalten, den Treiber litespeed von exp_proxy_purge mit einer Token-Datei 0600 einrichten und den ersten Treffer und das erste Leeren sehen - jeder Schritt mit seiner Prüfung; warum .htaccess nur ein Notbehelf ist.
keywords: LSCache einrichten, OpenLiteSpeed, LiteSpeed Enterprise, vhconf.conf, module cache, enableCache 0, checkPublicCache, CacheKeyModify, extraHeaders, accessControl, vertraut T, httpcache.ini, LiteSpeedSettings, Enabled=auto, exp_proxy_purge, Driver_litespeed, TokenFile, Servers[], PurgePath, SiteUrls[], .htaccess als Notbehelf, Schritt für Schritt, setup, step by step
type: guide
---
# LiteSpeed Cache einrichten, Schritt für Schritt

[LiteSpeed-Anleitung](README.md) · Weiter: [Angemeldete Benutzer](angemeldete-benutzer.md)

Die Schritte unten nehmen eine Website, die von OpenLiteSpeed oder LiteSpeed Enterprise ausgeliefert wird (mit LSAPI-PHP
oder mit PHP-FPM oder Velocity dahinter, siehe [Laufzeitumgebungen](laufzeitumgebungen.md)), und schalten LSCache für
sie ein. Jeder Schritt endet mit einer Prüfung.

## Inhalt

1. [Was die Installer tun](#was-die-installer-tun)
2. [Schritt 1: die Serverkonfiguration](#schritt-1-die-serverkonfiguration)
3. [Schritt 2: die Header des Kernels](#schritt-2-die-header-des-kernels)
4. [Schritt 3: exp_proxy_purge und sein Token](#schritt-3-exp_proxy_purge-und-sein-token)
5. [Schritt 4: der erste Treffer und das erste Leeren](#schritt-4-der-erste-treffer-und-das-erste-leeren)
6. [Der Notbehelf .htaccess, und warum Sie ihn meiden](#der-notbehelf-htaccess-und-warum-sie-ihn-meiden)

## Was die Installer tun

Eine neue Installation unter LiteSpeed richtet LSCache selbst ein, unabhängig vom Website-Paket. Der
Einrichtungsassistent (und mit ihm der Kickstarter und `exp:install`) erkennt LiteSpeed an seiner eigenen Anfrage
(`PHP_SAPI` `litespeed` oder `SERVER_SOFTWARE` LiteSpeed); auf der Kommandozeile setzen Sie `EXP_INSTALL_LITESPEED=1`.
Er schreibt dann nach `settings/override`:

- `httpcache.ini`: `[LiteSpeedSettings] Enabled=auto` und `CachedSiteAccesses[]=site`, `[HttpCacheSettings]
  TagHeader=X-LiteSpeed-Tag`. Mit `auto` sendet der Kernel die Header von LSCache nur, solange PHP über LiteSpeed
  antwortet; unter Apache oder nginx sendet die Website keine.
- `exp_proxy_purge.ini`: `Enabled=enabled`, `Drivers[]=litespeed`, `SiteUrls[]` mit der Adresse der Website und
  `[Driver_litespeed]` mit `Delivery=header` und einer `TokenFile`.
- `settings/override/litespeed-purge.token`: ein neues Zufallstoken, Modus 0600.

Anderswo installiert, wird nichts davon geschrieben. Die Serverkonfiguration (Schritt 1) gehört in den virtuellen
Host, den empfohlenen Ort (`--config=ols` oder `--config=lsws` gibt sie aus). Bei einer bestehenden Website folgen Sie den
Schritten von Hand.

## Schritt 1: die Serverkonfiguration

Geben Sie die Konfiguration für Ihre Edition aus und setzen Sie sie in den virtuellen Host:

```bash
./console ext:exp_proxy_purge:litespeed --config=ols --purge-from=127.0.0.1    # OpenLiteSpeed: vhconf.conf
./console ext:exp_proxy_purge:litespeed --config=lsws --purge-from=127.0.0.1   # LiteSpeed Enterprise: Direktiven des virtuellen Hosts
```

Was sie enthält, und warum:

- **`module cache` mit `enableCache 0` und `enablePrivateCache 0`**, `checkPublicCache 1`, `checkPrivateCache 1`:
  Nichts wird aufbewahrt, außer `X-LiteSpeed-Cache-Control` von Exponential sagt es für diese Antwort.
- **`CacheKeyModify -qs:utm*`**, `-qs:gclid`, `-qs:fbclid`, `-qs:msclkid`, `-qs:mc_*`: Tracking-Parameter bleiben aus dem
  Cache-Schlüssel, `/news?utm_source=x` wird aus der Kopie von `/news` bedient (getestet).
- **`extraHeaders` mit `unset X-LiteSpeed-Tag`**, `unset X-LiteSpeed-Cache-Control`, `unset X-LiteSpeed-Vary`:
  OpenLiteSpeed 1.9.6 entfernt diese aus einer Antwort aus dem Cache, gibt sie aber mit einer Antwort weiter, die nicht
  aus dem Cache kam (getestet). Das `unset` verbirgt sie, Caching und Leeren funktionieren weiter. Setzen Sie es in
  jeden Kontext, der die Website ausliefert (den PHP-Kontext oder den Proxy-Kontext für PHP-FPM oder Velocity).
- **`accessControl { allow ALL, 127.0.0.1T }`** auf Serverebene (OpenLiteSpeed) oder die Allowed List (Enterprise): Das
  nachgestellte `T` kennzeichnet eine vertraute Adresse, die einzige Art, von der LiteSpeed eine `PURGE`-Anfrage
  annimmt. Jede andere Adresse erhält `405` (getestet). Ergänzen Sie den Cron-Host, wenn er eine andere Maschine ist.

Laden Sie den Server sanft neu. **Prüfung:** Die Website antwortet weiter; `curl -sI https://www.example.com/` zeigt
keinen Header `X-LiteSpeed-Tag`.

## Schritt 2: die Header des Kernels

In `settings/override/httpcache.ini.append.php`:

```ini
[LiteSpeedSettings]
# auto unter LSAPI; enabled, wenn PHP-FPM oder Velocity hinter LiteSpeed laufen
Enabled=auto
SignedIn=private
PrivateMaxAge=120
PublicMaxAge=300
TagPrefix=auto
# leer: [HttpCacheSettings] CachedSiteAccesses[]; nie der Admin-Siteaccess
CachedSiteAccesses[]
CachedSiteAccesses[]=site
```

Der eigene HTTP-Cache des Kernels (`[HttpCacheSettings] Enabled`) darf an oder aus sein. An wird empfohlen: LSCache
antwortet zuerst, und was es nicht hält (eine geleerte, eine abgelaufene Seite, die Seite eines angemeldeten
Besuchers), beantwortet der Cache des Kernels statt eines vollen Renderns; seine Antworten tragen dieselben
LSCache-Header. Setzen Sie `[HttpCacheSettings] TagHeader=X-LiteSpeed-Tag`, damit der Kernel-Cache und
`exp_proxy_purge` dieselben Tags nennen.

Öffentliche Kopien entstehen nur für HTTPS (`PublicSchemes[]`, Standard `https`), weil LSCache
`X-Forwarded-Proto` nicht in den Schlüssel nimmt (siehe [Sicherheit](sicherheit.md)).

Leeren Sie den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`) und laden Sie PHP neu. **Prüfung:** Eine zweite
Anfrage nach der Startseite antwortet `X-LiteSpeed-Cache: hit`.

## Schritt 3: exp_proxy_purge und sein Token

Installieren Sie die Erweiterung (`composer require se7enxweb/exp_proxy_purge`), aktivieren Sie sie und legen Sie die
Token-Datei an, im Besitz des Benutzers, unter dem PHP läuft:

```bash
openssl rand -hex 32 > /etc/exponential/litespeed-purge.token
chown <php-benutzer> /etc/exponential/litespeed-purge.token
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

Der Treiber weist eine Token-Datei zurück, die andere lesen können (ein anderer Modus als `0600` oder `0400`). Das
Token steht nie in einer INI-Datei, einer Log-Zeile oder auf der Statusseite. **Prüfung:**
`./console ext:exp_proxy_purge:status` meldet `Driver litespeed (litespeed): ready`, und
`./console ext:exp_proxy_purge:litespeed` zeigt die Kernel-Header, das Tag-Präfix und den Notschalter `off`.

## Schritt 4: der erste Treffer und das erste Leeren

1. Fragen Sie eine Seite zweimal ab: Die erste Antwort sagt `X-LiteSpeed-Cache: miss`, die zweite `hit` ([Testen](testen.md)).
2. Bearbeiten und veröffentlichen Sie diese Seite im Admin. Die Antwort der Veröffentlichung trägt `X-LiteSpeed-Purge`;
   LiteSpeed entfernt ihn und verwirft die Seite.
3. Fragen Sie die Seite erneut ab: `miss`, mit dem neuen Text. Danach `hit`.
4. Von der Konsole: `./console ext:exp_proxy_purge:purge --node=2` leert über den Endpunkt und gibt `200` aus.

## Der Notbehelf .htaccess, und warum Sie ihn meiden

Wo der virtuelle Host nicht geändert werden kann (manches Shared Hosting), gibt
`./console ext:exp_proxy_purge:litespeed --config=htaccess` den kleinsten Block für `.htaccess` aus: `CacheLookup on`
in `<IfModule LiteSpeed>`, sonst nichts. Den Rest erledigen die Header des Kernels.

Es ist ein Notbehelf, und für den Produktivbetrieb ein schlechter: LiteSpeed sucht, liest und wendet `.htaccess`-Dateien
bei jeder Anfrage pro Verzeichnis an, was auf einer gut besuchten Website echte Last ist, und Regeln dort kann jeder
ändern, der ins Dokumentverzeichnis schreiben darf, was den Cache schwer durchschaubar und schwer zu verwalten macht.
Schreiben Sie die Konfiguration des virtuellen Hosts, wann immer Sie können. Setzen Sie nie eine Regel, die die
Cache-Control-Umgebung für jede Antwort setzt (`[E=cache-control:max-age=...]`): Auf OpenLiteSpeed 1.9.6 bewahrte sie
Antworten auf, die Cookies setzen, und Antworten auf Anfragen mit Cookies (getestet). Die ältere Anleitung
[Seiten-Caching mit LiteSpeed (Rewrite-Regeln)](../seiten-cache-mit-litespeed.md) beschreibt diesen Weg für Websites ohne
die Header des Kernels.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
