---
title: site.ini [SetupSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SetupSettings] in site.ini: PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir, Telemetry, TelemetryURL"
keywords: Einstellung, site.ini, SetupSettings, INI, setting, PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir, Telemetry, TelemetryURL
type: generated
generated: exp:help:examples
---
# site.ini [SetupSettings]

Der Block `[SetupSettings]` von `settings/site.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageLayout

> Das Pagelayout für die Ersteinrichtung  

Standard: `setup_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
PageLayout=setup_pagelayout.tpl
*/ ?>
```

## CriticalTests

> Liste der auszuführenden Tests; kritische Tests müssen bestehen, damit das Setup weitergeht  

Standard: `directory_permissions;phpversion;database_extensions;image_conversion;safe_mode;memory_limit;execution_time;magic_quotes_runtime;allow_url_fopen;php_session;file_upload;zlib_extension;dom_extension;iconv_extension;mbstring_extension;intl_extension;xsl_extension;timezone;ezcversion`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
CriticalTests=directory_permissions;phpversion;database_extensions;image_conversion;safe_mode;memory_limit;execution_time;magic_quotes_runtime;allow_url_fopen;php_session;file_upload;zlib_extension;dom_extension;iconv_extension;mbstring_extension;intl_extension;xsl_extension;timezone;ezcversion
*/ ?>
```

## OptionalTests

Standard: `variables_order;php_magicquotes;curl_extension;imagegd_extension;imagemagick_program;database_all_extensions;php_register_globals;texttoimage_functions;open_basedir`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
OptionalTests=variables_order;php_magicquotes;curl_extension;imagegd_extension;imagemagick_program;database_all_extensions;php_register_globals;texttoimage_functions;open_basedir
*/ ?>
```

## OverrideSiteDesign

Standard: `standard`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
OverrideSiteDesign=standard
*/ ?>
```

## AllowWizardOnInstalledSite

> Der Setup-Assistent auf einer bereits installierten Website. Er zeigt zuerst eine Seite,  
> die das sagt, und ändert nichts. auto (der Standard): Wenn der Administrator  
> \[SiteAccessSettings\] CheckValidity=true gesetzt hat, bietet diese Seite "Run the setup  
> wizard anyway" an, was zu einer Bestätigungsseite führt; enabled: immer angeboten;  
> disabled: nie. Erst der POST der Bestätigungsseite startet den Assistenten und versetzt die  
> Website in den Wartungsmodus. Neu installiert wird auch mit dem Kickstarter  
> oder einer frischen Installation.  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
AllowWizardOnInstalledSite=auto
*/ ?>
```

## SharedStateDir

> Wo der Setup-Assistent ablegt, was jeder Knoten einer von mehreren Knoten  
> bedienten Website sehen muss: seine Frist (der Wartungsmodus, solange er läuft),  
> seinen Durchlauf und setup.log, die Installiert-Markierung und Kopien der Dateien,  
> die er schreibt (die Einstellungen der neuen Website, importierte Pakete), für den  
> Knoten, der den nächsten Schritt bedient. Ein Verzeichnis auf einem Speicher, den  
> alle Knoten teilen, absolut oder relativ zur Installation; die Umgebungsvariable  
> EXP\_SETUP\_SHARED\_STATE\_DIR hat Vorrang. Leer: <MountPointPath>/var/exp-setup, wenn  
> file.ini eZDFSFileHandler verwendet, sonst keines, und ein einzelner Knoten behält  
> alles in var/.  
> Die Kopien der Einstellungen enthalten das Datenbankpasswort: Das Verzeichnis muss  
> auf jedem Knoten für den Benutzer des Webservers beschreibbar, aber nie für andere  
> lesbar sein. Legen Sie es mit diesem Benutzer als Eigentümer und der Web-Gruppe als Gruppe an, Modus  
> 0750 (oder 2750, damit neue Dateien die Gruppe behalten); der Assistent legt, was er dort  
> hinzufügt, mit Verzeichnissen 0750 und Dateien 0640 an, weiter eingeschränkt durch  
> EZP\_DIR\_MODE\_MAX und EZP\_FILE\_MODE\_MAX in config.php.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
SharedStateDir=
*/ ?>
```

## Telemetry

> Der Setup-Assistent meldet seine Nutzung anonym an exponential.earth: eine zufällige,  
> für den Lauf erzeugte ID, die Version von Exponential, den gezeigten oder abgeschlossenen Schritt,  
> das Ergebnis, PHP major.minor, den Datenbanktyp und ob der Lauf  
> eine Website neu installiert. Keine Adresse, kein Hostname, Pfad, Website-Name, Benutzername oder  
> E-Mail wird gesendet, und der Empfänger speichert keine Adresse. Jede Seite wird  
> vom Server gemeldet (ein kurzes Timeout, lässt den Assistenten nie scheitern) und von einem Beacon  
> des Browsers; die Zahlen sind öffentlich auf  
> https://exponential.earth/download/statistics (Installationen, Läufe des Assistenten,  
> nur Anforderungsprüfungen, je Version). enabled (Standard) oder disabled. Die  
> Umgebungsvariable EXP\_SETUP\_TELEMETRY=0 oder DO\_NOT\_TRACK=1 schaltet es ebenfalls  
> aus. Dokumentation: doc/eng-us/bc/6.0/setup-wizard-telemetry.md  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
Telemetry=enabled
*/ ?>
```

## TelemetryURL

> Wohin die Meldungen gehen: nur eine https://-Adresse (alles andere schaltet die  
> Meldungen aus). Leer: https://exponential.earth/download/statistics/setup-wizard  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
TelemetryURL=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
