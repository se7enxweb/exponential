# Unterstützung für die Datenbank SQLite

Diese Seite ist für alle, die Exponential ausprobieren, auf einem Laptop entwickeln, automatisierte Tests ausführen oder
eine kleine Website auf einem Tarif ohne MySQL betreiben möchten. Mit SQLite läuft eine vollständige Exponential-Website
aus einer Datei auf der Platte, ohne einen Datenbankserver, der installiert, konfiguriert oder abgesichert werden muss.

> **Warnung**
> **`.htaccess` bremst jede Anfrage.** Sind `.htaccess`-Dateien erlaubt (`AllowOverride` alles außer `None`), geschweige
> denn genutzt, sucht Apache sie bei jeder Anfrage in jedem Verzeichnis des Pfads und liest und wertet sie aus, und
> die Ladezeiten der Seiten steigen drastisch ([gemessen](../../anleitungen/setup-dateien-von-der-konsole.md#gemessen-htaccess-gegen-regeln-im-virtuellen-host)). Die einzige wirkliche Abhilfe ist, die
> Funktion für den virtuellen Host abzuschalten: `AllowOverride None` im virtuellen HTTPS-Host, und die Regeln in
> der Konfiguration des virtuellen Hosts selbst als mod_rewrite-Regeln. Das ist in Geschwindigkeitstests im
> Produktivbetrieb weit schneller und die Zeit für die Optimierung einer Produktivkonfiguration unbedingt wert.
> Stellen Sie sofort um: Übernehmen Sie die Regeln des [Beispiels für einen virtuellen HTTPS-Host](../../beispiele/webserver/apache-virtueller-host.md) in
> Ihren virtuellen Host (mit dem statischen Cache auch [`staticcache_offload.conf`](../../../eng-us/examples/staticcache_offload.conf)), setzen Sie
> `AllowOverride None`, führen Sie `apachectl configtest` aus, laden Sie Apache neu und testen Sie die Website.
> Dieselben Regeln für andere Server: [nginx](../../beispiele/webserver/nginx.md), [LiteSpeed](../../beispiele/webserver/litespeed.md), [Caddy](../../beispiele/webserver/caddy.md), [IIS](../../beispiele/webserver/iis.md),
> [Velocity](../../beispiele/webserver/velocity.md) (eingebaut); wohin Regeln für virtuelle Hosts in einem Control Panel gehören:
> [Plesk](../../hilfe/hosting/control-panels/plesk.md), [cPanel](../../hilfe/hosting/control-panels/cpanel.md), [DirectAdmin](../../hilfe/hosting/control-panels/directadmin.md), [ISPConfig](../../hilfe/hosting/control-panels/ispconfig.md).
> **Unter LiteSpeed oder OpenLiteSpeed** kann zusätzlich der Seiten-Cache des Servers anonyme Besucher und Crawler ohne PHP bedienen: [Seiten-Caching mit LiteSpeed und OpenLiteSpeed](../../anleitungen/seiten-cache-mit-litespeed.md).

Die Unterstützung für SQLite kam im Januar 2024 (Releases 6.0.1 bis 6.0.3, siehe die
[Chronik Januar 2024](../../geschichte/2024/2024-01a.md)) und wurde seitdem verfeinert. Alles unten beschreibt den Code, wie
er jetzt ist; ein Hinweis sagt, wo eine Einstellung in einem späteren Release als der erste Treiber hinzukam.

> **Unterstützte Datenbanken (Exponential 6.0.x), in der Reihenfolge der Präferenz:** 1. SQLite 3 (der Standard) ·
> 2. PostgreSQL · 3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL. Microsoft SQL Server ist derzeit mit zusätzlichem
> Aufwand bekanntermaßen möglich. Einzelheiten: [Datenbankunterstützung](../../hilfe/datenbankunterstuetzung.md).

## Was Sie bekommen

- Einen Datenbanktreiber im Kernel, `eZSQLite3DB` (`lib/ezdb/classes/ezsqlite3db.php`), ausgewählt mit dem
  Implementierungsalias `sqlite3`.
- Einen Schema-Handler, `eZSQLiteSchema` (`lib/ezdbschema/classes/ezsqliteschema.php`), sodass der
  Einrichtungsassistent, der Paketinstaller und Schemawerkzeuge wie `bin/php/ezsqldumpschema.php` und
  `bin/php/ezsqlinsertschema.php` Tabellen anlegen und lesen können.
- SQL-Dateien im Stil von SQLite in `kernel/sql/sqlite/` (`schema.sql`, `cleandata.sql`), die der Einrichtungsassistent
  für eine saubere Installation verwendet.
- Einen Einrichtungsassistenten, der SQLite als Datenbank zur Wahl stellt, prüft, ob die PHP-Erweiterung `sqlite3`
  geladen ist, und erklärt, was zu tun ist, wenn nicht.

## In fünf Minuten ausprobieren

1. Prüfen Sie, ob PHP die Erweiterung hat:

   ```bash
   php -m | grep -i sqlite3
   ```

   Es muss `sqlite3` ausgeben. Gibt es nichts aus, installieren Sie das Paket `php-sqlite3` Ihrer Distribution (oder
   schalten Sie `extension=sqlite3` in `php.ini` ein) und laden Sie PHP-FPM neu.

2. Öffnen Sie den Einrichtungsassistenten im Browser (`/setup`). Wählen Sie auf der Datenbankseite **SQLite**. Der
   Assistent wählt es vor, wenn die PHP-Erweiterung `sqlite3` vorhanden ist (Einstellung
   `[DatabaseSettings] DefaultType=sqlite3` in `settings/setup.ini`, siehe unten). Fehlt die Erweiterung, sagt der
   Assistent das und greift auf das erste verfügbare Datenbanksystem zurück.

3. Geben Sie der Datenbank einen Namen (der Assistent schlägt `sqlite.db` vor, Konstante `SQLITE_DEFAULT_FILE_NAME`). Ein
   Name ohne Pfad wird als Datei in `var/storage/sqlite3/` angelegt:

   ```bash
   ls -l var/storage/sqlite3/
   ```

4. Schließen Sie den Assistenten wie gewohnt ab. Die Website läuft jetzt aus dieser einen Datei.

## Einstellungen

| Datei | Block | Schlüssel | Standard | Geltungsbereich | Was er tut |
|---|---|---|---|---|---|
| `settings/site.ini` | `[DatabaseSettings]` | `DatabaseImplementation` | `ezmysqli` | Siteaccess | Auf `sqlite3` setzen, um den Treiber zu verwenden. |
| `settings/site.ini` | `[DatabaseSettings]` | `Database` | (websitespezifisch) | Siteaccess | Die Datenbankdatei. Ein Name ohne Schrägstrich liegt in `var/storage/sqlite3/`; ein absoluter Pfad (beginnend mit `/`) wird so verwendet, wie er ist; `:memory:` ist eine Wegwerf-Datenbank im Speicher. |
| `settings/site.ini` | `[DatabaseSettings]` | `ImplementationAlias[sqlite3]` | `eZSQLite3DB` | global | Bildet den Alias auf die Treiberklasse ab. |
| `settings/dbschema.ini` | `[SchemaSettings]` | `SchemaHandlerClasses[sqlite3]` | `eZSQLiteSchema` | global | Schema-Handler, den Installer und Schemawerkzeuge verwenden. |
| `settings/setup.ini` | `[DatabaseSettings]` | `DefaultType` | `sqlite3` | global | Datenbanksystem, das der Assistent zuerst aufführt. Eines von `sqlite3`, `mysqli`, `pgsql`, `mongodb`. |
| `settings/site.ini` | `[DatabaseSettings]` | `SQLitePragmas[]` | leere Liste | Siteaccess | Zusätzliche PRAGMAs `name=value`, angewendet bei jeder Verbindung (spätere Releases). |
| `settings/site.ini` | `[DatabaseSettings]` | `SQLiteTransactionWait` | `25` | Siteaccess | Sekunden, die eine Transaktion zu ihrem Beginn auf die anderen Schreiber wartet, bevor sie mit „database is busy“ aufgibt (spätere Releases). Halten Sie den Wert unter dem Zeitlimit der Anfrage: Velocity beendet eine Anfrage nach `Q.webserver.requestTimeout`, 30 s, sofern nicht geändert, daher 25; unter PHP-FPM ist die Grenze `request_terminate_timeout` des Pools. Erhöhen Sie beide zusammen. |

Die eingebauten Standards der PRAGMAs des Treibers (ebenfalls spätere Releases) sind `synchronous=NORMAL`,
`cache_size=-65536` (64 MB), `mmap_size=268435456`, `temp_store=MEMORY` und `busy_timeout=5000`, und das Journal läuft im
WAL-Modus. Siehe [die Spezifikation des Treibers](../../spezifikationen/6.0/sqlite3-datenbanktreiber.md).

## Eine Datenbankdatei verwenden, die eine andere Anwendung teilt

Seit April 2026 (`cefe8f13a2`) nimmt der Treiber in `Database` einen absoluten Pfad an und registriert die Klasse
`eZSQLite3DB` im Autoload-Array des Kernels. Damit kann eine Legacy Bridge Exponential auf genau die Datei richten, die
eine Symfony/Doctrine-Anwendung verwendet, sodass beide Stacks dieselben Daten sehen:

```ini
# settings/siteaccess/<name>/site.ini.append.php
[DatabaseSettings]
DatabaseImplementation=sqlite3
Database=/absolute/path/to/shared.db
```

Das Verzeichnis einer neuen Datenbank wird rekursiv angelegt (`ae5feaf6a7`), sodass ein verschachtelter Pfad bei der
ersten Verwendung funktioniert.

## Grenzen und gute Praxis

- SQLite erlaubt einen Schreiber zur Zeit. Viele Redakteure, die im selben Moment veröffentlichen, stellen sich
  hintereinander an (siehe `SQLiteTransactionWait`); für ein stark beschäftigtes Redaktionsteam wählen Sie MySQL,
  PostgreSQL oder MongoDB.
- Eine Maschine schreibt. Mehrere können die Website mit LiteFS ausliefern, eine davon der schreibende Primary
  (nächster Abschnitt).
- Legen Sie die Datenbankdatei nicht in ein Verzeichnis, das der Webserver direkt ausliefert. In der mitgelieferten
  `.htaccess` wird nur eine kurze Liste von Pfaden unter `var/` (öffentliche Bilder, öffentliche Caches, Vorschaubilder
  von Paketen) als Dateien ausgeliefert; der Rest geht an `index.php`. Prüfen Sie auf Ihrem eigenen Host, dass die
  Datenbankdatei nicht herunterladbar ist: `curl -sI https://www.example.com/var/storage/sqlite3/sqlite.db`. Ein anderer
  Status als 200 ist das, was Sie wollen.
- Führen Sie nach einem großen Import einmal `ANALYZE` aus, damit der Abfrageplaner Statistiken hat.
- Sichern Sie mit `sqlite3 <file> ".backup <target>"`, nicht durch Kopieren der Datei, während die Website beschäftigt
  ist.

## Mehrere Server: LiteFS und Litestream

Eine SQLite-Website kann auf mehreren Servern laufen. Zwei Open-Source-Werkzeuge von Fly.io übernehmen die Replikation
unterhalb von Exponential, und das Write-Ahead-Log, das der Treiber für jede Verbindung einschaltet
(`PRAGMA journal_mode = wal`), ist das, was beide lesen. Geprüft am 28. November 2026 mit LiteFS 0.5.14 (ein Primary und
ein Replikat, jedes hinter einem eigenen Velocity): Eine Anmeldung, ein neuer Ordner und seine Veröffentlichung, über das
Replikat gesendet, wurden an den Primary weitergeleitet, und das Ergebnis wurde auf dem Replikat wieder gelesen.

Ein LiteFS-Mount enthält nur Datenbankdateien. Jede andere Datei dort anzulegen scheitert mit einem E/A-Fehler, und
LiteFS legt danach nicht einmal das Journal der Datenbank an, bis neu eingehängt wird. Der Treiber hält die Sperrdateien
seiner Schreibwarteschlange (`<datenbank>.writer-lock`, `.writer-queue`) deshalb in `var/sqlite-locks`, wenn die
Datenbank in einem LiteFS-Mount liegt (`[DatabaseSettings] SQLiteLockDirectory` wählt ein anderes Verzeichnis). Kopieren
oder legen Sie keine anderen Dateien im Mount an; importieren Sie eine Datenbank mit `litefs import`. Auf einem Replikat
scheitert ein direkter Schreibzugriff mit "disk I/O error"; Schreibzugriffe, die die Site auslassen darf (eine Zeit des
letzten Besuchs), werden dort ausgelassen.

| | LiteFS | Litestream |
|---|---|---|
| Aufgabe | eine SQLite-Datenbank auf mehreren Knoten: Cluster-Hosting | eine laufende Kopie außerhalb des Hosts: Sicherung und Notfallwiederherstellung |
| Schreiber | einer, der Primary; die anderen Knoten halten schreibgeschützte Replikate | die Anwendung wie bisher; Litestream liest nur |
| Mehrere Webserver | ja | nein: eine Wiederherstellung, keine zweite laufende Kopie |
| Failover | von Hand mit einem statischen Lease (die Konfiguration jedes Knotens nennt den Primary), automatisch mit einem Consul-Lease | die neueste Kopie oder einen Zeitpunkt wiederherstellen |

Was unterstützt wird und was nicht:

- **Immer ein Schreiber.** Nur der Primary schreibt die Datenbank; ein Replikat lehnt Schreibvorgänge ab. Jede Anfrage,
  die schreiben kann (POST, PUT, PATCH, DELETE: Veröffentlichen, Anmelden, Formulare), muss den Primary erreichen.
  Exponential Velocity erledigt das selbst: Mit `writeForward` für die Hosts der Website schickt ein Replikat diese
  Anfragen an den Primary, den die Datei `.primary` von LiteFS nennt, markiert, damit sie nie zweimal weitergeleitet
  werden, und beantwortet jeden Lesezugriff aus der eigenen Kopie. (Der eigene HTTP-Proxy von LiteFS leitet
  Schreibvorgänge nur auf Fly.io weiter.) Hinter einem anderen Webserver leitet der Load Balancer die schreibenden
  Methoden zum Primary.
- **Replikate lesen einen Moment hinterher.** LiteFS schickt jede Transaktion beim Commit an die Replikate; eine Seite,
  die direkt nach einem Schreibvorgang auf einem Replikat gelesen wird, kann den Stand kurz davor zeigen.
- **Litestream ist kein Cluster.** Es repliziert die Datenbank in S3-kompatiblen Objektspeicher, über SFTP oder in ein
  Verzeichnis, für Sicherung und Wiederherstellung zu einem Zeitpunkt. Es macht nie einen zweiten Schreiber: Zwei
  Maschinen schreiben nie dieselbe Datenbank.
- **Speicherdateien liegen nicht in SQLite.** `var/storage` (Bilder, Dateien) braucht eine Freigabe, die jeder Knoten
  sieht: den DFS-Cluster, mit seinen Dateimetadaten in einer Server-Datenbank (MariaDB/MySQL, PostgreSQL, Oracle, SQL
  Server oder MongoDB). Das SQLite-DFS-Backend bleibt auf einer Maschine ([Clustering mit SQLite](sqlite-dfs-cluster.md)).

**LiteFS einrichten**

1. LiteFS auf jedem Knoten installieren, mit FUSE (`/dev/fuse` und `fusermount3`). Seinen Replikationsport (Standard
   20202) zwischen den Knoten öffnen, nur in einem privaten Netz.
2. Auf jedem Knoten `litefs.yml` schreiben: den FUSE-Mount (zum Beispiel `/var/lib/litefs/<site>/mnt`, mit
   `allow-other`, damit der Benutzer des Webservers ihn öffnen kann), das Datenverzeichnis und den Lease. Bei einem
   statischen Lease nennt jeder Knoten den Primary (`candidate: true` nur auf dem Primary), und die Replikate tragen
   seine Advertise-URL.
3. Zuerst den Primary starten, dann die Replikate, und die Datenbank der Website auf dem Primary importieren:
   `litefs import -name exponential.db var/storage/sqlite3/exponential.db`.
4. Die Website auf jedem Knoten auf die Datei im Mount zeigen lassen:

       [DatabaseSettings]
       DatabaseImplementation=sqlite3
       Database=/var/lib/litefs/<site>/mnt/exponential.db

5. Die Schreibvorgänge zum Primary schicken (`writeForward` von Velocity oder der Load Balancer), die Caches leeren,
   dann über den Hostnamen eines Replikats veröffentlichen und die Änderung auf dem Replikat zurücklesen.

Um den Primary bei einem statischen Lease zu verlegen, jeden Knoten stoppen (den alten Primary zuerst), damit es nie
zwei Schreiber gibt, die Konfigurationen ändern und den neuen Primary zuerst starten. Schreibvorgänge, die der alte
Primary noch nicht verschickt hatte, gehen verloren; ein Consul-Lease übernimmt das Failover selbst.

**Mit Litestream sichern**

Für eine Website auf einem Server läuft `litestream replicate` als Dienst, mit einem Eintrag je Datenbank:

    # /etc/litestream.yml
    dbs:
      - path: /var/www/example.com/var/storage/sqlite3/exponential.db
        replicas:
          - url: s3://backup-bucket/example.com/exponential.db

`litestream restore -o <neue Datei> s3://backup-bucket/example.com/exponential.db` holt die neueste Kopie zurück
(`-timestamp` einen Zeitpunkt). In eine neue Datei wiederherstellen, mit `PRAGMA integrity_check` prüfen und erst dann
die Website darauf zeigen lassen. Auf einem LiteFS-Cluster die Sicherung vom Primary nehmen (`litefs export -name
exponential.db <Datei>` oder `sqlite3 <Datei> ".backup <Ziel>"`).

7x bietet gehostete SQLite-Cluster von Exponential an, die so gebaut sind (7x MasterRec): LiteFS über seine Server,
Velocity leitet die Schreibvorgänge weiter, und Litestream hält eine laufende Kopie auf einem Sicherungsserver.

## Verschlüsselte Datenbankdateien: SQLCipher

Ist PHPs `sqlite3` gegen SQLCipher statt SQLite gebaut, kann die Datenbankdatei verschlüsselt werden. Eingestellt wird,
wo der Schlüssel liegt, nie der Schlüssel selbst:

    [DatabaseSettings]
    SQLiteEncryptionKey=env:EXP_SQLCIPHER_KEY

`env:NAME` liest eine Umgebungsvariable von PHP (des PHP-FPM-Pools oder der Umgebung von Velocity), `file:/pfad` die
erste Zeile einer Datei, die nur der Benutzer der Site lesen kann, `secret:NAME` den Eintrag `Secrets[NAME]` der
`secrets.ini` (die Tabelle des Secret-Speichers kann ihn nicht halten: Sie liegt in der Datenbank, die der Schlüssel
öffnet), und `x'<64 Hex-Ziffern>'` ist ein roher 256-Bit-Schlüssel. Der Treiber sendet den Schlüssel als erste
Anweisung, prüft, dass `PRAGMA cipher_version` antwortet (ein gewöhnliches SQLite antwortet nicht, und die Site öffnet
die Datei dann nicht, statt eine unverschlüsselte anzulegen), und dass der Schlüssel die Datei öffnet. Das
Kommandozeilen-`sqlite3` kann die Datei nicht lesen; verwenden Sie die Shell von SQLCipher mit demselben Schlüssel. Die
Upgrade-Werkzeuge, die eine Dump-Datei direkt öffnen (Sicherungspunkte, Rollback, Migrationsvergleich), lesen nur
unverschlüsselte Dumps.

## Verwandte Seiten

- Spezifikationen: [Datenbanktreiber SQLite3](../../spezifikationen/6.0/sqlite3-datenbanktreiber.md), [Datenbanktreiber und Installer, 16. bis 30. September 2026](../../spezifikationen/6.0/datenbanktreiber-2026-09.md), [Verhalten der Treiber für SQLite und Oracle (Oktober 2026)](../../spezifikationen/6.0/datenbanktreiber-sqlite-oracle.md), [SQLite-Installer der Plattform](../../spezifikationen/6.0/platform-sqlite-installer.md)
- [SQLite: Transaktionen stellen sich für die Schreibsperre an](../../bc/6.0/sqlite-transaktionen.md)
- [Installation mit einem Befehl](installation-mit-einem-befehl.md), [SQLite für Exponential Platform](plattform-sqlite-installation.md), [MongoDB-Datenbankunterstützung](mongodb-datenbankunterstuetzung.md)
- [Unterstützung für PHP 8](../../bc/6.0/php8.md) (die Korrekturen zu countable und `is_countable`, die aus den Testläufen mit SQLite kamen)
- Changelogs: [6.0.1](../../../changelogs/6.0/6.0.1.md) (der Treiber), [6.0.13](../../../changelogs/6.0/6.0.13.md) (absolute Pfade, Autoload), [6.0.14](../../../changelogs/6.0/6.0.14.md) (Lesen des Schemas)
- Chronik: [Januar 2024, erste Hälfte](../../geschichte/2024/2024-01a.md), [Januar 2024, zweite Hälfte](../../geschichte/2024/2024-01b.md), [April 2026](../../geschichte/2026/2026-04.md), [Juni 2026, zweite Hälfte](../../geschichte/2026/2026-06b.md) (Entfernen von Indizes)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
