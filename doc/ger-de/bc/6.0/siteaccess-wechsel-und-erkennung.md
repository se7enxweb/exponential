# Aktualisieren: Siteaccess-Wechsel und Siteaccess-Erkennung

Diese Seite beschreibt, wie sich der Wechsel von einem Siteaccess zu einem anderen jetzt verhält, für Prozesse, die
mehr als einen Siteaccess bedienen oder für mehrere arbeiten (Vorschauen, Cronjobs, Worker).

## Ein Wechsel übernimmt die Regionaleinstellungen des neuen Siteaccess

`eZSiteAccess::load()` setzt auf dem globalen Weg jetzt zusätzlich die Übersetzungen, `ezpI18n` und die gemerkte
Standard-Inhaltssprache zurück, sodass sie aus den `[RegionalSettings]` des geladenen Siteaccess neu aufgebaut werden.
Vorher behielt ein Prozess, der einen anderen Siteaccess lud, die Oberflächensprache, die Übersetzungstabellen und die
Standard-Inhaltssprache des Siteaccess davor. Code, der diese Werte nach einem Wechsel selbst zurücksetzt, darf das
weiter tun; es ist jetzt überflüssig.

## change() zu einem anderen Siteaccess ist ein vollständiger Wechsel

`eZSiteAccess::change()`, aufgerufen, während ein Siteaccess aktuell ist, mit einem anderen Siteaccess-Namen und ohne
lokale `site.ini`-Instanz, führt jetzt `eZSiteAccess::load()` aus: die Einstellungen, die Zugriffs-Extensions und die
Modul-Verzeichnisse des Siteaccess davor fallen weg, die des neuen werden angewendet. Der erste Aufruf eines Prozesses,
ein Aufruf mit dem Namen des aktuellen Siteaccess (Wechsel von Typ oder URI-Teil) und jeder Aufruf mit einer
`$siteINI`-Instanz behalten den Bootstrap-Schritt wie bisher. Ein Cronjob, der mit `change()` über Siteaccesses läuft,
sieht jetzt die Einstellungen jedes einzelnen.

## Ein fehlgeschlagenes Laden behält den aktuellen Siteaccess

Wirft `eZSiteAccess::load()` eine Ausnahme, ist der vorher aktuelle Siteaccess wieder aktuell (oder keiner, wenn keiner
aktuell war). Ein fehlgeschlagenes globales Laden kann die Einstellungen teilweise umgestellt zurücklassen, weil die
Einstellungen davor bereits verworfen waren.

## Der Cron-Sprachmodus bleibt über einen Wechsel erhalten

`eZContentLanguage::setCronjobMode()` ist eine Eigenschaft des Prozesses, kein Cache: `eZContentLanguage::expireCache()`
und ein Siteaccess-Wechsel schalten ihn nicht mehr ab. Ein Skript, das den Modus setzt, bevor es einen Siteaccess
initialisiert, behält ihn jetzt und sieht damit jede Inhaltssprache. Der Cron-Runner schaltet den Modus nicht mehr ein,
bevor die Teile laufen: jeder Teil sieht die Sprachliste des Siteaccess, in dem er läuft, und ein Teil, der jede
Sprache braucht, ruft `setCronjobMode()` selbst auf.

## Erkennung

- `host_uri`: der URI-Teil eines Eintrags in `HostUriMatchMapItems` wird als wörtlicher Text verglichen und trifft ganze
  führende Segmente des Pfads. Vorher stand er in einem Muster: `.` bedeutete ein beliebiges Zeichen, `+` und `*` waren
  Quantoren, und ein Teil wie `eng` traf auch `/eng-us` oder `/eng.html` (jedes Nicht-Wortzeichen beendete den
  Treffer). Einträge, die sich darauf verlassen haben, brauchen jetzt einen Eintrag je Segment.
- `RedirectOnNormalize=enabled` leitet nur Siteaccesses um, die über die URI erkannt wurden, auf den bereinigten Namen
  gefolgt vom Rest des Pfads. Ein Treffer über Host, Port, Indexdatei oder `host_uri` wird nicht mehr umgeleitet, und
  der Rest des Pfads geht nicht mehr verloren. Die Statuszeile folgt dem Protokoll der Anfrage, `HTTP/1.1`, wo der
  Server keines meldet.
- Ein ungesetztes `URIMatchSubtextPre`/`Post`, `HostMatchSubtextPre`/`Post` oder `IndexMatchSubtextPre`/`Post` gilt
  als leer und legt keine Meldung `Undefined variable` mehr in der Debug-Ausgabe ab.
