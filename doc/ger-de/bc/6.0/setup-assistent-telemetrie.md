# Berichte über Installationen und Upgrades (6.0.15)

Exponential meldet anonym, wenn es installiert oder aktualisiert wird, damit das Projekt sehen kann, wie viele
Installationen vorgenommen werden, über welchen Installationsweg und mit welcher Version, wie viele Läufe bei der
Prüfung der Voraussetzungen stehen bleiben und welche Upgrades vorgenommen werden. Die Summen sind öffentlich auf
<https://exponential.earth/download/statistics> und, als tägliche und monatliche Zusammenfassungen (nie ein einzelner
Lauf), auf <https://install.exponential.earth/api/v1/stats/runs>.

## Wohin die Berichte gehen

Eine Adresse für jeden Installationsweg: `POST https://install.exponential.earth/api/v1/telemetry`, ein „run“ des
Schemas 2 von <https://install.exponential.earth/schema/telemetry.schema.json>. Der Rumpf der Anfrage ist JSON. Er wird
vom Server als `application/json` gesendet und vom Browser als `text/plain`, damit der Browser vorher nichts fragt.

## Was gesendet wird

Diese Felder und nichts sonst:

| Feld | Beispiel | Was es ist |
|---|---|---|
| `kind`, `schema` | `run`, `2` | die Form des Berichts |
| `run_id` | `9f0c...` (32 hex) | eine zufällige ID, für den Lauf erzeugt (nicht die Lauf-ID des Setup-Protokolls); jeder Bericht des Laufs trägt sie |
| `type` | `install` | `install` oder `upgrade` |
| `channel` | `wizard` | der Installationsweg (unten) |
| `internal` | `false` | `true` für unsere eigene Automatisierung (`EXP_TELEMETRY_CHANNEL_INTERNAL=1`): in einer eigenen Zeile gezählt, nie in den öffentlichen Zahlen |
| `exponential` | `6.0.15` | die Version aus `lib/version.php`, mit dem Status, wenn er nicht `stable` ist; bei einem Upgrade die Version danach |
| `upgrade_from` | `6.0.14` | nur bei einem Upgrade: die Version davor |
| `php` | `8.5` | PHP Major.Minor |
| `db` | `mysqli` | der gewählte Datenbanktyp (`other` für einen Typ, den das Schema nicht aufführt) |
| `reinstall` | `false` | `true`, wenn der Lauf eine Website neu installiert, die vorher installiert war, oder vorhandene Daten entfernt |
| `via` | `server` | `server` oder `browser` (das Beacon des Assistenten) |
| `events` | `["start", "view.Welcome"]` | `start`, `view.<Step>` (eine Seite gezeigt), `done.<Step>` (eine Seite beantwortet), `auto.<Step>` (ohne Seite durchlaufen), `result.success`, `result.failure` |

Keine Adresse, kein Hostname, kein Pfad, kein Name der Website, kein Benutzername, keine E-Mail und kein Passwort wird
gesendet. Der Empfänger speichert auch nichts davon.

## Installationswege

| Kanal | Wie er berichtet |
|---|---|
| `wizard` | der Setup-Assistent in einem Browser: jede Seite einmal vom Server und einmal über ein Beacon des Browsers (`design/standard/javascript/exp_setup_telemetry.js`) |
| `kickstart` | derselbe Assistent, gesteuert über `kickstart.ini` (die Datei liegt im Wurzelverzeichnis der Installation); die Schritte, die er ohne Seite durchläuft, sind `auto` |
| `cli` | der Kickstarter (`bin/php/kickstarter.php`, `./console exp:install`): sein Start, dann sein Ergebnis mit jedem Schritt, den er ausgeführt hat, als `auto`, zwei Aufrufe mit einer Lauf-ID (ein Probelauf meldet nichts) |
| `installer`, `basic`, `xne`, `cjw` | die Installer, die den Kickstarter oder `exp:upgrade` ausführen: Sie setzen `EXP_TELEMETRY_CHANNEL` und `EXP_TELEMETRY_RUN` (ihre eigene Lauf-ID, mit der sie auch selbst berichten), und der Kernel meldet den Lauf in ihrem Kanal unter ihrer ID |

Upgrades meldet `./console exp:upgrade --apply`, wenn die Code-Stufe läuft. Der Start trägt die Version davor. Das
Ergebnis trägt die Version danach, wenn sie sich geändert hat, oder die angestrebte Version, wenn das Upgrade
fehlgeschlagen ist. Unter xne ist der Lauf der von xne. Ein Upgrade wird nie als Installation gezählt.

Jeder Lauf zählt einmal, gleich welche seiner Berichte ankommen. Jeder Aufruf dauert höchstens 1,5 Sekunden
(0,8 Sekunden für den Verbindungsaufbau), und seine Fehler werden ignoriert, daher schlägt eine Installation wegen eines
Berichts nie fehl und wartet nie lange.

## Der Hinweis, und wie Sie es abschalten

Jeder Installationsweg zeigt eine Zeile, die sagt, dass die Installation anonyme Nutzungsdaten meldet, und wie Sie das
abschalten: die Fußzeile des Assistenten, die Ausgabe des Kickstarters und `exp:upgrade` (Textausgabe). Jede dieser
Möglichkeiten schaltet die Berichte ab, die Zeile ebenfalls:

```ini
# settings/override/site.ini.append.php
[SetupSettings]
Telemetry=disabled
```

- die Umgebungsvariable `EXP_SETUP_TELEMETRY=0` (auch `off`, `no`, `false`, `disabled`);
- die Umgebungsvariable `DO_NOT_TRACK=1`.

`[SetupSettings] TelemetryURL` nennt einen anderen Empfänger; nur eine `https://`-Adresse wird verwendet, alles andere
schaltet die Berichte ab.

Die Seite **Setup > Telemetrie** der Administration (`setup/telemetry`, Richtlinie `setup/administrate`) zeigt, was
gesendet wird, einen Beispielbericht, den letzten Bericht, den diese Installation gesendet hat, mit seiner Antwort
(`var/log/setup-telemetry-last.json`), und schaltet die Einstellung um.

## Wie ein Lauf gezählt wird

| Klasse | Der Lauf |
|---|---|
| neue Installation | hat sein Ende erreicht, auf einer frischen Website |
| Neuinstallation | hat sein Ende erreicht, auf einer Website, die vorher installiert war oder deren vorhandene Daten entfernt wurden |
| nur Prüfung der Voraussetzungen | kam nie über die Systemprüfung hinaus (Welcome, SystemCheck, SystemFinetune) |
| fehlgeschlagen | hat einen Fehlschlag gemeldet und war danach nicht erfolgreich; ein Lauf des Kickstarters, der mit einem fatalen Fehler oder einem exit endet, bevor sein Ergebnis gesendet wurde, meldet `result.failure` aus einem Shutdown-Aufruf |
| nach den Prüfungen verlassen | blieb irgendwo nach den Prüfungen stehen |

Der Empfänger ist die Erweiterung expinstaller auf install.exponential.earth (Repository exponential-installer,
`server/expinstaller`). Zeilen je Lauf werden 3 Jahre aufbewahrt und dann zu täglichen und monatlichen Summen
zusammengefasst.
