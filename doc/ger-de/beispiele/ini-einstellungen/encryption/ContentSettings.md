---
title: encryption.ini [ContentSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ContentSettings] in encryption.ini: StringBackedDatatypes, DefaultSearchMode"
keywords: Einstellung, encryption.ini, ContentSettings, INI, setting, StringBackedDatatypes, DefaultSearchMode
type: generated
generated: exp:help:examples
---
# encryption.ini [ContentSettings]

Der Block `[ContentSettings]` von `settings/encryption.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## StringBackedDatatypes

> Datentypen, die einen einfachen String in data\_text halten: Die Checkbox "Encrypt" funktioniert für sie ohne Datentyp-Code (nicht möglich für ezauthor, ezmatrix, ezoption, ezmultioption, ezmultioption2, ezrangeoption, ezobjectrelationlist, ezprice, ezmultiprice und ezuser, auch wenn sie hier stehen)  

Standard: eine Liste mit 5: `ezstring`, `eztext`, `ezemail`, `ezisbn`, `ezxmltext`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[ContentSettings]
# ein leeres "StringBackedDatatypes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
StringBackedDatatypes[]
StringBackedDatatypes[]=ezstring
StringBackedDatatypes[]=eztext
StringBackedDatatypes[]=ezemail
StringBackedDatatypes[]=ezisbn
StringBackedDatatypes[]=ezxmltext
*/ ?>
```

## DefaultSearchMode

> Was der Suchindex von einem neu verschlüsselten Attribut erhält: none, blind (exakte Übereinstimmung über einen HMAC), plain (der Wert)  

Standard: `none`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[ContentSettings]
DefaultSearchMode=none
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
