---
title: site.ini [ClickHouseSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ClickHouseSettings] in site.ini: Secure, VerifyTLS, ConnectTimeout, Timeout, MutationsSync, Settings"
keywords: Einstellung, site.ini, ClickHouseSettings, INI, setting, Secure, VerifyTLS, ConnectTimeout, Timeout, MutationsSync, Settings
type: generated
generated: exp:help:examples
---
# site.ini [ClickHouseSettings]

Der Block `[ClickHouseSettings]` von `settings/site.ini`, mit 6 Einstellung(en).

> ClickHouse (expClickHouseDB): data table connections and import sources on a ClickHouse server, over its HTTP  
> interface (port 8123, 8443 with TLS). Not a database for a whole site: no transactions, no enforced keys, no  
> sequences. A data table connection sets these through its options; these are the defaults.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Secure

> enabled: HTTPS (port 8443 unless one is given)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
Secure=disabled
*/ ?>
```

## VerifyTLS

> disabled: accept any certificate (a test server)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
VerifyTLS=enabled
*/ ?>
```

## ConnectTimeout

> Seconds to connect, and seconds a statement may take  

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
ConnectTimeout=10
*/ ?>
```

## Timeout

Standard: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
Timeout=300
*/ ?>
```

## MutationsSync

> What an ALTER TABLE ... UPDATE/DELETE (a mutation) waits for: 0 nothing, 1 this server, 2 every replica  

Standard: `2`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
MutationsSync=2
*/ ?>
```

## Settings

> ClickHouse settings sent with every statement, Settings\[<name>\]=<value> (e.g. Settings\[max\_execution\_time\]=60)  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
# ein leeres "Settings[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Settings[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
