---
title: upgrade.ini [UpgradeSettings]
audience: developer, admin
category: examples
summary: "The settings of [UpgradeSettings] in upgrade.ini: StepList, CaptionKeep, CaptionKeepDays, CaptionKeepUpgrades, SmokeURL, PostgreSQLClientDir, ExtensionStepList"
keywords: upgrade.ini, UpgradeSettings, INI, setting, StepList, CaptionKeep, CaptionKeepDays, CaptionKeepUpgrades, SmokeURL, PostgreSQLClientDir, ExtensionStepList
type: generated
generated: exp:help:examples
---
# upgrade.ini [UpgradeSettings]

The block `[UpgradeSettings]` of `settings/upgrade.ini`, with 7 setting(s).

Never edit `settings/upgrade.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/upgrade.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/upgrade.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/upgrade.ini.append.php` in an extension (read when the extension is active).

## StepList

> The kernel's upgrade steps, class names (expUpgradeStep). Each step belongs to a stage  
> (code, libraries, database, scripts, finish); they run by stage, then by version, then in  
> the order listed here, after the steps they name in after().  
> stage code: the git checkouts, fast-forward only, through git\_manager  
> stage libraries: Composer (an update only when asked with --update, then install from composer.lock)  
> stage database: schema and data, every engine (step 0 first: the record table exp\_migration)  
> the older record expupgrade\_step of a pre-release of 6.0.15: its rows copied into exp\_migration, then dropped  
> SQLite only: the tables the .dba keys on more than one column (ezcontentobject\_attribute on id, version) get that key  
> The encryption system: its keys, the settings of encrypted attributes and its audit (expEncryption)  
> every other table of the kernel schema the database lacks (an old database that never got one); before the  
> scripts stage, which relies on them  
> the tables of every active extension that ships a share/db\_schema.dba, where missing (no data loaded)  
> stage scripts: the PHP upgrade steps, through the classes of the scripts and setup commands  
> stage finish: make the changes live and check the site (only when the run changed something)  

Default: a list of 56: `expUpgradeStepCodeUpdate`, `expUpgradeStepLibrariesUpdate`, `expUpgradeStepLibrariesInstall`, `expUpgradeStepMigrationTables`, `expUpgradeStepRecordTable`, `expUpgradeStepMigrationRecordingTables`, `expUpgradeStepSqliteCompositeKeys`, `expUpgradeStepMongoDBCorrections`, `expUpgradeStepPasswordHashWidth`, `expUpgradeStepTrashColumns`, `expUpgradeStepPdfExportFooter`, `expUpgradeStepRssOpmlPodcast` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
# an empty "StepList[]" first replaces the shipped list; without it the items are added
StepList[]
StepList[]=expUpgradeStepCodeUpdate
StepList[]=expUpgradeStepLibrariesUpdate
StepList[]=expUpgradeStepLibrariesInstall
StepList[]=expUpgradeStepMigrationTables
StepList[]=expUpgradeStepRecordTable
StepList[]=expUpgradeStepMigrationRecordingTables
StepList[]=expUpgradeStepSqliteCompositeKeys
StepList[]=expUpgradeStepMongoDBCorrections
StepList[]=expUpgradeStepPasswordHashWidth
StepList[]=expUpgradeStepTrashColumns
StepList[]=expUpgradeStepPdfExportFooter
StepList[]=expUpgradeStepRssOpmlPodcast
StepList[]=expUpgradeStepOrderStatuses
StepList[]=expUpgradeStepAuditIndexTables
StepList[]=expUpgradeStepBookmarkFolders
StepList[]=expUpgradeStepBookmarkViewTable
StepList[]=expUpgradeStepBookmarkViewColumns
StepList[]=expUpgradeStepMailPreferenceTables
StepList[]=expUpgradeStepApiKeyTable
StepList[]=expUpgradeStepTransferRunTable
StepList[]=expUpgradeStepDataTableTables
# ... 35 more in the shipped file
*/ ?>
```

## CaptionKeep

> Captions (exp:upgrade:captions --prune): keep the newest CaptionKeep captions, those younger than  
> CaptionKeepDays, and the pre and post captions of the last CaptionKeepUpgrades upgrades. Only the  
> captions of exp:upgrade are pruned; git\_manager's own keep to its MaxBackups.  

Default: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
CaptionKeep=10
*/ ?>
```

## CaptionKeepDays

Default: `90`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
CaptionKeepDays=90
*/ ?>
```

## CaptionKeepUpgrades

Default: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
CaptionKeepUpgrades=3
*/ ?>
```

## SmokeURL

> The addresses exp:upgrade:verify --after requests (200 to 399 passes). Empty: velocity.ini  
> \[DeploySettings\] WarmUpURL\[\] (the addresses of Apache and of Velocity), else the front page  
> and the sign-in page of \[SiteSettings\] SiteURL.  
> SmokeURL\[\]=https://www.example.com/  
> SmokeURL\[\]=https://www.example.com/admin/user/login  
> SmokeURL\[\]=https://www.example.com:8080/  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
# an empty "SmokeURL[]" first replaces the shipped list; without it the items are added
SmokeURL[]
*/ ?>
```

## PostgreSQLClientDir

> PostgreSQL: the bin directory of the client programs (pg\_dump, psql) the backup, the caption check and the  
> rollback use, e.g. /usr/pgsql-18/bin. pg\_dump refuses a server of a newer major version, so the client has to be  
> at least as new as the server. Empty: the first one new enough on PATH, else in /usr/pgsql-<major>/bin,  
> /usr/lib/postgresql/<major>/bin, /opt/exp-pg<major>/current/bin or /usr/local/pgsql/bin.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
PostgreSQLClientDir=
*/ ?>
```

## ExtensionStepList

> The steps of extensions: each extension appends its classes in its own  
> settings/upgrade.ini.append.php, e.g. ExtensionStepList\[\]=myextUpgradeStepWidgetTable  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/upgrade.ini.append.php
[UpgradeSettings]
# an empty "ExtensionStepList[]" first replaces the shipped list; without it the items are added
ExtensionStepList[]
*/ ?>
```

## Related

- [All blocks of upgrade.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/upgrade.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
