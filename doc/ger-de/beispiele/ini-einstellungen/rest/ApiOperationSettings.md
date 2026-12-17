---
title: rest.ini [ApiOperationSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ApiOperationSettings] in rest.ini: ProviderList, EnabledSetList, ValidateAnswers"
keywords: Einstellung, rest.ini, ApiOperationSettings, INI, setting, ProviderList, EnabledSetList, ValidateAnswers
type: generated
generated: exp:help:examples
---
# rest.ini [ApiOperationSettings]

Der Block `[ApiOperationSettings]` von `settings/rest.ini`, mit 3 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## ProviderList

> Die Funktionsgruppen des API-Vertrags (doc/eng-us/headless/feature-sets.md): Operationen, die der Kernel und Erweiterungen  
> der Content-API neben den Inhaltsklassen hinzufügen. Jede Operation ist eine Route /api/content/v1/<set>/..., ein Root-  
> Feld der GraphQL-API, Teil des OpenAPI-Dokuments, der SDL und des Schema-Hashes. Sie antworten nur dort, wo die  
> Content-API eingeschaltet ist (\[ContentApiSettings\] Enabled), und nur für die hier eingeschalteten Gruppen.  
>
> Die Klassen, die expApiOperationProvider implementieren; eine Erweiterung hängt ihre eigene in settings/rest.ini.append.php an.  
> die Gruppe services: die ezjscore-Serverfunktionen aus \[EzjscoreBridgeSettings\] ExposedFunctionList\[\]  
> die Gruppe health: live, ready und der Status der Installation, für Monitore (doc/eng-us/headless/health-and-status.md)  
> die Gruppe tron: der Werkzeugkatalog von tron mit JSON-Schemas und Hashes, wo die Erweiterung tron installiert ist  
> (doc/eng-us/headless/tron-tools.md)  
> die Gruppe search: Treffer mit Hervorhebungen, Sortierung und Facetten, Vorschläge beim Tippen, häufigste Suchbegriffe (doc/eng-us/headless/search.md)  
> die Gruppe media: der Katalog der Bild-Aliase, srcset und Fokuspunkt eines Bildfelds, Dateimetadaten  
> (doc/eng-us/headless/media.md)  
> die Gruppe i18n: die Fallback-Reihenfolge des Siteaccess, die Übersetzungen eines Elements, Abdeckung (doc/eng-us/headless/i18n.md)  
> die Gruppe seo: eine Adresse auflösen wie die Website, Alternativen je Sprache, Sitemap-Einträge, Weiterleitungen  
> (doc/eng-us/headless/seo-and-routing.md)  
> die Gruppe view: Ort, Ansichtsmodus, Template-Override und Ansichtsparameter einer Adresse, so wie das Design der Website  
> sie rendert (doc/eng-us/headless/view-resolve.md)  
> die Gruppe webhooks: Endpunkte, das Zustellungsprotokoll, Test-Pings, Ereignisarten (doc/eng-us/headless/webhooks-api.md)  
> die Gruppe account: wer bin ich, Profil und Profilbild, E-Mail-Adresse, Passwort, Sitzungen, durch  
> \[AccountApiSettings\] geöffnete Einstellungen, die eigenen API-Schlüssel, Datenexport und Löschanträge (doc/eng-us/headless/accounts.md)  
> die Gruppe sites: die Siteaccesses, die ein Anfragender sehen darf, geprüfte Einstellungen (doc/eng-us/headless/multi-site.md)  
> die Gruppen audit und analytics: das Auditprotokoll, wie die Konsole es liest; Aufrufzahlen und Veröffentlichungsaktivität  
> (doc/eng-us/headless/analytics-and-audit.md)  
> die Gruppe bulk: die Inhaltsjobs (Teilbaum entfernen, kopieren, verschieben, verbergen, Sektion, Zustand, Orte) geplant, gestartet,  
> verfolgt und abgebrochen (doc/eng-us/headless/bulk-and-jobs.md)  
> die Gruppe events: das Ereignisjournal als seitenweiser Feed nach einem Cursor, so wie der Anfragende es lesen darf  
> (doc/eng-us/headless/events-feed.md)  
> die Gruppe forms: die Felder und das JSON-Schema eines Formulars zur Informationssammlung, sein Absenden, seine Einsendungen  
> (doc/eng-us/headless/forms.md)  
> die Gruppe commerce: Produkte mit Preisen und Optionen, die eigenen Bestellungen des Kunden, der Warenkorb, die Kasse und die Wunsch-  
> liste (doc/eng-us/headless/commerce.md)  
> die Gruppe access: was der Anfragende je Knoten und je Modulfunktion tun darf (doc/eng-us/headless/access.md)  
> die Gruppe navigation: Menüs und die Brotkrumennavigation (doc/eng-us/headless/navigation.md)  
> die Gruppe objects: Beziehungen in beide Richtungen, Zustände, Sektionen und der Papierkorb (doc/eng-us/headless/objects.md)  
> die Gruppe cache: der Zustand der HTTP-Caches und ihr Leeren nach Cache-Tag (doc/eng-us/headless/cache.md)  
> die Gruppe mailpreferences: die E-Mail-Einstellungen und die Einwilligung einer Person (doc/eng-us/headless/mail-preferences.md)  
> die Gruppe bookmarks: die Lesezeichen des angemeldeten Benutzers auf Inhalte und ihre Ordner (doc/eng-us/headless/bookmarks.md)  
> die Gruppe community: Kommentare, Bewertungen mit Sternen, Umfrageergebnisse (doc/eng-us/headless/community.md)  
> die Gruppe feeds: die RSS-Exporte als JSON Feed 1.1 (doc/eng-us/headless/feeds.md)  
> die Gruppe migration: der Zustand der Migrationen, die GraphQL-Felder migrationStatus, migrations, migrationRuns und  
> migrationRun unverändert übernommen (doc/eng-us/headless/bulk-and-jobs.md)  
> die Gruppe export: Inhalte als PDF, ein Hintergrundjob mit einem signierten Download (doc/eng-us/headless/pdf-export.md)  
> die Gruppe editorial: Versionen, Entwürfe, Unterschiede, der Zeitplan, der Posteingang der Zusammenarbeit und Freigaben  
> (doc/eng-us/headless/versions-and-editorial.md)  
> die Gruppe notifications: die Benutzerbenachrichtigungen des Anfragenden (doc/eng-us/headless/notifications.md)  
> die Gruppe links: die externen Links der Inhalte, defekt oder nicht, und wo sie verwendet werden (url/\*; doc/eng-us/headless/links.md)  
> die Gruppe roles: Rollen mit ihren Richtlinien und Beschränkungen und wem jede zugewiesen ist; nur lesend (role/\*;  
> doc/eng-us/headless/roles.md)  
> die Gruppe urlaliases: die generierten und eigenen Aliase eines Knotens und die URL-Wildcards, gelesen und verwaltet wie auf den Seiten  
> der URL-Aliase (content/urltranslator; doc/eng-us/headless/url-aliases.md)  
> die Gruppe contentclasses: die Klassendefinitionen, wie die Klassenseiten sie zeigen: Gruppen, Muster, Standardsortierung,  
> Übersetzungen, Objektanzahlen, jede Attributdefinition; nur lesend (class/\*; doc/eng-us/headless/content-classes.md)  
> die Gruppe users: das Verzeichnis der Benutzerkonten für Administratoren, wie die Seite Check user accounts sie auflistet: Zustand,  
> letzte Anmeldung, Gruppen, Rollen und Rollenzuweisungen, die Benutzergruppen; nur lesend (user/hygiene; E-Mail-Adressen nur mit  
> role/assign; doc/eng-us/headless/users.md)  
> die Gruppe workflows: Workflows mit ihren Ereignissen und Auslösern, die Workflow-Prozesse und worauf jeder wartet, einen wartenden  
> abbrechen (workflow/\*, Auslöser trigger/\*; doc/eng-us/headless/workflows.md)  
> die Gruppe collaboration: die Zusammenarbeitsgruppen des Anfragenden, die Elemente darin mit Zustand und Lesestatus, ein Element  
> mit seinen Teilnehmern und Nachrichten; Gruppen verwaltet, Elemente abgelegt, Nachrichten hinzugefügt, Elemente als gelesen markiert, wie die  
> Seiten der Zusammenarbeit es tun (collaboration/\*; doc/eng-us/headless/collaboration.md)  

Standard: eine Liste mit 36: `expApiEzjscoreBridge`, `expApiHealthOperations`, `expApiTronOperations`, `expApiSearchOperations`, `expApiMediaOperations`, `expApiI18nOperations`, `expApiSeoOperations`, `expApiViewOperations`, `expApiWebhookOperations`, `expApiAccountOperations`, `expApiSiteOperations`, `expApiAuditOperations` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
# ein leeres "ProviderList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ProviderList[]
ProviderList[]=expApiEzjscoreBridge
ProviderList[]=expApiHealthOperations
ProviderList[]=expApiTronOperations
ProviderList[]=expApiSearchOperations
ProviderList[]=expApiMediaOperations
ProviderList[]=expApiI18nOperations
ProviderList[]=expApiSeoOperations
ProviderList[]=expApiViewOperations
ProviderList[]=expApiWebhookOperations
ProviderList[]=expApiAccountOperations
ProviderList[]=expApiSiteOperations
ProviderList[]=expApiAuditOperations
ProviderList[]=expApiAnalyticsOperations
ProviderList[]=expApiBulkOperations
ProviderList[]=expApiEventOperations
ProviderList[]=expApiFormOperations
ProviderList[]=expApiCommerceOperations
ProviderList[]=expApiAccessOperations
ProviderList[]=expApiNavigationOperations
ProviderList[]=expApiObjectOperations
# ... 16 weitere in der ausgelieferten Datei
*/ ?>
```

## EnabledSetList

> Die eingeschalteten Gruppen, nach Namen (standardmäßig keine: jede Gruppe ist aus). Die Gruppe operations (die Liste dessen, was eine Anfrage  
> aufrufen darf, /api/content/v1/operations) kommt mit der ersten. Beispiel: EnabledSetList\[\]=health  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
# ein leeres "EnabledSetList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
EnabledSetList[]
*/ ?>
```

## ValidateAnswers

> enabled: jede Antwort gegen das Ausgabeschema ihrer Operation prüfen und mit 500 contract\_violation antworten, wenn sie  
> nicht passt (für Entwicklung und Tests; kostet Zeit). disabled (der Standard): Antworten werden nicht geprüft.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
ValidateAnswers=disabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
