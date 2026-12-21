# Benutzerbenachrichtigungen: die Anleitung für Administratoren

Der Kernel speichert Benachrichtigungen je Benutzer (Tabellen `expusernotif` und `expusernotif_delivery`), zeigt sie in
der Glocke von admin4 und auf einer Listenseite und kann dasselbe Ereignis über weitere Kanäle zustellen. Diese Seite ist
für Administratoren: Abonnements, Kanäle, der Schalter für ausgehende Zustellung und seine Wächter, Transporte, der
Cronjob-Teil, der Konsolenbefehl, die Aufbewahrung und die Richtlinie. Autoren von Erweiterungen finden die API in
[Benachrichtigungen für Ihre Erweiterung](../../anleitungen/benutzerbenachrichtigungen-entwickler.md); Benutzer finden die
Glocke und die Listenseite in [Benachrichtigungen: die Anleitung für Benutzer](benachrichtigungen.md). Dies ist eine
eigene Funktion, getrennt von den älteren E-Mail-Benachrichtigungen über Inhalte, denen Sie folgen.

Alle Einstellungen stehen in `usernotification.ini`. Bearbeiten Sie nicht die mitgelieferte Datei: Verwenden Sie
`settings/override/` oder `settings/siteaccess/<name>/`. Leeren Sie nach einer Änderung den INI-Cache und alle Caches:

```bash
rm -f var/cache/ini/*.php
php bin/php/ezcache.php --clear-all
```

## Abonnements: welchen Kanal ein Typ verwendet

Jeder Benachrichtigungstyp (ein Bezeichner wie `workflow.stage_entered`, vom Kernel oder einer Erweiterung in
`[Types] List[]` registriert) geht an die Kanäle, die in `[Subscriptions]` aufgeführt sind, durch Semikolons getrennt:

```ini
[Subscriptions]
Channels[]
Channels[*]=system
Channels[acme.order_shipped]=system;email
```

`Channels[<type>]` gewinnt; ein Typ ohne eigene Zeile verwendet `Channels[*]` (mitgeliefert als `system`). Die
Abonnements gehören zu dem Siteaccess, in dem das Ereignis geschieht, daher kann eine Website sie je Siteaccess
unterschiedlich setzen. Ein Kanalname, der unbekannt oder nicht verfügbar ist, wird übersprungen und protokolliert; die
anderen Kanäle laufen trotzdem.

| Kanal | Was er tut | Wann |
|---|---|---|
| `system` | speichert die Benachrichtigung (Glocke, Listenseite) | sofort |
| `browser` | zeigt einen einmaligen Hinweis (höchstens `[Bell] NoticeLimit`, mitgeliefert 3) | sofort |
| `log` | schreibt eine Protokollzeile | sofort |
| `email` | eine Mail je Empfänger über den Mailtransport des Kernels und seine Einstellungen | sofort; ein Fehler des Transports hinterlässt eine wartende Zeile für den Cronjob-Teil |
| `chat`, `sms`, `push` | ausgehende Kanäle, siehe unten | nie sofort: in die Warteschlange gestellt, vom Cronjob-Teil verschickt |

Der E-Mail-Kanal schickt nicht an ein deaktiviertes Konto, an einen Benutzer ohne gültige Adresse, an eine reservierte
Adresse oder an einen Empfänger, dessen Mail-Einstellungen es blockieren; jeder dieser Fälle wird als übersprungene Zeile
mit dem Grund `disabled`, `no_address`, `reserved_domain` oder `preference` festgehalten. Reservierte Adressen sind
solche, die auf einen Wert von `[Channel_email] SkipDomains[]` enden (`.suffix` trifft eine Domain, die darauf endet,
`@host` genau diesen Host); ohne den Schlüssel gelten die fünf Werte `.invalid`, `.test`, `.example`, `.localhost` und
`@localhost`.

## Ausgehende Kanäle und der Schalter

`chat`, `sms` und `push` senden **einmal je Ereignis** an Ziele, die die Website einrichtet, nie einmal je Empfänger und
nie an die Adresse eines Benutzers. Der Text ist der reduzierte ausgehende Text des Typs: Bezeichnung des Typs, Zahlen,
IDs und absolute Links in die Administration, nie Namen, Anmeldenamen, Adressen, Telefonnummern oder Inhaltstext.

Drei Sperren müssen alle offen sein, in dieser Reihenfolge:

1. **Der Schalter.** `[Outward] Delivery=disabled` ist der mitgelieferte Standard. Nur `enabled` schaltet die ausgehende
   Zustellung ein. Mit ausgeschaltetem Schalter wird eine Zeile in der Warteschlange als übersprungen mit dem Grund
   `outward_off` festgehalten.
2. **Die Quelle.** Der Code, der das Ereignis auslöst, muss die Option `outward => true` übergeben. Fehlt sie oder ist
   sie false, heißt das nein, und die Zeile wird mit `source_refused` übersprungen.
3. **Der Wächter der Quelle.** Eine Quelle kann `[Outward] Guards[<source>]=<Class>::<staticMethod>` registrieren, eine
   aufrufbare Funktion, die `true` zurückgibt, wenn eine ausgehende Nachricht die Website verlassen darf. Ein Wächter,
   der registriert, aber nicht aufrufbar ist, eine Ausnahme wirft oder etwas anderes als `true` zurückgibt, lehnt ab:
   `guard_refused`. Die Skripte, deren Ereignisse nie nach außen geschickt werden, führt expworkflow in seiner eigenen
   `expworkflow.ini` auf, `[Outward] BulkScripts[]`.

Der Schalter und der Wächter werden **zweimal** geprüft: wenn die Nachricht in die Warteschlange kommt und noch einmal,
wenn der Cronjob-Teil sie verschickt. Eine Zeile, die in die Warteschlange kam, bevor Sie den Schalter ausgeschaltet
haben, verlässt die Website daher nicht.

Weitere Gründe für das Überspringen, denen Sie in den Zustellungszeilen begegnen können: `unavailable` (kein Transport
ließ sich bauen), `no_destination` (SMS ohne Nummer), `no_text` (der Typ hat keinen ausgehenden Text erzeugt).

## Transporte und Geheimnisse

Ein ausgehender Kanal braucht einen Transport, einen DSN je Name:

```ini
[Transports]
Chat[<name>]=
Sms[<name>]=
Push[<name>]=

[Channel_sms]
To=
```

`[Channel_sms] To` ist die Nummer, an die der SMS-Kanal sendet (die Nummer des Teams). Die Listen werden absichtlich leer
ausgeliefert. **Tragen Sie DSNs und die Nummer des Teams nur in den Geheimnis-Override der Installation ein** (ein
INI-Override, das nicht unter Versionskontrolle steht), nie in `settings/` oder in die versionierte INI einer
Erweiterung; ein Wächtertest schlägt bei einem nicht leeren DSN oder `To` in einer versionierten Datei fehl. Ein Kanal
ist verfügbar, wenn sich mindestens ein DSN zu einem Transport bauen lässt. Die Transporte kommen aus dem Paket Symfony
Notifier; ein DSN, dessen Bridge nicht installiert ist, macht den Kanal nicht verfügbar (bei SMS auch ohne `To`).
Installieren Sie die Bridge, die ein DSN braucht, mit Composer.

Das Paket Symfony Notifier selbst (`symfony/notifier`, ^5.4, ^6.4, ^7.4 oder ^8.0) schlägt der Kernel vor, verlangt es
aber nicht, damit sich der Kernel weiterhin neben Symfony 3.4 installieren lässt (Exponential Platform Legacy 2.5). Ein
aus dem Kernel erzeugtes Projekt (`composer create-project`, der Exponential-Installer) verlangt es beim Erzeugen,
sodass Benachrichtigungen dort sofort funktionieren; anderswo installieren Sie es mit `composer require
symfony/notifier`. Ohne das Paket meldet jeder Kanal `notifier missing`, nichts Neues wird zugestellt, `notify()`
meldet jeden Empfänger als übersprungen (`notifier_missing`), und der Cronjob-Teil überspringt mit einer Meldung.
Vorher gespeicherte Hinweise, die Glocke und die Liste funktionieren weiter.

## Der Cronjob-Teil

`usernotification.php` ist in `cronjob.ini [CronjobPart-frequent]` aufgeführt und läuft daher mit dem häufigen
Cronjob-Teil. Bei jedem Lauf:

- verschickt er bis zu `[Delivery] BatchSize` (100) wartende Zeilen, die älteste zuerst: E-Mail-Zeilen werden erneut
  verschickt, ausgehende Zeilen gesendet;
- gibt er eine Zeile nach `[Delivery] MaxAttempts` (5) Versuchen auf; die Zeile wird `failed`;
- behandelt er nur Zeilen, die **sein eigener Siteaccess** in die Warteschlange gestellt hat (die Links und Einstellungen
  der Nachricht kommen von ihm), und zählt die wartenden Zeilen anderer Siteaccesses, die er liegen gelassen hat. Lassen
  Sie den Cronjob-Teil für jeden Siteaccess laufen, der ausgehende Nachrichten in die Warteschlange stellt
  (`-s <siteaccess>`);
- gibt er eine Zeile aus, zum Beispiel `User notifications (siteaccess "site_admin"): 3 sent, 0 pending again, 0 failed,
  1 skipped; 0 pending rows of other siteaccesses left alone`;
- führt er einmal am Tag die Aufräumung nach Aufbewahrungsfrist aus (unten). Der Tag wird in einer Stempeldatei
  `<vardir>/usernotification/cleanup.stamp` festgehalten; eine fehlgeschlagene Aufräumung wird beim nächsten Lauf erneut
  versucht.

Ohne die Datenbanktabellen (eine noch nicht aktualisierte Installation) gibt der Teil einen Hinweis aus und tut nichts.

## Der Befehl

```bash
./console exp:usernotification:subscriptions -s <siteaccess>
./console exp:usernotification:subscriptions -s <siteaccess> --json
```

Verwenden Sie diesen Befehl, statt INI-Dateien zu lesen: Die Rangfolge der INI-Dateien zwischen Override, Siteaccess und
Erweiterungen ist leicht falsch zu deuten. Für den mit `-s` angegebenen Siteaccess gibt er jeden Benachrichtigungstyp mit
seinen Kanälen aus, wie dieser Siteaccess sie auflöst, die übersprungenen Kanäle und warum (`unknown`, `no transport`,
`no destination`, `outward_off` oder der Fehler eines Transports), dasselbe für den Standard (einen Typ ohne eigene
Zeile), ob jeder Kanal verfügbar ist, den Schalter für ausgehende Zustellung und die registrierten Wächter. Er ändert
nichts und zeigt keinen DSN und kein Geheimnis. Die letzte Zeile ist `Siteaccess <name>; other siteaccesses were not
looked at`; lassen Sie den Befehl einmal je Siteaccess laufen. `--json` gibt dasselbe als ein JSON-Objekt aus
(`siteaccess`, `note`, `types`, `default`, `channels`, `outward`).

## Aufbewahrung

Die tägliche Aufräumung des Cronjob-Teils löscht nach Alter:

```ini
[Retention]
ReadDays=90
AllDays=365
DeliveryDays=30
```

`ReadDays` für gelesene Benachrichtigungen, `AllDays` für jede Benachrichtigung (auch ungelesene), `DeliveryDays` für
abgeschlossene Zustellungszeilen (`sent`, `skipped`, `failed`). Die mitgelieferten Werte stehen im Beispiel. `0` behält
diese Art für immer. Die Zustellungszeilen einer gelöschten Benachrichtigung gehen mit ihr.

## Die Richtlinie und die Glocke

Jede View des Moduls `usernotification` (die Listenseite, das Öffnen einer Benachrichtigung, die Aktionen auf der
Listenseite) braucht die Richtlinie **`usernotification/use`**. Eine Rolle ohne sie sieht keine Glocke, keine Listenseite
und holt nichts. Geben Sie die Richtlinie den Rollen, deren Benutzer in der Administration Benachrichtigungen bekommen
sollen; sie ist nicht Teil der mitgelieferten Rollen.

Die Glocke ist ein Element der Kopfzeile des Designs admin4. Sie braucht zwei Dinge:

- **`usernotification/use`**, und
- **`ezjscore/call`**, weil die Glocke ihre Liste aus dem Feed `ezjscore/call/usernotification::notices` lädt. Die
  Richtlinie `ezjscore/call` muss unbeschränkt oder auf die Funktionsliste `usernotification` beschränkt sein
  (registriert in `ezjscore.ini [ezjscServer] FunctionList[]`). Ein Benutzer mit einem beschränkten `ezjscore/call`, dem
  `usernotification` fehlt, sieht eine leere Glocke.

Die Glocke ist in der `design.ini [AdminHeaderSettings] HeaderItems[]` des Kernels als
`usernotification/header_bell.tpl` registriert. **Ein Siteaccess, der `HeaderItems[]` in seiner eigenen
`design.ini.append.php` zurücksetzt, verliert die Glocke** (und die Elemente jeder Erweiterung); braucht er eine eigene
Liste, behalten Sie die Zeile `usernotification/header_bell.tpl`. Die Kopfzeile wird je Benutzer und Rolle gecacht,
leeren Sie daher nach einer Änderung von Rollen die Caches wie oben.
