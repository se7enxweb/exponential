---
title: i18n.ini [TranslationDraftSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [TranslationDraftSettings] in i18n.ini: Engine, EngineClass, Model, BatchSize, MaxTokens, Jobs"
keywords: Einstellung, i18n.ini, TranslationDraftSettings, INI, setting, Engine, EngineClass, Model, BatchSize, MaxTokens, Jobs
type: generated
generated: exp:help:examples
---
# i18n.ini [TranslationDraftSettings]

Der Block `[TranslationDraftSettings]` von `settings/i18n.ini`, mit 6 Einstellung(en).

Bearbeiten Sie `settings/i18n.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/i18n.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/i18n.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/i18n.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Engine

> ./console exp:i18n:draft bringt neue Quelltexte (Beschriftungen und Hilfe von Custom-Tags, eigene  
> Texte einer Website) in jeden Katalog eines Übersetzungsverzeichnisses, maschinell entworfen  
> mit dem Glossar und nach den Regeln von share/translations/TRANSLATING.md geprüft,  
> bevor etwas geschrieben wird (doc/eng-us/translation-drafts.md). Das gemeinsame Glossar ist  
> share/translations/glossary.json, dazu das Glossar im GUIDE.md jeder Sprache.  
>
> expai: der Modellanbieter von Exponential Intelligence (die Extension expai; Anbieter  
>        und Schlüssel werden in expai.ini eingerichtet)  
> custom: die Klasse in EngineClass (implementiert expI18nDraftEngine; ihr Konstruktor  
>        erhält diese Gruppe)  

Standard: `expai`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
Engine=expai
*/ ?>
```

## EngineClass

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
EngineClass=
*/ ?>
```

## Model

> Der Modell-Alias von expai; leer: das Standardmodell von expai  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
Model=
*/ ?>
```

## BatchSize

> Texte je Anfrage und die meisten Tokens einer Antwort  

Standard: `40`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
BatchSize=40
*/ ?>
```

## MaxTokens

Standard: `16000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
MaxTokens=16000
*/ ?>
```

## Jobs

> Kataloge, die gleichzeitig entworfen werden (getrennte Prozesse, je einer pro Katalog)  

Standard: `4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/i18n.ini.append.php
[TranslationDraftSettings]
Jobs=4
*/ ?>
```

## Siehe auch

- [Alle Blöcke von i18n.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/i18n.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
