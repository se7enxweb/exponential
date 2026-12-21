---
title: shop.ini [EncryptionSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [EncryptionSettings] in shop.ini: Enabled, FieldList, OrderKeys, SearchMode, MailMode, RetentionDays, KeyId"
keywords: Einstellung, shop.ini, EncryptionSettings, INI, setting, Enabled, FieldList, OrderKeys, SearchMode, MailMode, RetentionDays, KeyId
type: generated
generated: exp:help:examples
---
# shop.ini [EncryptionSettings]

Der Block `[EncryptionSettings]` von `settings/shop.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/shop.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/shop.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/shop.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/shop.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> Shop-Verschlüsselung (expEncryption, doc/eng-us/guides/encryption): die personenbezogenen Daten der Bestellungen dieses Siteaccess,  
> verschlüsselt gespeichert unter einem eigenen Schlüssel (Besitzer shop:<siteaccess>). Standardmäßig aus; setzen Sie es in der  
> shop.ini.append.php des Shop-Siteaccess. Wer sie liest: der Kunde einer Bestellung oder shop/administrate zusammen mit  
> encryption/decrypt (Einschränkung SiteAccess).  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
Enabled=disabled
*/ ?>
```

## FieldList

> Die Felder: account (ezorder.data\_text\_1, das Konto-XML), account\_extra (ezorder.data\_text\_2), item\_options (die  
> Optionstexte von Warenkorb- und Bestellpositionen, standardmäßig aus). Beträge und Summen bleiben lesbar: Sie sind Zahlen in  
> numerischen Spalten, die Statistik und Buchhaltung aufsummieren.  

Standard: eine Liste mit 2: `account`, `account_extra`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
# ein leeres "FieldList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
FieldList[]
FieldList[]=account
FieldList[]=account_extra
*/ ?>
```

## OrderKeys

> Ein Datenschlüssel pro Bestellung, umhüllt vom Schlüssel des Siteaccess, sodass die Daten einer Bestellung einzeln vernichtet werden können  
> (Crypto-Shredding, durch Aufbewahrungsfrist oder Löschung); disabled: jede Bestellung unter dem Schlüssel des Siteaccess  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
OrderKeys=enabled
*/ ?>
```

## SearchMode

> blind: Die E-Mail-Spalte hält einen Hash mit Schlüssel (die Kundenliste und exakte Suchen funktionieren weiter); none: leer  

Standard: `blind`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
SearchMode=blind
*/ ?>
```

## MailMode

> Bestell-E-Mails (Bestätigung, Status) an einen Empfänger ohne Schlüssel: notice (die Bestellnummer und ein Link, um sie nach der  
> Anmeldung zu lesen, der Standard), plain (wie gerendert). Ein Empfänger mit Schlüssel erhält die E-Mail verschlüsselt (encryption.ini  
> \[MailSettings\] Format).  

Standard: `notice`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
MailMode=notice
*/ ?>
```

## RetentionDays

> Aufbewahrung: Die personenbezogenen Daten von Bestellungen, die älter als so viele Tage sind, entfernt der Cronjob-Teil oder  
> ./console exp:encryption:shop:anonymize (die Bestellung, ihre Positionen und Summen bleiben); 0: behalten  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
RetentionDays=0
*/ ?>
```

## KeyId

> Eine Schlüssel-ID aus exp:encryption:keys:list statt des eigenen Schlüssels des Siteaccess (beim ersten Gebrauch angelegt); leer: sein eigener  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/shop.ini.append.php
[EncryptionSettings]
KeyId=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von shop.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/shop.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
