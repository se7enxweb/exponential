# Erste Schritte

Diese Seite führt Sie von null zu einer laufenden Exponential-Website, die Sie bearbeiten können: was Sie brauchen,
die Wege der Installation, die erste Anmeldung, ein kurzer Rundgang durch die Administration, Ihre ersten Inhalte,
wo Design und Erweiterungen ins Spiel kommen, wie Sie aktualisieren und wo Sie Hilfe bekommen. Jeder Abschnitt ist
kurz und verweist auf die Seite mit allen Einzelheiten.

Was Exponential ist, woher es kommt und wie es aufgebaut ist, steht in [Einführung in Exponential](INTRODUCING.md).

## Inhalt

1. [Voraussetzungen](#1-voraussetzungen)
2. [Einen Installationsweg wählen](#2-einen-installationsweg-wählen)
3. [Installation unter Linux oder macOS](#3-installation-unter-linux-oder-macos)
4. [Installation unter Windows](#4-installation-unter-windows)
5. [Installation mit Containern](#5-installation-mit-containern)
6. [Einrichtungsassistent, Kickstarter und Konsoleninstallation](#6-einrichtungsassistent-kickstarter-und-konsoleninstallation)
7. [Die Website ausliefern](#7-die-website-ausliefern)
8. [Die erste Anmeldung](#8-die-erste-anmeldung)
9. [Ein Rundgang durch die Administration](#9-ein-rundgang-durch-die-administration)
10. [Ihre ersten Inhalte](#10-ihre-ersten-inhalte)
11. [Design und Erweiterungen](#11-design-und-erweiterungen)
12. [Nach der Installation](#12-nach-der-installation)
13. [Aktualisieren mit xne](#13-aktualisieren-mit-xne)
14. [Wo Sie Hilfe bekommen](#14-wo-sie-hilfe-bekommen)

## 1. Voraussetzungen

| Sie brauchen | Einzelheiten |
|---|---|
| **PHP 8.0 bis 8.6** | PHP 7.4 ist ohne Unterstützung nutzbar ([warum](hilfe/warum-exponential-php-7-4-unterstuetzt.md)). Nehmen Sie das neueste PHP, das Ihr System anbietet. `memory_limit` mindestens `64M`, `max_execution_time` mindestens 30 Sekunden, `date.timezone` gesetzt. |
| **PHP-Erweiterungen** | `dom`, `libxml`, `mbstring`, `pcre`, `json`, `iconv`, `reflection`, `session`, `spl`, `simplexml`; für den Einrichtungsassistenten außerdem `zlib`, `intl`, `xsl`, eine Datenbankerweiterung und `gd` oder ImageMagick. Empfohlen sind `curl`, `openssl` und `pcntl`. |
| **Composer 2.x** | Installiert die Bibliotheken des Kernels (die [Exponential Components](funktionen/6.0/expcomponents.md)) und die Erweiterungen aus `composer.json`. Ohne `composer install` läuft Exponential nicht. |
| **Eine Datenbank** | Optional: SQLite 3 ist voreingestellt und braucht keinen Server. PostgreSQL 13 bis 19, MongoDB, MariaDB, Oracle, MySQL und Microsoft SQL Server werden ebenfalls unterstützt ([Eine Datenbank wählen](hilfe/datenbank-waehlen.md), [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md)). |
| **Ein Webserver** | Optional: Exponential Velocity gehört zu Exponential und liefert HTTP und HTTPS selbst aus. Apache, nginx, LiteSpeed, Caddy, IIS und andere funktionieren ebenso. |

Die vollständige Liste mit jeder Prüfung des Einrichtungsassistenten steht in
[Exponential 6.0 installieren](INSTALL.md#2-requirements) und im Kapitel [02-requirements](installation/02-voraussetzungen.md).
Auf welchen Betriebssystemen Exponential läuft: [Betriebssystemunterstützung](hilfe/betriebssystemunterstuetzung.md).

## 2. Einen Installationsweg wählen

| Sie möchten | So geht es |
|---|---|
| Exponential in fünf Minuten ausprobieren | Der Schnellstart in [Abschnitt 3](#3-installation-unter-linux-oder-macos) |
| Websites bauen und der Entwicklung folgen | Git-Klone des Kernels und jeder Erweiterung ([Mit Git entwickeln](hilfe/mit-git-entwickeln.md)) |
| Auf Windows Server oder einem Windows-Rechner arbeiten | [Abschnitt 4](#4-installation-unter-windows) |
| Mit Docker oder Podman arbeiten | [Abschnitt 5](#5-installation-mit-containern) |
| Jede Frage im Browser beantworten | Der Einrichtungsassistent ([Abschnitt 6](#6-einrichtungsassistent-kickstarter-und-konsoleninstallation)) |
| Wiederholbar oder unbeaufsichtigt installieren | Der Kickstarter oder `exp:install` ([Abschnitt 6](#6-einrichtungsassistent-kickstarter-und-konsoleninstallation)) |
| Stattdessen eine Symfony-basierte Distribution nutzen | [Distributionen von Exponential](DISTRIBUTIONS.md) |

Alle drei Installationswege durchlaufen dieselben Einrichtungsschritte und ergeben dieselbe Art von Installation: den
Kernel, die Erweiterungen aus `composer.json`, ein Seitenpaket mit Inhalt und Design und drei Siteaccesses, `site`
für die Besucher, `admin` für die Administratoren und `editor` für die Redakteure.

## 3. Installation unter Linux oder macOS

Der schnellste Weg, für eine Website, die Sie nur betreiben (Release-Archive ohne Versionsgeschichte):

```bash
composer create-project se7enxweb/exponential exponential
cd exponential
php bin/php/console exp:install --apply --random-password --url=http://localhost:8087
php bin/php/console exp:velocity start --engine=php
```

Der empfohlene Weg für alle, die Websites bauen: Git-Klone mit ihrer ganzen Geschichte. So sehen Sie, was sich
geändert hat, halten eigene Änderungen auf einem Branch und schicken Korrekturen als Pull Requests zurück.

```bash
composer config --global 'preferred-install.se7enxweb/*' source
git clone https://github.com/se7enxweb/exponential.git
cd exponential
git switch -c my-site
composer install
```

Die erste Zeile ist einmal pro Benutzerkonto nötig. Installieren Sie danach mit einem der Wege aus
[Abschnitt 6](#6-einrichtungsassistent-kickstarter-und-konsoleninstallation). Ob die Konsole läuft, zeigt
`php bin/php/console --version`. Alle Wege zum Code: [3. Den Code beschaffen](INSTALL.md#3-get-the-code).

## 4. Installation unter Windows

Windows ist eine vollwertige Plattform: das offizielle PHP für Windows hinter IIS (mit FastCGI, URL Rewrite und einer
fertigen `web.config`), Apache oder Exponential Velocity mit seinem portablen Worker-Pool, auf Windows Server 2022 und
2025 sowie Windows 10 und 11. Die Befehle sind dieselben, in der PowerShell oder der Eingabeaufforderung mit
umgekehrten Schrägstrichen: `php bin\php\console exp:install --apply`. Zu PHP, den Webservern, Microsoft SQL Server und
den Diensten lesen Sie [Exponential unter Windows](hilfe/exponential-unter-windows.md).

## 5. Installation mit Containern

Offizielle Images für amd64 und arm64 erscheinen als `ghcr.io/se7enxweb/exponential` (PHP 8.0 bis 8.6, voreingestellt
8.6). Ein Image läuft als `www-data`, lauscht auf Port 8080 und installiert beim ersten Start eine Website:

```bash
docker run -d --name exponential -p 8080:8080 \
  -v exp-var:/var/www/exponential/var \
  -v exp-override:/var/www/exponential/settings/override \
  -v exp-siteaccess:/var/www/exponential/settings/siteaccess \
  ghcr.io/se7enxweb/exponential:edge
docker exec exponential cat var/log/initial-admin-password    # das Passwort des Administrators
```

Das ist ein einzelner Container mit SQLite, ausgeliefert von Apache mit PHP-FPM; die Tags mit `-velocity` liefern ihn
mit Velocity aus, und die Compose-Dateien in `docker/` fügen MariaDB oder PostgreSQL hinzu. Tags, Variablen, Volumes
und Geheimnisse: [Container: Docker und Podman](hilfe/hosting/modelle/container-docker-und-podman.md).

## 6. Einrichtungsassistent, Kickstarter und Konsoleninstallation

| | Einrichtungsassistent | Kickstarter | Konsoleninstallation |
|---|---|---|---|
| Gestartet durch | Aufruf der Website im Browser | `php bin/php/console exp:kickstarter run --apply --force` | `php bin/php/console exp:install --apply` |
| Antworten kommen aus | den Formularen, eine Seite pro Schritt | `kickstart.ini` im Wurzelverzeichnis der Installation | Kommandozeilenoptionen, jede mit Voreinstellung |
| Gut für | eine erste Installation, zum Ausprobieren | wiederholbare, geskriptete oder unbeaufsichtigte Installationen | die schnellste Installation; Skripte und CI |
| Probelauf | nein | `run --dry-run` | `--dry-run`, `--print` |

- **Der Einrichtungsassistent** startet von selbst, solange `settings/site.ini` den Wert
  `[SiteAccessSettings] CheckValidity=true` hat: Liefern Sie die Installation aus, öffnen Sie ihre Adresse und
  beantworten Sie die Seiten von der Systemprüfung bis zum Administrator der Website. Nur der Browser, der ihn
  gestartet hat, kommt durch; andere Besucher sehen „The site is being set up“. Seite für Seite:
  [5. Installation mit dem Einrichtungsassistenten](INSTALL.md#5-install-with-the-setup-wizard) und das Kapitel
  [05-setup-wizard](installation/05-setup-assistent.md).
- **Der Kickstarter** durchläuft dieselben Schritte ohne Browser und liest jede Antwort aus `kickstart.ini`
  (`exp:kickstarter ini` schreibt eine; `kickstart.ini-dist` ist die kommentierte Vorlage). Lesen Sie vor einem Lauf
  den Hinweis zu `DatabaseAction`: [6. Installation mit dem Kickstarter](INSTALL.md#6-install-with-the-kickstarter),
  [06-kickstarter](installation/06-kickstarter.md).
- **`exp:install`** baut die Konfiguration aus seinen Optionen. Ohne Optionen installiert es das Paket
  `sevenx_multisite` auf SQLite mit dem Benutzer `admin` und einem erzeugten Passwort; `--db=pgsql`, `--db=mysql`,
  `--db=mongodb` oder `--db=oracle` wählen eine andere Datenbank, und `--force` ist nötig, um eine bestehende
  Installation zu ersetzen: [7. Installation mit einem Konsolenbefehl](INSTALL.md#7-install-with-one-console-command),
  [07-console-install](installation/07-installation-ueber-die-konsole.md).

## 7. Die Website ausliefern

Das Document Root ist immer das Wurzelverzeichnis der Installation. Zum Ausprobieren startet
`exp:velocity start --engine=php` den eingebauten Server von PHP, der nur für die Entwicklung gedacht ist. Für eine
echte Website nehmen Sie die Engine `qbix` von Exponential Velocity, die empfohlene Engine für jede Phase, oder Apache
bzw. nginx mit PHP-FPM:

```bash
php bin/php/console exp:velocity config set --apply ServerSettings Engine qbix
php bin/php/console exp:velocity start
```

Velocity liefert HTTPS selbst aus, mit einem Zertifikat, das Sie ihm geben, einem selbst signierten oder einem von
Let's Encrypt. Webserver-Konfigurationen, Berechtigungen und Reverse Proxies:
[8. Die Website ausliefern](INSTALL.md#8-serve-the-site-web-server-https-and-permissions), die
[Webserver-Beispiele](beispiele/webserver/apache-virtueller-host.md) und
[wie Exponential ausgeliefert wird](INTRODUCING.md#how-exponential-is-served).

## 8. Die erste Anmeldung

Öffnen Sie die Administration: Mit den Voreinstellungen von `exp:install` ist das `/admin/user/login` unterhalb der
Adresse der Website (das Installationsprogramm zeigt die genaue Adresse an). Melden Sie sich als `admin` mit dem
Passwort an, das das Installationsprogramm angezeigt oder in `var/log/initial-admin-password` geschrieben hat; diese
Datei kann nur ihr Eigentümer lesen.

Danach sofort:

1. Ändern Sie das Passwort (**Change password** im Benutzermenü) und löschen Sie `var/log/initial-admin-password`.
2. Legen Sie persönliche Konten für die Menschen an, die an der Website arbeiten, statt `admin` zu teilen
   ([Konten für Redakteure und Administratoren einrichten](hilfe/konten-fuer-redakteure-und-administratoren-einrichten.md)).

Das Anmeldeformular, die zweistufige Anmeldung, Sperren und ein vergessenes Passwort:
[Anmelden in der Administration](hilfe/anmelden-in-der-administration.md). Mit welchem Passwort jedes Installationsprogramm
beginnt: [Das Standard-Administratorpasswort](hilfe/standard-administratorpasswort.md). Ein verlorenes
Administratorpasswort setzen Sie als root zurück mit
`php bin/php/resetuserpassword.php --allow-root-user -u admin -g`.

## 9. Ein Rundgang durch die Administration

![Die Administration mit dem Ordner Websites: links der Inhaltsbaum, in der Mitte die Reiter des Eintrags und seine Unterelemente, rechts Werkzeuge für Cache, Lesezeichen, Oberfläche und Benutzer](../eng-us/images/readme/admin-content-tree.webp)

Die Administration hat drei Spalten unter einer Kopfzeile.

- **Die Kopfzeile** enthält die Reiter (**Dashboard**, **Content structure**, **Media**, **Users**, **Store** und
  weitere, je nach Rolle und Erweiterungen), das Suchfeld und Knöpfe, um die Website zu öffnen, zwischen hellem und
  dunklem Modus zu wechseln, die Hilfe zu öffnen, Benachrichtigungen zu sehen, das Benutzermenü zu öffnen und sich
  abzumelden.
- **Die linke Spalte** ist der Inhaltsbaum: jeder Eintrag der Website an seinem Platz. Darunter liegen der
  **Papierkorb** und der **Content finder**, der einen Eintrag über seine ID, seinen Pfad oder seine Adresse findet.
- **Die Mitte** zeigt den geöffneten Eintrag: Name, Klasse und Sichtbarkeit, die Knöpfe **Edit**, **Upload**,
  **Import/Export**, **Move**, **Copy** und **Remove**, seine Reiter (**View**, **Details**, **Translations**,
  **Locations**, **Relations**, **Audit** und weitere) und die Tabelle seiner **Sub items**, in der **Create new**
  neue Inhalte darunter anlegt.
- **Die rechte Spalte** leert Caches, verwahrt Ihre Lesezeichen und stellt Oberflächensprache und
  Administrationsdesign für Ihr Konto ein.

Beide Seitenspalten lassen sich ausblenden und in der Breite ändern. Der ganze Rundgang mit dem Dashboard und der Seite
eines Eintrags im Detail: [Rundgang durch die Administration](hilfe/rundgang-durch-die-administration.md).

## 10. Ihre ersten Inhalte

1. Öffnen Sie im Inhaltsbaum den Ordner, in den der neue Eintrag gehört.
2. Drücken Sie unter **Sub items** auf **Create new** und wählen Sie eine Klasse, zum Beispiel **Folder** oder
   **Article**.
3. Füllen Sie die Felder aus. Pflichtfelder tragen einen Stern.
4. Drücken Sie **Send for publishing** zum Veröffentlichen, **Store draft and exit**, um später weiterzuarbeiten,
   oder **Discard draft**, um ohne Spuren abzubrechen.

![Einen Ordner bearbeiten: oben die Knöpfe Send for publishing, Store draft and exit und Discard draft, darunter die Felder Name, Short name und Summary mit ihren Aktionen von Exponential Intelligence, links die Objektinformationen](../eng-us/images/readme/admin-folder-edit.webp)

Einen vorhandenen Eintrag bearbeiten Sie genauso: öffnen und **Edit** drücken. Jede Änderung ist eine neue Version,
sodass sich eine frühere jederzeit wiederherstellen lässt. Mehr:
[Inhalte anlegen und bearbeiten](hilfe/inhalte-bearbeiten.md),
[Veröffentlichen und Versionen](hilfe/veroeffentlichen-und-versionen.md),
[Medien und Uploads](hilfe/medien-und-uploads.md),
[Suchen](hilfe/suchen.md) und die erste Stunde der Redakteure in [Erste Schritte](hilfe/erste-schritte.md).
Eine geführte erste Stunde von der Installation bis zur ersten Template-Änderung:
[Erste Schritte](anleitungen/erste-schritte.md).

## 11. Design und Erweiterungen

- **Design.** Das Aussehen einer Website kommt aus ihrem Design: Templates, Stylesheets und Bilder, gewählt pro
  Siteaccess und Stück für Stück überschreibbar. Das Template finden, das eine Seite geschrieben hat, es überschreiben
  und das Admin-Design wechseln: [Templates und Design](anleitungen/templates-und-design.md). Andere Template-Engines als
  die eingebaute: [Template-Engines](anleitungen/template-engines.md).
- **Erweiterungen.** Fast alles, was über den Kernel hinausgeht, kommt als Erweiterung, installiert mit Composer.
  Welche eine neue Installation hat und aktiviert:
  [Erweiterungen einer neuen Installation](funktionen/6.0/erweiterungen-einer-neuen-installation.md). Eine finden,
  installieren und selbst bauen: [Erweiterungen](anleitungen/extensions.md) und [Exponential 6.0 erweitern](EXTENDING.md).
- **Optionale Teile.** Die Job-Warteschlange `expqueue` und der Schreibassistent Exponential Intelligence (`expai`)
  kommen mit jeder Installation; wie Sie sie einschalten, steht in
  [10. Nach der Installation](INSTALL.md#10-after-installing).
- **Einstellungen.** Wo Einstellungen liegen und welche Datei gewinnt: [Exponential 6.0 konfigurieren](CONFIGURING.md).

## 12. Nach der Installation

- **Cronjobs** veröffentlichen geplante Inhalte, verschicken Benachrichtigungen und räumen auf:
  `php runcronjobs.php --list` zeigt die Teile für die Crontab des Website-Benutzers, und der Scheduler von Velocity
  kann sie stattdessen ausführen.
- **Caches**: Leeren Sie das Kleinste, das ein Problem behebt, zum Beispiel `php bin/php/ezcache.php --clear-tag=ini`
  nach einer Änderung der Einstellungen; mit Velocity erledigt `exp:velocity deploy` jeden Schritt in der richtigen
  Reihenfolge.
- **Der Request Shield** schützt eine neue Installation ab der ersten Anfrage; schauen Sie in den ersten Tagen unter
  **Setup** > **Request shield** nach ([Anleitung zum Request Shield](anleitungen/request-shield.md)).
- **Sicherungen** der Datenbank, von `var/storage`, `settings/override` und `settings/siteaccess`.

Die vollständige Checkliste: [10. Nach der Installation](INSTALL.md#10-after-installing). Den Betrieb im Alltag
beschreibt [Eine Website betreiben](anleitungen/betrieb-einer-website.md).

## 13. Aktualisieren mit xne

**xne** (Exponential Network) ist das Aktualisierungswerkzeug von Exponential. Es untersucht eine Installation, plant
die Aktualisierung, legt eine geprüfte Sicherung an, bringt Dateien, Bibliotheken und Datenbank auf die neue Version,
prüft das Ergebnis und rollt alles von selbst zurück, wenn ein Schritt scheitert:

```bash
xne plan     --root=/var/www/example.com     # was sich ändern würde; nichts wird angefasst
xne upgrade  --root=/var/www/example.com     # geprüfte Sicherung, Aktualisierung, Gesundheitsprüfung, Rücknahme bei Fehlern
xne rollback --root=/var/www/example.com     # Dateien und Datenbank zurück auf die neueste Sicherung
```

xne steht unter GPL-2.0-or-later und erscheint auf [github.com/se7enxweb/xne](https://github.com/se7enxweb/xne) sowie
als Composer-Paket `se7enxweb/xne`. Für die Schritte an Datenbank und Einstellungen ruft es das kernel-eigene
`exp:upgrade` auf.

- [Aktualisieren mit xne](anleitungen/aktualisieren-mit-xne.md): xne installieren, eine erste Aktualisierung, Kanäle,
  Rücknahme und Windows.
- [Aktualisieren mit der Konsole](anleitungen/aktualisieren-mit-der-konsole.md): `exp:upgrade`, wenn Sie den neuen Code selbst
  an Ort und Stelle bringen.
- [Aktualisieren](anleitungen/aktualisieren.md): von 4.x, 5.x oder einer früheren 6.0.x;
  [Exponential 6.0 aktualisieren](UPDATE.md): das kurze Verfahren innerhalb von 6.0.

Führen Sie nie ein Installationsprogramm über eine bestehende Website aus.

## 14. Wo Sie Hilfe bekommen

1. **Diese Hilfe.** Sie gehört zu jeder Installation (der Knopf **?** in der Kopfzeile) und steht online unter
   [doc.exponential.earth](https://doc.exponential.earth/exphelp/dashboard).
2. **Wenn etwas schiefgeht**: [Wenn etwas schiefgeht](hilfe/wenn-etwas-schiefgeht.md) und die Tabelle in
   [12. Fehlerbehebung](INSTALL.md#12-troubleshooting). Fehler stehen in `var/log/error.log`.
3. **Die Community**: die [Foren](https://share.exponential.earth/forums) und der
   [Telegram-Chat](https://t.me/exponentialcms); jeder Kanal steht in [Exponential Community](COMMUNITY.md). Die
   Websites des Projekts und die regionalen Portale für Amerika, Afrika, Europa und Asien stellt
   [Exponential World](EXPONENTIAL_WORLD.md) vor.
4. **Unterstützung**: ehrenamtliche und kommerzielle Unterstützung und wie man eine Frage stellt, die beantwortet
   wird, in [Unterstützung erhalten](SUPPORT.md).
5. **Fehler und Sicherheit**: der [Issue-Tracker](https://issues.exponential.earth); Sicherheitsprobleme vertraulich
   an security@se7enx.com ([Sicherheitsrichtlinie](../../SECURITY.md)).

## Verwandte Seiten

- [Einführung in Exponential](INTRODUCING.md)
- [Exponential 6.0 installieren](INSTALL.md) und das [Installationsbuch](installation/README.md)
- [Hilfe für Redakteure und Benutzer](hilfe/README.md)
- [Der Lernpfad der Anleitungen](anleitungen/README.md)
- [Glossar](glossar.md)
- [Exponential World](EXPONENTIAL_WORLD.md): die Websites des Exponential-Netzwerks
