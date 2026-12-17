---
title: site.ini [DuckDBSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DuckDBSettings] in site.ini: Library, AccessMode, LockWait, LockWaitWeb, LockWaitCommandLine, Threads, MemoryLimit, TempDirectory ..."
keywords: Einstellung, site.ini, DuckDBSettings, INI, setting, Library, AccessMode, LockWait, LockWaitWeb, LockWaitCommandLine, Threads, MemoryLimit, TempDirectory, IntegerDivision, Config
type: generated
generated: exp:help:examples
---
# site.ini [DuckDBSettings]

Der Block `[DuckDBSettings]` von `settings/site.ini`, mit 10 Einstellung(en).

> DuckDB (DatabaseImplementation=duckdb, expDuckDBDB): die ganze Website in einer DuckDB-Datei. Database ist die Datei: ein  
> Name ist var/storage/duckdb/<name> (".duckdb" ohne Endung angehängt), ein absoluter Pfad wird so verwendet, wie er ist.  
> PHP erreicht die C-Bibliothek von DuckDB über die FFI-Erweiterung (ffi.enable=true für PHP-FPM; die Befehlszeile funktioniert auch  
> mit dem Standard ffi.enable=preload). Ein Prozess schreibt jeweils: siehe die Dokumentation des DuckDB-Treibers.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Library

> Die C-Bibliothek (libduckdb.so, libduckdb.dylib, duckdb.dll), ein absoluter Pfad oder ein Name, den der Lader des Systems findet;  
> leer: DUCKDB\_LIBRARY der Umgebung, sonst libduckdb.so (libduckdb.dylib, duckdb.dll)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
Library=
*/ ?>
```

## AccessMode

> auto: die Datei schreibgeschützt öffnen (beliebig viele Prozesse dürfen das) und zum Schreiben nur für den ersten Schreibvorgang oder die erste Transaktion  
> read\_write: immer zum Schreiben (jeweils ein Prozess); read\_only: nie schreiben (eine veröffentlichte Kopie einer Website)  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
AccessMode=auto
*/ ?>
```

## LockWait

> Sekunden, die gewartet wird, während ein anderer Prozess die Datei hält; leer: LockWaitWeb in einer Webanfrage, sonst LockWaitCommandLine  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
LockWait=
*/ ?>
```

## LockWaitWeb

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
LockWaitWeb=10
*/ ?>
```

## LockWaitCommandLine

Standard: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
LockWaitCommandLine=120
*/ ?>
```

## Threads

> Die Threads von DuckDB je Verbindung; 0: die eigene Wahl von DuckDB (die CPUs)  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
Threads=0
*/ ?>
```

## MemoryLimit

> z. B. 512MB; leer: der Standard von DuckDB (80% des Speichers)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
MemoryLimit=
*/ ?>
```

## TempDirectory

> Wohin DuckDB eine große Sortierung oder einen großen Join auslagert; leer: <database file>.tmp  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
TempDirectory=
*/ ?>
```

## IntegerDivision

> enabled: 7/2 ist 3, wie in PostgreSQL und bei DIV von MySQL (das eigene / von DuckDB dividiert zu einem DOUBLE)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
IntegerDivision=enabled
*/ ?>
```

## Config

> Weitere DuckDB-Einstellungen für das Öffnen, Config\[<name>\]=<value>  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DuckDBSettings]
# ein leeres "Config[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Config[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
