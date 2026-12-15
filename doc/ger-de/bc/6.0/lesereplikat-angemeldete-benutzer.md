# Angemeldete Benutzer auf dem Lesereplikat (6.0.15)

Lesen Sie diese Seite, wenn Ihre Website ein Lesereplikat nutzt ([Lesereplikate](postgresql-lesereplikat.md)) und
auch die Seiten angemeldeter Benutzer (Redakteure, Mitglieder) davon lesen sollen, nicht nur die anonymer Besucher.

## Kurz gesagt

| | |
|---|---|
| Was sich ändert | Neue Einstellungen `SignedInReadsReplica` und `SignedInPrimaryStickySeconds` in `[DatabaseSettings]`: mit ihnen lesen die `GET`- und `HEAD`-Anfragen angemeldeter Benutzer sicher vom Replikat. MySQL und MariaDB prüfen außerdem den Status benannter Replikationsverbindungen (`SlaveServerConnectionName`, `SHOW ALL REPLICAS STATUS`). |
| Wer betroffen ist | Niemand, bis `SignedInReadsReplica=enabled` gesetzt ist. Der Standard ist `disabled`: angemeldete Benutzer lesen wie bisher vom Primärserver. MariaDB-Replikate, die nur über benannte Verbindungen replizieren, galten für die Statusprüfung bisher als „kein Replikat“; sie werden jetzt wie jedes andere Replikat geprüft. |
| Was zu tun ist | Die Einstellungen in `settings/override/site.ini.append.php` setzen, den INI-Cache leeren (`--clear-tag=ini`) und die PHP-Prozesse neu starten (PHP-FPM, Velocity). |

## Die Einstellungen

```ini
[DatabaseSettings]
UseSlaveServer=enabled
SlaveServerCatchUp=enabled
SignedInReadsReplica=enabled
SignedInPrimaryStickySeconds=10
```

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `SignedInReadsReplica` | `disabled` | `enabled`: `GET`- und `HEAD`-Anfragen angemeldeter Benutzer dürfen vom Replikat lesen (MySQL, MariaDB, PostgreSQL). |
| `SignedInPrimaryStickySeconds` | `10` | Nachdem eine Sitzung in die Datenbank geschrieben hat, lesen ihre Anfragen so viele Sekunden vom Primärserver. `0`: kein Zeitfenster, nur das Aufholen. |
| `SlaveServerConnectionName` | leer | MySQL und MariaDB: die Replikationsverbindung (MariaDB `Connection_name`, MySQL `Channel_Name`), deren Status entscheidet. Leer: die Standardverbindung oder jede benannte Verbindung. |

## Wann eine angemeldete Anfrage vom Replikat liest

Alles Folgende muss gelten; sonst liest die Anfrage vom Primärserver.

1. `SignedInReadsReplica=enabled` und `UseSlaveServer=enabled`.
2. `SlaveServerCatchUp` ist eingeschaltet, und der Primärserver hat eine Position, auf die gewartet werden kann: eine
   GTID-Position bei MySQL und MariaDB (`@@gtid_binlog_pos`, `@@gtid_executed`), eine WAL-Position bei PostgreSQL. Jede
   Anfrage wartet, bis das Replikat angewendet hat, was der Primärserver beim Start der Anfrage festgeschrieben hatte
   (bis zu `SlaveServerCatchUpWait` ms bei MariaDB und PostgreSQL), sonst liest sie vom Primärserver. Ohne Position
   (kein Binärlog, `gtid_mode` aus) liest eine angemeldete Anfrage immer vom Primärserver.
3. Es ist eine Web-Anfrage mit `GET` oder `HEAD`. Nie ein `POST` oder eine andere Methode, nie ein Cronjob oder Skript.
4. Die Regeln jedes Replikat-Lesens gelten weiter: ein einfaches `SELECT`, keine offene Transaktion, vorher in der
   Anfrage nichts geschrieben, kein Code, der den Primärserver verlangt (`eZDBInterface::SERVER_MASTER`), das Replikat
   laut Status aktuell.
5. Die Sitzung ist geladen und hat in den letzten `SignedInPrimaryStickySeconds` Sekunden nicht geschrieben. Die
   Anweisungen vor dem Laden der Sitzung (das Lesen der Sitzung selbst) gehen an den Primärserver; die Anfrage
   entscheidet beim ersten Lesen danach.

## Eigene Änderungen lesen

Zwei Dinge sorgen dafür, dass ein Redakteur keine Seite sieht, die älter ist als seine eigene Änderung:

- **Das Aufholen**, bei jeder Anfrage: Das Replikat muss die Position des Primärservers vom Start der Anfrage
  angewendet haben. Eine Veröffentlichung ist vor der folgenden Weiterleitung festgeschrieben, also sieht die nächste
  Seite sie, auf jedem Knoten.
- **Das Zeitfenster**: Eine Anfrage einer angemeldeten Sitzung, die schreibt (`INSERT`, `UPDATE`, `DELETE`, `REPLACE`,
  `TRUNCATE` oder eine Schemaänderung), legt einen Zeitstempel in der Sitzung ab (Schlüssel `expReplicaPrimaryUntil`;
  kein Cookie). Bis dahin lesen die Anfragen der Sitzung vom Primärserver. Was jeder Seitenaufruf schreibt, zählt
  nicht: die Sitzung (`ezsession`), der letzte Besuch (`ezuservisit`), die Benachrichtigungs- und Audit-Warteschlangen
  (`eznotificationevent`, `expaudit_event`) und temporäre Suchtabellen. Eine Sitzung, die nur liest, bleibt also auf
  dem Replikat.

## Benannte Replikationsverbindungen bei MariaDB

Ein MariaDB-Replikat, das mit `CHANGE MASTER 'name' TO ...` eingerichtet ist (Multi-Source-Replikation), hat keine
Standardverbindung, also antwortet `SHOW REPLICA STATUS` nichts. Die Statusprüfung liest dann `SHOW ALL REPLICAS STATUS`
(`SHOW ALL SLAVES STATUS` vor 10.5.1):

- Mit `SlaveServerConnectionName=name` entscheidet diese Verbindung: beide Threads laufen, `Seconds_Behind_Master` ist
  bekannt und höchstens `SlaveServerMaxLag`. Gibt es den Namen nicht, wird das Replikat nicht gelesen; die
  Debug-Ausgabe nennt die gefundenen Namen.
- Ohne Namen muss jede Verbindung lesbar sein.
- Ohne das Recht `REPLICA MONITOR` (MariaDB ab 10.5.9; davor und bei MySQL `REPLICATION CLIENT`) lässt sich der Status
  nicht lesen: Die Anfrage liest vom Primärserver, und die Debug-Ausgabe nennt das fehlende Recht. Nichts geht kaputt.
  Geben Sie das Recht, oder setzen Sie `SlaveServerStatusCheck=disabled`, um dem Replikat zu vertrauen (das Aufholen
  läuft weiter).

```sql
GRANT REPLICA MONITOR ON *.* TO 'site_ro'@'127.0.0.1';
```

## Prüfen

- `Com_select` des Replikats (`SHOW GLOBAL STATUS LIKE 'Com_select'` auf dem Replikat) steigt, während ein angemeldeter
  Benutzer Seiten aufruft.
- Ein Objekt veröffentlichen und sofort öffnen: die neue Version erscheint (Zeitfenster und Aufholen).
- Mit `[DebugSettings] DebugOutput=enabled` nennen die Warnungen, warum ein Replikat nicht gelesen wurde.

## Verwandte Seiten

- [Lesereplikate: PostgreSQL, MySQL und MariaDB, Oracle](postgresql-lesereplikat.md)
- [Clustering in Exponential 6.0](../../funktionen/6.0/clustering-ueberblick.md)
