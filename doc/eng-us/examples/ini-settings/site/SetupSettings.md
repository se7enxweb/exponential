---
title: site.ini [SetupSettings]
audience: developer, admin
category: examples
summary: "The settings of [SetupSettings] in site.ini: PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir, Telemetry, TelemetryURL"
keywords: site.ini, SetupSettings, INI, setting, PageLayout, CriticalTests, OptionalTests, OverrideSiteDesign, AllowWizardOnInstalledSite, SharedStateDir, Telemetry, TelemetryURL
type: generated
generated: exp:help:examples
---
# site.ini [SetupSettings]

The block `[SetupSettings]` of `settings/site.ini`, with 8 setting(s).

Never edit `settings/site.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/site.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in an extension (read when the extension is active).

## PageLayout

> The pagelayout to use for first time setups  

Default: `setup_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
PageLayout=setup_pagelayout.tpl
*/ ?>
```

## CriticalTests

> List of tests to be run, critical tests must pass for the setup to continue  

Default: `directory_permissions;phpversion;database_extensions;image_conversion;safe_mode;memory_limit;execution_time;magic_quotes_runtime;allow_url_fopen;php_session;file_upload;zlib_extension;dom_extension;iconv_extension;mbstring_extension;intl_extension;xsl_extension;timezone;ezcversion`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
CriticalTests=directory_permissions;phpversion;database_extensions;image_conversion;safe_mode;memory_limit;execution_time;magic_quotes_runtime;allow_url_fopen;php_session;file_upload;zlib_extension;dom_extension;iconv_extension;mbstring_extension;intl_extension;xsl_extension;timezone;ezcversion
*/ ?>
```

## OptionalTests

Default: `variables_order;php_magicquotes;curl_extension;imagegd_extension;imagemagick_program;database_all_extensions;php_register_globals;texttoimage_functions;open_basedir`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
OptionalTests=variables_order;php_magicquotes;curl_extension;imagegd_extension;imagemagick_program;database_all_extensions;php_register_globals;texttoimage_functions;open_basedir
*/ ?>
```

## OverrideSiteDesign

Default: `standard`.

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

Default: `auto`.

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

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
SharedStateDir=
*/ ?>
```

## Telemetry

> The setup wizard reports its use to exponential.earth, anonymously: a random  
> id made for the run, the Exponential version, the step shown or completed,  
> the outcome, PHP major.minor, the database type and whether the run  
> re-installs a site. No address, host name, path, site name, user name or  
> e-mail is sent, and the receiver keeps no address. Each page is reported  
> from the server (a short timeout, never failing the wizard) and by a beacon  
> of the browser; the figures are public on  
> https://exponential.earth/download/statistics (installations, wizard runs,  
> requirements checks only, per version). enabled (default) or disabled. The  
> environment variable EXP\_SETUP\_TELEMETRY=0 or DO\_NOT\_TRACK=1 also turns it  
> off. Doc: doc/eng-us/bc/6.0/setup-wizard-telemetry.md  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
Telemetry=enabled
*/ ?>
```

## TelemetryURL

> Where the reports go: an https:// address only (anything else turns the  
> reports off). Empty: https://exponential.earth/download/statistics/setup-wizard  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SetupSettings]
TelemetryURL=
*/ ?>
```

## Related

- [All blocks of site.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/site.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
