---
title: cronjob.ini [CronjobPart-infrequent]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CronjobPart-infrequent] in cronjob.ini: Scripts"
keywords: Einstellung, cronjob.ini, CronjobPart-infrequent, INI, setting, Scripts
type: generated
generated: exp:help:examples
---
# cronjob.ini [CronjobPart-infrequent]

Der Block `[CronjobPart-infrequent]` von `settings/cronjob.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/cronjob.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/cronjob.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/cronjob.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/cronjob.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Scripts

> Direkte Uploads in den Bucket, die nie von einem Formular übernommen wurden (file.ini \[eZDFSS3Settings\] PresignedUploads; nichts, solange aus)  
> Aufbewahrung der E-Mail-Einstellungen (mailpreferences.ini \[ConsentSettings\], \[SuppressionSettings\])  
> Angemeldete Sitzungen: abgelaufene enden, beendete werden nach site.ini \[UserSessionSettings\] RetentionDays entfernt  
> Anträge auf Kontolöschung der API-Gruppe account, deren Bedenkzeit abgelaufen ist (rest.ini \[AccountApiSettings\]  
> SelfDeletion; nichts, solange es ausgeschaltet ist, der Standard; doc/eng-us/headless/accounts.md)  
> Benachrichtigungen für gespeicherte Suchen der API-Gruppe search: neue Treffer werden zu einer Benutzerbenachrichtigung (rest.ini \[SearchApiSettings\]  
> SavedSearchAlerts; nichts, solange es ausgeschaltet ist, der Standard; doc/eng-us/headless/search.md)  
> Benutzer-Auditprotokoll: Zeilen werden nach audit.ini \[UserAuditSettings\] RetentionDays entfernt (doc/eng-us/features/6.0/user-audit.md)  
> Als Inhalt gepflegte Hilfe: alte Antworten auf "War das hilfreich?" werden nach exphelp.ini \[ContentSettings\] FeedbackKeepDays entfernt,  
> und mit gesetztem DitaHistoryDirectory wird der DITA-Export der Hilfe in git festgehalten (doc/eng-us/features/6.0/help-content.md)  

Standard: eine Liste mit 9: `basket_cleanup.php`, `directuploadcleanup.php`, `linkcheck.php`, `mailpreferences.php`, `usersessions.php`, `accountdeletions.php`, `searchalerts.php`, `useraudit.php`, `exphelp.php`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-infrequent]
# ein leeres "Scripts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Scripts[]
Scripts[]=basket_cleanup.php
Scripts[]=directuploadcleanup.php
Scripts[]=linkcheck.php
Scripts[]=mailpreferences.php
Scripts[]=usersessions.php
Scripts[]=accountdeletions.php
Scripts[]=searchalerts.php
Scripts[]=useraudit.php
Scripts[]=exphelp.php
*/ ?>
```

## Siehe auch

- [Alle Blöcke von cronjob.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
