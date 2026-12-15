---
title: Notfälle mit LiteSpeed Cache
audience: admin, hosting
summary: Was zu tun ist, wenn LSCache sich falsch verhält - der Notschalter (ein Befehl oder eine Schaltfläche: alles geleert, jede Antwort sofort no-cache, in jeder Laufzeitumgebung), die automatische Prüfung auf fremde Seiten, die ihn auslöst, fehlgeschlagenes Leeren in der Warteschlange mit Wiederholung und Alarm nach fünf Fehlschlägen, und LiteSpeed-Caching für einen virtuellen Host in einem Schritt ausschalten.
keywords: Notschalter, litespeed.off, --kill, --revive, Prüfung auf fremde Seiten, CheckUrls, CheckMarkers, /user/logout, Check=enabled, AlertAfterFailures, Warteschlange, Wiederholung, Cron-Teil exp_proxy_purge, pro vhost ausschalten, --config=ols --disable, Enabled=disabled, Rückbau, Statusseite, kill switch, emergencies
type: guide
---
# Notfälle

[LiteSpeed-Anleitung](README.md) · Zurück: [Laufzeitumgebungen](laufzeitumgebungen.md) · Weiter: [Testen](testen.md)

## Der Notschalter

```bash
./console ext:exp_proxy_purge:litespeed --kill="Seiten von Mitgliedern bei Besuchern gesehen"
./console ext:exp_proxy_purge:litespeed --revive
```

oder die Schaltfläche **Kill switch: stop caching now** im Abschnitt LiteSpeed Cache der Statusseite
(`exp_proxy_purge/status`, Einstellungen). Er leert alles, was LSCache für den virtuellen Host hält
(`X-LiteSpeed-Purge: *`), und schreibt `var/<site>/litespeed.off`; ab dann geht jede Antwort mit
`X-LiteSpeed-Cache-Control: no-cache` hinaus, gerendert oder aus dem Kernel-Cache, in jeder Laufzeitumgebung. Die Datei
liegt außerhalb des Cache-Verzeichnisses, ein Leeren der Caches hebt ihn also nicht auf. Die Statusseite zeigt ihn mit
Grund und Auslöser; **Kill switch off** (oder `--revive`) beendet ihn.

## Die Prüfung auf fremde Seiten

Mit `exp_proxy_purge.ini [LiteSpeedSettings] Check=enabled` (Standard) fragt jeder Lauf des Cron-Teils
`exp_proxy_purge` jede Seite aus `CheckUrls[]` (Standard: die Startseite jedes Eintrags in `SiteUrls[]`) zweimal ohne
jedes Cookie über LiteSpeed ab. Steht ein Text aus `CheckMarkers[]` (Standard `/user/logout`, der Abmelde-Link) in einer
Antwort, hat eine Seite eines Angemeldeten einen anonymen Besucher erreicht: Der Notschalter geht sofort an, das Log
erhält eine Zeile `ALERT` und das Fehlerlog einen Eintrag. Die Prüfung meldet auch jeden `X-LiteSpeed-*`-Header, der
den Besucher erreicht hat. Von Hand: `./console ext:exp_proxy_purge:litespeed --check` (`--dry-run` meldet, ohne zu
handeln). Ergänzen Sie Merkmale, die nur die Seiten Ihrer Mitglieder tragen.

## Fehlgeschlagenes Leeren

Eine Veröffentlichung wartet nie auf das Leeren. Ein fehlgeschlagenes Senden (ein Leeren über HTTP mit Fehlerantwort,
eine Zeitüberschreitung) kommt in die Warteschlange und wird vom Cron-Teil wiederholt. Nach
`[GeneralSettings] AlertAfterFailures` Fehlschlägen in Folge eines Treibers (Standard 5) erhält das Log eine Zeile
`ALERT` und die Statusseite einen Abschnitt **Alert**, bis ein Senden wieder gelingt.

## LiteSpeed-Caching für einen virtuellen Host ausschalten

In einem Schritt:

1. Die ausgeschaltete Serverkonfiguration schreiben und sanft neu laden:
   `./console ext:exp_proxy_purge:litespeed --config=ols --disable` (oder `--config=lsws --disable`): derselbe Block mit
   `ls_enabled 0`, `checkPublicCache 0`, `checkPrivateCache 0` (`CacheLookup off` auf Enterprise).
2. `httpcache.ini [LiteSpeedSettings] Enabled=disabled` setzen und den INI-Cache leeren: Der Kernel sendet keinen
   LiteSpeed-Header mehr.

Zurück: die normale Konfiguration schreiben und `Enabled` zurücksetzen. Die Statusseite nennt beide Schritte.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
