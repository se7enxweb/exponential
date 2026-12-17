---
title: site.ini [LibSQLSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [LibSQLSettings] in site.ini: Mode, CAFile, URL, TLS, AuthToken, Timeout, ConnectAttempts, ConnectWait ..."
keywords: Einstellung, site.ini, LibSQLSettings, INI, setting, Mode, CAFile, URL, TLS, AuthToken, Timeout, ConnectAttempts, ConnectWait, KeepStream
type: generated
generated: exp:help:examples
---
# site.ini [LibSQLSettings]

Der Block `[LibSQLSettings]` von `settings/site.ini`, mit 9 Einstellung(en).

> libSQL (DatabaseImplementation=libsql, expLibSQLDB) und Turso (turso, expTursoDB): die Datenbank der Website auf einem libSQL-  
> Server (sqld, der Container libsql-server) oder in der Cloud von Turso, erreicht über die HTTP-API des Servers (Hrana) mit der  
> curl-Erweiterung von PHP (oder allow\_url\_fopen). Das SQL ist das von SQLite: Das SQLite-Schema des Kernels und der SQLite-Treiber werden verwendet,  
> databaseName() ist "sqlite". \[DatabaseSettings\] Server und Port nennen den Server (Standardport 8080 für libsql, 443  
> mit HTTPS für turso), Password ist das Auth-Token. Siehe die Dokumentation des libSQL-Treibers.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Mode

> remote: ein libSQL-Server über HTTP (Server/Port oder URL); file: der eingebettete Dateimodus, die Datenbank eine lokale Datei in  
> var/storage/sqlite3 (Database ist ihr Name), vom sqlite3 von PHP geöffnet wie die einer SQLite-Website, kein Server. Turso: remote  

Standard: `remote`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
Mode=remote
*/ ?>
```

## CAFile

> Die CA-Datei, die das Zertifikat des Servers über https prüft; leer: die CAs des Systems  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
CAFile=
*/ ?>
```

## URL

> Die URL des Servers, ersetzt Server und Port: http://host:8080, https://host oder libsql://<db>-<org>.turso.io  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
URL=
*/ ?>
```

## TLS

> https: enabled, disabled oder auto (Turso oder Port 443)  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
TLS=auto
*/ ?>
```

## AuthToken

> Das Auth-Token (ein JWT); leer: \[DatabaseSettings\] Password, dann LIBSQL\_AUTH\_TOKEN der Umgebung  
> (TURSO\_AUTH\_TOKEN für turso)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
AuthToken=
*/ ?>
```

## Timeout

> Sekunden, die eine Anfrage dauern darf (mindestens die Sperrwartezeit der Anweisungen + 5)  

Standard: `30`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
Timeout=30
*/ ?>
```

## ConnectAttempts

> Versuche der ersten Verbindung und die Wartezeit vor dem zweiten in ms (nach jedem Fehlschlag verdoppelt)  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
ConnectAttempts=3
*/ ?>
```

## ConnectWait

Standard: `200`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
ConnectWait=200
*/ ?>
```

## KeepStream

> enabled: Eine Verbindung hält ihren Server-Stream zwischen Anweisungen offen (ein neuer Stream kostet den Server eine neue  
> Verbindung zur Datenbank, den größten Teil der Zeit einer Anweisung); disabled: ein Stream je Anweisung außerhalb einer Transaktion  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[LibSQLSettings]
KeepStream=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
