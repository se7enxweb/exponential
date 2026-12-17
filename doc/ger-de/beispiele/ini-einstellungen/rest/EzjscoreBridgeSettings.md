---
title: rest.ini [EzjscoreBridgeSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [EzjscoreBridgeSettings] in rest.ini: ExposedFunctionList, SupersededFunctionList"
keywords: Einstellung, rest.ini, EzjscoreBridgeSettings, INI, setting, ExposedFunctionList, SupersededFunctionList
type: generated
generated: exp:help:examples
---
# rest.ini [EzjscoreBridgeSettings]

Der Block `[EzjscoreBridgeSettings]` von `settings/rest.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## ExposedFunctionList

> Die Dienstbrücke (doc/eng-us/headless/services-bridge.md): die ezjscore-Serverfunktionen, ausgeliefert als typisierte  
> Operationen der Gruppe services, sobald \[ApiOperationSettings\] EnabledSetList\[\]=services sie einschaltet. Nur die  
> hier genannten Funktionen und davon nur die, die ./console exp:api:ezjscore:inventory als headless-useful einordnet (nie  
> ui-only, unsafe oder dead), mit einer bekannten Eingabe. Es gibt keine Operation, die eine beliebige Funktion aufruft. Jede Zeile ist  
> <section>::<method> eines Blocks \[ezjscServer\_<section>\] aus ezjscore.ini.  
> Die Liste unten ist der Ausgangsbestand: die headless-useful Lesezugriffe der mit dem Kernel ausgelieferten Erweiterungen. Eine Website  
> engt sie in settings/override/rest.ini.append.php ein oder erweitert sie (ExposedFunctionList\[\] allein leert sie zuerst).  
> Absichtlich weggelassen (doc/eng-us/headless/services-bridge.md, "What the default list leaves out"): jede  
> Funktion, die Werte von Inhaltsfeldern liefert (Attributwerte, Data Maps, Versionsvergleiche, Übersetzungen,  
> Produktfelder, Informationssammlungen: Die Operationen der Gruppen wenden die Feld-Datenschutzregel von graphql.ini an, eine überbrückte  
> Funktion kann das nicht), und jede, die Daten anderer Benutzer liefert (Konten, E-Mail-Adressen, Anmeldenamen, Sitzungen,  
> Rollen, Gruppenmitglieder, Abonnenten, Kunden, Einstellungen, Warenkörbe und Wunschlisten anderer Benutzer). Eine Website, die eine  
> Funktion zu dieser Liste hinzufügt, übernimmt die Verantwortung für das, was sie liefert.  

Standard: eine Liste mit 627: `expaccount::registrationOptions`, `expaccount::activationKeyValid`, `expaccount::forgotKeyValid`, `expaccount::me`, `expaccount::myRoles`, `expaccount::myGroups`, `expaccount::myLoginInfo`, `expaccount::unactivatedCount`, `expaccount::pendingResets`, `expattribute::hasContent`, `expattribute::dataType`, `expattribute::classAttribute` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[EzjscoreBridgeSettings]
# ein leeres "ExposedFunctionList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExposedFunctionList[]
ExposedFunctionList[]=expaccount::registrationOptions
ExposedFunctionList[]=expaccount::activationKeyValid
ExposedFunctionList[]=expaccount::forgotKeyValid
ExposedFunctionList[]=expaccount::me
ExposedFunctionList[]=expaccount::myRoles
ExposedFunctionList[]=expaccount::myGroups
ExposedFunctionList[]=expaccount::myLoginInfo
ExposedFunctionList[]=expaccount::unactivatedCount
ExposedFunctionList[]=expaccount::pendingResets
ExposedFunctionList[]=expattribute::hasContent
ExposedFunctionList[]=expattribute::dataType
ExposedFunctionList[]=expattribute::classAttribute
ExposedFunctionList[]=expattribute::missingRequired
ExposedFunctionList[]=expattribute::dataTypes
ExposedFunctionList[]=expattribute::dataTypeInfo
ExposedFunctionList[]=expattribute::dataTypeClasses
ExposedFunctionList[]=expattribute::validateDraft
ExposedFunctionList[]=expbasket::view
ExposedFunctionList[]=expbasket::items
ExposedFunctionList[]=expbasket::item
# ... 607 weitere in der ausgelieferten Datei
*/ ?>
```

## SupersededFunctionList

> Eine Funktion, deren Aufgabe eine Funktionsgruppe mit ihrer eigenen typisierten Operation erledigt: <section>::<method> => die Operations-ID. Ihre  
> Operation bleibt, als veraltet markiert mit der stattdessen zu verwendenden Operation (doc/eng-us/headless/services-bridge.md), sodass  
> kein Client bricht und die Vertragsprüfung einem späteren Release erlaubt, sie zu entfernen.  
> die Gruppe contentclasses (class/\*, dieselbe Richtlinie wie diese Funktionen)  
> die Gruppe users (user/hygiene). Nur die Rollen der Gruppe (role/list, ein Lesezugriff eines Administrators): Die anderen Lesezugriffe von expuser und  
> expusergroup auf der Allowlist stehen jedem angemeldeten Benutzer offen, ein anderes Publikum, und bleiben, wie sie sind  

Standard: ein Hash mit 26: `expclass::list=contentclasses.list`, `expclass::count=contentclasses.list`, `expclass::search=contentclasses.list`, `expclass::getByRemoteId=contentclasses.list`, `expclass::usage=contentclasses.list`, `expclass::containers=contentclasses.list`, `expclass::get=contentclasses.get`, `expclass::attributes=contentclasses.get`, `expclass::attributeByIdentifier=contentclasses.get`, `expclass::searchableAttributes=contentclasses.get`, `expclass::requiredAttributes=contentclasses.get`, `expclass::collectorAttributes=contentclasses.get` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[EzjscoreBridgeSettings]
# ein leeres "SupersededFunctionList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SupersededFunctionList[]
SupersededFunctionList[expclass::list]=contentclasses.list
SupersededFunctionList[expclass::count]=contentclasses.list
SupersededFunctionList[expclass::search]=contentclasses.list
SupersededFunctionList[expclass::getByRemoteId]=contentclasses.list
SupersededFunctionList[expclass::usage]=contentclasses.list
SupersededFunctionList[expclass::containers]=contentclasses.list
SupersededFunctionList[expclass::get]=contentclasses.get
SupersededFunctionList[expclass::attributes]=contentclasses.get
SupersededFunctionList[expclass::attributeByIdentifier]=contentclasses.get
SupersededFunctionList[expclass::searchableAttributes]=contentclasses.get
SupersededFunctionList[expclass::requiredAttributes]=contentclasses.get
SupersededFunctionList[expclass::collectorAttributes]=contentclasses.get
SupersededFunctionList[expclass::groups]=contentclasses.get
SupersededFunctionList[expclass::objectCount]=contentclasses.get
SupersededFunctionList[expclass::names]=contentclasses.get
SupersededFunctionList[expclass::languages]=contentclasses.get
SupersededFunctionList[expclass::patterns]=contentclasses.get
SupersededFunctionList[expclass::dataTypes]=contentclasses.datatypes
SupersededFunctionList[expclassgroup::list]=contentclasses.groups
SupersededFunctionList[expclassgroup::count]=contentclasses.groups
# ... 6 weitere in der ausgelieferten Datei
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
