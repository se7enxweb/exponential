---
title: LiteSpeed Cache vor Exponential absichern
audience: admin, hosting
summary: Die Sicherheitsregeln für LSCache mit Exponential - X-LiteSpeed-Header erreichen nie Besucher (extraHeaders unset), Leeren nur von vertrauten Adressen und mit einem Token in einer Datei 0600, nie eine Antwort mit Cookie oder für einen einzelnen Besucher im öffentlichen Cache, der Admin nie zwischengespeichert, HTTP- und HTTPS-Kopien hinter einem TLS-Proxy nie vermischt.
keywords: Sicherheit, X-LiteSpeed-Tag verborgen, extraHeaders unset, interne IDs, PURGE 405, vertraut T, accessControl, X-Exp-Purge-Token, TokenFile 0600, PurgeAllowedAddresses, Set-Cookie, no-cache, persönliche Daten, Admin-Siteaccess, CachedSiteAccesses, X-Forwarded-Proto, PublicSchemes, TrustedProxies, TLS-Terminator, security
type: guide
---
# Sicherheit

[LiteSpeed-Anleitung](README.md) · Zurück: [Leeren](leeren.md) · Weiter: [Laufzeitumgebungen](laufzeitumgebungen.md)

## Was Besucher nicht sehen dürfen

Die Purge-Tags nennen interne Knoten-, Objekt-, Klassen- und Sektions-IDs. LiteSpeed entfernt `X-LiteSpeed-Purge`
immer, und `X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag` und `X-LiteSpeed-Vary` aus einer Antwort aus seinem Cache,
aber OpenLiteSpeed 1.9.6 gab die letzten drei mit einer Antwort weiter, die nicht aus dem Cache kam (Fehltreffer,
getestet). Die Serverkonfiguration aus [Schritt 1](einrichtung-schritt-fuer-schritt.md#schritt-1-die-serverkonfiguration)
entfernt sie in jedem Kontext, der die Website ausliefert. `X-LiteSpeed-Cache: hit|miss` stammt von LiteSpeed selbst und
ist harmlos; behalten Sie ihn beim Testen.

## Wer leeren darf

- **`PURGE`-Anfragen** werden nur von vertrauten Adressen angenommen:
  `accessControl { allow ALL, 127.0.0.1T, <Cron-Host>T }` auf OpenLiteSpeed, die Allowed List auf Enterprise. Jede
  andere Adresse erhält `405` (getestet). Kennzeichnen Sie nie eine öffentliche Adresse oder die Adressen eines CDN als
  vertraut.
- **Der Purge-Endpunkt** `exp_proxy_purge/lspurge` beantwortet nur POST, nur von `PurgeAllowedAddresses[]`
  (standardmäßig Loopback), nur mit dem Token. Das Token liegt in der Datei aus `TokenFile`, Modus `0600`, im Besitz des
  Benutzers, unter dem PHP läuft; der Treiber weist eine Datei zurück, die andere lesen können. Es steht nie in einer
  INI-Datei, im Repository, in einer Log-Zeile oder auf der Statusseite. Hinter einem Proxy, der den Aufrufer verbirgt
  (PHP-FPM oder Velocity hinter LiteSpeed), sieht jeder Aufrufer lokal aus, und das Token ist die Absicherung.

## Was nie gespeichert werden darf

- **Eine Antwort, die ein Cookie setzt,** geht mit `no-cache` hinaus. LSCache bewahrt eine solche Antwort auf, wenn man
  es ihm sagt, und liefert sie ohne das `Set-Cookie` aus (getestet); der Kernel sagt es ihm deshalb nie.
- **Der Admin und die Bearbeitungsansichten:** Nur die Siteaccesses aus `CachedSiteAccesses[]` sind je öffentlich, und
  Bearbeitungsansichten sind keine Inhaltsansichten; beide gehen mit `no-cache` hinaus.
- **POST und andere Methoden, Fehler, Weiterleitungen, der Debug-Bericht, eine Seite mit `cache_ttl=0`, Wartung:**
  `no-cache`. Jede Antwort beginnt bei Eingang der Anfrage als `no-cache`; nur eine Seite, die jede Regel bestanden
  hat, erhält `public` oder `private`.
- **Die Seite eines angemeldeten Besuchers** ist privat oder wird nicht aufbewahrt, nie öffentlich, außer Sie haben das
  Teilen nach Rollen gewählt ([Angemeldete Benutzer](angemeldete-benutzer.md)).

## HTTP und HTTPS

Ein unverschlüsselter und ein TLS-Listener von LiteSpeed halten getrennte Kopien, aber **`X-Forwarded-Proto` ist nicht
Teil des LSCache-Schlüssels** (getestet): Hinter einem vorgeschalteten Proxy, der TLS beendet, teilten sich eine HTTP-
und eine HTTPS-Antwort eine Kopie. Exponential macht öffentliche Kopien nur für die Schemata aus
`[LiteSpeedSettings] PublicSchemes[]`, standardmäßig `https`, und ermittelt das Schema wie der Kernel
(`TrustedProxies[]`). Leiten Sie HTTP vorne auf HTTPS um.

## Automatische Prüfung

Der Cron-Teil `exp_proxy_purge` fragt die Startseiten der Website als anonymer Besucher ab und schaltet das Caching ab,
wenn je eine Seite eines Angemeldeten zurückkommt ([Notfälle](notfaelle.md)).

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
