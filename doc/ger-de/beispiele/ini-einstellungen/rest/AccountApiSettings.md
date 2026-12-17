---
title: rest.ini [AccountApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [AccountApiSettings] in rest.ini: PreferenceList, ProfileFieldList, AvatarField, AvatarMaxBytes, SelfDeletion, DeletionCoolingOffDays"
keywords: Einstellung, rest.ini, AccountApiSettings, INI, setting, PreferenceList, ProfileFieldList, AvatarField, AvatarMaxBytes, SelfDeletion, DeletionCoolingOffDays
type: generated
generated: exp:help:examples
---
# rest.ini [AccountApiSettings]

Der Block `[AccountApiSettings]` von `settings/rest.ini`, mit 6 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PreferenceList

> Die Gruppe account (doc/eng-us/headless/accounts.md). Die Benutzereinstellungen (eZPreferences), die ein angemeldeter Benutzer über die API  
> lesen und setzen darf, nach Namen; standardmäßig keine. Beispiel: PreferenceList\[\]=theme  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
# ein leeres "PreferenceList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PreferenceList[]
*/ ?>
```

## ProfileFieldList

> Die Felder des eigenen Objekts des Benutzers, die accountProfileUpdate ändern darf, nach Attributbezeichner; standardmäßig keine. Nur  
> textartige Datentypen (ezstring, eztext, ezinteger, ezfloat, ezboolean, ezurl, ezemail) und nur Felder, die die API  
> beantworten darf (graphql.ini HiddenFieldList\[\] ...). Anmeldename, E-Mail-Adresse und Passwort sind nie Felder des Profils.  
> Beispiel: ProfileFieldList\[\]=first\_name  
>          ProfileFieldList\[\]=last\_name  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
# ein leeres "ProfileFieldList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ProfileFieldList[]
*/ ?>
```

## AvatarField

> Das Bildfeld des Profilbilds (accountAvatarSet, accountAvatarDelete); leer: kein Profilbild über die API  

Standard: `image`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
AvatarField=image
*/ ?>
```

## AvatarMaxBytes

> Das größte Profilbild in Bytes (höchstens 16777216); die eigene Grenze des Klassenattributs und graphql.ini MaxUploadSize gelten ebenfalls  

Standard: `2097152`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
AvatarMaxBytes=2097152
*/ ?>
```

## SelfDeletion

> Löschanträge für das eigene Konto eines Benutzers (accountGdprDeletionRequest): disabled (Standard: Die Operationen werden nicht  
> angeboten), deactivate ("Deactivate and move", site.ini \[UserSettings\] DeactivateAndMove=enabled; ein Administrator kann  
> es rückgängig machen) oder remove (das Entfernen durch die Administration, endgültig). Der Cronjob accountdeletions.php führt einen  
> Antrag nach DeletionCoolingOffDays (0 bis 365) aus; bis dahin kann der Benutzer ihn zurückziehen.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
SelfDeletion=disabled
*/ ?>
```

## DeletionCoolingOffDays

Standard: `14`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[AccountApiSettings]
DeletionCoolingOffDays=14
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
