---
title: shop.ini [MyOrdersSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MyOrdersSettings] in shop.ini: Limit"
keywords: Einstellung, shop.ini, MyOrdersSettings, INI, setting, Limit
type: generated
generated: exp:help:examples
---
# shop.ini [MyOrdersSettings]

Der Block `[MyOrdersSettings]` von `settings/shop.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/shop.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/shop.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/shop.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/shop.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Limit

> shop/myorders: die eigenen Bestellungen des angemeldeten Kunden (Richtlinie shop/myorders). Bestellungen pro Seite, 1 bis 100.  

Standard: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[MyOrdersSettings]
Limit=20
*/ ?>
```

## Siehe auch

- [Alle Blöcke von shop.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/shop.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
