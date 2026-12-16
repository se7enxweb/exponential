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

> ClickHouse (expClickHouseDB): Datentabellen-Verbindungen und Importquellen auf einem ClickHouse-Server, über seine HTTP-  
> Schnittstelle (Port 8123, 8443 mit TLS). Keine Datenbank für eine ganze Website: keine Transaktionen, keine erzwungenen Schlüssel, keine  
> Sequenzen. Eine Datentabellen-Verbindung setzt diese über ihre Optionen; dies sind die Standardwerte.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Secure

> enabled: HTTPS (Port 8443, sofern keiner angegeben ist)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
Secure=disabled
*/ ?>
```

## VerifyTLS

> disabled: jedes Zertifikat akzeptieren (ein Testserver)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
VerifyTLS=enabled
*/ ?>
```

## ConnectTimeout

> Sekunden für den Verbindungsaufbau und Sekunden, die eine Anweisung dauern darf  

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

> Worauf ein ALTER TABLE ... UPDATE/DELETE (eine Mutation) wartet: 0 nichts, 1 dieser Server, 2 jedes Replikat  

Standard: `2`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ClickHouseSettings]
MutationsSync=2
*/ ?>
```

## Settings

> ClickHouse-Einstellungen, die mit jeder Anweisung gesendet werden, Settings\[<name>\]=<value> (z. B. Settings\[max\_execution\_time\]=60)  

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
