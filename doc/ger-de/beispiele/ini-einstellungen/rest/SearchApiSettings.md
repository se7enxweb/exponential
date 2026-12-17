---
title: rest.ini [SearchApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SearchApiSettings] in rest.ini: FacetScanLimit, SimilarTerms, SavedSearchAlerts, AlertInterval, AlertsPerUser, AlertNotificationsPerDay"
keywords: Einstellung, rest.ini, SearchApiSettings, INI, setting, FacetScanLimit, SimilarTerms, SavedSearchAlerts, AlertInterval, AlertsPerUser, AlertNotificationsPerDay
type: generated
generated: exp:help:examples
---
# rest.ini [SearchApiSettings]

Der Block `[SearchApiSettings]` von `settings/rest.ini`, mit 6 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## FacetScanLimit

> Die Gruppe search (doc/eng-us/headless/search.md). Mit der Suchmaschine des Kernels, die keine Facetten hat, zählen die Facetten von  
> search.query Klassen und Sektionen über so viele erste Treffer (0: keine Facetten); die Antwort sagt facetsExact=false,  
> wenn es mehr Treffer gab. Suchmaschinen mit Facetten (ezfind) zählen alle Treffer selbst.  

Standard: `200`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
FacetScanLimit=200
*/ ?>
```

## SimilarTerms

> Nach wie vielen aussagekräftigen Wörtern eines Orts searchSimilar sucht (1 bis 10).  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
SimilarTerms=5
*/ ?>
```

## SavedSearchAlerts

> Benachrichtigungen für gespeicherte Suchen (searchSavedAlertGet, searchSavedAlertSet): enabled bietet sie an und lässt den Cronjob  
> searchalerts.php jede Benachrichtigung als ihr Benutzer ausführen und den Benutzer über neue Treffer benachrichtigen (der Benutzerbenachrichtigungstyp  
> search.saved\_matched); disabled (der Standard) bietet nichts an und führt nichts aus. AlertInterval: Sekunden zwischen zwei Läufen  
> einer Benachrichtigung (60 bis 604800). AlertsPerUser: die meisten Benachrichtigungen, die ein Benutzer eingeschaltet haben kann (1 bis 100). AlertNotificationsPerDay:  
> die meisten Hinweise, die ein Benutzer in 24 Stunden erhält (1 bis 100); Treffer über dieser Rate werden in einem späteren Lauf gemeldet.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
SavedSearchAlerts=disabled
*/ ?>
```

## AlertInterval

Standard: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
AlertInterval=3600
*/ ?>
```

## AlertsPerUser

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
AlertsPerUser=10
*/ ?>
```

## AlertNotificationsPerDay

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SearchApiSettings]
AlertNotificationsPerDay=5
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
