---
title: site.ini [SetupSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SetupSettings] in site.ini: PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir"
keywords: Einstellung, site.ini, SetupSettings, INI, setting, PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir
type: generated
generated: exp:help:examples
---
# site.ini [SetupSettings]

Der Block `[SetupSettings]` von `settings/site.ini`, mit 6 Einstellung(en).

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

> The setup wizard on a site that is already installed. It first shows a page  
> that says so and changes nothing. auto (the default): when the admin set  
> \[SiteAccessSettings\] CheckValidity=true, that page offers "Run the setup  
> wizard anyway", which leads to a confirm page; enabled: always offered;  
> disabled: never. Only the confirm page's POST starts the wizard and puts the  
> site into maintenance mode. Reinstalling is also done with the kickstarter  
> or a fresh installation.  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
AllowWizardOnInstalledSite=auto
*/ ?>
```

## SharedStateDir

> Where the setup wizard keeps what every node of a site served by several  
> nodes must see: its lease (maintenance mode while it runs), its run and  
> setup.log, the installed marker, and copies of the files it writes (the new  
> site's settings, imported packages) for the node that serves the next step.  
> A directory on storage every node shares, absolute or relative to the  
> installation; the environment variable EXP\_SETUP\_SHARED\_STATE\_DIR takes  
> precedence. Empty: <MountPointPath>/var/exp-setup when file.ini uses  
> eZDFSFileHandler, else none, and a single node keeps all of it in var/.  
> The copies of the settings carry the database password: the directory must  
> be writable by the web server's user on every node but never readable by  
> others. Create it owned by that user with the web group as its group, mode  
> 0750 (or 2750 so new files keep the group); the wizard creates what it adds  
> there with 0750 directories and 0640 files, narrowed further by  
> EZP\_DIR\_MODE\_MAX and EZP\_FILE\_MODE\_MAX in config.php.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
SharedStateDir=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
