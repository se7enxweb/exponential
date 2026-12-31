# Die Erweiterungsoberfläche

Lesen Sie diese Seite, wenn Sie alles in einer Exponential-Installation sehen möchten, was sich erweitern oder ersetzen
lässt: jede Einstellung, die eine Klasse nennt, jede Stelle, an der der Kernel nach Dateien sucht, die Schnittstellen,
Module, Views, Richtlinienfunktionen, Template-Operatoren, Ereignisse, überschriebenen Templates und ersetzten
Kernel-Klassen. [Erweiterungspunkte](rad-erweiterungspunkte.md) ist die kuratierte Liste, jeder Punkt erklärt und mit
einem Werkzeug verbunden; diese Seite ist die vollständige Bestandsaufnahme.

Die Listen und Zahlen unten erzeugt der Befehl `exp:rad:survey` aus einer frischen Standardinstallation, genau so, wie
der Installer sie hinterlässt; niemand schreibt sie von Hand. Sie sind die Referenz, nicht Ihre Installation: Jede
aktive Erweiterung bringt eigene Einstellungen, Views, Templates und Registries mit, eine Installation mit mehr
Erweiterungen hat also mehr Erweiterungspunkte. So lesen Sie Ihre:

```
./console exp:rad:survey                          # die Zahlen
./console exp:rad:survey --list                   # die Zahlen und jeder Eintrag
./console exp:rad:survey --format=json            # für Programme und KI-Assistenten
./console exp:rad:survey -s <Admin-Siteaccess>    # was Setup > RAD zeigt
```

oder öffnen Sie **Setup > RAD > Übersicht der Erweiterungspunkte** (`/setup/radsurvey`) in der Administration, wo sie
sich durchsuchen lässt. Seite und Befehl zählen mit demselben Code. Welche Erweiterungen aktiv sind, hängt vom
Siteaccess ab; vergleichen Sie also Zahlen desselben Siteaccess. Die Referenz ist der Siteaccess der Administration.
Auch Inhalte zählen ein wenig mit: Jede Gruppe von Objektzuständen fügt jeder Funktion, die sich nach Zuständen
einschränken lässt, eine Richtlinien-Einschränkung hinzu.

<!-- generated: exp:rad:survey numbers (start) -->

## Erweiterungspunkte in Zahlen

**7.405 Erweiterungspunkte** in einer frischen Standardinstallation von Exponential 6.0.15, gemessen am 30. Dezember 2026 (Siteaccess `admin`, Datenbank SQLite).
Die Gesamtzahl ist die Summe der Gruppen unten. Jeder Eintrag gehört zu einer Gruppe und wird einmal addiert; eine Gruppe, die nur Einträge einer anderen wiederholt, wird nicht addiert.

| Gruppe | Anzahl |
| --- | --- |
| Einstellungen, die eine Klasse nennen | 1.454 |
| Stellen, an denen der Kernel sucht | 331 |
| Schnittstellen und abstrakte Klassen | 151 |
| Modul-Views | 677 |
| Richtlinien-Einschränkungen | 182 |
| Template-Operatoren und -Funktionen | 517 |
| Ereignisse | 68 |
| Template-Overrides | 127 |
| ersetzte Kernel-Klassen | 0 |
| Befehle, Cronjob-Teile und Views als Klassen | 784 |
| Registry-Einträge, die keine Klasse nennen | 3.114 |
| **Gesamtzahl** | **7.405** |

Von diesen Wegen, das System zu erweitern, sind **81 einzeln erklärt**, auf der Seite [Erweiterungspunkte](rad-erweiterungspunkte.md) und unter **Setup > RAD**; **74 haben ein Werkzeug**, das den Code schreibt.

Jede Installation hat ihre eigenen Zahlen: Jede Erweiterung bringt Einstellungen, Views und Templates mit. Die Seite jeder Installation zählt sie live. Lesen Sie Ihre mit `./console exp:rad:survey` oder unter **Setup > RAD** (`/setup/rad`) in der Administration.

Dieselben Zahlen für Programme und KI-Assistenten: [`share/extension-points.json`](https://raw.githubusercontent.com/se7enxweb/exponential/main/share/extension-points.json).

Ebenfalls gezählt, **nicht zur Gesamtzahl addiert**:

| Zahl | Anzahl |
| --- | --- |
| gelesene INI-Dateien | 632 |
| Einstellungen, deren Wert ein Alias ist, enthalten in den Einstellungen, die eine Klasse nennen | 132 |
| Einstellungen, deren Wert wie eine Klasse aussieht und keine ist, enthalten in den Einstellungen, die eine Klasse nennen | 2 |
| Schnittstellen und abstrakte Klassen, die etwas implementiert, enthalten in den Schnittstellen und abstrakten Klassen | 114 |
| Module | 96 |
| Richtlinienfunktionen | 331 |
| Template-Operatoren, enthalten in den Template-Operatoren und -Funktionen | 467 |
| Template-Funktionen, enthalten in den Template-Operatoren und -Funktionen | 50 |
| Befehle, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen | 231 |
| Cronjob-Teile, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen | 54 |
| Views, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen | 499 |
| Aktionen von exp:ini, enthalten in den Einstellungen, die eine Klasse nennen | 13 |
| Scope-Provider von exp:ini, enthalten in den Einstellungen, die eine Klasse nennen | 2 |
| Typen von Inhalts-Jobs, enthalten in den Einstellungen, die eine Klasse nennen | 18 |
| Einträge aller Registries: in der Gesamtzahl als Einstellungen oder als Registry-Einträge, oder nur aufgeführt | 3.592 |
| in rad.ini deklarierte Registries | 37 |
| Quellen, die Registries deklarieren (der Kernel und Erweiterungen) | 5 |
| Einträge der in rad.ini deklarierten Registries, enthalten in den Einträgen aller Registries | 2.225 |
| Registry-Einträge, die auf eine nicht aktive Erweiterung warten | 8 |
| Registry-Einträge, die nicht funktionieren können | 0 |

<!-- generated: exp:rad:survey numbers (end) -->

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | Die Übersicht der Erweiterungspunkte (`setup/radsurvey`) liest die Installation und führt jeden Erweiterungspunkt auf, den sie findet. |
| Wer betroffen ist | Niemand muss etwas ändern. Vor einem Upgrade zeigt der letzte Abschnitt der Übersicht, **Vollständig ersetzte Kernel-Klassen**, die Kernel-Klassen, die eine Erweiterung ersetzt: Dort sollten Sie zuerst nachsehen, wenn eine Änderung am Kernel keine Wirkung zu haben scheint. |
| Wie Sie es prüfen | Führen Sie `./console exp:rad:survey` aus, oder öffnen Sie **Setup > RAD > Übersicht der Erweiterungspunkte** in der Administration. |
| Wie Sie es beheben | Ersetzen Sie ein Override einer Kernel-Klasse durch einen registrierten Erweiterungspunkt, wo es einen gibt ([Erweiterungspunkte](rad-erweiterungspunkte.md)). |

## Wie die Punkte gezählt werden

Die Gesamtzahl ist die Summe der Gruppen in der Tabelle oben, und ein Eintrag wird nur in einer Gruppe gezählt. Wo eine Gruppe
dieselbe Zeile der Einstellungen liest wie eine andere, wird sie dort gezählt und hier nicht addiert: Ein
Registry-Eintrag, der eine Klasse nennt, ist bereits eine Einstellung, die eine Klasse nennt.

Gezählt wird eine *Stelle zum Andocken*, nicht eine Klasse. Eine Seite der Administration sind deshalb zwei Punkte: die
Modul-View, deren Adresse eine Erweiterung mit einem Modul gleichen Namens übernehmen kann, und die Klasse, die sie
ausführt und die eine eigene Klasse ersetzen kann.

Eine Zahl ist kein Versprechen, dass es sich lohnt, alle zu erweitern. Sie ist ein Versprechen, dass keiner fehlt, weil
niemand mehr an ihn dachte.

## Einstellungen, die eine Klasse nennen

Ändern Sie eine davon, und etwas anderes antwortet stattdessen.

Mehrere dieser Einstellungen nehmen einen Alias statt einer Klasse, und die beiden lassen sich nicht an der Einstellung
unterscheiden - nur am Wert. Jede Klasse in diesem System hat irgendwo einen Großbuchstaben, und jeder Alias ist ein
kleingeschriebenes Wort; ein kleingeschriebener Wert, der keine Klasse nennt, ist also ein *Alias*, der seine Arbeit
tut. Eine als **nicht deklariert** markierte Zeile hat die Form einer Klasse und ist keine, was einen Blick wert ist.

<!-- generated: exp:rad:survey settings (start) -->

### admininterface.ini (7)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `ezbirthday` | `extension/birthday/datatypes/ezbirthday/ezbirthday.php` |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `sckenhancedselection` | `extension/enhancedselection2/classes/sckenhancedselection.php` |
| `ContentEditAttributeSettings` | `CompactDatatypes[]` | `ezprice` | `kernel/classes/datatypes/ezprice/ezprice.php` |
| `WindowControlsSettings` | `AdditionalTabs[]` | `eztags` | `extension/eztags/datatypes/eztags/eztags.php` |

### appstore.ini (5)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Install` | `KeepInstalled[]` | `expqueue` | `extension/expqueue/classes/expqueue.php` |
| `Install` | `LocalEngine` | `fpm` | *Alias* |
| `SourceTypes` | `Types[apps]` | `expAppStoreClientAppsSource` | `extension/exp_app_store/classes/expappstoreclientappssource.php` |
| `SourceTypes` | `Types[composer]` | `expAppStoreComposerRepositorySource` | `extension/exp_app_store/classes/expappstorecomposerrepositorysource.php` |
| `SourceTypes` | `Types[packagist]` | `expAppStorePackagistSource` | `extension/exp_app_store/classes/expappstorepackagistsource.php` |

### audit.ini (26)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AuditAlertSettings` | `RuleClasses[match]` | `expAuditMatchRule` | `kernel/classes/audit/alerts/expauditmatchrule.php` |
| `AuditAlertSettings` | `RuleClasses[schedule]` | `expAuditScheduleRule` | `kernel/classes/audit/alerts/expauditschedulerule.php` |
| `AuditAlertSettings` | `RuleClasses[threshold]` | `expAuditThresholdRule` | `kernel/classes/audit/alerts/expauditthresholdrule.php` |
| `AuditArchiveSettings` | `FormatHandlers[bzip2]` | `expAuditBzip2Format` | `kernel/classes/audit/format/expauditbzip2format.php` |
| `AuditArchiveSettings` | `FormatHandlers[gzip]` | `expAuditGzipFormat` | `kernel/classes/audit/format/expauditgzipformat.php` |
| `AuditArchiveSettings` | `FormatHandlers[xz]` | `expAuditXzFormat` | `kernel/classes/audit/format/expauditxzformat.php` |
| `AuditArchiveSettings` | `FormatHandlers[zip]` | `expAuditZipFormat` | `kernel/classes/audit/format/expauditzipformat.php` |
| `AuditArchiveSettings` | `FormatHandlers[zstd]` | `expAuditZstdFormat` | `kernel/classes/audit/format/expauditzstdformat.php` |
| `AuditEventSettings` | `Branches[cjw_newsletter]` | `cjwNewsletterAuditBranch` | `extension/cjw_newsletter/classes/cjwnewsletterauditbranch.php` |
| `AuditEventSettings` | `Branches[expai]` | `expAiAuditBranch` | `extension/expai/classes/audit/expaiauditbranch.php` |
| `AuditEventSettings` | `Branches[expchangeclass]` | `expChangeClassAuditBranch` | `extension/expchangeclass/classes/expchangeclassauditbranch.php` |
| `AuditEventSettings` | `Branches[explayouts]` | `expLayoutsAuditBranch` | `extension/explayouts/classes/explayoutsauditbranch.php` |
| `AuditEventSettings` | `Branches[explayouts_core]` | `expLayoutsCoreAuditBranch` | `extension/explayouts_core/classes/explayoutscoreauditbranch.php` |
| `AuditEventSettings` | `Branches[expqueue]` | `expQueueAuditBranch` | `extension/expqueue/classes/expqueueauditbranch.php` |
| `AuditEventSettings` | `Branches[expservices]` | `expServicesAuditBranch` | `extension/expservices/classes/expservicesauditbranch.php` |
| `AuditEventSettings` | `Branches[expwt]` | `expwtAuditBranch` | `extension/expwt/classes/expwtauditbranch.php` |
| `AuditEventSettings` | `Branches[ezoe]` | `expOEAuditBranch` | `extension/ezoe/classes/expoeauditbranch.php` |
| `AuditEventSettings` | `Branches[ezownerchange]` | `expOwnerChangeAuditBranch` | `extension/ezownerchange/classes/expownerchangeauditbranch.php` |
| `AuditEventSettings` | `Branches[git_manager]` | `gitManagerAuditBranch` | `extension/git_manager/classes/gitmanagerauditbranch.php` |
| `AuditEventSettings` | `Branches[sqliimport]` | `expImportAuditBranch` | `extension/sqliimport/classes/exp/expimportauditbranch.php` |
| `AuditSinkSettings` | `SinkClasses[mail]` | `expAuditMailSink` | `kernel/classes/audit/sinks/expauditmailsink.php` |
| `AuditSinkSettings` | `SinkClasses[syslog]` | `expAuditSyslogSink` | `kernel/classes/audit/sinks/expauditsyslogsink.php` |
| `AuditSinkSettings` | `SinkClasses[useraudit]` | `expAuditUserAuditSink` | `kernel/classes/audit/sinks/expaudituserauditsink.php` |
| `AuditSinkSettings` | `SinkClasses[webhook]` | `expAuditWebhookSink` | `kernel/classes/audit/sinks/expauditwebhooksink.php` |
| `AuditSink_syslog` | `Transport` | `local` | *Alias* |
| `AuditSourceSettings` | `Sources[expai]` | `expAiAuditSource` | `extension/expai/classes/audit/expaiauditsource.php` |

### binaryfile.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `HandlerSettings` | `MetaDataExtractor[application/msword]` | `ezword` | *Alias* |
| `HandlerSettings` | `MetaDataExtractor[application/pdf]` | `ezpdf` | `lib/ezpdf/classes/ezpdf.php` |
| `HandlerSettings` | `MetaDataExtractor[text/plain]` | `ezplaintext` | *Alias* |

### block.ini (4)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Dynamic3Items` | `FetchClass` | `eZFlowLatestObjects` | `extension/ezflow/classes/fetches/ezflowlatestobjects.php` |
| `Keyword` | `FetchClass` | `eZFlowKeywordsFetch` | `extension/ezflow/classes/fetches/ezflowkeywordsfetch.php` |
| `LatestContent` | `FetchClass` | `eZFlowLatestContent` | `extension/ezflow/classes/fetches/ezflowlatestcontent.php` |
| `MultimediaCarousel` | `FetchClass` | `eZFlowMCFetch` | `extension/ezflow/classes/fetches/ezflowmcfetch.php` |

### bookmark.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BookmarkTypeSettings` | `TypeClass[search]` | `expBookmarkTypeSearch` | `kernel/classes/expbookmarktypesearch.php` |

### changeclass.ini (6)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `General` | `UnsupportedDataTypeArray[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `ezobjectrelationlist` | `Class` | `expChangeClassConverters` | `extension/expchangeclass/classes/converters.php` |
| `ezstring` | `Class` | `expChangeClassConverters` | `extension/expchangeclass/classes/converters.php` |
| `ezstring` | `SupportedDestination[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `eztext` | `Class` | `expChangeClassConverters` | `extension/expchangeclass/classes/converters.php` |
| `eztext` | `SupportedDestination[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |

### cie.ini (4)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CieSettings` | `ExportOutputFormatHandlers[cp1252]` | `bccieExportFormatOutputHandlerCP1252` | `extension/bccie/classes/exportFormatOutputHandlers/bccieExportFormatOutputHandlerCP1252.php` |
| `CieSettings` | `ExportOutputFormatHandlers[utf16le]` | `bccieExportFormatOutputHandlerUtf16Le` | `extension/bccie/classes/exportFormatOutputHandlers/bccieExportFormatOutputHandlerUtf16Le.php` |
| `CieSettings` | `ExportOutputFormatHandlers[utf8]` | `bccieExportFormatOutputHandlerUtf8` | `extension/bccie/classes/exportFormatOutputHandlers/bccieExportFormatOutputHandlerUtf8.php` |
| `CieSettings` | `ExportOutputFormatHandlers[utf8bom]` | `bccieExportFormatOutputHandlerUtf8Bom` | `extension/bccie/classes/exportFormatOutputHandlers/bccieExportFormatOutputHandlerUtf8Bom.php` |

### cjw_newsletter.ini (21)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ApprovalSettings` | `CollaborationHandler` | `cjwnewsletterapproval` | `extension/cjw_newsletter/classes/editorial/cjwnewsletterapproval.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterDeliverabilityHooks` | `extension/cjw_newsletter/classes/deliverability/cjwnewsletterdeliverabilityhooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterEditorialHooks` | `extension/cjw_newsletter/classes/editorial/cjwnewslettereditorialhooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterRenderingHooks` | `extension/cjw_newsletter/classes/rendering/cjwnewsletterrenderinghooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterStatisticsHooks` | `extension/cjw_newsletter/classes/statistics/cjwnewsletterstatisticshooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterSmsHooks` | `extension/cjw_newsletter/classes/sms/cjwnewslettersmshooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterImportExportHooks` | `extension/cjw_newsletter/classes/importexport/cjwnewsletterimportexporthooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterSegmentHooks` | `extension/cjw_newsletter/classes/segments/cjwnewslettersegmenthooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterSeriesHooks` | `extension/cjw_newsletter/classes/series/cjwnewsletterserieshooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterQueueDeliveryHooks` | `extension/cjw_newsletter/classes/queue/cjwnewsletterqueuedeliveryhooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterGraphQLHooks` | `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlhooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterAiAssistHooks` | `extension/cjw_newsletter/classes/aiassist/cjwnewsletteraiassisthooks.php` |
| `ExtensionPointSettings` | `Handlers[]` | `CjwNewsletterLayoutHooks` | `extension/cjw_newsletter/classes/layout/cjwnewsletterlayouthooks.php` |
| `NewsletterFilterSettings` | `AvailableFilterTypeClassArray[]` | `CjwNewsletterFilterTypeSalutation` | `extension/cjw_newsletter/classes/filtertypes/cjwnewsletterfiltertypesalutation.php` |
| `NewsletterFilterSettings` | `AvailableFilterTypeClassArray[]` | `CjwNewsletterFilterTypeEmail` | `extension/cjw_newsletter/classes/filtertypes/cjwnewsletterfiltertypeemail.php` |
| `ScheduleSettings` | `ConditionHandlers[]` | `CjwNewsletterScheduleConditionNewArticles` | `extension/cjw_newsletter/classes/editorial/cjwnewsletterscheduleconditionnewarticles.php` |
| `SmsSettings` | `ThrottleTransport` | `sms` | *Alias* |
| `SmsSettings` | `Transport` | `file` | *Alias* |
| `SmsTransport_file` | `Class` | `CjwNewsletterSmsTransportFile` | `extension/cjw_newsletter/classes/sms/cjwnewslettersmstransportfile.php` |
| `SmsTransport_http` | `Class` | `CjwNewsletterSmsTransportHttp` | `extension/cjw_newsletter/classes/sms/cjwnewslettersmstransporthttp.php` |
| `SmsTransport_twilio` | `Class` | `CjwNewsletterSmsTransportTwilio` | `extension/cjw_newsletter/classes/sms/cjwnewslettersmstransporttwilio.php` |

### collaboration.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `HandlerSettings` | `Active[]` | `cjwnewsletterapproval` | `extension/cjw_newsletter/classes/editorial/cjwnewsletterapproval.php` |

### content.ini (62)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ContentJobSettings` | `JobTypes[addlocation]` | `expContentJobAddLocation` | `kernel/classes/contentjob/expcontentjobaddlocation.php` |
| `ContentJobSettings` | `JobTypes[auditexport]` | `expContentJobAuditExport` | `kernel/classes/contentjob/expcontentjobauditexport.php` |
| `ContentJobSettings` | `JobTypes[changeclass]` | `expChangeClassJob` | `extension/expchangeclass/classes/expchangeclassjob.php` |
| `ContentJobSettings` | `JobTypes[contentexport]` | `expContentJobContentExport` | `kernel/classes/contentjob/expcontentjobcontentexport.php` |
| `ContentJobSettings` | `JobTypes[contentimport]` | `expContentJobContentImport` | `kernel/classes/contentjob/expcontentjobcontentimport.php` |
| `ContentJobSettings` | `JobTypes[copy]` | `expContentJobCopySubtree` | `kernel/classes/contentjob/expcontentjobcopysubtree.php` |
| `ContentJobSettings` | `JobTypes[helpmanuals]` | `expContentJobHelpManuals` | `kernel/classes/contentjob/expcontentjobhelpmanuals.php` |
| `ContentJobSettings` | `JobTypes[hide]` | `expContentJobHideSubtree` | `kernel/classes/contentjob/expcontentjobhidesubtree.php` |
| `ContentJobSettings` | `JobTypes[moderation]` | `expContentJobModeration` | `kernel/classes/contentjob/expcontentjobmoderation.php` |
| `ContentJobSettings` | `JobTypes[move]` | `expContentJobMoveSubtree` | `kernel/classes/contentjob/expcontentjobmovesubtree.php` |
| `ContentJobSettings` | `JobTypes[packageinstall]` | `expContentJobPackageInstall` | `kernel/classes/contentjob/expcontentjobpackageinstall.php` |
| `ContentJobSettings` | `JobTypes[pdfexport]` | `expContentJobPdfExport` | `kernel/classes/contentjob/expcontentjobpdfexport.php` |
| `ContentJobSettings` | `JobTypes[remove]` | `expContentJobRemoveSubtree` | `kernel/classes/contentjob/expcontentjobremovesubtree.php` |
| `ContentJobSettings` | `JobTypes[removelocation]` | `expContentJobRemoveLocation` | `kernel/classes/contentjob/expcontentjobremovelocation.php` |
| `ContentJobSettings` | `JobTypes[reveal]` | `expContentJobRevealSubtree` | `kernel/classes/contentjob/expcontentjobrevealsubtree.php` |
| `ContentJobSettings` | `JobTypes[section]` | `expContentJobSectionSubtree` | `kernel/classes/contentjob/expcontentjobsectionsubtree.php` |
| `ContentJobSettings` | `JobTypes[state]` | `expContentJobStateSubtree` | `kernel/classes/contentjob/expcontentjobstatesubtree.php` |
| `ContentJobSettings` | `JobTypes[transfer]` | `expContentJobTransfer` | `kernel/classes/contentjob/expcontentjobtransfer.php` |
| `CustomTagSettings` | `ConsentHandlers[embed]` | `expCustomTagConsentEmbed` | `kernel/classes/customtags/expcustomtagconsentembed.php` |
| `CustomTagSettings` | `ConsentHandlers[frame]` | `expCustomTagConsentFrame` | `kernel/classes/customtags/expcustomtagconsentframe.php` |
| `CustomTagSettings` | `ConsentHandlers[map]` | `expCustomTagConsentMap` | `kernel/classes/customtags/expcustomtagconsentmap.php` |
| `CustomTagSettings` | `ConsentHandlers[route]` | `expCustomTagConsentRoute` | `kernel/classes/customtags/expcustomtagconsentroute.php` |
| `CustomTagSettings` | `ConsentHandlers[street_view]` | `expCustomTagConsentStreetView` | `kernel/classes/customtags/expcustomtagconsentstreetview.php` |
| `CustomTagSettings` | `ConsentHandlers[video]` | `expCustomTagConsentVideo` | `kernel/classes/customtags/expcustomtagconsentvideo.php` |
| `CustomTagSettings` | `ConsentHandlers[weather]` | `expCustomTagConsentWeather` | `kernel/classes/customtags/expcustomtagconsentweather.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezenum` | `kernel/classes/datatypes/ezenum/ezenum.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezauthor` | `kernel/classes/datatypes/ezauthor/ezauthor.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezoption` | `kernel/classes/datatypes/ezoption/ezoption.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezmultioption` | `kernel/classes/datatypes/ezmultioption/ezmultioption.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezmultioption2` | `kernel/classes/datatypes/ezmultioption2/ezmultioption2.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezrangeoption` | `kernel/classes/datatypes/ezrangeoption/ezrangeoption.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezprice` | `kernel/classes/datatypes/ezprice/ezprice.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezmultiprice` | `kernel/classes/datatypes/ezmultiprice/ezmultiprice.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezmatrix` | `kernel/classes/datatypes/ezmatrix/ezmatrix.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezpackage` | `kernel/classes/ezpackage.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezproductcategory` | `kernel/classes/ezproductcategory.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezbirthday` | `extension/birthday/datatypes/ezbirthday/ezbirthday.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `cjwnewsletterlist` | `extension/cjw_newsletter/classes/cjwnewsletterlist.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `cjwnewsletteredition` | `extension/cjw_newsletter/classes/cjwnewsletteredition.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `cjwnewslettersubscription` | `extension/cjw_newsletter/classes/cjwnewslettersubscription.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `cjwnewsletterlistvirtual` | `extension/cjw_newsletter/classes/cjwnewsletterlistvirtual.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `sckenhancedselection` | `extension/enhancedselection2/classes/sckenhancedselection.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezpage` | `extension/ezflow/classes/ezpage.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezgmaplocation` | `extension/ezgmaplocation/classes/ezgmaplocation.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `ezpaex` | `extension/ezmbpaex/classes/ezpaex.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `eztags` | `extension/eztags/datatypes/eztags/eztags.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `sevenxauthentication2fa` | `extension/sevenx_authentication_2fa/classes/sevenxauthentication2fa.php` |
| `DataTypeSettings` | `AvailableDataTypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `DataTypeSettings` | `UserDataTypes[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `PublishingSettings` | `AsynchronousPublishingQueueReader` | `ezpContentPublishingQueue` | `kernel/private/classes/ezpcontentpublishingqueue.php` |
| `ReverseRelationSettings` | `ProviderClassList[]` | `expLayoutsReverseRelationProvider` | `extension/explayouts/classes/explayoutsreverserelationprovider.php` |
| `TestingSettings` | `MultivariateTestingHandlerClass` | `ezpMultivariateTestHandler` | `kernel/private/classes/ezpmultivariatetesthandler.php` |
| `table_of_contents` | `DataProvider` | `expCustomTagHeadings` | `kernel/classes/customtags/expcustomtagheadings.php` |

### contentcheck.ini (6)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BrokenRelationsSettings` | `XmlDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `MissingFileSettings` | `Handlers[ezbinaryfile]` | `expContentCheckFileTable` | `kernel/classes/contentcheck/expcontentcheckfiletable.php` |
| `MissingFileSettings` | `Handlers[ezimage]` | `expContentCheckFileImage` | `kernel/classes/contentcheck/expcontentcheckfileimage.php` |
| `MissingFileSettings` | `Handlers[ezmedia]` | `expContentCheckFileTable` | `kernel/classes/contentcheck/expcontentcheckfiletable.php` |
| `MissingFileSettings` | `Tables[ezbinaryfile]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `MissingFileSettings` | `Tables[ezmedia]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |

### cronjob.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CronjobSettings` | `LockHandler` | `mutex` | *Alias* |
| `CrontabSettings` | `AdminParts[]` | `expqueue` | `extension/expqueue/classes/expqueue.php` |
| `CrontabSettings` | `Parts[]` | `expqueue` | `extension/expqueue/classes/expqueue.php` |

### csv.ini (45)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `General` | `ExportableDatatypes[]` | `ezbirthday` | `extension/birthday/datatypes/ezbirthday/ezbirthday.php` |
| `General` | `ExportableDatatypes[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `General` | `ExportableDatatypes[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `General` | `ExportableDatatypes[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `General` | `ExportableDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `General` | `ExportableDatatypes[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `General` | `ExportableDatatypes[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `General` | `ExportableDatatypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `General` | `ExportableDatatypes[]` | `eztags` | `extension/eztags/datatypes/eztags/eztags.php` |
| `General` | `ExportableDatatypes[]` | `ezenum` | `kernel/classes/datatypes/ezenum/ezenum.php` |
| `General` | `ExportableDatatypes[]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |
| `General` | `ExportableDatatypes[]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `General` | `ExportableDatatypes[]` | `ezmatrix` | `kernel/classes/datatypes/ezmatrix/ezmatrix.php` |
| `General` | `ExportableDatatypes[]` | `ezprice` | `kernel/classes/datatypes/ezprice/ezprice.php` |
| `General` | `ExportableDatatypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `ezbinaryfile` | `HandlerClass` | `XroweZBinaryfileExportHandler` | `extension/xrowextract/classes/parsers/xrowezbinaryfilehandler.php` |
| `ezbirthday` | `HandlerClass` | `eZBirthdayCsvHandler` | `extension/birthday/classes/parsers/ezbirthdaycsvhandler.php` |
| `ezboolean` | `HandlerClass` | `XroweZBooleanHandler` | `extension/xrowextract/classes/parsers/xrowezbooleanhandler.php` |
| `ezcountry` | `HandlerClass` | `XroweZSelectionHandler` | `extension/xrowextract/classes/parsers/xrowezselectionhandler.php` |
| `ezdate` | `HandlerClass` | `XroweZDateHandler` | `extension/xrowextract/classes/parsers/xrowezdatehandler.php` |
| `ezdatetime` | `HandlerClass` | `XroweZDateTimeHandler` | `extension/xrowextract/classes/parsers/xrowezdatetimehandler.php` |
| `ezemail` | `HandlerClass` | `XroweZEmailHandler` | `extension/xrowextract/classes/parsers/xrowezemailhandler.php` |
| `ezenhancedobjectrelation` | `HandlerClass` | `XroweZenhancedobjectrelationHandler` | `extension/xrowextract/classes/parsers/xrowezenhancedobjectrelationhandler.php` |
| `ezenhancedselection` | `HandlerClass` | `XroweZStringHandler` | `extension/xrowextract/classes/parsers/xrowezstringhandler.php` |
| `ezenum` | `HandlerClass` | `XroweZEnumHandler` | `extension/xrowextract/classes/parsers/xrowezenumhandler.php` |
| `ezfloat` | `HandlerClass` | `XroweZFloatHandler` | `extension/xrowextract/classes/parsers/xrowezfloathandler.php` |
| `ezidentifier` | `HandlerClass` | `XroweZIdentifierHandler` | `extension/xrowextract/classes/parsers/xrowezidentifierhandler.php` |
| `ezimage` | `HandlerClass` | `XroweZImageExportHandler` | `extension/xrowextract/classes/parsers/xrowezimagehandler.php` |
| `ezinteger` | `HandlerClass` | `XroweZIntegerHandler` | `extension/xrowextract/classes/parsers/xrowezintegerhandler.php` |
| `ezkeyword` | `HandlerClass` | `XroweZKeywordHandler` | `extension/xrowextract/classes/parsers/xrowezkeywordhandler.php` |
| `ezmatrix` | `HandlerClass` | `XroweZMatrixExportHandler` | `extension/xrowextract/classes/parsers/xrowezmatrixhandler.php` |
| `ezmedia` | `HandlerClass` | `XroweZMediaExportHandler` | `extension/xrowextract/classes/parsers/xrowezmediahandler.php` |
| `ezobjectrelation` | `HandlerClass` | `XroweZObjectRelationHandler` | `extension/xrowextract/classes/parsers/xrowezobjectrelationhandler.php` |
| `ezobjectrelationlist` | `HandlerClass` | `XroweZObjectRelationListHandler` | `extension/xrowextract/classes/parsers/xrowezobjectrelationlisthandler.php` |
| `ezprice` | `HandlerClass` | `XroweZPriceHandler` | `extension/xrowextract/classes/parsers/xrowezpricehandler.php` |
| `ezselection` | `HandlerClass` | `XroweZSelectionHandler` | `extension/xrowextract/classes/parsers/xrowezselectionhandler.php` |
| `ezstring` | `HandlerClass` | `XroweZStringHandler` | `extension/xrowextract/classes/parsers/xrowezstringhandler.php` |
| `eztags` | `HandlerClass` | `XroweZKeywordHandler` | `extension/xrowextract/classes/parsers/xrowezkeywordhandler.php` |
| `eztext` | `HandlerClass` | `XroweZTextHandler` | `extension/xrowextract/classes/parsers/xroweztexthandler.php` |
| `eztime` | `HandlerClass` | `XroweZTimeHandler` | `extension/xrowextract/classes/parsers/xroweztimehandler.php` |
| `ezurl` | `HandlerClass` | `XroweZURLHandler` | `extension/xrowextract/classes/parsers/xrowezurlhandler.php` |
| `ezuser` | `HandlerClass` | `XroweZUserHandler` | `extension/xrowextract/classes/parsers/xrowezuserhandler.php` |
| `ezxmltext` | `HandlerClass` | `XroweZXMLTextHandler` | `extension/xrowextract/classes/parsers/xrowezxmltexthandler.php` |
| `hmregexpline` | `HandlerClass` | `XrowhmregexplineHandler` | `extension/xrowextract/classes/parsers/xrowhmregexplinehandler.php` |
| `xrowmetadata` | `HandlerClass` | `XrowxrowmetadataHandler` | `extension/xrowextract/classes/parsers/xrowxrowmetadatahandler.php` |

### datatype.ini (38)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CollectionSettings` | `GroupedInput[]` | `ezauthor` | `kernel/classes/datatypes/ezauthor/ezauthor.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezmatrix` | `kernel/classes/datatypes/ezmatrix/ezmatrix.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezmultioption` | `kernel/classes/datatypes/ezmultioption/ezmultioption.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezpackage` | `kernel/classes/ezpackage.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezrangeoption` | `kernel/classes/datatypes/ezrangeoption/ezrangeoption.php` |
| `CollectionSettings` | `GroupedInput[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `CollectionSettings` | `GroupedInput[]` | `ezpaex` | `extension/ezmbpaex/classes/ezpaex.php` |
| `CollectionSettings` | `GroupedInput[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `EditSettings` | `GroupedInput[]` | `ezauthor` | `kernel/classes/datatypes/ezauthor/ezauthor.php` |
| `EditSettings` | `GroupedInput[]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `EditSettings` | `GroupedInput[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `EditSettings` | `GroupedInput[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `EditSettings` | `GroupedInput[]` | `ezmatrix` | `kernel/classes/datatypes/ezmatrix/ezmatrix.php` |
| `EditSettings` | `GroupedInput[]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |
| `EditSettings` | `GroupedInput[]` | `ezoption` | `kernel/classes/datatypes/ezoption/ezoption.php` |
| `EditSettings` | `GroupedInput[]` | `ezmultioption` | `kernel/classes/datatypes/ezmultioption/ezmultioption.php` |
| `EditSettings` | `GroupedInput[]` | `ezpackage` | `kernel/classes/ezpackage.php` |
| `EditSettings` | `GroupedInput[]` | `ezrangeoption` | `kernel/classes/datatypes/ezrangeoption/ezrangeoption.php` |
| `EditSettings` | `GroupedInput[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `EditSettings` | `GroupedInput[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `EditSettings` | `GroupedInput[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `EditSettings` | `GroupedInput[]` | `ezprice` | `kernel/classes/datatypes/ezprice/ezprice.php` |
| `EditSettings` | `GroupedInput[]` | `ezgmaplocation` | `extension/ezgmaplocation/classes/ezgmaplocation.php` |
| `EditSettings` | `GroupedInput[]` | `ezpaex` | `extension/ezmbpaex/classes/ezpaex.php` |
| `EditSettings` | `GroupedInput[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `ViewSettings` | `GroupedInput[]` | `ezmultioption` | `kernel/classes/datatypes/ezmultioption/ezmultioption.php` |
| `ViewSettings` | `GroupedInput[]` | `ezoption` | `kernel/classes/datatypes/ezoption/ezoption.php` |
| `ViewSettings` | `GroupedInput[]` | `ezrangeoption` | `kernel/classes/datatypes/ezrangeoption/ezrangeoption.php` |
| `ViewSettings` | `GroupedInput[]` | `ezpackage` | `kernel/classes/ezpackage.php` |
| `ViewSettings` | `GroupedInput[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `ViewSettings` | `GroupedInput[]` | `ezpaex` | `extension/ezmbpaex/classes/ezpaex.php` |
| `ViewSettings` | `GroupedInput[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |

### dbschema.ini (25)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `SchemaSettings` | `SchemaHandlerClasses[SQLServer]` | `expSQLServerSchema` | `lib/ezdbschema/classes/expsqlserverschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[arangodb]` | `expCouchDBSchema` | `lib/ezdbschema/classes/expcouchdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[ase]` | `expASESchema` | `lib/ezdbschema/classes/expaseschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[cassandra]` | `expCassandraSchema` | `lib/ezdbschema/classes/expcassandraschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[clickhouse]` | `expClickHouseSchema` | `lib/ezdbschema/classes/expclickhouseschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[couchbase]` | `expCouchbaseSchema` | `lib/ezdbschema/classes/expcouchbaseschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[couchdb]` | `expCouchDBSchema` | `lib/ezdbschema/classes/expcouchdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[db2]` | `expDb2Schema` | `lib/ezdbschema/classes/expdb2schema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[duckdb]` | `expDuckDBSchema` | `lib/ezdbschema/classes/expduckdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[firebird]` | `expFirebirdSchema` | `lib/ezdbschema/classes/expfirebirdschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[hana]` | `expHANASchema` | `lib/ezdbschema/classes/exphanaschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[informix]` | `expInformixSchema` | `lib/ezdbschema/classes/expinformixschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[monetdb]` | `expMonetDBSchema` | `lib/ezdbschema/classes/expmonetdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[mongo]` | `expMongoSchema` | `lib/ezdbschema/classes/expmongoschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[mysql]` | `eZMysqlSchema` | `lib/ezdbschema/classes/ezmysqlschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[mysqli]` | `eZMysqlSchema` | `lib/ezdbschema/classes/ezmysqlschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[neo4j]` | `expCouchDBSchema` | `lib/ezdbschema/classes/expcouchdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[neptune]` | `expCouchDBSchema` | `lib/ezdbschema/classes/expcouchdbschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[oracle]` | `eZOracleSchema` | `extension/ezoracle/ezdb/dbms-schema/ezoracleschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[postgresql]` | `eZPgsqlSchema` | `lib/ezdbschema/classes/ezpgsqlschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[scylladb]` | `expCassandraSchema` | `lib/ezdbschema/classes/expcassandraschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[sqlite3]` | `eZSQLiteSchema` | `lib/ezdbschema/classes/ezsqliteschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[sqlite]` | `eZSQLiteSchema` | `lib/ezdbschema/classes/ezsqliteschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[sqlserver]` | `expSQLServerSchema` | `lib/ezdbschema/classes/expsqlserverschema.php` |
| `SchemaSettings` | `SchemaHandlerClasses[surrealdb]` | `expCouchDBSchema` | `lib/ezdbschema/classes/expcouchdbschema.php` |

### debugbar.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Panel_explayouts` | `Class` | `expLayoutsDebugBarPanel` | `extension/explayouts/classes/explayoutsdebugbarpanel.php` |

### encryption.ini (5)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ContentSettings` | `StringBackedDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `DriverSettings` | `DriverClass[openpgp]` | `expEncryptionOpenPGPDriver` | `kernel/classes/encryption/drivers/expencryptionopenpgpdriver.php` |
| `DriverSettings` | `DriverClass[sodium]` | `expEncryptionSodiumDriver` | `kernel/classes/encryption/drivers/expencryptionsodiumdriver.php` |
| `DriverSettings` | `DriverClass[ssh]` | `expEncryptionSSHDriver` | `kernel/classes/encryption/drivers/expencryptionsshdriver.php` |
| `DriverSettings` | `DriverClass[x509]` | `expEncryptionX509Driver` | `kernel/classes/encryption/drivers/expencryptionx509driver.php` |

### error.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ErrorSettings` | `DefaultErrorHandler` | `displayerror` | *Alias* |
| `ErrorSettings-kernel` | `ErrorHandler[1]` | `embed` | *Alias* |

### exp_oe_tiptap.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AISettings` | `Provider` | `openai-compatible` | *Alias* |

### exp_proxy_purge.ini (5)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `DriverSettings` | `Types[cloudflare]` | `expProxyPurgeCloudflareDriver` | `extension/exp_proxy_purge/classes/drivers/expproxypurgecloudflaredriver.php` |
| `DriverSettings` | `Types[http]` | `expProxyPurgeHttpDriver` | `extension/exp_proxy_purge/classes/drivers/expproxypurgehttpdriver.php` |
| `DriverSettings` | `Types[litespeed]` | `expProxyPurgeLitespeedDriver` | `extension/exp_proxy_purge/classes/drivers/expproxypurgelitespeeddriver.php` |
| `DriverSettings` | `Types[nginx]` | `expProxyPurgeNginxDriver` | `extension/exp_proxy_purge/classes/drivers/expproxypurgenginxdriver.php` |
| `DriverSettings` | `Types[varnish]` | `expProxyPurgeVarnishDriver` | `extension/exp_proxy_purge/classes/drivers/expproxypurgevarnishdriver.php` |

### expai.ini (80)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AISettings` | `Provider` | `anthropic` | *Alias* |
| `ChainSettings` | `TranslateHandler` | `expAiChainTranslateSync` | `extension/expai/classes/chain/expaichaintranslatesync.php` |
| `DiffSettings` | `FallbackSegmenter` | `expAiSegmenterGeneric` | `extension/expai/classes/diff/expaisegmentergeneric.php` |
| `DiffSettings` | `Segmenters[ezemail]` | `expAiSegmenterString` | `extension/expai/classes/diff/expaisegmenterstring.php` |
| `DiffSettings` | `Segmenters[ezisbn]` | `expAiSegmenterString` | `extension/expai/classes/diff/expaisegmenterstring.php` |
| `DiffSettings` | `Segmenters[ezkeyword]` | `expAiSegmenterKeyword` | `extension/expai/classes/diff/expaisegmenterkeyword.php` |
| `DiffSettings` | `Segmenters[ezrichtext]` | `expAiSegmenterRichText` | `extension/expai/classes/diff/expaisegmenterrichtext.php` |
| `DiffSettings` | `Segmenters[ezstring]` | `expAiSegmenterString` | `extension/expai/classes/diff/expaisegmenterstring.php` |
| `DiffSettings` | `Segmenters[eztext]` | `expAiSegmenterText` | `extension/expai/classes/diff/expaisegmentertext.php` |
| `DiffSettings` | `Segmenters[ezxmltext]` | `expAiSegmenterRichText` | `extension/expai/classes/diff/expaisegmenterrichtext.php` |
| `EditPresets` | `ImproveDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_alt_text` | `Handler` | `expAiAltTextFieldAction` | `extension/expai/classes/alttext/expaialttextfieldaction.php` |
| `FieldAction_improve_casual` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_clarify` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_expand` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_formal` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_grammar` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_shorten` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_improve_simplify` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_preset_keywords` | `Datatypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `FieldAction_preset_keywords` | `Datatypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `FieldAction_preset_keywords` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_preset_meta_description` | `Datatypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `FieldAction_preset_meta_description` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_preset_newsletter_tone` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_preset_newsletter_tone` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_preset_summary` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_preset_summary` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_preset_title` | `Datatypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |
| `FieldAction_preset_title` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_rewrite` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_rewrite` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_shorten` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_shorten` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_suggest` | `Datatypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `FieldAction_suggest` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `FieldAction_translate` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_translate` | `Handler` | `expAiTranslateFieldAction` | `extension/expai/classes/fieldactions/expaitranslatefieldaction.php` |
| `FieldAction_write` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `FieldAction_write` | `Handler` | `expAiPromptFieldAction` | `extension/expai/classes/fieldactions/expaipromptfieldaction.php` |
| `Model_huggingface.gpt-oss-120b` | `Provider` | `huggingface` | *Alias* |
| `Model_local.qwen3.5-2b` | `Provider` | `local` | *Alias* |
| `Model_local.qwen3.5-4b` | `Provider` | `local` | *Alias* |
| `Model_melious.deepseek-v4-flash-0731` | `Provider` | `melious` | *Alias* |
| `Model_melious.deepseek-v4.1-flash` | `Provider` | `melious` | *Alias* |
| `Model_melious.glm-5.3` | `Provider` | `melious` | *Alias* |
| `Model_melious.glm-5.3-flash` | `Provider` | `melious` | *Alias* |
| `Model_openrouter.gpt-oss-120b` | `Provider` | `openrouter` | *Alias* |
| `QueueSettings` | `Appliers[chain]` | `expAiChainApplier` | `extension/expai/classes/chain/expaichainapplier.php` |
| `QueueSettings` | `Appliers[expworkflow_draft]` | `expWorkflowExpAiDraftApplier` | `extension/expworkflow/classes/expworkflowexpaidraftapplier.php` |
| `QueueSettings` | `Appliers[translation_sync]` | `expAiTranslationSyncApplier` | `extension/expai/classes/diff/expaitranslationsyncapplier.php` |
| `QueueSettings` | `Appliers[vector_plan_item]` | `expAiPlanItemApplier` | `extension/expai/classes/vector/expaiplanitemapplier.php` |
| `RichTextSettings` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `SearchProvider_brave` | `Class` | `expAiWebSearchBrave` | `extension/expai/classes/web/expaiwebsearchbrave.php` |
| `SearchSettings` | `Provider` | `brave` | *Alias* |
| `ToolSettings` | `WritableDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `ToolSettings` | `WritableDatatypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `ToolSettings` | `WritableDatatypes[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `ToolSettings` | `WritableDatatypes[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `ToolSettings` | `WritableDatatypes[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `Tool_create_draft` | `Class` | `expAiToolCreateDraft` | `extension/expai/classes/tools/expaitoolcreatedraft.php` |
| `Tool_create_layout_draft` | `Class` | `expAiToolCreateLayoutDraft` | `extension/expai/classes/tools/expaitoolcreatelayoutdraft.php` |
| `Tool_get_class_definition` | `Class` | `expAiToolGetClassDefinition` | `extension/expai/classes/tools/expaitoolgetclassdefinition.php` |
| `Tool_get_layout_options` | `Class` | `expAiToolGetLayoutOptions` | `extension/expai/classes/tools/expaitoolgetlayoutoptions.php` |
| `Tool_get_node` | `Class` | `expAiToolGetNode` | `extension/expai/classes/tools/expaitoolgetnode.php` |
| `Tool_get_tree_context` | `Class` | `expAiToolGetTreeContext` | `extension/expai/classes/tools/expaitoolgettreecontext.php` |
| `Tool_list_children` | `Class` | `expAiToolListChildren` | `extension/expai/classes/tools/expaitoollistchildren.php` |
| `Tool_list_creatable_classes` | `Class` | `expAiToolListCreatableClasses` | `extension/expai/classes/tools/expaitoollistcreatableclasses.php` |
| `Tool_project_history` | `Class` | `expAiToolProjectHistory` | `extension/expai/classes/tools/expaitoolprojecthistory.php` |
| `Tool_search_content` | `Class` | `expAiToolSearchContent` | `extension/expai/classes/tools/expaitoolsearchcontent.php` |
| `Tool_update_draft` | `Class` | `expAiToolUpdateDraft` | `extension/expai/classes/tools/expaitoolupdatedraft.php` |
| `Tool_update_layout_draft` | `Class` | `expAiToolUpdateLayoutDraft` | `extension/expai/classes/tools/expaitoolupdatelayoutdraft.php` |
| `Tool_web_fetch` | `Class` | `expAiToolWebFetch` | `extension/expai/classes/tools/expaitoolwebfetch.php` |
| `Tool_web_search` | `Class` | `expAiToolWebSearch` | `extension/expai/classes/tools/expaitoolwebsearch.php` |
| `TranslationProvider_deepl` | `Class` | `expAiTranslationProviderDeepl` | `extension/expai/classes/translation/expaitranslationproviderdeepl.php` |
| `TranslationProvider_libretranslate` | `Class` | `expAiTranslationProviderLibreTranslate` | `extension/expai/classes/translation/expaitranslationproviderlibretranslate.php` |
| `TranslationProvider_llm` | `Class` | `expAiTranslationProviderLlm` | `extension/expai/classes/translation/expaitranslationproviderllm.php` |
| `TranslationSettings` | `Provider` | `llm` | *Alias* |
| `TranslationSync` | `Datatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `TranslationSync` | `Datatypes[]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |

### exphelp.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ContextHelp` | `Providers[]` | `expHelpContentProvider` | `kernel/classes/help/content/exphelpcontentprovider.php` |
| `HelpSettings` | `CacheDir` | `exphelp` | `kernel/classes/help/exphelp.php` |

### explayouts.ini (85)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BlockDefinition_about` | `Handler` | `expLayoutsComponentBlockHandler` | `extension/explayouts/classes/explayoutscomponentblockhandler.php` |
| `BlockDefinition_accordion` | `Handler` | `expLayoutsAccordionBlockHandler` | `extension/explayouts/classes/explayoutsaccordionblockhandler.php` |
| `BlockDefinition_admin_bookmarks` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_breadcrumb` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_clear_cache` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_content_tree` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_current_user` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_debug_area` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_footer` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_left_menu` | `Handler` | `expLayoutsAdminLeftMenuBlockHandler` | `extension/explayouts/classes/explayoutsadminleftmenublockhandler.php` |
| `BlockDefinition_admin_logo` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_menu_button` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_module_result` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_overlay` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_popup_menu` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_preferences` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_quick_settings` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_search` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_sidebar_controls` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_sidebar_toggles` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_tab_menu` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_theme_switch` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_toolbar_developer` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_toolbar_right` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_admin_ui_switch` | `Handler` | `expLayoutsAdminPartBlockHandler` | `extension/explayouts/classes/explayoutsadminpartblockhandler.php` |
| `BlockDefinition_alert` | `Handler` | `expLayoutsAlertBlockHandler` | `extension/explayouts/classes/explayoutsalertblockhandler.php` |
| `BlockDefinition_badge` | `Handler` | `expLayoutsBadgeBlockHandler` | `extension/explayouts/classes/explayoutsbadgeblockhandler.php` |
| `BlockDefinition_button` | `Handler` | `expLayoutsButtonBlockHandler` | `extension/explayouts/classes/explayoutsbuttonblockhandler.php` |
| `BlockDefinition_card` | `Handler` | `expLayoutsCardBlockHandler` | `extension/explayouts/classes/explayoutscardblockhandler.php` |
| `BlockDefinition_carousel` | `Handler` | `expLayoutsCarouselBlockHandler` | `extension/explayouts/classes/explayoutscarouselblockhandler.php` |
| `BlockDefinition_column` | `Handler` | `expLayoutsContainerBlockHandler` | `extension/explayouts/classes/explayoutscontainerblockhandler.php` |
| `BlockDefinition_divider` | `Handler` | `expLayoutsDividerBlockHandler` | `extension/explayouts/classes/explayoutsdividerblockhandler.php` |
| `BlockDefinition_exp_component_about` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_exp_component_features` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_exp_component_hero` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_exp_component_lead` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_exp_component_logos` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_exp_component_quote` | `Handler` | `expLayoutsContentComponentBlockHandler` | `extension/explayouts/classes/explayoutscontentcomponentblockhandler.php` |
| `BlockDefinition_features` | `Handler` | `expLayoutsFeaturesBlockHandler` | `extension/explayouts/classes/explayoutsfeaturesblockhandler.php` |
| `BlockDefinition_four_columns` | `Handler` | `expLayoutsContainerBlockHandler` | `extension/explayouts/classes/explayoutscontainerblockhandler.php` |
| `BlockDefinition_full_view` | `Handler` | `expLayoutsFullViewBlockHandler` | `extension/explayouts/classes/explayoutsfullviewblockhandler.php` |
| `BlockDefinition_gallery` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_grid` | `Handler` | `expLayoutsGridBlockHandler` | `extension/explayouts/classes/explayoutsgridblockhandler.php` |
| `BlockDefinition_grid_gallery` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_hero` | `Handler` | `expLayoutsComponentBlockHandler` | `extension/explayouts/classes/explayoutscomponentblockhandler.php` |
| `BlockDefinition_html` | `Handler` | `expLayoutsHtmlBlockHandler` | `extension/explayouts/classes/explayoutshtmlblockhandler.php` |
| `BlockDefinition_image` | `Handler` | `expLayoutsImageBlockHandler` | `extension/explayouts/classes/explayoutsimageblockhandler.php` |
| `BlockDefinition_lead` | `Handler` | `expLayoutsComponentBlockHandler` | `extension/explayouts/classes/explayoutscomponentblockhandler.php` |
| `BlockDefinition_list` | `Handler` | `expLayoutsListBlockHandler` | `extension/explayouts/classes/explayoutslistblockhandler.php` |
| `BlockDefinition_list_accordion` | `Handler` | `expLayoutsListBlockHandler` | `extension/explayouts/classes/explayoutslistblockhandler.php` |
| `BlockDefinition_list_zigzag` | `Handler` | `expLayoutsListBlockHandler` | `extension/explayouts/classes/explayoutslistblockhandler.php` |
| `BlockDefinition_logos` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_map` | `Handler` | `expLayoutsMapBlockHandler` | `extension/explayouts/classes/explayoutsmapblockhandler.php` |
| `BlockDefinition_markdown` | `Handler` | `expLayoutsMarkdownBlockHandler` | `extension/explayouts/classes/explayoutsmarkdownblockhandler.php` |
| `BlockDefinition_newsletter_articles` | `Handler` | `CjwNewsletterArticlesBlockHandler` | `extension/cjw_newsletter/classes/layout/cjwnewsletterarticlesblockhandler.php` |
| `BlockDefinition_newsletter_condition` | `Handler` | `CjwNewsletterConditionBlockHandler` | `extension/cjw_newsletter/classes/layout/cjwnewsletterconditionblockhandler.php` |
| `BlockDefinition_newsletter_interests` | `Handler` | `CjwNewsletterInterestsBlockHandler` | `extension/cjw_newsletter/classes/layout/cjwnewsletterinterestsblockhandler.php` |
| `BlockDefinition_product_highlight` | `Handler` | `expLayoutsListBlockHandler` | `extension/explayouts/classes/explayoutslistblockhandler.php` |
| `BlockDefinition_progress` | `Handler` | `expLayoutsProgressBlockHandler` | `extension/explayouts/classes/explayoutsprogressblockhandler.php` |
| `BlockDefinition_quote` | `Handler` | `expLayoutsQuoteBlockHandler` | `extension/explayouts/classes/explayoutsquoteblockhandler.php` |
| `BlockDefinition_rich_text` | `Handler` | `expLayoutsRichTextBlockHandler` | `extension/explayouts/classes/explayoutsrichtextblockhandler.php` |
| `BlockDefinition_single` | `Handler` | `expLayoutsSingleBlockHandler` | `extension/explayouts/classes/explayoutssingleblockhandler.php` |
| `BlockDefinition_slider` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_spacer` | `Handler` | `expLayoutsSpacerBlockHandler` | `extension/explayouts/classes/explayoutsspacerblockhandler.php` |
| `BlockDefinition_sushi_bar` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_tabs` | `Handler` | `expLayoutsTabsBlockHandler` | `extension/explayouts/classes/explayoutstabsblockhandler.php` |
| `BlockDefinition_text` | `Handler` | `expLayoutsTextBlockHandler` | `extension/explayouts/classes/explayoutstextblockhandler.php` |
| `BlockDefinition_three_columns` | `Handler` | `expLayoutsContainerBlockHandler` | `extension/explayouts/classes/explayoutscontainerblockhandler.php` |
| `BlockDefinition_thumb_gallery` | `Handler` | `expLayoutsGalleryBlockHandler` | `extension/explayouts/classes/explayoutsgalleryblockhandler.php` |
| `BlockDefinition_title` | `Handler` | `expLayoutsTitleBlockHandler` | `extension/explayouts/classes/explayoutstitleblockhandler.php` |
| `BlockDefinition_tpl_block` | `Handler` | `expLayoutsTplBlockHandler` | `extension/explayouts/classes/explayoutstplblockhandler.php` |
| `BlockDefinition_two_columns` | `Handler` | `expLayoutsContainerBlockHandler` | `extension/explayouts/classes/explayoutscontainerblockhandler.php` |
| `BlockDefinition_video` | `Handler` | `expLayoutsVideoBlockHandler` | `extension/explayouts/classes/explayoutsvideoblockhandler.php` |
| `QueryType_children` | `Handler` | `expLayoutsChildrenQueryHandler` | `extension/explayouts/classes/explayoutschildrenqueryhandler.php` |
| `QueryType_content_by_topic` | `Handler` | `expLayoutsContentByTopicQueryHandler` | `extension/explayouts/classes/explayoutscontentbytopicqueryhandler.php` |
| `QueryType_exp_content_relation_list` | `Handler` | `expLayoutsRelationListQueryHandler` | `extension/explayouts/classes/explayoutsrelationlistqueryhandler.php` |
| `QueryType_exp_content_reverse_relation_list` | `Handler` | `expLayoutsReverseRelationListQueryHandler` | `extension/explayouts/classes/explayoutsreverserelationlistqueryhandler.php` |
| `QueryType_exp_content_tags` | `Handler` | `expLayoutsTagsQueryHandler` | `extension/explayouts/classes/explayoutstagsqueryhandler.php` |
| `QueryType_exponential_content_search` | `Handler` | `expLayoutsExponentialContentSearchQueryHandler` | `extension/explayouts/classes/explayoutsexponentialcontentsearchqueryhandler.php` |
| `QueryType_latest` | `Handler` | `expLayoutsLatestQueryHandler` | `extension/explayouts/classes/explayoutslatestqueryhandler.php` |
| `QueryType_manual` | `Handler` | `expLayoutsManualQueryHandler` | `extension/explayouts/classes/explayoutsmanualqueryhandler.php` |
| `QueryType_parent` | `Handler` | `expLayoutsParentQueryHandler` | `extension/explayouts/classes/explayoutsparentqueryhandler.php` |
| `QueryType_random` | `Handler` | `expLayoutsRandomQueryHandler` | `extension/explayouts/classes/explayoutsrandomqueryhandler.php` |
| `QueryType_siblings` | `Handler` | `expLayoutsSiblingsQueryHandler` | `extension/explayouts/classes/explayoutssiblingsqueryhandler.php` |
| `QueryType_subtree` | `Handler` | `expLayoutsSubtreeQueryHandler` | `extension/explayouts/classes/explayoutssubtreequeryhandler.php` |

### explayouts_ui_api.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `App` | `AddOns[]` | `expAiLayoutsPanel` | `extension/expai/classes/layouts/expailayoutspanel.php` |

### export.ini (28)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `General` | `ExportableDatatypes[]` | `ezdate` | `lib/ezlocale/classes/ezdate.php` |
| `General` | `ExportableDatatypes[]` | `ezdatetime` | `lib/ezlocale/classes/ezdatetime.php` |
| `General` | `ExportableDatatypes[]` | `ezoption` | `kernel/classes/datatypes/ezoption/ezoption.php` |
| `General` | `ExportableDatatypes[]` | `eztime` | `lib/ezlocale/classes/eztime.php` |
| `General` | `ExportableDatatypes[]` | `ezurl` | `kernel/classes/datatypes/ezurl/ezurl.php` |
| `General` | `ExportableDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `General` | `ExportableDatatypes[]` | `ezbirthday` | `extension/birthday/datatypes/ezbirthday/ezbirthday.php` |
| `ezbirthday` | `HandlerClass` | `eZBirthdayHandler` | `extension/bccie/classes/handlers/ezbirthdayhandler.php` |
| `ezbirthday` | `HandlerClass` | `eZBirthdayExportHandler` | `extension/bccie/classes/handlers/ezbirthdayexporthandler.php` |
| `ezboolean` | `HandlerClass` | `eZBooleanHandler` | `extension/bccie/classes/handlers/ezbooleanhandler.php` |
| `ezcountry` | `HandlerClass` | `eZCountryHandler` | `extension/bccie/classes/handlers/ezcountrtyhandler.php` |
| `ezdate` | `HandlerClass` | `eZDateHandler` | `extension/bccie/classes/handlers/ezdatehandler.php` |
| `ezdatetime` | `HandlerClass` | `eZDateTimeHandler` | `extension/bccie/classes/handlers/ezdatetimehandler.php` |
| `ezemail` | `HandlerClass` | `eZEmailHandler` | `extension/bccie/classes/handlers/ezemailhandler.php` |
| `ezenhancedobjectrelation` | `HandlerClass` | `ezenhancedobjectrelationHandler` | `extension/bccie/classes/handlers/ezenhancedobjectrelationhandler.php` |
| `ezfloat` | `HandlerClass` | `eZFloatHandler` | `extension/bccie/classes/handlers/ezfloathandler.php` |
| `ezidentifier` | `HandlerClass` | `eZIdentifierHandler` | `extension/bccie/classes/handlers/ezidentifierhandler.php` |
| `ezinteger` | `HandlerClass` | `eZIntegerHandler` | `extension/bccie/classes/handlers/ezintegerhandler.php` |
| `ezobjectrelation` | `HandlerClass` | `eZObjectRelationHandler` | `extension/bccie/classes/handlers/ezobjectrelationhandler.php` |
| `ezoption` | `HandlerClass` | `eZOptionHandler` | `extension/bccie/classes/handlers/ezoptionhandler.php` |
| `ezselection` | `HandlerClass` | `eZSelectionHandler` | `extension/bccie/classes/handlers/ezselectionhandler.php` |
| `ezstring` | `HandlerClass` | `eZStringHandler` | `extension/bccie/classes/handlers/ezstringhandler.php` |
| `eztext` | `HandlerClass` | `eZTextHandler` | `extension/bccie/classes/handlers/eztexthandler.php` |
| `eztime` | `HandlerClass` | `eZTimeHandler` | `extension/bccie/classes/handlers/eztimehandler.php` |
| `ezurl` | `HandlerClass` | `eZURLHandler` | `extension/bccie/classes/handlers/ezurlhandler.php` |
| `ezxmltext` | `HandlerClass` | `eZXMLTextHandler` | `extension/bccie/classes/handlers/ezxmltexthandler.php` |
| `owenhancedselection` | `HandlerClass` | `OWEnhancedSelectionHandler` | `extension/bccie/classes/handlers/owenhancedselectionhandler.php` |
| `smileobjectrelationlist` | `HandlerClass` | `smileobjectrelationlistHandler` | `extension/bccie/classes/handlers/smileobjectrelationlisthandler.php` |

### expqueue.ini (38)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `JobType_appstore.run` | `Handler` | `expAppStoreQueueHandler` | `extension/exp_app_store/classes/expappstorequeuehandler.php` |
| `JobType_bccie.export` | `Handler` | `expKernelTransferQueueHandler` | `kernel/classes/transfer/expkerneltransferqueuehandler.php` |
| `JobType_cjw_newsletter.deliver_send` | `Handler` | `CjwNewsletterDeliverSendHandler` | `extension/cjw_newsletter/classes/queue/cjwnewsletterdeliversendhandler.php` |
| `JobType_cjw_newsletter.queue_create` | `Handler` | `CjwNewsletterQueueCreateHandler` | `extension/cjw_newsletter/classes/queue/cjwnewsletterqueuecreatehandler.php` |
| `JobType_cjw_newsletter.system_mail` | `Handler` | `CjwNewsletterSystemMailHandler` | `extension/cjw_newsletter/classes/queue/cjwnewslettersystemmailhandler.php` |
| `JobType_encryption.reencrypt` | `Handler` | `expEncryptionReencryptQueueHandler` | `kernel/classes/encryption/expencryptionreencryptqueuehandler.php` |
| `JobType_expai.alttext` | `Handler` | `expAiAltTextJobHandler` | `extension/expai/classes/alttext/expaialttextjobhandler.php` |
| `JobType_expai.batch.poll` | `Handler` | `expAiBatchPollHandler` | `extension/expai/classes/queue/expaibatchpollhandler.php` |
| `JobType_expai.batch.submit` | `Handler` | `expAiBatchSubmitHandler` | `extension/expai/classes/queue/expaibatchsubmithandler.php` |
| `JobType_expai.exchange.rates` | `Handler` | `expAiExchangeRatesHandler` | `extension/expai/classes/queue/expaiexchangerateshandler.php` |
| `JobType_expai.model.test` | `Handler` | `expAiModelTestHandler` | `extension/expai/classes/queue/expaimodeltesthandler.php` |
| `JobType_expai.request` | `Handler` | `expAiRequestHandler` | `extension/expai/classes/queue/expairequesthandler.php` |
| `JobType_expai.thread.item` | `Handler` | `expAiThreadItemHandler` | `extension/expai/classes/vector/expaithreaditemhandler.php` |
| `JobType_expai.thread.turn` | `Handler` | `expAiThreadTurnHandler` | `extension/expai/classes/vector/expaithreadturnhandler.php` |
| `JobType_expai.translation.check` | `Handler` | `expAiTranslationCheckHandler` | `extension/expai/classes/queue/expaitranslationcheckhandler.php` |
| `JobType_expai.translation.run` | `Handler` | `expAiTranslationRunHandler` | `extension/expai/classes/queue/expaitranslationrunhandler.php` |
| `JobType_expqueue.fail` | `Handler` | `expQueueFailHandler` | `extension/expqueue/classes/handlers/expqueuefailhandler.php` |
| `JobType_expqueue.noop` | `Handler` | `expQueueNoopHandler` | `extension/expqueue/classes/handlers/expqueuenoophandler.php` |
| `JobType_expqueue.sleep` | `Handler` | `expQueueSleepHandler` | `extension/expqueue/classes/handlers/expqueuesleephandler.php` |
| `JobType_expworkflow.action` | `Handler` | `expWorkflowActionHandler` | `extension/expworkflow/classes/expworkflowactionhandler.php` |
| `JobType_expworkflow.check` | `Handler` | `expWorkflowCheckHandler` | `extension/expworkflow/classes/expworkflowcheckhandler.php` |
| `JobType_expworkflow.join` | `Handler` | `expWorkflowJoinHandler` | `extension/expworkflow/classes/expworkflowjoinhandler.php` |
| `JobType_expworkflow.timer` | `Handler` | `expWorkflowTimerHandler` | `extension/expworkflow/classes/expworkflowtimerhandler.php` |
| `JobType_expworkflow.watch` | `Handler` | `expWorkflowWatchHandler` | `extension/expworkflow/classes/expworkflowwatchhandler.php` |
| `JobType_expworkflow.webhook` | `Handler` | `expWorkflowWebhookHandler` | `extension/expworkflow/classes/expworkflowwebhookhandler.php` |
| `JobType_ezodf.export` | `Handler` | `expOdfQueueHandler` | `extension/ezodf/classes/converter/expodfqueuehandler.php` |
| `JobType_ezodf.import` | `Handler` | `expOdfQueueHandler` | `extension/ezodf/classes/converter/expodfqueuehandler.php` |
| `JobType_ezodf.install` | `Handler` | `expOdfQueueHandler` | `extension/ezodf/classes/converter/expodfqueuehandler.php` |
| `JobType_ezodf.server` | `Handler` | `expOdfQueueHandler` | `extension/ezodf/classes/converter/expodfqueuehandler.php` |
| `JobType_ezodf.test` | `Handler` | `expOdfQueueHandler` | `extension/ezodf/classes/converter/expodfqueuehandler.php` |
| `JobType_graphql.webhook` | `Handler` | `expGraphQLWebhookQueueHandler` | `kernel/classes/graphql/expgraphqlwebhookqueuehandler.php` |
| `JobType_image.alias.bulk` | `Handler` | `expImageAliasQueueHandler` | `kernel/classes/imagealias/expimagealiasqueuehandler.php` |
| `JobType_image.alias.generate` | `Handler` | `expImageAliasQueueHandler` | `kernel/classes/imagealias/expimagealiasqueuehandler.php` |
| `JobType_image.alias.resync` | `Handler` | `expImageAliasQueueHandler` | `kernel/classes/imagealias/expimagealiasqueuehandler.php` |
| `JobType_sqliimport.chunk` | `Handler` | `expImportJobHandler` | `extension/sqliimport/classes/exp/engine/expimportjobhandler.php` |
| `JobType_sqliimport.finish` | `Handler` | `expImportJobHandler` | `extension/sqliimport/classes/exp/engine/expimportjobhandler.php` |
| `JobType_sqliimport.run` | `Handler` | `expImportJobHandler` | `extension/sqliimport/classes/exp/engine/expimportjobhandler.php` |
| `JobType_xrowextract.run` | `Handler` | `expKernelTransferQueueHandler` | `kernel/classes/transfer/expkerneltransferqueuehandler.php` |

### expworkflow.ini (8)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Action_approval_mail` | `Class` | `expWorkflowApprovalMailAction` | `extension/expworkflow/classes/expworkflowapprovalmailaction.php` |
| `Action_expai.draft` | `Class` | `expWorkflowExpAiDraftAction` | `extension/expworkflow/classes/expworkflowexpaidraftaction.php` |
| `Action_expai.translation.check` | `Class` | `expWorkflowTranslationCheckAction` | `extension/expworkflow/classes/expworkflowtranslationcheckaction.php` |
| `Action_hide` | `Class` | `expWorkflowHideAction` | `extension/expworkflow/classes/expworkflowhideaction.php` |
| `Action_newsletter.send` | `Class` | `expWorkflowNewsletterSendAction` | `extension/expworkflow/classes/expworkflownewslettersendaction.php` |
| `Action_notify` | `Class` | `expWorkflowNotifyAction` | `extension/expworkflow/classes/expworkflownotifyaction.php` |
| `Action_unhide` | `Class` | `expWorkflowUnhideAction` | `extension/expworkflow/classes/expworkflowunhideaction.php` |
| `Action_webhook` | `Class` | `expWorkflowWebhookAction` | `extension/expworkflow/classes/expworkflowwebhookaction.php` |

### extendedattributefilter.ini (14)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CjwNewsletterEditionFilter` | `ClassName` | `CjwNewsletterEditionFilter` | `extension/cjw_newsletter/extendedattributefilter/cjwnewslettereditionfilter.php` |
| `CjwNewsletterListFilter` | `ClassName` | `CjwNewsletterListFilter` | `extension/cjw_newsletter/extendedattributefilter/cjwnewsletterlistfilter.php` |
| `TagsAttributeAndFilter` | `ClassName` | `eZTagsAttributeFilter` | `extension/eztags/classes/eztagsattributefilter.php` |
| `TagsAttributeAndMultipleFilter` | `ClassName` | `eZTagsAttributeFilter` | `extension/eztags/classes/eztagsattributefilter.php` |
| `TagsAttributeFilter` | `ClassName` | `eZTagsAttributeFilter` | `extension/eztags/classes/eztagsattributefilter.php` |
| `TagsTreeAttributeFilter` | `ClassName` | `eZTagsTreeAttributeFilter` | `extension/eztags/classes/eztagstreeattributefilter.php` |
| `XrowExtractHasChildren` | `ClassName` | `XrowExtractHasChildrenFilter` | `extension/xrowextract/classes/xrowextracthaschildrenfilter.php` |
| `XrowExtractRelation` | `ClassName` | `XrowExtractRelationFilter` | `extension/xrowextract/classes/xrowextractrelationfilter.php` |
| `XrowExtractTranslation` | `ClassName` | `XrowExtractTranslationFilter` | `extension/xrowextract/classes/xrowextracttranslationfilter.php` |
| `XrowExtractUserStatus` | `ClassName` | `XrowExtractUserStatusFilter` | `extension/xrowextract/classes/xrowextractuserstatusfilter.php` |
| `explayouts_content_browser_search` | `ClassName` | `expLayoutsContentBrowserCoreSearchFilter` | `extension/explayouts_content_browser_core/classes/explayoutscontentbrowsercoresearchfilter.php` |
| `ezgmlLocationFilter` | `ClassName` | `ezgmlLocationFilter` | `extension/ezgmaplocation/classes/ezgmllocationfilter.php` |
| `ezgmlLocationFilter` | `ExtensionName` | `ezgmaplocation` | `extension/ezgmaplocation/classes/ezgmaplocation.php` |
| `ezsrRatingFilter` | `ClassName` | `ezsrRatingFilter` | `extension/ezstarrating/classes/ezsrratingfilter.php` |

### ezfind.ini (11)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ExtendedAttributeFilters` | `FiltersList[ezfindallwords]` | `eZFindAllWordsExtendedAttributeFilter` | `extension/ezfind/classes/extendedattributefilters/ezfindallwordsextendedattributefilter.php` |
| `ExtendedAttributeFilters` | `FiltersList[geodist]` | `eZFindGeoDistExtendedAttributeFilter` | `extension/ezfind/classes/extendedattributefilters/ezfindgeodistextendedattributefilter.php` |
| `SearchHandler` | `DefaultSearchHandler` | `ezpublish` | *Alias* |
| `SolrFieldMapSettings` | `CustomMap[dummy_example]` | `ezfSolrDocumentFieldDummyExample` | `extension/ezfind/classes/ezfsolrdocumentfielddummyexample.php` |
| `SolrFieldMapSettings` | `CustomMap[ezmatrix]` | `ezfSolrDocumentFieldXML` | `extension/ezfind/classes/ezfsolrdocumentfieldxml.php` |
| `SolrFieldMapSettings` | `CustomMap[ezobjectrelation]` | `ezfSolrDocumentFieldObjectRelation` | `extension/ezfind/classes/ezfsolrdocumentfieldobjectrelation.php` |
| `SolrFieldMapSettings` | `CustomMap[ezobjectrelationlist]` | `ezfSolrDocumentFieldObjectRelation` | `extension/ezfind/classes/ezfsolrdocumentfieldobjectrelation.php` |
| `SolrFieldMapSettings` | `CustomMap[eztags]` | `ezfSolrDocumentFieldeZTags` | `extension/eztags/classes/ezfsolrdocumentfieldeztags.php` |
| `SolrFieldMapSettings` | `CustomMap[ezxmltext]` | `ezfSolrDocumentFieldXML` | `extension/ezfind/classes/ezfsolrdocumentfieldxml.php` |
| `SolrFieldMapSettings` | `CustomMap[sckenhancedselection]` | `ezfSolrDocumentFieldSckEnhancedSelection` | `extension/enhancedselection2/classes/ezfsolrdocumentfieldsckenhancedselection.php` |
| `SolrFieldMapSettings` | `CustomMap[xrowmetadata]` | `ezfSolrDocumentFieldxrowMetadata` | `extension/xrowmetadata/classes/ezfSolrDocumentFieldxrowMetadata.php` |

### ezjscore.ini (106)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AjaxUploader` | `AjaxUploadHandler[ezobjectrelation]` | `ezpRelationAjaxUploader` | `extension/ezjscore/classes/ajaxuploader/ezprelationajaxuploader.php` |
| `AjaxUploader` | `AjaxUploadHandler[ezobjectrelationlist]` | `ezpRelationListAjaxUploader` | `extension/ezjscore/classes/ajaxuploader/ezprelationlistajaxuploader.php` |
| `eZJSCore` | `CssOptimizer[]` | `ezjscCssOptimizer` | `extension/ezjscore/classes/ezjsccssoptimizer.php` |
| `eZJSCore` | `JavaScriptOptimizer[]` | `ezjscJavascriptOptimizer` | `extension/ezjscore/classes/ezjscjavascriptoptimizer.php` |
| `ezjscServer` | `FunctionList[]` | `ezjsctags` | `extension/eztags/classes/ezjsctags.php` |
| `ezjscServer` | `FunctionList[]` | `ezjsctagschildren` | `extension/eztags/classes/ezjsctagschildren.php` |
| `ezjscServer_exp` | `Class` | `expUIServerFunctions` | `extension/expui/classes/expuiserverfunctions.php` |
| `ezjscServer_expaccount` | `Class` | `expAccountServices` | `extension/expservices/classes/users/expaccountservices.php` |
| `ezjscServer_expai` | `Class` | `expAiServerFunctions` | `extension/expai/classes/expaiserverfunctions.php` |
| `ezjscServer_expaialttext` | `Class` | `expAiAltTextServerFunctions` | `extension/expai/classes/alttext/expaialttextserverfunctions.php` |
| `ezjscServer_expailayouts` | `Class` | `expAiLayoutsServerFunctions` | `extension/expai/classes/layouts/expailayoutsserverfunctions.php` |
| `ezjscServer_expaimodel` | `Class` | `expAiModelServerFunctions` | `extension/expai/classes/expaimodelserverfunctions.php` |
| `ezjscServer_expaipreset` | `Class` | `expAiPresetServerFunctions` | `extension/expai/classes/fieldactions/expaipresetserverfunctions.php` |
| `ezjscServer_expairevert` | `Class` | `expAiDraftRevertServerFunctions` | `extension/expai/classes/diff/expaidraftrevertserverfunctions.php` |
| `ezjscServer_expaitranslation` | `Class` | `expAiTranslationSyncServerFunctions` | `extension/expai/classes/diff/expaitranslationsyncserverfunctions.php` |
| `ezjscServer_expaivector` | `Class` | `expAiVectorServerFunctions` | `extension/expai/classes/vector/expaivectorserverfunctions.php` |
| `ezjscServer_expaiwatch` | `Class` | `expAiRunWatch` | `extension/expai/classes/expairunwatch.php` |
| `ezjscServer_expajaxloadmore` | `Class` | `expLayoutsAjaxLoadMoreServer` | `extension/explayouts/classes/explayoutsajaxloadmoreserver.php` |
| `ezjscServer_expattribute` | `Class` | `expAttributeServices` | `extension/expservices/classes/content/expattributeservices.php` |
| `ezjscServer_expaudit` | `Class` | `expAuditServices` | `extension/expservices/classes/misc/expauditservices.php` |
| `ezjscServer_expbasket` | `Class` | `expBasketServices` | `extension/expservices/classes/commerce/expbasketservices.php` |
| `ezjscServer_expbookmark` | `Class` | `expBookmarkServices` | `extension/expservices/classes/users/expbookmarkservices.php` |
| `ezjscServer_expcache` | `Class` | `expCacheServices` | `extension/expservices/classes/expcacheservices.php` |
| `ezjscServer_expclass` | `Class` | `expClassServices` | `extension/expservices/classes/content/expclassservices.php` |
| `ezjscServer_expclassgroup` | `Class` | `expClassGroupServices` | `extension/expservices/classes/content/expclassgroupservices.php` |
| `ezjscServer_expcollaboration` | `Class` | `expCollaborationServices` | `extension/expservices/classes/users/expcollaborationservices.php` |
| `ezjscServer_expcomment` | `Class` | `expCommentServices` | `extension/expservices/classes/community/expcommentservices.php` |
| `ezjscServer_expcontentjob` | `Class` | `expContentJobServices` | `extension/expservices/classes/content/expcontentjobservices.php` |
| `ezjscServer_expcronjob` | `Class` | `expCronjobServices` | `extension/expservices/classes/expcronjobservices.php` |
| `ezjscServer_expcurrency` | `Class` | `expCurrencyServices` | `extension/expservices/classes/commerce/expcurrencyservices.php` |
| `ezjscServer_expcustomtag` | `Class` | `expCustomTagServerFunctions` | `extension/ezoe/classes/expcustomtagserverfunctions.php` |
| `ezjscServer_expdebug` | `Class` | `expDebugServices` | `extension/expservices/classes/expdebugservices.php` |
| `ezjscServer_expdebugbar` | `Class` | `expDebugBarServerFunctions` | `kernel/classes/debugbar/expdebugbarserverfunctions.php` |
| `ezjscServer_expdesign` | `Class` | `expDesignServices` | `extension/expservices/classes/misc/expdesignservices.php` |
| `ezjscServer_expdiscount` | `Class` | `expDiscountServices` | `extension/expservices/classes/commerce/expdiscountservices.php` |
| `ezjscServer_expeditor` | `Class` | `expEditorServices` | `extension/expservices/classes/expeditorservices.php` |
| `ezjscServer_expextension` | `Class` | `expExtensionServices` | `extension/expservices/classes/expextensionservices.php` |
| `ezjscServer_expfeed` | `Class` | `expFeedServices` | `extension/expservices/classes/community/expfeedservices.php` |
| `ezjscServer_expfile` | `Class` | `expFileServices` | `extension/expservices/classes/media/expfileservices.php` |
| `ezjscServer_expforum` | `Class` | `expForumServices` | `extension/expservices/classes/community/expforumservices.php` |
| `ezjscServer_expimage` | `Class` | `expImageServices` | `extension/expservices/classes/media/expimageservices.php` |
| `ezjscServer_expinfocollection` | `Class` | `expInfoCollectionServices` | `extension/expservices/classes/community/expinfocollectionservices.php` |
| `ezjscServer_expini` | `Class` | `expIniServices` | `extension/expservices/classes/expiniservices.php` |
| `ezjscServer_expkernelworkflow` | `Class` | `expWorkflowServices` | `extension/expservices/classes/expworkflowservices.php` |
| `ezjscServer_explanguage` | `Class` | `expLanguageServices` | `extension/expservices/classes/misc/explanguageservices.php` |
| `ezjscServer_explayout` | `Class` | `expLayoutServices` | `extension/expservices/classes/misc/explayoutservices.php` |
| `ezjscServer_explayouts` | `Class` | `expLayoutsServices` | `extension/explayouts/classes/explayoutsservices.php` |
| `ezjscServer_explocation` | `Class` | `expLocationServices` | `extension/expservices/classes/content/explocationservices.php` |
| `ezjscServer_expmatrix` | `Class` | `expMatrixServerFunctions` | `extension/exp_matrix/classes/expmatrixserverfunctions.php` |
| `ezjscServer_expmedia` | `Class` | `expMediaServices` | `extension/expservices/classes/media/expmediaservices.php` |
| `ezjscServer_expnewsletter` | `Class` | `expNewsletterServices` | `extension/expservices/classes/misc/expnewsletterservices.php` |
| `ezjscServer_expnode` | `Class` | `expNodeServices` | `extension/expservices/classes/content/expnodeservices.php` |
| `ezjscServer_expnotification` | `Class` | `expNotificationServices` | `extension/expservices/classes/users/expnotificationservices.php` |
| `ezjscServer_expobject` | `Class` | `expObjectServices` | `extension/expservices/classes/content/expobjectservices.php` |
| `ezjscServer_expoetiptap` | `Class` | `expOETiptapServerFunctions` | `extension/exp_oe_tiptap/classes/expoetiptapserverfunctions.php` |
| `ezjscServer_exporder` | `Class` | `expOrderServices` | `extension/expservices/classes/commerce/exporderservices.php` |
| `ezjscServer_exppackage` | `Class` | `expPackageServices` | `extension/expservices/classes/exppackageservices.php` |
| `ezjscServer_exppayment` | `Class` | `expPaymentServices` | `extension/expservices/classes/commerce/exppaymentservices.php` |
| `ezjscServer_exppdf` | `Class` | `expPdfServices` | `extension/expservices/classes/misc/exppdfservices.php` |
| `ezjscServer_exppolicy` | `Class` | `expPolicyServices` | `extension/expservices/classes/users/exppolicyservices.php` |
| `ezjscServer_exppoll` | `Class` | `expPollServices` | `extension/expservices/classes/community/exppollservices.php` |
| `ezjscServer_exppreferences` | `Class` | `expPreferencesServices` | `extension/expservices/classes/users/exppreferencesservices.php` |
| `ezjscServer_expproduct` | `Class` | `expProductServices` | `extension/expservices/classes/commerce/expproductservices.php` |
| `ezjscServer_exprad` | `Class` | `expRadServices` | `extension/expservices/classes/expradservices.php` |
| `ezjscServer_exprelation` | `Class` | `expRelationServices` | `extension/expservices/classes/content/exprelationservices.php` |
| `ezjscServer_expreply` | `Class` | `expReplyServices` | `extension/expservices/classes/community/expreplyservices.php` |
| `ezjscServer_exprole` | `Class` | `expRoleServices` | `extension/expservices/classes/users/exproleservices.php` |
| `ezjscServer_expsearch` | `Class` | `expSearchServices` | `extension/expservices/classes/content/expsearchservices.php` |
| `ezjscServer_expsection` | `Class` | `expSectionServices` | `extension/expservices/classes/content/expsectionservices.php` |
| `ezjscServer_expservices` | `Class` | `expServicesCatalog` | `extension/expservices/classes/expservicescatalog.php` |
| `ezjscServer_expsession` | `Class` | `expSessionServices` | `extension/expservices/classes/expsessionservices.php` |
| `ezjscServer_expsessionadmin` | `Class` | `expSessionAdminServices` | `extension/expservices/classes/users/expsessionadminservices.php` |
| `ezjscServer_expshipping` | `Class` | `expShippingServices` | `extension/expservices/classes/commerce/expshippingservices.php` |
| `ezjscServer_expsitemap` | `Class` | `expSitemapServices` | `extension/expservices/classes/misc/expsitemapservices.php` |
| `ezjscServer_expstate` | `Class` | `expStateServices` | `extension/expservices/classes/content/expstateservices.php` |
| `ezjscServer_expstats` | `Class` | `expStatsServices` | `extension/expservices/classes/misc/expstatsservices.php` |
| `ezjscServer_expsubitems` | `Class` | `expSubitemsServerFunctions` | `kernel/classes/subitems/expsubitemsserverfunctions.php` |
| `ezjscServer_expsubitems_svc` | `Class` | `expSubitemsServices` | `extension/expservices/classes/misc/expsubitemsservices.php` |
| `ezjscServer_expsystem` | `Class` | `expSystemServices` | `extension/expservices/classes/expsystemservices.php` |
| `ezjscServer_exptags` | `Class` | `expTagsServices` | `extension/expservices/classes/media/exptagsservices.php` |
| `ezjscServer_exptopic` | `Class` | `expTopicServices` | `extension/expservices/classes/community/exptopicservices.php` |
| `ezjscServer_exptranslation` | `Class` | `expTranslationServices` | `extension/expservices/classes/content/exptranslationservices.php` |
| `ezjscServer_exptrash` | `Class` | `expTrashServices` | `extension/expservices/classes/content/exptrashservices.php` |
| `ezjscServer_expurl` | `Class` | `expUrlServices` | `extension/expservices/classes/misc/expurlservices.php` |
| `ezjscServer_expurlalias` | `Class` | `expUrlAliasServices` | `extension/expservices/classes/content/expurlaliasservices.php` |
| `ezjscServer_expuser` | `Class` | `expUserServices` | `extension/expservices/classes/users/expuserservices.php` |
| `ezjscServer_expusergroup` | `Class` | `expUserGroupServices` | `extension/expservices/classes/users/expusergroupservices.php` |
| `ezjscServer_expvat` | `Class` | `expVatServices` | `extension/expservices/classes/commerce/expvatservices.php` |
| `ezjscServer_expvelocity` | `Class` | `expVelocityServices` | `extension/expservices/classes/expvelocityservices.php` |
| `ezjscServer_expversion` | `Class` | `expVersionServices` | `extension/expservices/classes/content/expversionservices.php` |
| `ezjscServer_expwishlist` | `Class` | `expWishlistServices` | `extension/expservices/classes/commerce/expwishlistservices.php` |
| `ezjscServer_expworkflow` | `Class` | `expWorkflowServerFunctions` | `extension/expworkflow/classes/expworkflowserverfunctions.php` |
| `ezjscServer_ezajaxuploader` | `Class` | `ezjscServerFunctionsAjaxUploader` | `extension/ezjscore/classes/ezjscserverfunctionsajaxuploader.php` |
| `ezjscServer_ezautosave` | `Class` | `ezjscServerFunctionsAutosave` | `extension/ezautosave/classes/ezjscserverfunctionsautosave.php` |
| `ezjscServer_ezfind` | `Class` | `eZFindServerCallFunctions` | `extension/ezfind/classes/ezfindservercallfunctions.php` |
| `ezjscServer_ezflow` | `Class` | `eZFlowServerCallFunctions` | `extension/ezflow/classes/ezflowservercallfunctions.php` |
| `ezjscServer_ezjsc` | `Class` | `ezjscServerFunctionsJs` | `extension/ezjscore/classes/ezjscserverfunctionsjs.php` |
| `ezjscServer_ezjscnode` | `Class` | `ezjscServerFunctionsNode` | `extension/ezjscore/classes/ezjscserverfunctionsnode.php` |
| `ezjscServer_ezjsctags` | `Class` | `ezjscTags` | `extension/eztags/classes/ezjsctags.php` |
| `ezjscServer_ezjsctagschildren` | `Class` | `ezjscTagsChildren` | `extension/eztags/classes/ezjsctagschildren.php` |
| `ezjscServer_ezjsctagschildren` | `Functions[]` | `ezjsctagschildren` | `extension/eztags/classes/ezjsctagschildren.php` |
| `ezjscServer_ezoe` | `Class` | `ezoeServerFunctions` | `extension/ezoe/classes/ezoeserverfunctions.php` |
| `ezjscServer_ezpublishingqueue` | `Class` | `ezjscServerFunctionsPublishingQueue` | `extension/ezjscore/classes/ezjscserverfunctionspublishingqueue.php` |
| `ezjscServer_ezstarrating` | `Class` | `ezsrServerFunctions` | `extension/ezstarrating/classes/ezsrserverfunctions.php` |
| `ezjscServer_sqliimport` | `Class` | `expImportServerFunctions` | `extension/sqliimport/classes/exp/expimportserverfunctions.php` |
| `ezjscServer_usernotification` | `Class` | `expUserNotificationServerFunctions` | `kernel/classes/usernotification/expusernotificationserverfunctions.php` |

### ezmultiupload.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `FileDatatypeSettings` | `FileDatatypes[]` | `ezbinaryfile` | `kernel/classes/datatypes/ezbinaryfile/ezbinaryfile.php` |
| `FileDatatypeSettings` | `FileDatatypes[]` | `ezmedia` | `kernel/classes/datatypes/ezmedia/ezmedia.php` |

### ezoe.ini (5)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `EditorSettings` | `EditorEngine` | `tinymce3` | *Alias* |
| `EditorSettings` | `Engines[tinymce3]` | `expOETinyMCE3Engine` | `extension/ezoe/classes/expoetinymce3engine.php` |
| `EditorSettings` | `Engines[tinymce8]` | `expOETinyMCE8Engine` | `extension/ezoe/classes/expoetinymce8engine.php` |
| `EditorSettings` | `Engines[tiptap]` | `expOETiptapEngine` | `extension/exp_oe_tiptap/classes/expoetiptapengine.php` |
| `SpellChecker` | `config[general.engine]` | `GoogleSpell` | `extension/ezoe/modules/ezoe/classes/GoogleSpell.php` |

### ezrest.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `RESTSettings` | `HandlerList[]` | `eZRESTODFHandler` | `extension/ezodf/classes/ezrestodfhandler.php` |

### ezurlmultisite.ini (4)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `DataTypeSettings` | `HandlerList[ezbinaryfile]` | `eZURLMultisiteBinaryFileHandler` | `extension/ezurlmultisite/classes/ezurlmultisitebinaryfilehandler.php` |
| `DataTypeSettings` | `HandlerList[ezobjectrelation]` | `eZURLMultisiteObjectRelationHandler` | `extension/ezurlmultisite/classes/ezurlmultisiteobjectrelationhandler.php` |
| `DataTypeSettings` | `HandlerList[ezstring]` | `eZURLMultisiteURLHandler` | `extension/ezurlmultisite/classes/ezurlmultisiteurlhandler.php` |
| `DataTypeSettings` | `HandlerList[ezurl]` | `eZURLMultisiteURLHandler` | `extension/ezurlmultisite/classes/ezurlmultisiteurlhandler.php` |

### ezxml.ini (7)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `InputSettings` | `AliasClasses[eZSimplifiedXMLInput]` | `expOETiptapXMLInput` | `extension/exp_oe_tiptap/classes/expoetiptapxmlinput.php` |
| `InputSettings` | `AliasClasses[eZSimplifiedXMLInput]` | `eZOEXMLInput` | `extension/ezoe/ezxmltext/handlers/input/ezoexmlinput.php` |
| `InputSettings` | `HandlerClass` | `eZSimplifiedXMLInput` | `kernel/classes/datatypes/ezxmltext/handlers/input/ezsimplifiedxmlinput.php` |
| `OutputSettings` | `AliasClasses[ezpdf]` | `eZPDFXMLOutput` | `kernel/classes/datatypes/ezxmltext/handlers/output/ezpdfxmloutput.php` |
| `OutputSettings` | `HandlerClass` | `eZXHTMLXMLOutput` | `kernel/classes/datatypes/ezxmltext/handlers/output/ezxhtmlxmloutput.php` |
| `OutputSettings` | `HandlerClass` | `ExplBlockXHTMLXMLOutput` | `extension/explayouts/classes/explblockxhtmlxmloutput.php` |
| `OutputSettings` | `HandlerClass` | `sevenxThemesMediaXHTMLXMLOutput` | `extension/sevenx_themes_media/classes/sevenxthemesmediaxhtmlxmloutput.php` |

### file.ini (9)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BinaryFileSettings` | `Handler` | `eZFilePassthroughHandler` | `kernel/classes/binaryhandlers/ezfilepassthrough/ezfilepassthroughhandler.php` |
| `ClusteringSettings` | `FileHandler` | `eZFSFileHandler` | `kernel/classes/clusterfilehandlers/ezfsfilehandler.php` |
| `DispatchClusteringSettings` | `CacheHandler` | `eZFSFileHandler` | `kernel/classes/clusterfilehandlers/ezfsfilehandler.php` |
| `DispatchClusteringSettings` | `StorageHandler` | `eZFSFileHandler` | `kernel/classes/clusterfilehandlers/ezfsfilehandler.php` |
| `FileSettings` | `Handlers[gzip]` | `ezgzipcompressionhandler` | `lib/ezfile/classes/ezgzipcompressionhandler.php` |
| `FileSettings` | `Handlers[gzipshell]` | `ezgzipshellcompressionhandler` | `lib/ezfile/classes/ezgzipshellcompressionhandler.php` |
| `FileSettings` | `Handlers[gzipzlib]` | `ezgzipzlibcompressionhandler` | `lib/ezfile/classes/ezgzipzlibcompressionhandler.php` |
| `eZDFSClusteringSettings` | `DBBackend` | `eZDFSFileHandlerMySQLiBackend` | `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php` |
| `eZDFSClusteringSettings` | `DFSBackend` | `eZDFSFileHandlerDFSBackend` | `kernel/private/classes/clusterfilehandlers/dfsbackends/dfs.php` |

### graphql.ini (10)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `GraphQLSettings` | `HiddenDatatypeList[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `GraphQLSettings` | `HiddenDatatypeList[]` | `sevenxauthentication2fa` | `extension/sevenx_authentication_2fa/classes/sevenxauthentication2fa.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expGraphQLTagsExtension` | `kernel/classes/graphql/extensions/expgraphqltagsextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expGraphQLLayoutsExtension` | `kernel/classes/graphql/extensions/expgraphqllayoutsextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expGraphQLAccountFormsExtension` | `kernel/classes/graphql/extensions/expgraphqlaccountformsextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expApiOperationGraphQLExtension` | `kernel/classes/api/expapioperationgraphqlextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expMigrationGraphQLExtension` | `kernel/classes/migration/expmigrationgraphqlextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `CjwNewsletterGraphQLExtension` | `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlextension.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `CjwNewsletterGraphQLEventKinds` | `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqleventkinds.php` |
| `GraphQLSettings` | `SchemaExtensionList[]` | `expwtGraphQLExtension` | `extension/expwt/classes/graphql/expwtgraphqlextension.php` |

### http.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `HTTPCacheHandlers` | `Handlers[]` | `eZSquidCacheManager` | `extension/ezflow/classes/ezsquidcachemanager.php` |

### i18n.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `TranslationDraftSettings` | `Engine` | `expai` | *Alias* |

### image.ini (5)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `EXIFAnalyzer` | `Handler` | `ezexif` | *Alias* |
| `GD` | `Handler` | `eZImageGDFactory` | `lib/ezimage/classes/ezimagegdfactory.php` |
| `GIFAnalyzer` | `Handler` | `ezgif` | *Alias* |
| `ImageMagick` | `Handler` | `eZImageShellFactory` | `lib/ezimage/classes/ezimageshellfactory.php` |
| `cjwImagine` | `Handler` | `cjwJumperImagineImageFactory` | `extension/cjw_themes_jumper/classes/cjwjumperimagineimagefactory.php` |

### ini.ini (15)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `IniCommandSettings` | `Actions[actions]` | `expIniActionActions` | `kernel/classes/ini/actions/expiniactionactions.php` |
| `IniCommandSettings` | `Actions[add]` | `expIniActionAdd` | `kernel/classes/ini/actions/expiniactionadd.php` |
| `IniCommandSettings` | `Actions[clear]` | `expIniActionClear` | `kernel/classes/ini/actions/expiniactionclear.php` |
| `IniCommandSettings` | `Actions[copy]` | `expIniActionCopy` | `kernel/classes/ini/actions/expiniactioncopy.php` |
| `IniCommandSettings` | `Actions[get]` | `expIniActionGet` | `kernel/classes/ini/actions/expiniactionget.php` |
| `IniCommandSettings` | `Actions[list]` | `expIniActionList` | `kernel/classes/ini/actions/expiniactionlist.php` |
| `IniCommandSettings` | `Actions[move-all]` | `expIniActionMoveAll` | `kernel/classes/ini/actions/expiniactionmoveall.php` |
| `IniCommandSettings` | `Actions[move]` | `expIniActionMove` | `kernel/classes/ini/actions/expiniactionmove.php` |
| `IniCommandSettings` | `Actions[rem]` | `expIniActionRem` | `kernel/classes/ini/actions/expiniactionrem.php` |
| `IniCommandSettings` | `Actions[scopes]` | `expIniActionScopes` | `kernel/classes/ini/actions/expiniactionscopes.php` |
| `IniCommandSettings` | `Actions[set]` | `expIniActionSet` | `kernel/classes/ini/actions/expiniactionset.php` |
| `IniCommandSettings` | `Actions[toggle]` | `expIniActionToggle` | `kernel/classes/ini/actions/expiniactiontoggle.php` |
| `IniCommandSettings` | `Actions[where]` | `expIniActionWhere` | `kernel/classes/ini/actions/expiniactionwhere.php` |
| `IniCommandSettings` | `ScopeProviders[]` | `expIniCoreScopeProvider` | `kernel/classes/ini/expinicorescopeprovider.php` |
| `IniCommandSettings` | `ScopeProviders[]` | `expIniExtensionScopeProvider` | `kernel/classes/ini/expiniextensionscopeprovider.php` |

### kernelservices.ini (223)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Service_datatable.field_source.sqliimport` | `Class` | `expImportDataTableFieldSource` | `extension/sqliimport/classes/exp/expimportdatatablefieldsource.php` |
| `Service_db` | `Class` | `eZDBInterface` | `lib/ezdb/classes/ezdbinterface.php` |
| `Service_db` | `Factory` | `eZDB::instance` | *Alias* |
| `Service_extensions.overrides` | `Class` | `expKernelExtensionOverrideList` | `kernel/classes/expkernelextensionoverridelist.php` |
| `Service_http` | `Class` | `eZHTTPTool` | `lib/ezutils/classes/ezhttptool.php` |
| `Service_http` | `Factory` | `eZHTTPTool::instance` | *Alias* |
| `Service_ini.i18n` | `Class` | `eZINI` | `lib/ezutils/classes/ezini.php` |
| `Service_ini.i18n` | `Factory` | `eZINI::instance` | *Alias* |
| `Service_ini.site` | `Class` | `eZINI` | `lib/ezutils/classes/ezini.php` |
| `Service_ini.site` | `Factory` | `eZINI::instance` | *Alias* |
| `Service_sqliimport.handler.datatable` | `Class` | `expImportDataTableHandler` | `extension/sqliimport/classes/exp/handlers/expimportdatatablehandler.php` |
| `Service_sqliimport.registry` | `Class` | `expImportRegistry` | `extension/sqliimport/classes/exp/engine/expimportregistry.php` |
| `Service_sqliimport.source.airtable` | `Arguments[]` | `expImportAirtableSource` | `extension/sqliimport/classes/exp/sources/expimportairtablesource.php` |
| `Service_sqliimport.source.airtable` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.airtable` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.arangodb` | `Arguments[]` | `expImportArangoDbSource` | `extension/sqliimport/classes/exp/sources/expimportarangodbsource.php` |
| `Service_sqliimport.source.arangodb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.arangodb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.arrow` | `Arguments[]` | `expImportArrowSource` | `extension/sqliimport/classes/exp/sources/expimportarrowsource.php` |
| `Service_sqliimport.source.arrow` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.arrow` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.avro` | `Arguments[]` | `expImportAvroSource` | `extension/sqliimport/classes/exp/sources/expimportavrosource.php` |
| `Service_sqliimport.source.avro` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.avro` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.baserow` | `Arguments[]` | `expImportBaserowSource` | `extension/sqliimport/classes/exp/sources/expimportbaserowsource.php` |
| `Service_sqliimport.source.baserow` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.baserow` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.bigquery` | `Arguments[]` | `expImportBigQuerySource` | `extension/sqliimport/classes/exp/sources/expimportbigquerysource.php` |
| `Service_sqliimport.source.bigquery` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.bigquery` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.cassandra` | `Arguments[]` | `expImportCassandraSource` | `extension/sqliimport/classes/exp/sources/expimportcassandrasource.php` |
| `Service_sqliimport.source.cassandra` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.cassandra` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.cie` | `Arguments[]` | `expImportCieSource` | `extension/sqliimport/classes/exp/sources/expimportciesource.php` |
| `Service_sqliimport.source.cie` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.cie` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.clickhouse` | `Arguments[]` | `expImportClickHouseSource` | `extension/sqliimport/classes/exp/sources/expimportclickhousesource.php` |
| `Service_sqliimport.source.clickhouse` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.clickhouse` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.cosmosdb` | `Arguments[]` | `expImportCosmosDbSource` | `extension/sqliimport/classes/exp/sources/expimportcosmosdbsource.php` |
| `Service_sqliimport.source.cosmosdb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.cosmosdb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.couchbase` | `Arguments[]` | `expImportCouchbaseSource` | `extension/sqliimport/classes/exp/sources/expimportcouchbasesource.php` |
| `Service_sqliimport.source.couchbase` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.couchbase` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.couchdb` | `Arguments[]` | `expImportCouchDbSource` | `extension/sqliimport/classes/exp/sources/expimportcouchdbsource.php` |
| `Service_sqliimport.source.couchdb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.couchdb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.csv` | `Arguments[]` | `expImportCsvSource` | `extension/sqliimport/classes/exp/sources/expimportcsvsource.php` |
| `Service_sqliimport.source.csv` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.csv` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.drupal` | `Arguments[]` | `expImportDrupalSource` | `extension/sqliimport/classes/exp/sources/expimportdrupalsource.php` |
| `Service_sqliimport.source.drupal` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.drupal` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.duckdb` | `Arguments[]` | `expImportDuckDbSource` | `extension/sqliimport/classes/exp/sources/expimportduckdbsource.php` |
| `Service_sqliimport.source.duckdb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.duckdb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.dynamodb` | `Arguments[]` | `expImportDynamoDbSource` | `extension/sqliimport/classes/exp/sources/expimportdynamodbsource.php` |
| `Service_sqliimport.source.dynamodb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.dynamodb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.elasticsearch` | `Arguments[]` | `expImportSearchSource` | `extension/sqliimport/classes/exp/sources/expimportsearchsource.php` |
| `Service_sqliimport.source.elasticsearch` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.elasticsearch` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.exponential_rss` | `Arguments[]` | `expImportRssSource` | `extension/sqliimport/classes/exp/sources/expimportrsssource.php` |
| `Service_sqliimport.source.exponential_rss` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.exponential_rss` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.exponential_site` | `Arguments[]` | `expImportExponentialSiteSource` | `extension/sqliimport/classes/exp/sources/expimportexponentialsitesource.php` |
| `Service_sqliimport.source.exponential_site` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.exponential_site` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.ezpkg` | `Arguments[]` | `expImportEzpkgSource` | `extension/sqliimport/classes/exp/sources/expimportezpkgsource.php` |
| `Service_sqliimport.source.ezpkg` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.ezpkg` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.firebase_rtdb` | `Arguments[]` | `expImportFirebaseSource` | `extension/sqliimport/classes/exp/sources/expimportfirebasesource.php` |
| `Service_sqliimport.source.firebase_rtdb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.firebase_rtdb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.firestore` | `Arguments[]` | `expImportFirestoreSource` | `extension/sqliimport/classes/exp/sources/expimportfirestoresource.php` |
| `Service_sqliimport.source.firestore` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.firestore` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.google_merchant` | `Arguments[]` | `expImportGoogleMerchantSource` | `extension/sqliimport/classes/exp/sources/expimportgooglemerchantsource.php` |
| `Service_sqliimport.source.google_merchant` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.google_merchant` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.google_sheets` | `Arguments[]` | `expImportGoogleSheetsSource` | `extension/sqliimport/classes/exp/sources/expimportgooglesheetssource.php` |
| `Service_sqliimport.source.google_sheets` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.google_sheets` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.hubspot` | `Arguments[]` | `expImportHubSpotSource` | `extension/sqliimport/classes/exp/sources/expimporthubspotsource.php` |
| `Service_sqliimport.source.hubspot` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.hubspot` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.ical` | `Arguments[]` | `expImportIcalSource` | `extension/sqliimport/classes/exp/sources/expimporticalsource.php` |
| `Service_sqliimport.source.ical` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.ical` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.imap` | `Arguments[]` | `expImportImapSource` | `extension/sqliimport/classes/exp/sources/expimportimapsource.php` |
| `Service_sqliimport.source.imap` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.imap` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.influxdb` | `Arguments[]` | `expImportInfluxDbSource` | `extension/sqliimport/classes/exp/sources/expimportinfluxdbsource.php` |
| `Service_sqliimport.source.influxdb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.influxdb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.joomla` | `Arguments[]` | `expImportJoomlaSource` | `extension/sqliimport/classes/exp/sources/expimportjoomlasource.php` |
| `Service_sqliimport.source.joomla` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.joomla` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.json` | `Arguments[]` | `expImportJsonSource` | `extension/sqliimport/classes/exp/sources/expimportjsonsource.php` |
| `Service_sqliimport.source.json` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.json` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.ldap` | `Arguments[]` | `expImportLdapSource` | `extension/sqliimport/classes/exp/sources/expimportldapsource.php` |
| `Service_sqliimport.source.ldap` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.ldap` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.markdown` | `Arguments[]` | `expImportMarkdownSource` | `extension/sqliimport/classes/exp/sources/expimportmarkdownsource.php` |
| `Service_sqliimport.source.markdown` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.markdown` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.media` | `Arguments[]` | `expImportMediaSource` | `extension/sqliimport/classes/exp/sources/expimportmediasource.php` |
| `Service_sqliimport.source.media` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.media` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.mongodb` | `Arguments[]` | `expImportMongoDbSource` | `extension/sqliimport/classes/exp/sources/expimportmongodbsource.php` |
| `Service_sqliimport.source.mongodb` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.mongodb` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.ndjson` | `Arguments[]` | `expImportJsonSource` | `extension/sqliimport/classes/exp/sources/expimportjsonsource.php` |
| `Service_sqliimport.source.ndjson` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.ndjson` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.neo4j` | `Arguments[]` | `expImportNeo4jSource` | `extension/sqliimport/classes/exp/sources/expimportneo4jsource.php` |
| `Service_sqliimport.source.neo4j` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.neo4j` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.notion` | `Arguments[]` | `expImportNotionSource` | `extension/sqliimport/classes/exp/sources/expimportnotionsource.php` |
| `Service_sqliimport.source.notion` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.notion` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.opml` | `Arguments[]` | `expImportOpmlSource` | `extension/sqliimport/classes/exp/sources/expimportopmlsource.php` |
| `Service_sqliimport.source.opml` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.opml` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.podcast` | `Arguments[]` | `expImportRssSource` | `extension/sqliimport/classes/exp/sources/expimportrsssource.php` |
| `Service_sqliimport.source.podcast` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.podcast` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.redis` | `Arguments[]` | `expImportRedisSource` | `extension/sqliimport/classes/exp/sources/expimportredissource.php` |
| `Service_sqliimport.source.redis` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.redis` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.rest_api` | `Arguments[]` | `expImportRestApiSource` | `extension/sqliimport/classes/exp/sources/expimportrestapisource.php` |
| `Service_sqliimport.source.rest_api` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.rest_api` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.rss` | `Arguments[]` | `expImportRssSource` | `extension/sqliimport/classes/exp/sources/expimportrsssource.php` |
| `Service_sqliimport.source.rss` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.rss` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.salesforce` | `Arguments[]` | `expImportSalesforceSource` | `extension/sqliimport/classes/exp/sources/expimportsalesforcesource.php` |
| `Service_sqliimport.source.salesforce` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.salesforce` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.shopify` | `Arguments[]` | `expImportShopifyCsvSource` | `extension/sqliimport/classes/exp/sources/expimportshopifycsvsource.php` |
| `Service_sqliimport.source.shopify` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.shopify` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.sitemap` | `Arguments[]` | `expImportSitemapSource` | `extension/sqliimport/classes/exp/sources/expimportsitemapsource.php` |
| `Service_sqliimport.source.sitemap` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.sitemap` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.snowflake` | `Arguments[]` | `expImportSnowflakeSource` | `extension/sqliimport/classes/exp/sources/expimportsnowflakesource.php` |
| `Service_sqliimport.source.snowflake` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.snowflake` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.spreadsheet` | `Arguments[]` | `expImportSpreadsheetSource` | `extension/sqliimport/classes/exp/sources/expimportspreadsheetsource.php` |
| `Service_sqliimport.source.spreadsheet` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.spreadsheet` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.sql` | `Arguments[]` | `expImportSqlSource` | `extension/sqliimport/classes/exp/sources/expimportsqlsource.php` |
| `Service_sqliimport.source.sql` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.sql` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.supabase` | `Arguments[]` | `expImportSupabaseSource` | `extension/sqliimport/classes/exp/sources/expimportsupabasesource.php` |
| `Service_sqliimport.source.supabase` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.supabase` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.toml` | `Arguments[]` | `expImportYamlSource` | `extension/sqliimport/classes/exp/sources/expimportyamlsource.php` |
| `Service_sqliimport.source.toml` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.toml` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.tsv` | `Arguments[]` | `expImportCsvSource` | `extension/sqliimport/classes/exp/sources/expimportcsvsource.php` |
| `Service_sqliimport.source.tsv` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.tsv` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.vcard` | `Arguments[]` | `expImportVcardSource` | `extension/sqliimport/classes/exp/sources/expimportvcardsource.php` |
| `Service_sqliimport.source.vcard` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.vcard` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.video_feed` | `Arguments[]` | `expImportRssSource` | `extension/sqliimport/classes/exp/sources/expimportrsssource.php` |
| `Service_sqliimport.source.video_feed` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.video_feed` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.webpage` | `Arguments[]` | `expImportWebPageSource` | `extension/sqliimport/classes/exp/sources/expimportwebpagesource.php` |
| `Service_sqliimport.source.webpage` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.webpage` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.woocommerce` | `Arguments[]` | `expImportWooCommerceCsvSource` | `extension/sqliimport/classes/exp/sources/expimportwoocommercecsvsource.php` |
| `Service_sqliimport.source.woocommerce` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.woocommerce` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.wxr` | `Arguments[]` | `expImportWxrSource` | `extension/sqliimport/classes/exp/sources/expimportwxrsource.php` |
| `Service_sqliimport.source.wxr` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.wxr` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.xml` | `Arguments[]` | `expImportXmlSource` | `extension/sqliimport/classes/exp/sources/expimportxmlsource.php` |
| `Service_sqliimport.source.xml` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.xml` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.xrowextract` | `Arguments[]` | `expImportXrowextractSource` | `extension/sqliimport/classes/exp/sources/expimportxrowextractsource.php` |
| `Service_sqliimport.source.xrowextract` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.xrowextract` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.yaml` | `Arguments[]` | `expImportYamlSource` | `extension/sqliimport/classes/exp/sources/expimportyamlsource.php` |
| `Service_sqliimport.source.yaml` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.yaml` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.youtube` | `Arguments[]` | `expImportYouTubeSource` | `extension/sqliimport/classes/exp/sources/expimportyoutubesource.php` |
| `Service_sqliimport.source.youtube` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.youtube` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_sqliimport.source.youtube_page` | `Arguments[]` | `expImportYouTubePageSource` | `extension/sqliimport/classes/exp/sources/expimportyoutubepagesource.php` |
| `Service_sqliimport.source.youtube_page` | `Class` | `expImportSourceEntry` | `extension/sqliimport/classes/exp/expimportsourceentry.php` |
| `Service_sqliimport.source.youtube_page` | `Factory` | `expImportSourceEntry::of` | *Alias* |
| `Service_transfer.audit` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.audit` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.bccie` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.bccie` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.datatable` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.datatable` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.ezodf` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.ezodf` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.infocollector` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.infocollector` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.newsletter` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.newsletter` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.package` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.package` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.pdf` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.pdf` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.registry` | `Class` | `expKernelTransferRegistry` | `kernel/classes/transfer/expkerneltransferregistry.php` |
| `Service_transfer.registry` | `Factory` | `expKernelTransferRegistry::fromContainer` | *Alias* |
| `Service_transfer.rss_export` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.rss_export` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.rss_import` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.rss_import` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.sqliimport` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.sqliimport` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.syndication` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.syndication` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |
| `Service_transfer.xrowextract` | `Class` | `expKernelTransferTool` | `kernel/classes/transfer/expkerneltransfertool.php` |
| `Service_transfer.xrowextract` | `Factory` | `expKernelTransferTool::fromSettings` | *Alias* |

### layout.ini (28)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `OutlineDatatypes` | `DefaultHandler` | `expOutlineStringHandler` | `kernel/classes/pageoutline/datatypes/expoutlinestringhandler.php` |
| `OutlineDatatypes` | `Handler[ezauthor]` | `expOutlineAuthorHandler` | `kernel/classes/pageoutline/datatypes/expoutlineauthorhandler.php` |
| `OutlineDatatypes` | `Handler[ezbinaryfile]` | `expOutlineFileHandler` | `kernel/classes/pageoutline/datatypes/expoutlinefilehandler.php` |
| `OutlineDatatypes` | `Handler[ezboolean]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezcountry]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezdate]` | `expOutlineDateHandler` | `kernel/classes/pageoutline/datatypes/expoutlinedatehandler.php` |
| `OutlineDatatypes` | `Handler[ezdatetime]` | `expOutlineDateHandler` | `kernel/classes/pageoutline/datatypes/expoutlinedatehandler.php` |
| `OutlineDatatypes` | `Handler[ezemail]` | `expOutlineEmailHandler` | `kernel/classes/pageoutline/datatypes/expoutlineemailhandler.php` |
| `OutlineDatatypes` | `Handler[ezfloat]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezidentifier]` | `expOutlineTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinetexthandler.php` |
| `OutlineDatatypes` | `Handler[ezimage]` | `expOutlineImageHandler` | `kernel/classes/pageoutline/datatypes/expoutlineimagehandler.php` |
| `OutlineDatatypes` | `Handler[ezinteger]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezisbn]` | `expOutlineTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinetexthandler.php` |
| `OutlineDatatypes` | `Handler[ezkeyword]` | `expOutlineKeywordHandler` | `kernel/classes/pageoutline/datatypes/expoutlinekeywordhandler.php` |
| `OutlineDatatypes` | `Handler[ezmedia]` | `expOutlineFileHandler` | `kernel/classes/pageoutline/datatypes/expoutlinefilehandler.php` |
| `OutlineDatatypes` | `Handler[ezobjectrelation]` | `expOutlineRelationHandler` | `kernel/classes/pageoutline/datatypes/expoutlinerelationhandler.php` |
| `OutlineDatatypes` | `Handler[ezobjectrelationlist]` | `expOutlineRelationHandler` | `kernel/classes/pageoutline/datatypes/expoutlinerelationhandler.php` |
| `OutlineDatatypes` | `Handler[ezprice]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezrichtext]` | `expOutlineRichTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinerichtexthandler.php` |
| `OutlineDatatypes` | `Handler[ezselection]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezstring]` | `expOutlineTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinetexthandler.php` |
| `OutlineDatatypes` | `Handler[eztags]` | `expOutlineTagsHandler` | `kernel/classes/pageoutline/datatypes/expoutlinetagshandler.php` |
| `OutlineDatatypes` | `Handler[eztext]` | `expOutlineTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinetexthandler.php` |
| `OutlineDatatypes` | `Handler[eztime]` | `expOutlineValueHandler` | `kernel/classes/pageoutline/datatypes/expoutlinevaluehandler.php` |
| `OutlineDatatypes` | `Handler[ezurl]` | `expOutlineUrlHandler` | `kernel/classes/pageoutline/datatypes/expoutlineurlhandler.php` |
| `OutlineDatatypes` | `Handler[ezxmltext]` | `expOutlineRichTextHandler` | `kernel/classes/pageoutline/datatypes/expoutlinerichtexthandler.php` |
| `OutlineDatatypes` | `SkipDatatypes[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `OutlineDatatypes` | `SkipDatatypes[]` | `ezpackage` | `kernel/classes/ezpackage.php` |

### mailpreferences.ini (8)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BounceSettings` | `MessageListeners[]` | `CjwNewsletterMailin` | `extension/cjw_newsletter/classes/deliverability/cjwnewslettermailin.php` |
| `Category_collaboration` | `HandlerClass` | `expNotificationMailCategoryHandler` | `kernel/classes/notification/expnotificationmailcategoryhandler.php` |
| `Category_content` | `HandlerClass` | `expNotificationMailCategoryHandler` | `kernel/classes/notification/expnotificationmailcategoryhandler.php` |
| `Category_newsletter` | `HandlerClass` | `CjwNewsletterMailCategoryHandler` | `extension/cjw_newsletter/classes/cjwnewslettermailcategoryhandler.php` |
| `Category_newsletter_statistics` | `HandlerClass` | `CjwNewsletterStatisticsCategoryHandler` | `extension/cjw_newsletter/classes/statistics/cjwnewsletterstatisticscategoryhandler.php` |
| `Category_sms` | `HandlerClass` | `CjwNewsletterSmsCategoryHandler` | `extension/cjw_newsletter/classes/sms/cjwnewslettersmscategoryhandler.php` |
| `GateSettings` | `EssentialSenders[]` | `expMailPreferencesService` | `kernel/classes/mailpreferences/expmailpreferencesservice.php` |
| `SuppressionSettings` | `Listeners[]` | `CjwNewsletterMailPreferences` | `extension/cjw_newsletter/classes/cjwnewslettermailpreferences.php` |

### menu.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Leftmenu_setup` | `GroupLinks_system[]` | `expqueue` | `extension/expqueue/classes/expqueue.php` |
| `TopAdminMenu` | `Tabs[]` | `eztags` | `extension/eztags/datatypes/eztags/eztags.php` |
| `TopAdminMenu` | `Tabs[]` | `gitmanager` | `extension/git_manager/classes/git_manager.php` |

### migration.ini (35)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CaptionSettings` | `ReuseIgnoreTableList[]` | `ezsession` | `lib/ezsession/classes/ezsession.php` |
| `StepSettings` | `StepTypeList[assert]` | `expMigrationStepAssert` | `kernel/classes/migration/steps/expmigrationstepassert.php` |
| `StepSettings` | `StepTypeList[autoload]` | `expMigrationStepAutoload` | `kernel/classes/migration/steps/expmigrationstepautoload.php` |
| `StepSettings` | `StepTypeList[cache]` | `expMigrationStepCache` | `kernel/classes/migration/steps/expmigrationstepcache.php` |
| `StepSettings` | `StepTypeList[change_class]` | `expChangeClassMigrationStep` | `extension/expchangeclass/classes/expchangeclassmigrationstep.php` |
| `StepSettings` | `StepTypeList[code_file]` | `expMigrationStepCodeFile` | `kernel/classes/migration/steps/expmigrationstepcodefile.php` |
| `StepSettings` | `StepTypeList[command]` | `expMigrationStepCommand` | `kernel/classes/migration/steps/expmigrationstepcommand.php` |
| `StepSettings` | `StepTypeList[content]` | `expMigrationStepContent` | `kernel/classes/migration/steps/expmigrationstepcontent.php` |
| `StepSettings` | `StepTypeList[content_class]` | `expMigrationStepContentClass` | `kernel/classes/migration/steps/expmigrationstepcontentclass.php` |
| `StepSettings` | `StepTypeList[content_class_group]` | `expMigrationStepContentClassGroup` | `kernel/classes/migration/steps/expmigrationstepcontentclassgroup.php` |
| `StepSettings` | `StepTypeList[content_version]` | `expMigrationStepContentVersion` | `kernel/classes/migration/steps/expmigrationstepcontentversion.php` |
| `StepSettings` | `StepTypeList[data]` | `expMigrationStepData` | `kernel/classes/migration/steps/expmigrationstepdata.php` |
| `StepSettings` | `StepTypeList[file]` | `expMigrationStepFile` | `kernel/classes/migration/steps/expmigrationstepfile.php` |
| `StepSettings` | `StepTypeList[graphql]` | `expMigrationStepGraphql` | `kernel/classes/migration/steps/expmigrationstepgraphql.php` |
| `StepSettings` | `StepTypeList[http]` | `expMigrationStepHttp` | `kernel/classes/migration/steps/expmigrationstephttp.php` |
| `StepSettings` | `StepTypeList[image]` | `expMigrationStepImage` | `kernel/classes/migration/steps/expmigrationstepimage.php` |
| `StepSettings` | `StepTypeList[language]` | `expMigrationStepLanguage` | `kernel/classes/migration/steps/expmigrationsteplanguage.php` |
| `StepSettings` | `StepTypeList[layout]` | `expMigrationStepLayout` | `kernel/classes/migration/steps/expmigrationsteplayout.php` |
| `StepSettings` | `StepTypeList[layout_block]` | `expMigrationStepLayoutBlock` | `kernel/classes/migration/steps/expmigrationsteplayoutblock.php` |
| `StepSettings` | `StepTypeList[layout_rule]` | `expMigrationStepLayoutRule` | `kernel/classes/migration/steps/expmigrationsteplayoutrule.php` |
| `StepSettings` | `StepTypeList[location]` | `expMigrationStepLocation` | `kernel/classes/migration/steps/expmigrationsteplocation.php` |
| `StepSettings` | `StepTypeList[mail]` | `expMigrationStepMail` | `kernel/classes/migration/steps/expmigrationstepmail.php` |
| `StepSettings` | `StepTypeList[object_state_group]` | `expMigrationStepObjectStateGroup` | `kernel/classes/migration/steps/expmigrationstepobjectstategroup.php` |
| `StepSettings` | `StepTypeList[reference]` | `expMigrationStepReference` | `kernel/classes/migration/steps/expmigrationstepreference.php` |
| `StepSettings` | `StepTypeList[role]` | `expMigrationStepRole` | `kernel/classes/migration/steps/expmigrationsteprole.php` |
| `StepSettings` | `StepTypeList[schema]` | `expMigrationStepSchemaChange` | `kernel/classes/migration/steps/expmigrationstepschemachange.php` |
| `StepSettings` | `StepTypeList[search]` | `expMigrationStepSearch` | `kernel/classes/migration/steps/expmigrationstepsearch.php` |
| `StepSettings` | `StepTypeList[section]` | `expMigrationStepSection` | `kernel/classes/migration/steps/expmigrationstepsection.php` |
| `StepSettings` | `StepTypeList[settings]` | `expMigrationStepSettings` | `kernel/classes/migration/steps/expmigrationstepsettings.php` |
| `StepSettings` | `StepTypeList[sql]` | `expMigrationStepSql` | `kernel/classes/migration/steps/expmigrationstepsql.php` |
| `StepSettings` | `StepTypeList[tag]` | `expMigrationStepTag` | `kernel/classes/migration/steps/expmigrationsteptag.php` |
| `StepSettings` | `StepTypeList[trash]` | `expMigrationStepTrash` | `kernel/classes/migration/steps/expmigrationsteptrash.php` |
| `StepSettings` | `StepTypeList[url_alias]` | `expMigrationStepUrlAlias` | `kernel/classes/migration/steps/expmigrationstepurlalias.php` |
| `StepSettings` | `StepTypeList[user]` | `expMigrationStepUser` | `kernel/classes/migration/steps/expmigrationstepuser.php` |
| `StepSettings` | `StepTypeList[user_group]` | `expMigrationStepUserGroup` | `kernel/classes/migration/steps/expmigrationstepusergroup.php` |

### notification.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `RuleSettings` | `Alias[keyword]` | `ezkeyword` | `kernel/classes/datatypes/ezkeyword/ezkeyword.php` |
| `TransportSettings` | `DefaultTransport` | `mail` | *Alias* |

### package.ini (23)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CreationSettings` | `HandlerAlias[ezcontentclass]` | `eZContentClassPackageCreator` | `kernel/classes/packagecreators/ezcontentclass/ezcontentclasspackagecreator.php` |
| `CreationSettings` | `HandlerAlias[ezcontentobject]` | `eZContentObjectPackageCreator` | `kernel/classes/packagecreators/ezcontentobject/ezcontentobjectpackagecreator.php` |
| `CreationSettings` | `HandlerAlias[ezextension]` | `eZExtensionPackageCreator` | `kernel/classes/packagecreators/ezextension/ezextensionpackagecreator.php` |
| `CreationSettings` | `HandlerAlias[ezstyle]` | `eZStylePackageCreator` | `kernel/classes/packagecreators/ezstyle/ezstylepackagecreator.php` |
| `CreationSettings` | `HandlerList[]` | `ezcontentobject` | `kernel/classes/ezcontentobject.php` |
| `CreationSettings` | `HandlerList[]` | `ezcontentclass` | `kernel/classes/ezcontentclass.php` |
| `CreationSettings` | `HandlerList[]` | `ezextension` | `lib/ezutils/classes/ezextension.php` |
| `InstallerSettings` | `HandlerAlias[ezcontentobject]` | `eZContentObjectPackageInstaller` | `kernel/classes/packageinstallers/ezcontentobject/ezcontentobjectpackageinstaller.php` |
| `InstallerSettings` | `HandlerAlias[ezinstallscript]` | `eZInstallScriptPackageInstaller` | `kernel/classes/packageinstallers/ezinstallscript/ezinstallscriptpackageinstaller.php` |
| `InstallerSettings` | `HandlerList[]` | `ezcontentobject` | `kernel/classes/ezcontentobject.php` |
| `PackageFormatSettings` | `RawXMLDatatypes[]` | `ezxmltext` | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |
| `PackageSettings` | `HandlerAlias[expstatictarget]` | `expStaticTargetPackageHandler` | `kernel/classes/packagehandlers/expstatictarget/expstatictargetpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezcontentclass]` | `eZContentClassPackageHandler` | `kernel/classes/packagehandlers/ezcontentclass/ezcontentclasspackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezcontentobject]` | `eZContentObjectPackageHandler` | `kernel/classes/packagehandlers/ezcontentobject/ezcontentobjectpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezdesign]` | `eZFilePackageHandler` | `kernel/classes/packagehandlers/ezfile/ezfilepackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezextension]` | `eZExtensionPackageHandler` | `kernel/classes/packagehandlers/ezextension/ezextensionpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezfile]` | `eZFilePackageHandler` | `kernel/classes/packagehandlers/ezfile/ezfilepackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezini]` | `eZFilePackageHandler` | `kernel/classes/packagehandlers/ezfile/ezfilepackagehandler.php` |
| `PackageSettings` | `HandlerAlias[eziniaddon]` | `eZINIAddonPackageHandler` | `kernel/classes/packagehandlers/eziniaddon/eziniaddonpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezinstallscript]` | `eZInstallScriptPackageHandler` | `kernel/classes/packagehandlers/ezinstallscript/ezinstallscriptpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezsql]` | `eZDBPackageHandler` | `kernel/classes/packagehandlers/ezdb/ezdbpackagehandler.php` |
| `PackageSettings` | `HandlerAlias[eztemplate]` | `eZFilePackageHandler` | `kernel/classes/packagehandlers/ezfile/ezfilepackagehandler.php` |
| `PackageSettings` | `HandlerAlias[ezthumbnail]` | `eZFilePackageHandler` | `kernel/classes/packagehandlers/ezfile/ezfilepackagehandler.php` |

### querycache.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `QueryCacheSettings` | `ExcludeTables[]` | `ezsession` | `lib/ezsession/classes/ezsession.php` |

### rest.ini (57)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ApiOperationSettings` | `ProviderList[]` | `expApiEzjscoreBridge` | `kernel/classes/api/ezjscore/expapiezjscorebridge.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiHealthOperations` | `kernel/classes/api/sets/expapihealthoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiTronOperations` | `kernel/classes/api/sets/expapitronoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiSearchOperations` | `kernel/classes/api/sets/expapisearchoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiMediaOperations` | `kernel/classes/api/sets/expapimediaoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiI18nOperations` | `kernel/classes/api/sets/expapii18noperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiSeoOperations` | `kernel/classes/api/sets/expapiseooperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiViewOperations` | `kernel/classes/api/sets/expapiviewoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiWebhookOperations` | `kernel/classes/api/sets/expapiwebhookoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiAccountOperations` | `kernel/classes/api/sets/expapiaccountoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiSiteOperations` | `kernel/classes/api/sets/expapisiteoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiAuditOperations` | `kernel/classes/api/sets/expapiauditoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiAnalyticsOperations` | `kernel/classes/api/sets/expapianalyticsoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiBulkOperations` | `kernel/classes/api/sets/expapibulkoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiEventOperations` | `kernel/classes/api/sets/expapieventoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiFormOperations` | `kernel/classes/api/sets/expapiformoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiCommerceOperations` | `kernel/classes/api/sets/expapicommerceoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiAccessOperations` | `kernel/classes/api/sets/expapiaccessoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiNavigationOperations` | `kernel/classes/api/sets/expapinavigationoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiObjectOperations` | `kernel/classes/api/sets/expapiobjectoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiCacheOperations` | `kernel/classes/api/sets/expapicacheoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiMailPreferenceOperations` | `kernel/classes/api/sets/expapimailpreferenceoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiBookmarkOperations` | `kernel/classes/api/sets/expapibookmarkoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiCommunityOperations` | `kernel/classes/api/sets/expapicommunityoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiFeedOperations` | `kernel/classes/api/sets/expapifeedoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiMigrationOperations` | `kernel/classes/api/sets/expapimigrationoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiExportOperations` | `kernel/classes/api/sets/expapiexportoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiEditorialOperations` | `kernel/classes/api/sets/expapieditorialoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiNotificationOperations` | `kernel/classes/api/sets/expapinotificationoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiLinkOperations` | `kernel/classes/api/sets/expapilinkoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiRoleOperations` | `kernel/classes/api/sets/expapiroleoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiUrlAliasOperations` | `kernel/classes/api/sets/expapiurlaliasoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiContentClassOperations` | `kernel/classes/api/sets/expapicontentclassoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiUserOperations` | `kernel/classes/api/sets/expapiuseroperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiWorkflowOperations` | `kernel/classes/api/sets/expapiworkflowoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expApiCollaborationOperations` | `kernel/classes/api/sets/expapicollaborationoperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expAppStoreApiOperations` | `extension/exp_app_store/classes/api/expappstoreapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expRequestShieldApiOperations` | `extension/exp_request_shield/classes/api/exprequestshieldapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expAiApiOperations` | `extension/expai/classes/api/expaiapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expAiTranslationApiOperations` | `extension/expai/classes/api/expaitranslationapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `expQueueApiOperations` | `extension/expqueue/classes/api/expqueueapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `ezsrApiOperations` | `extension/ezstarrating/classes/api/ezsrapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `eZTagsApiOperations` | `extension/eztags/classes/api/eztagsapioperations.php` |
| `ApiOperationSettings` | `ProviderList[]` | `xrowMetaDataApiOperations` | `extension/xrowmetadata/classes/api/xrowmetadataapioperations.php` |
| `ApiProvider` | `ProviderClass[auth]` | `ezpRestAuthProvider` | `kernel/private/rest/classes/auth/auth_provider.php` |
| `ApiProvider` | `ProviderClass[content]` | `expContentApiRestProvider` | `kernel/classes/contentapi/rest/expcontentapirestprovider.php` |
| `ApiProvider` | `ProviderClass[expwt]` | `expwtRestProvider` | `extension/expwt/classes/rest/expwtrestprovider.php` |
| `ApiProvider` | `ProviderClass[ezp]` | `ezp7xRestApiProvider` | `extension/ezprestapi/classes/rest_provider.php` |
| `ApiProvider` | `ProviderClass[ezpl]` | `ezp7xRestApiProvider` | `extension/ezprestapi/classes/rest_provider.php` |
| `ApiProvider` | `ProviderClass[graphql]` | `expGraphQLRestProvider` | `kernel/classes/graphql/rest/expgraphqlrestprovider.php` |
| `ApiProvider` | `ProviderClass[help]` | `expHelpRestProvider` | `kernel/classes/help/content/rest/exphelprestprovider.php` |
| `ApiProvider` | `ProviderClass[migration]` | `expMigrationRestProvider` | `kernel/classes/migration/rest/expmigrationrestprovider.php` |
| `ApiProvider` | `ProviderClass[openapi.json]` | `expContentApiSpecProvider` | `kernel/classes/contentapi/rest/expcontentapispecprovider.php` |
| `Authentication` | `AuthenticationStyle` | `ezpRestOauthAuthenticationStyle` | `kernel/private/rest/classes/auth/styles/oauth.php` |
| `OutputSettings` | `RendererClass[xhtml]` | `ezpContentXHTMLRenderer` | `kernel/private/rest/classes/renderers/xhtml_content_renderer.php` |
| `RouteSettings` | `RouteSettingImpl` | `ezpRestIniRouteFilter` | `kernel/private/rest/classes/auth/ini_route_security.php` |
| `System` | `PrefixFilterClass` | `ezpRestDefaultRegexpPrefixFilter` | `kernel/private/rest/classes/default_regexp_prefix_filter.php` |

### setup.ini (13)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `DatabaseChoice_alloydb` | `SameEngine` | `AlloyDB for PostgreSQL (Google Cloud)` | *Alias* |
| `DatabaseChoice_citus` | `SameEngine` | `Azure Cosmos DB for PostgreSQL` | *Alias* |
| `DatabaseChoice_cockroachdb` | `SameEngine` | `CockroachDB Cloud` | *Alias* |
| `DatabaseChoice_dolt` | `SameEngine` | `DoltHub hosted Dolt` | *Alias* |
| `DatabaseChoice_hana` | `SameEngine` | `SAP HANA Cloud` | *Alias* |
| `DatabaseChoice_mongodb` | `SameEngine` | `MongoDB Atlas` | *Alias* |
| `DatabaseChoice_mysqli` | `SameEngine` | `Amazon RDS for MySQL and MariaDB, Azure Database for MySQL, Google Cloud SQL for MySQL, Galera Cluster, Percona XtraDB Cluster` | *Alias* |
| `DatabaseChoice_oci8` | `SameEngine` | `Oracle Autonomous Database` | *Alias* |
| `DatabaseChoice_pgsql` | `SameEngine` | `Azure Cosmos DB for PostgreSQL, Amazon RDS for PostgreSQL, Azure Database for PostgreSQL, Google Cloud SQL for PostgreSQL` | *Alias* |
| `DatabaseChoice_singlestore` | `SameEngine` | `SingleStore Helios` | *Alias* |
| `DatabaseChoice_tidb` | `SameEngine` | `TiDB Cloud` | *Alias* |
| `DatabaseChoice_timescaledb` | `SameEngine` | `Tiger Cloud (Timescale Cloud)` | *Alias* |
| `DatabaseChoice_yugabytedb` | `SameEngine` | `YugabyteDB Aeon` | *Alias* |

### shop.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BasketInfoSettings` | `Handler` | `ezdefault` | *Alias* |
| `ExchangeRatesSettings` | `ExchangeRatesUpdateHandler` | `eZECB` | **nicht deklariert** |
| `MathSettings` | `MathHandler` | `eZPHPMath` | `lib/ezmath/classes/mathhandlers/ezphpmath.php` |

### shopaccount.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AccountSettings` | `Handler` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `ConfirmOrderSettings` | `Handler` | `ezdefault` | *Alias* |

### site.ini (134)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Cache_exphelpcontent` | `class` | `expHelpContentRepository` | `kernel/classes/help/content/exphelpcontentrepository.php` |
| `Cache_exphelpcontent` | `purgeClass` | `expHelpContentRepository` | `kernel/classes/help/content/exphelpcontentrepository.php` |
| `Cache_exphelpcontent` | `tags[]` | `exphelp` | `kernel/classes/help/exphelp.php` |
| `Cache_ezjscore` | `class` | `ezjscCacheManager` | `extension/ezjscore/classes/ezjsccachemanager.php` |
| `Cache_restRoutes` | `class` | `ezpRestRoutesCacheClear` | `kernel/private/rest/classes/cache/clear_routes.php` |
| `Cache_restRoutes` | `purgeClass` | `ezpRestRoutesCacheClear` | `kernel/private/rest/classes/cache/clear_routes.php` |
| `ContentFieldMarkerSettings` | `Handlers[]` | `expwtFieldMarkerHandler` | `extension/expwt/classes/expwtfieldmarkerhandler.php` |
| `ContentSettings` | `ContentClassEditHandler` | `eZContentClassEditHandler` | `kernel/classes/ezcontentclassedithandler.php` |
| `ContentSettings` | `DatatypeBlackListForExternal[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |
| `ContentSettings` | `StaticCacheHandler` | `eZStaticCache` | `kernel/classes/ezstaticcache.php` |
| `DatabaseSettings` | `DatabaseImplementation` | `ezmysqli` | *Alias* |
| `DatabaseSettings` | `DatabaseImplementation` | `sqlite3` | `(declared at runtime)` |
| `DatabaseSettings` | `ImplementationAlias[access]` | `expMSAccessDB` | `lib/ezdb/classes/expmsaccessdb.php` |
| `DatabaseSettings` | `ImplementationAlias[alloy]` | `expAlloyDB` | `lib/ezdb/classes/expalloydb.php` |
| `DatabaseSettings` | `ImplementationAlias[alloydb]` | `expAlloyDB` | `lib/ezdb/classes/expalloydb.php` |
| `DatabaseSettings` | `ImplementationAlias[alloydbomni]` | `expAlloyDB` | `lib/ezdb/classes/expalloydb.php` |
| `DatabaseSettings` | `ImplementationAlias[arangodb]` | `expArangoDBDB` | `lib/ezdb/classes/exparangodbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[ase]` | `expASEDB` | `lib/ezdb/classes/expasedb.php` |
| `DatabaseSettings` | `ImplementationAlias[aurora-postgresql]` | `expAuroraPostgreSQLDB` | `lib/ezdb/classes/expaurorapostgresqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[aurora]` | `expAuroraMySQLDB` | `lib/ezdb/classes/expauroramysqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[auroramysql]` | `expAuroraMySQLDB` | `lib/ezdb/classes/expauroramysqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[aurorapostgresql]` | `expAuroraPostgreSQLDB` | `lib/ezdb/classes/expaurorapostgresqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[cassandra]` | `expCassandraDB` | `lib/ezdb/classes/expcassandradb.php` |
| `DatabaseSettings` | `ImplementationAlias[citus]` | `expCitusDB` | `lib/ezdb/classes/expcitusdb.php` |
| `DatabaseSettings` | `ImplementationAlias[citusdata]` | `expCitusDB` | `lib/ezdb/classes/expcitusdb.php` |
| `DatabaseSettings` | `ImplementationAlias[clickhouse]` | `expClickHouseDB` | `lib/ezdb/classes/expclickhousedb.php` |
| `DatabaseSettings` | `ImplementationAlias[cockroach]` | `expCockroachDB` | `lib/ezdb/classes/expcockroachdb.php` |
| `DatabaseSettings` | `ImplementationAlias[cockroachdb]` | `expCockroachDB` | `lib/ezdb/classes/expcockroachdb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmos]` | `expCosmosMongoDB` | `lib/ezdb/classes/expcosmosmongodb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmosdb-postgresql]` | `expCitusDB` | `lib/ezdb/classes/expcitusdb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmosdb]` | `expCosmosMongoDB` | `lib/ezdb/classes/expcosmosmongodb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmosdbpostgresql]` | `expCitusDB` | `lib/ezdb/classes/expcitusdb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmosdbvcore]` | `expCosmosVCoreDB` | `lib/ezdb/classes/expcosmosvcoredb.php` |
| `DatabaseSettings` | `ImplementationAlias[cosmosvcore]` | `expCosmosVCoreDB` | `lib/ezdb/classes/expcosmosvcoredb.php` |
| `DatabaseSettings` | `ImplementationAlias[couchbase]` | `expCouchbaseDB` | `lib/ezdb/classes/expcouchbasedb.php` |
| `DatabaseSettings` | `ImplementationAlias[couchdb]` | `expCouchDBDB` | `lib/ezdb/classes/expcouchdbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[crate]` | `expCrateDB` | `lib/ezdb/classes/expcratedb.php` |
| `DatabaseSettings` | `ImplementationAlias[cratedb]` | `expCrateDB` | `lib/ezdb/classes/expcratedb.php` |
| `DatabaseSettings` | `ImplementationAlias[crdb]` | `expCockroachDB` | `lib/ezdb/classes/expcockroachdb.php` |
| `DatabaseSettings` | `ImplementationAlias[d1]` | `expD1DB` | `lib/ezdb/classes/expd1db.php` |
| `DatabaseSettings` | `ImplementationAlias[db2]` | `expDb2DB` | `lib/ezdb/classes/expdb2db.php` |
| `DatabaseSettings` | `ImplementationAlias[docdb]` | `expDocumentDB` | `lib/ezdb/classes/expdocumentdb.php` |
| `DatabaseSettings` | `ImplementationAlias[documentdb]` | `expDocumentDB` | `lib/ezdb/classes/expdocumentdb.php` |
| `DatabaseSettings` | `ImplementationAlias[dolt]` | `expDoltDB` | `lib/ezdb/classes/expdoltdb.php` |
| `DatabaseSettings` | `ImplementationAlias[doris]` | `expDorisDB` | `lib/ezdb/classes/expdorisdb.php` |
| `DatabaseSettings` | `ImplementationAlias[duckdb]` | `expDuckDBDB` | `lib/ezdb/classes/expduckdbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[ezmysql]` | `eZMySQLiDB` | `lib/ezdb/classes/ezmysqlidb.php` |
| `DatabaseSettings` | `ImplementationAlias[ezmysqli]` | `eZMySQLiDB` | `lib/ezdb/classes/ezmysqlidb.php` |
| `DatabaseSettings` | `ImplementationAlias[ezoracle]` | `eZOracleDB` | `extension/ezoracle/ezdb/dbms-drivers/ezoracledb.php` |
| `DatabaseSettings` | `ImplementationAlias[ezpostgresql]` | `eZPostgreSQLDB` | `lib/ezdb/classes/ezpostgresqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[fb]` | `expFirebirdDB` | `lib/ezdb/classes/expfirebirddb.php` |
| `DatabaseSettings` | `ImplementationAlias[ferret]` | `expFerretDB` | `lib/ezdb/classes/expferretdb.php` |
| `DatabaseSettings` | `ImplementationAlias[ferretdb]` | `expFerretDB` | `lib/ezdb/classes/expferretdb.php` |
| `DatabaseSettings` | `ImplementationAlias[firebird]` | `expFirebirdDB` | `lib/ezdb/classes/expfirebirddb.php` |
| `DatabaseSettings` | `ImplementationAlias[hana]` | `expHANADB` | `lib/ezdb/classes/exphanadb.php` |
| `DatabaseSettings` | `ImplementationAlias[ibm_db2]` | `expDb2DB` | `lib/ezdb/classes/expdb2db.php` |
| `DatabaseSettings` | `ImplementationAlias[ifx]` | `expInformixDB` | `lib/ezdb/classes/expinformixdb.php` |
| `DatabaseSettings` | `ImplementationAlias[informix]` | `expInformixDB` | `lib/ezdb/classes/expinformixdb.php` |
| `DatabaseSettings` | `ImplementationAlias[libsql]` | `expLibSQLDB` | `lib/ezdb/classes/explibsqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[manticore]` | `expManticoreDB` | `lib/ezdb/classes/expmanticoredb.php` |
| `DatabaseSettings` | `ImplementationAlias[materialize]` | `expMaterializeDB` | `lib/ezdb/classes/expmaterializedb.php` |
| `DatabaseSettings` | `ImplementationAlias[materialized]` | `expMaterializeDB` | `lib/ezdb/classes/expmaterializedb.php` |
| `DatabaseSettings` | `ImplementationAlias[memsql]` | `expSingleStoreDB` | `lib/ezdb/classes/expsinglestoredb.php` |
| `DatabaseSettings` | `ImplementationAlias[monetdb]` | `expMonetDBDB` | `lib/ezdb/classes/expmonetdbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[mongodb]` | `expMongoDB` | `lib/ezdb/classes/expmongodb.php` |
| `DatabaseSettings` | `ImplementationAlias[msaccess]` | `expMSAccessDB` | `lib/ezdb/classes/expmsaccessdb.php` |
| `DatabaseSettings` | `ImplementationAlias[mssql]` | `expSQLServerDB` | `lib/ezdb/classes/expsqlserverdb.php` |
| `DatabaseSettings` | `ImplementationAlias[mysql]` | `eZMySQLiDB` | `lib/ezdb/classes/ezmysqlidb.php` |
| `DatabaseSettings` | `ImplementationAlias[mysqli]` | `eZMySQLiDB` | `lib/ezdb/classes/ezmysqlidb.php` |
| `DatabaseSettings` | `ImplementationAlias[neo4j]` | `expNeo4jDB` | `lib/ezdb/classes/expneo4jdb.php` |
| `DatabaseSettings` | `ImplementationAlias[neon]` | `expNeonDB` | `lib/ezdb/classes/expneondb.php` |
| `DatabaseSettings` | `ImplementationAlias[neondb]` | `expNeonDB` | `lib/ezdb/classes/expneondb.php` |
| `DatabaseSettings` | `ImplementationAlias[neptune]` | `expNeptuneDB` | `lib/ezdb/classes/expneptunedb.php` |
| `DatabaseSettings` | `ImplementationAlias[oceanbase]` | `expOceanBaseDB` | `lib/ezdb/classes/expoceanbasedb.php` |
| `DatabaseSettings` | `ImplementationAlias[odbc]` | `expODBCDB` | `lib/ezdb/classes/expodbcdb.php` |
| `DatabaseSettings` | `ImplementationAlias[oracle]` | `eZOracleDB` | `extension/ezoracle/ezdb/dbms-drivers/ezoracledb.php` |
| `DatabaseSettings` | `ImplementationAlias[percona]` | `expPerconaDB` | `lib/ezdb/classes/expperconadb.php` |
| `DatabaseSettings` | `ImplementationAlias[pgadapter]` | `expSpannerPGDB` | `lib/ezdb/classes/expspannerpgdb.php` |
| `DatabaseSettings` | `ImplementationAlias[pgsql]` | `eZPostgreSQLDB` | `lib/ezdb/classes/ezpostgresqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[planetscale]` | `expVitessDB` | `lib/ezdb/classes/expvitessdb.php` |
| `DatabaseSettings` | `ImplementationAlias[postgresql]` | `eZPostgreSQLDB` | `lib/ezdb/classes/ezpostgresqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[pxc]` | `expPerconaXtraDBClusterDB` | `lib/ezdb/classes/expperconaxtradbclusterdb.php` |
| `DatabaseSettings` | `ImplementationAlias[questdb]` | `expQuestDB` | `lib/ezdb/classes/expquestdb.php` |
| `DatabaseSettings` | `ImplementationAlias[risingwave]` | `expRisingWaveDB` | `lib/ezdb/classes/exprisingwavedb.php` |
| `DatabaseSettings` | `ImplementationAlias[rqlite]` | `expRqliteDB` | `lib/ezdb/classes/exprqlitedb.php` |
| `DatabaseSettings` | `ImplementationAlias[saphana]` | `expHANADB` | `lib/ezdb/classes/exphanadb.php` |
| `DatabaseSettings` | `ImplementationAlias[scylla]` | `expScyllaDB` | `lib/ezdb/classes/expscylladb.php` |
| `DatabaseSettings` | `ImplementationAlias[scylladb]` | `expScyllaDB` | `lib/ezdb/classes/expscylladb.php` |
| `DatabaseSettings` | `ImplementationAlias[singlestore]` | `expSingleStoreDB` | `lib/ezdb/classes/expsinglestoredb.php` |
| `DatabaseSettings` | `ImplementationAlias[spanner]` | `expSpannerPGDB` | `lib/ezdb/classes/expspannerpgdb.php` |
| `DatabaseSettings` | `ImplementationAlias[spannerpg]` | `expSpannerPGDB` | `lib/ezdb/classes/expspannerpgdb.php` |
| `DatabaseSettings` | `ImplementationAlias[sqld]` | `expLibSQLDB` | `lib/ezdb/classes/explibsqldb.php` |
| `DatabaseSettings` | `ImplementationAlias[sqlite3]` | `eZSQLite3DB` | `lib/ezdb/classes/ezsqlite3db.php` |
| `DatabaseSettings` | `ImplementationAlias[sqlserver]` | `expSQLServerDB` | `lib/ezdb/classes/expsqlserverdb.php` |
| `DatabaseSettings` | `ImplementationAlias[sqlsrv]` | `expSQLServerDB` | `lib/ezdb/classes/expsqlserverdb.php` |
| `DatabaseSettings` | `ImplementationAlias[starrocks]` | `expStarRocksDB` | `lib/ezdb/classes/expstarrocksdb.php` |
| `DatabaseSettings` | `ImplementationAlias[supabase]` | `expSupabaseDB` | `lib/ezdb/classes/expsupabasedb.php` |
| `DatabaseSettings` | `ImplementationAlias[surrealdb]` | `expSurrealDBDB` | `lib/ezdb/classes/expsurrealdbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[sybase]` | `expASEDB` | `lib/ezdb/classes/expasedb.php` |
| `DatabaseSettings` | `ImplementationAlias[tidb]` | `expTiDBDB` | `lib/ezdb/classes/exptidbdb.php` |
| `DatabaseSettings` | `ImplementationAlias[tigerdata]` | `expTimescaleDB` | `lib/ezdb/classes/exptimescaledb.php` |
| `DatabaseSettings` | `ImplementationAlias[timescale]` | `expTimescaleDB` | `lib/ezdb/classes/exptimescaledb.php` |
| `DatabaseSettings` | `ImplementationAlias[timescaledb]` | `expTimescaleDB` | `lib/ezdb/classes/exptimescaledb.php` |
| `DatabaseSettings` | `ImplementationAlias[turso]` | `expTursoDB` | `lib/ezdb/classes/exptursodb.php` |
| `DatabaseSettings` | `ImplementationAlias[vitess]` | `expVitessDB` | `lib/ezdb/classes/expvitessdb.php` |
| `DatabaseSettings` | `ImplementationAlias[xpand]` | `expXpandDB` | `lib/ezdb/classes/expxpanddb.php` |
| `DatabaseSettings` | `ImplementationAlias[xtradb]` | `expPerconaXtraDBClusterDB` | `lib/ezdb/classes/expperconaxtradbclusterdb.php` |
| `DatabaseSettings` | `ImplementationAlias[ysql]` | `expYugabyteDB` | `lib/ezdb/classes/expyugabytedb.php` |
| `DatabaseSettings` | `ImplementationAlias[yugabyte]` | `expYugabyteDB` | `lib/ezdb/classes/expyugabytedb.php` |
| `DatabaseSettings` | `ImplementationAlias[yugabytedb]` | `expYugabyteDB` | `lib/ezdb/classes/expyugabytedb.php` |
| `MailSettings` | `Transport` | `sendmail` | *Alias* |
| `MailSettings` | `TransportAlias[file]` | `eZFileTransport` | `lib/ezutils/classes/ezfiletransport.php` |
| `MailSettings` | `TransportAlias[sendmail]` | `eZSendmailTransport` | `lib/ezutils/classes/ezsendmailtransport.php` |
| `MailSettings` | `TransportAlias[smtp]` | `eZSMTPTransport` | `lib/ezutils/classes/ezsmtptransport.php` |
| `ReauthSettings` | `CodeHandlers[]` | `expReauthTotpCode` | `kernel/classes/reauth/expreauthtotpcode.php` |
| `ReauthSettings` | `TriggerHandlers[]` | `expwtReauthTriggerHandler` | `extension/expwt/classes/expwtreauthtriggerhandler.php` |
| `RegionalSettings` | `LanguageSwitcherClass` | `ezpLanguageSwitcher` | `kernel/private/classes/ezplanguageswitcher.php` |
| `RoleSettings` | `LimitationHandlers[WorkflowStage]` | `expWorkflowStageLimitation` | `extension/expworkflow/classes/expworkflowstagelimitation.php` |
| `SearchSettings` | `SearchEngine` | `eZSearchEngine` | `kernel/search/plugins/ezsearchengine/ezsearchengine.php` |
| `SearchSettings` | `SearchEngine` | `ezsolr` | `extension/ezfind/search/plugins/ezsolr/ezsolr.php` |
| `Session` | `SessionNameHandler` | `custom` | *Alias* |
| `SignInSecondFactorSettings` | `Handlers[]` | `sevenxAuthentication2faSignIn` | `extension/sevenx_authentication_2fa/classes/sevenxauthentication2fasignin.php` |
| `SiteAccessSettings` | `MobileDeviceFilterClass` | `ezpMobileDeviceRegexpFilter` | `kernel/private/classes/ezpmobiledeviceregexpfilter.php` |
| `SiteSettings` | `ErrorHandler` | `displayerror` | *Alias* |
| `TemplateBridgeSettings` | `ConverterList[stpl-tpl]` | `expSmartyReverseConverter` | `lib/smarty/classes/expsmartyreverseconverter.php` |
| `TemplateBridgeSettings` | `ConverterList[tpl-stpl]` | `expSmartyConverter` | `lib/smarty/classes/expsmartyconverter.php` |
| `TemplateBridgeSettings` | `ConverterList[tpl-twig]` | `expTwigConverter` | `lib/twig/classes/exptwigconverter.php` |
| `TemplateBridgeSettings` | `ConverterList[twig-tpl]` | `expTwigReverseConverter` | `lib/twig/classes/exptwigreverseconverter.php` |
| `TemplateBridgeSettings` | `RendererList[stpl]` | `expSmartyRenderer` | `lib/smarty/classes/expsmartyrenderer.php` |
| `TemplateBridgeSettings` | `RendererList[twig]` | `expTwigRenderer` | `lib/twig/classes/exptwigrenderer.php` |
| `URLTranslator` | `FilterClasses[]` | `eZURLAliasFilterAppendNodeID` | `kernel/private/classes/urlaliasfilters/ezurlaliasfilterappendnodeid.php` |
| `UserSettings` | `LoginHandler[]` | `standard` | *Alias* |
| `UserSettings` | `LoginHandler[]` | `sevenxUser2fa` | **nicht deklariert** |
| `UserSettings` | `LoginHandler[]` | `paex` | *Alias* |

### sqliimport.ini (11)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ContentSettings` | `DefaultDiffHandler` | `SQLIDefaultDiffHandler` | `extension/sqliimport/classes/content/diffhandlers/sqlidefaultdiffhandler.php` |
| `ContentSettings` | `DiffHandlerMap[ezbinaryfile]` | `SQLIBinaryFileDiffHandler` | `extension/sqliimport/classes/content/diffhandlers/sqlibinaryfilediffhandler.php` |
| `ContentSettings` | `DiffHandlerMap[ezimage]` | `SQLIImageDiffHandler` | `extension/sqliimport/classes/content/diffhandlers/sqliimagediffhandler.php` |
| `Source_document_feed` | `Class` | `expOdfImportDocumentFeedSource` | `extension/ezodf/classes/sqliimport/expodfimportdocumentfeedsource.php` |
| `Source_document_urls` | `Class` | `expOdfImportDocumentUrlsSource` | `extension/ezodf/classes/sqliimport/expodfimportdocumenturlssource.php` |
| `Source_documents` | `Class` | `expOdfImportDocumentSource` | `extension/ezodf/classes/sqliimport/expodfimportdocumentsource.php` |
| `Source_google_drive` | `Class` | `expOdfImportGoogleDriveSource` | `extension/ezodf/classes/sqliimport/expodfimportgoogledrivesource.php` |
| `Source_mailbox_documents` | `Class` | `expOdfImportMailboxDocumentsSource` | `extension/ezodf/classes/sqliimport/expodfimportmailboxdocumentssource.php` |
| `Source_onedrive` | `Class` | `expOdfImportOneDriveSource` | `extension/ezodf/classes/sqliimport/expodfimportonedrivesource.php` |
| `Source_webdav` | `Class` | `expOdfImportWebdavSource` | `extension/ezodf/classes/sqliimport/expodfimportwebdavsource.php` |
| `rssimporthandler-HandlerSettings` | `ClassName` | `SQLIRSSImportHandler` | `extension/sqliimport/classes/sourcehandlers/sqlirssimporthandler.php` |

### subitems.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `SubitemsSettings` | `AttributeColumnsExcludedDataTypes[]` | `ezuser` | `kernel/classes/datatypes/ezuser/ezuser.php` |

### subitemscolumns.ini (112)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Column_aliascount` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_allaliases` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_alwaysavailable` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_archivedcount` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_attributecount` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_cancreate` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_canedit` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_canhide` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_canmove` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_canremove` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_cantranslate` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_childclasses` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_childrencount` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_childsortfield` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_childsortorder` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_classgroups` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_classid` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_classidentifier` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_contributors` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_customaliascount` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_customaliases` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_daysonline` | `Handler` | `expSubitemsColumnHandlers::daysOnline` | *Alias* |
| `Column_dayssincemodified` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_dayssincepublished` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_depth` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_draftauthors` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_draftcount` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_editlink` | `Handler` | `expSubitemsColumnHandlers::editLink` | *Alias* |
| `Column_filedownloads` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_filemime` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_filename` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_filesize` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_hasimage` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_hidden` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_historycount` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_imagealt` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imagecount` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imagedimensions` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imageheight` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imagemime` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imagesize` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_imagewidth` | `Class` | `expSubitemsMediaColumn` | `kernel/classes/subitems/columns/expsubitemsmediacolumn.php` |
| `Column_initialcreator` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_initiallanguage` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_invisible` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_iscontainer` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_ismain` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_languagecodes` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_languagecount` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_languagemask` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_latestdraft` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_locationcount` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_locked` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_mainlocation` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_mainnodeid` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_metadescription` | `Class` | `expSubitemsSEOColumn` | `kernel/classes/subitems/columns/expsubitemsseocolumn.php` |
| `Column_metakeywords` | `Class` | `expSubitemsSEOColumn` | `kernel/classes/subitems/columns/expsubitemsseocolumn.php` |
| `Column_metatitle` | `Class` | `expSubitemsSEOColumn` | `kernel/classes/subitems/columns/expsubitemsseocolumn.php` |
| `Column_missingtranslations` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_modifiedage` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_modifiediso` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_modifiedsubnode` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_namelength` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_newestchild` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_newestchildname` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_otherlocations` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_owner` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_ownerid` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_pagetitle` | `Class` | `expSubitemsSEOColumn` | `kernel/classes/subitems/columns/expsubitemsseocolumn.php` |
| `Column_parentname` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_parentnodeid` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_pathidentification` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_pathstring` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_pendingcount` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_publicpath` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_publicurl` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_publishedage` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_publishediso` | `Class` | `expSubitemsDateColumn` | `kernel/classes/subitems/columns/expsubitemsdatecolumn.php` |
| `Column_rating` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_ratingcount` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_readingtime` | `Class` | `expSubitemsReadingTimeColumn` | `kernel/classes/subitems/columns/expsubitemsreadingtimecolumn.php` |
| `Column_rejectedcount` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_relatedcount` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_relatednames` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_reverserelatedcount` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_reverserelatednames` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_searchwords` | `Class` | `expSubitemsPermissionColumn` | `kernel/classes/subitems/columns/expsubitemspermissioncolumn.php` |
| `Column_sectionid` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_sectionidentifier` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_subtreecount` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_systemurl` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_tagcount` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_tags` | `Class` | `expSubitemsRelationColumn` | `kernel/classes/subitems/columns/expsubitemsrelationcolumn.php` |
| `Column_textlength` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_titlelength` | `Class` | `expSubitemsSEOColumn` | `kernel/classes/subitems/columns/expsubitemsseocolumn.php` |
| `Column_urlalias` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_urlslug` | `Class` | `expSubitemsURLColumn` | `kernel/classes/subitems/columns/expsubitemsurlcolumn.php` |
| `Column_useremail` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userenabled` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userfailedlogins` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userlastvisit` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userlocked` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userlogin` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userlogincount` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userrolecount` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_userroles` | `Class` | `expSubitemsUserColumn` | `kernel/classes/subitems/columns/expsubitemsusercolumn.php` |
| `Column_version` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_versioncount` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_versioncreated` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |
| `Column_viewcount` | `Class` | `expSubitemsNodeColumn` | `kernel/classes/subitems/columns/expsubitemsnodecolumn.php` |
| `Column_wordcount` | `Class` | `expSubitemsObjectColumn` | `kernel/classes/subitems/columns/expsubitemsobjectcolumn.php` |
| `Column_workflowprocesses` | `Class` | `expSubitemsVersionColumn` | `kernel/classes/subitems/columns/expsubitemsversioncolumn.php` |

### syscard.ini (16)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Providers` | `ProviderClasses[]` | `expSysCardExponentialProvider` | `kernel/classes/syscard/providers/expsyscardexponentialprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardHostProvider` | `kernel/classes/syscard/providers/expsyscardhostprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardPhpProvider` | `kernel/classes/syscard/providers/expsyscardphpprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardVelocityProvider` | `kernel/classes/syscard/providers/expsyscardvelocityprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardWebServerProvider` | `kernel/classes/syscard/providers/expsyscardwebserverprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardDatabaseProvider` | `kernel/classes/syscard/providers/expsyscarddatabaseprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardSiteProvider` | `kernel/classes/syscard/providers/expsyscardsiteprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardCacheProvider` | `kernel/classes/syscard/providers/expsyscardcacheprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardHelpProvider` | `kernel/classes/syscard/providers/expsyscardhelpprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardCronProvider` | `kernel/classes/syscard/providers/expsyscardcronprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardComposerProvider` | `kernel/classes/syscard/providers/expsyscardcomposerprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardExtensionsProvider` | `kernel/classes/syscard/providers/expsyscardextensionsprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardSiteAccessProvider` | `kernel/classes/syscard/providers/expsyscardsiteaccessprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardSettingsProvider` | `kernel/classes/syscard/providers/expsyscardsettingsprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardQueueProvider` | `kernel/classes/syscard/providers/expsyscardqueueprovider.php` |
| `Providers` | `ProviderClasses[]` | `expSysCardAboutProvider` | `kernel/classes/syscard/providers/expsyscardaboutprovider.php` |

### template.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `AttributeOperator` | `DefaultFormatter` | `html` | *Alias* |
| `AttributeOperator` | `OutputFormatter[html]` | `ezpAttributeOperatorHTMLFormatter` | `kernel/private/eztemplate/ezpattributeoperatorhtmlformatter.php` |
| `AttributeOperator` | `OutputFormatter[text]` | `ezpAttributeOperatorTextFormatter` | `kernel/private/eztemplate/ezpattributeoperatortextformatter.php` |

### tron.ini (3)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `BrowserSettings` | `DefaultEngine` | `chromium` | *Alias* |
| `McpEngine_tron` | `Class` | `tronMcpTronEngine` | `extension/tron/classes/mcpengine/tronmcptronengine.php` |
| `SeoSettings` | `MetaTitleDatatypes[]` | `xrowmetadata` | `extension/xrowmetadata/classes/structs/xrowmetadata.php` |

### uiswitch.ini (2)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `UISwitch_design` | `Class` | `expUISwitchDesignProvider` | `kernel/classes/uiswitch/expuiswitchdesignprovider.php` |
| `UISwitch_language` | `Class` | `expUISwitchLanguageProvider` | `kernel/classes/uiswitch/expuiswitchlanguageprovider.php` |

### upgrade.ini (62)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `UpgradeSettings` | `ExtensionStepList[]` | `expCodeUpgradeStepDraftTable` | `extension/exp_code/classes/expcodeupgradestepdrafttable.php` |
| `UpgradeSettings` | `ExtensionStepList[]` | `expLayoutsUpgradeStepSchema` | `extension/explayouts/classes/explayoutsupgradestepschema.php` |
| `UpgradeSettings` | `ExtensionStepList[]` | `expLayoutsCoreUpgradeStepSpecHistoryTable` | `extension/explayouts_core/classes/explayoutscoreupgradestepspechistorytable.php` |
| `UpgradeSettings` | `ExtensionStepList[]` | `expReactUpgradeStepSsrBundle` | `extension/sevenx_themes_react/classes/expreactupgradestepssrbundle.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepCodeUpdate` | `kernel/classes/upgrade/steps/expupgradestepcodeupdate.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepLibrariesUpdate` | `kernel/classes/upgrade/steps/expupgradesteplibrariesupdate.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepLibrariesInstall` | `kernel/classes/upgrade/steps/expupgradesteplibrariesinstall.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMigrationTables` | `kernel/classes/upgrade/steps/expupgradestepmigrationtables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepRecordTable` | `kernel/classes/upgrade/steps/expupgradesteprecordtable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMigrationRecordingTables` | `kernel/classes/upgrade/steps/expupgradestepmigrationrecordingtables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepSqliteCompositeKeys` | `kernel/classes/upgrade/steps/expupgradestepsqlitecompositekeys.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMongoDBCorrections` | `kernel/classes/upgrade/steps/expupgradestepmongodbcorrections.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepPasswordHashWidth` | `kernel/classes/upgrade/steps/expupgradesteppasswordhashwidth.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepTrashColumns` | `kernel/classes/upgrade/steps/expupgradesteptrashcolumns.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepPdfExportFooter` | `kernel/classes/upgrade/steps/expupgradesteppdfexportfooter.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepRssOpmlPodcast` | `kernel/classes/upgrade/steps/expupgradesteprssopmlpodcast.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOrderStatuses` | `kernel/classes/upgrade/steps/expupgradesteporderstatuses.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepAuditIndexTables` | `kernel/classes/upgrade/steps/expupgradestepauditindextables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepBookmarkFolders` | `kernel/classes/upgrade/steps/expupgradestepbookmarkfolders.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepBookmarkViewTable` | `kernel/classes/upgrade/steps/expupgradestepbookmarkviewtable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepBookmarkViewColumns` | `kernel/classes/upgrade/steps/expupgradestepbookmarkviewcolumns.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMailPreferenceTables` | `kernel/classes/upgrade/steps/expupgradestepmailpreferencetables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepApiKeyTable` | `kernel/classes/upgrade/steps/expupgradestepapikeytable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepTransferRunTable` | `kernel/classes/upgrade/steps/expupgradesteptransferruntable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepDataTableTables` | `kernel/classes/upgrade/steps/expupgradestepdatatabletables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUserSessionTable` | `kernel/classes/upgrade/steps/expupgradestepusersessiontable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOAuthPkceColumns` | `kernel/classes/upgrade/steps/expupgradestepoauthpkcecolumns.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOAuthPublicClients` | `kernel/classes/upgrade/steps/expupgradestepoauthpublicclients.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOAuthOpenIDConnect` | `kernel/classes/upgrade/steps/expupgradestepoauthopenidconnect.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepPasskeyTable` | `kernel/classes/upgrade/steps/expupgradesteppasskeytable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepHelpContentTables` | `kernel/classes/upgrade/steps/expupgradestephelpcontenttables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOrderSiteaccessColumn` | `kernel/classes/upgrade/steps/expupgradestepordersiteaccesscolumn.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUserAuditTable` | `kernel/classes/upgrade/steps/expupgradestepuseraudittable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUserLoginUniqueIndex` | `kernel/classes/upgrade/steps/expupgradestepuserloginuniqueindex.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepContentObjectModifiedIndex` | `kernel/classes/upgrade/steps/expupgradestepcontentobjectmodifiedindex.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepStaticPublishTables` | `kernel/classes/upgrade/steps/expupgradestepstaticpublishtables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUrlMapTables` | `kernel/classes/upgrade/steps/expupgradestepurlmaptables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMigrationDeployTables` | `kernel/classes/upgrade/steps/expupgradestepmigrationdeploytables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUserNotificationTables` | `kernel/classes/upgrade/steps/expupgradestepusernotificationtables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepWebhookEndpointTable` | `kernel/classes/upgrade/steps/expupgradestepwebhookendpointtable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepEncryptionTables` | `kernel/classes/upgrade/steps/expupgradestepencryptiontables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepExtraLanguageTables` | `kernel/classes/upgrade/steps/expupgradestepextralanguagetables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepContentLockTable` | `kernel/classes/upgrade/steps/expupgradestepcontentlocktable.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepKernelTables` | `kernel/classes/upgrade/steps/expupgradestepkerneltables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepActiveExtensionTables` | `kernel/classes/upgrade/steps/expupgradestepactiveextensiontables.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepSiteVersion` | `kernel/classes/upgrade/steps/expupgradestepsiteversion.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMissingUserSettings` | `kernel/classes/upgrade/steps/expupgradestepmissingusersettings.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepTrashRecordsToColumns` | `kernel/classes/upgrade/steps/expupgradesteptrashrecordstocolumns.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepAnonymousPublicPolicies` | `kernel/classes/upgrade/steps/expupgradestepanonymouspublicpolicies.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepEditorPolicies` | `kernel/classes/upgrade/steps/expupgradestepeditorpolicies.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMemberManagement` | `kernel/classes/upgrade/steps/expupgradestepmembermanagement.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepMemberEzjscoreCall` | `kernel/classes/upgrade/steps/expupgradestepmemberezjscorecall.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepUserApproval` | `kernel/classes/upgrade/steps/expupgradestepuserapproval.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepHelpReadPolicy` | `kernel/classes/upgrade/steps/expupgradestephelpreadpolicy.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepHelpClassMetaData` | `kernel/classes/upgrade/steps/expupgradestephelpclassmetadata.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOAuthAuthorizePolicy` | `kernel/classes/upgrade/steps/expupgradestepoauthauthorizepolicy.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepWebsiteSidebar` | `kernel/classes/upgrade/steps/expupgradestepwebsitesidebar.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepReviewHold` | `kernel/classes/upgrade/steps/expupgradestepreviewhold.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepOrderSiteaccessBackfill` | `kernel/classes/upgrade/steps/expupgradestepordersiteaccessbackfill.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepBookmarkViewFill` | `kernel/classes/upgrade/steps/expupgradestepbookmarkviewfill.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepFinishDeploy` | `kernel/classes/upgrade/steps/expupgradestepfinishdeploy.php` |
| `UpgradeSettings` | `StepList[]` | `expUpgradeStepFinishSmoke` | `kernel/classes/upgrade/steps/expupgradestepfinishsmoke.php` |

### upload.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `CreateSettings` | `MimeUploadHandlerMap[application/vnd.oasis.opendocument.text]` | `ezopenofficeuploadhandler` | `extension/ezodf/uploadhandlers/ezopenofficeuploadhandler.php` |

### usernotification.ini (6)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `Type_search.saved_matched` | `Class` | `expSearchAlertNotificationType` | `kernel/classes/usernotification/expsearchalertnotificationtype.php` |
| `Type_workflow.registration_waiting` | `Class` | `expWorkflowRegistrationWaitingType` | `extension/expworkflow/classes/notifications/expworkflowregistrationwaitingtype.php` |
| `Type_workflow.request_refused` | `Class` | `expWorkflowRequestRefusedType` | `extension/expworkflow/classes/notifications/expworkflowrequestrefusedtype.php` |
| `Type_workflow.submitted` | `Class` | `expWorkflowSubmittedType` | `extension/expworkflow/classes/notifications/expworkflowsubmittedtype.php` |
| `Type_workflow.task_waiting` | `Class` | `expWorkflowTaskWaitingType` | `extension/expworkflow/classes/notifications/expworkflowtaskwaitingtype.php` |
| `Type_workflow.timer_expired` | `Class` | `expWorkflowTimerExpiredType` | `extension/expworkflow/classes/notifications/expworkflowtimerexpiredtype.php` |

### velocity.ini (1)

| Abschnitt | Einstellung | Wert | Deklariert in |
| --- | --- | --- | --- |
| `ServerSettings` | `Engine` | `php` | *Alias* |

<!-- generated: exp:rad:survey settings (end) -->

## Stellen, an denen der Kernel sucht

Jede Einstellung, die ein zu durchsuchendes Verzeichnis oder eine zu durchsuchende Erweiterung nennt. Fügen Sie Ihre
Erweiterung zu einer davon hinzu, und Ihre Datei wird gefunden; lassen Sie sie weg, und die Klasse wird nie geladen,
wie korrekt sie auch geschrieben ist. Wenn etwas funktioniert, das nicht funktionieren sollte, oder nicht funktioniert,
das funktionieren sollte, ist die Antwort meistens eine dieser Zeilen.

<!-- generated: exp:rad:survey repositories (start) -->

| INI | Abschnitt | Einstellung | Gesetzt von | Wert |
| --- | --- | --- | --- | --- |
| `binaryfile.ini` | `HandlerSettings` | `ExtensionRepositories` | `kernel` | leer |
| `content.ini` | `ActionSettings` | `ExtensionDirectories` | `kernel` | leer |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `birthday` | `birthday` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `cjw_newsletter` | `cjw_newsletter` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `enhancedselection2` | `enhancedselection2` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `exp_enhanced_link` | `exp_enhanced_link` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `exp_matrix` | `exp_matrix` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `ezflow` | `ezflow` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `ezgmaplocation` | `ezgmaplocation` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `ezmbpaex` | `ezmbpaex` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `ezstarrating` | `ezstarrating` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `eztags` | `eztags` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `hcaptcha` | `hcaptcha` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `kernel` | leer |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `ngclasslist` | `ngclasslist` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `recaptcha` | `recaptcha` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `sevenx_themes_media` | `sevenx_themes_media` |
| `content.ini` | `DataTypeSettings` | `ExtensionDirectories` | `xrowmetadata` | `xrowmetadata` |
| `content.ini` | `DataTypeSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/datatypes` |
| `content.ini` | `EditSettings` | `ExtensionDirectories` | `expwt` | `expwt` |
| `content.ini` | `EditSettings` | `ExtensionDirectories` | `kernel` | leer |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `bccie` | `bccie` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `bcgooglesitemaps` | `bcgooglesitemaps` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `cjw_newsletter` | `cjw_newsletter` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `cjw_tmv` | `cjw_tmv` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `exp_matrix` | `exp_matrix` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `exp_proxy_purge` | `exp_proxy_purge` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `exp_request_shield` | `exp_request_shield` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `expai` | `expai` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `expqueue` | `expqueue` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `expworkflow` | `expworkflow` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `ezfind` | `ezfind` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `ezflow` | `ezflow` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `ezmbpaex` | `ezmbpaex` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `ezodf` | `ezodf` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `ezoracle` | `ezoracle` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `kernel` | leer |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `sqliimport` | `sqliimport` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `syndication` | `syndication` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `xrowextract` | `xrowextract` |
| `cronjob.ini` | `CronjobSettings` | `ExtensionDirectories` | `xrowmetadata` | `xrowmetadata` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `bccie` | `bccie` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `bcgooglesitemaps` | `bcgooglesitemaps` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `bcwebsitestatistics` | `bcwebsitestatistics` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `birthday` | `birthday` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `cjw_newsletter` | `cjw_newsletter` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `cjw_themes_jumper` | `cjw_themes_jumper` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `cjw_tmv` | `cjw_tmv` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `enhancedselection2` | `enhancedselection2` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_adminui` | `exp_adminui` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_app_store` | `exp_app_store` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_code` | `exp_code` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_enhanced_link` | `exp_enhanced_link` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_matrix` | `exp_matrix` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_oe_tiptap` | `exp_oe_tiptap` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_proxy_purge` | `exp_proxy_purge` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exp_request_shield` | `exp_request_shield` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expai` | `expai` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expchangeclass` | `expchangeclass` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exphelpsite` | `exphelpsite` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expimageeditor` | `expimageeditor` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_content_browser_ui` | `explayouts_content_browser_ui` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_relation_list_query` | `explayouts_relation_list_query` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_site_api` | `explayouts_site_api` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_tags_query` | `explayouts_tags_query` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_ui_api` | `explayouts_ui_api` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts_ui` | `explayouts_ui` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `explayouts` | `explayouts` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `exponential_editor_assets` | `exponential_editor_assets` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expqueue` | `expqueue` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expservices` | `expservices` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expsite_api` | `expsite_api` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expsite_core` | `expsite_core` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expui` | `expui` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expworkflow` | `expworkflow` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `expwt` | `expwt` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezautosave` | `ezautosave` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezdemo` | `ezdemo` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezfind` | `ezfind` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezflow` | `ezflow` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezgmaplocation` | `ezgmaplocation` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezie` | `ezie` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezjscore` | `ezjscore` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezmbpaex` | `ezmbpaex` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezmultiupload` | `ezmultiupload` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezodf` | `ezodf` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezoe` | `ezoe` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezownerchange` | `ezownerchange` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezstarrating` | `ezstarrating` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `eztags` | `eztags` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezupdate` | `ezupdate` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ezwebin` | `ezwebin` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `git_manager` | `git_manager` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `hcaptcha` | `hcaptcha` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `kernel` | leer |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `ngclasslist` | `ngclasslist` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `powercontent` | `powercontent` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `recaptcha` | `recaptcha` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sevenx_dse` | `sevenx_dse` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sevenx_themes_media` | `sevenx_themes_media` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sevenx_themes_react` | `sevenx_themes_react` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sevenx_themes_simple` | `sevenx_themes_simple` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `sqliimport` | `sqliimport` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `swark` | `swark` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `syndication` | `syndication` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `tron` | `tron` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `xrowextract` | `xrowextract` |
| `design.ini` | `ExtensionSettings` | `DesignExtensions` | `xrowmetadata` | `xrowmetadata` |
| `ezxml.ini` | `HandlerSettings` | `ExtensionRepositories` | `ezoe` | `ezoe` |
| `file.ini` | `ClusteringSettings` | `ExtensionDirectories` | `ezoracle` | `ezoracle` |
| `icon.ini` | `ExtensionSettings` | `IconExtensions` | `kernel` | leer |
| `migration.ini` | `MigrationSettings` | `ExtensionDirectory` | `kernel` | `migrations` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `bccie` | `bccie` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `bcgooglesitemaps` | `bcgooglesitemaps` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `cjw_newsletter` | `cjw_newsletter` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `cjw_tmv` | `cjw_tmv` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_app_store` | `exp_app_store` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_code` | `exp_code` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_matrix` | `exp_matrix` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_oe_tiptap` | `exp_oe_tiptap` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_proxy_purge` | `exp_proxy_purge` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `exp_request_shield` | `exp_request_shield` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expai` | `expai` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expchangeclass` | `expchangeclass` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expimageeditor` | `expimageeditor` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `explayouts_content_browser_ui` | `explayouts_content_browser_ui` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `explayouts_ui_api` | `explayouts_ui_api` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `explayouts_ui` | `explayouts_ui` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `explayouts` | `explayouts` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expqueue` | `expqueue` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expui` | `expui` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expworkflow` | `expworkflow` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `expwt` | `expwt` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezfind` | `ezfind` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezflow` | `ezflow` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezgmaplocation` | `ezgmaplocation` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezie` | `ezie` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezjscore` | `ezjscore` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezmbpaex` | `ezmbpaex` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezmultiupload` | `ezmultiupload` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezodf` | `ezodf` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezoe` | `ezoe` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezownerchange` | `ezownerchange` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezpaypal` | `ezpaypal` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `eztags` | `eztags` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `ezupdate` | `ezupdate` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `git_manager` | `git_manager` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `hcaptcha` | `hcaptcha` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `kernel` | leer |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `powercontent` | `powercontent` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `recaptcha` | `recaptcha` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `sevenx_dse` | `sevenx_dse` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `sevenx_themes_media` | `sevenx_themes_media` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `sqliimport` | `sqliimport` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `syndication` | `syndication` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `tron` | `tron` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `xrowextract` | `xrowextract` |
| `module.ini` | `ModuleSettings` | `ExtensionRepositories` | `xrowmetadata` | `xrowmetadata` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `bccie` | `bccie` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `cjw_newsletter` | `newsletter` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `cjw_tmv` | `cjw_tmv` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_app_store` | `appstore` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_code` | `visual` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_matrix` | `expmatrix` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_oe_tiptap` | `exp_oe_tiptap` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_proxy_purge` | `exp_proxy_purge` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `exp_request_shield` | `requestshield` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expai` | `expai` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expimageeditor` | `expimageeditor` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `explayouts_content_browser_ui` | `explayouts_content_browser_ui` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `explayouts_ui_api` | `explayouts_ui_api` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `explayouts_ui` | `explayouts_ui` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `explayouts` | `explayouts` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expqueue` | `expqueue` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expui` | `expui` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expworkflow` | `expworkflow` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `expwt` | `expwt` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezfind` | `ezfind` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezflow` | `ezflow`, `flash` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezgmaplocation` | `ezgmaplocation` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezie` | `ezie` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezjscore` | `ezjscore` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezmbpaex` | `userpaex` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezmultiupload` | `ezmultiupload` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezodf` | `ezodf` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezoe` | `ezoe` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezownerchange` | `owner` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezpaypal` | `paypal` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `eztags` | `tags` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `ezupdate` | `update` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `git_manager` | `git_manager` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `hcaptcha` | `hcaptcha` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `kernel` | `analytics`, `apikey`, `audit`, `class`, `collaboration`, `contentcheck`, `csp`, `customtag`, `contentfinder`, `content`, `datatable`, `encryption`, `error`, `exphelp`, `graphql`, `ezinfo`, `infocollector`, `layout`, `mailpreferences`, `migration`, `moderation`, `notification`, `oauth`, `oauthadmin`, `package`, `pdf`, `role`, `rss`, `search`, `secrets`, `directupload`, `section`, `settings`, `setup`, `shop`, `state`, `staticpublish`, `trigger`, `uiswitch`, `url`, `user`, `usernotification`, `visual`, `webhook`, `workflow`, `switchlanguage` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `powercontent` | `powercontent` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `recaptcha` | `recaptcha` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `sevenx_authentication_2fa` | `user2fa` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `sevenx_dse` | `dse` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `sevenx_themes_media` | `info-collection` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `sqliimport` | `sqliimport` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `tron` | `tron` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `xrowextract` | `xrowextract` |
| `module.ini` | `ModuleSettings` | `ModuleList` | `xrowmetadata` | `sitemaps` |
| `notification.ini` | `NotificationEventHandlerSettings` | `ExtensionDirectories` | `cjw_newsletter` | `cjw_newsletter` |
| `notification.ini` | `NotificationEventHandlerSettings` | `ExtensionDirectories` | `kernel` | leer |
| `notification.ini` | `NotificationEventHandlerSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/notification/handler/` |
| `notification.ini` | `NotificationEventTypeSettings` | `ExtensionDirectories` | `kernel` | leer |
| `notification.ini` | `NotificationEventTypeSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/notification/event/` |
| `notification.ini` | `RuleSettings` | `ExtensionDirectories` | `kernel` | leer |
| `notification.ini` | `RuleSettings` | `RepositoryDirectories` | `kernel` | `kernel/notification/rules` |
| `package.ini` | `PackageSettings` | `ExtensionDirectories` | `kernel` | leer |
| `package.ini` | `PackageSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes` |
| `shop.ini` | `BasketInfoSettings` | `ExtensionDirectories` | `kernel` | leer |
| `shop.ini` | `BasketInfoSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/basketinfohandlers` |
| `shop.ini` | `ExchangeRatesSettings` | `ExtensionDirectories` | `kernel` | leer |
| `shop.ini` | `ExchangeRatesSettings` | `RepositoryDirectories` | `kernel` | `kernel/shop/classes/exchangeratehandlers` |
| `shop.ini` | `ShippingSettings` | `ExtensionDirectories` | `kernel` | leer |
| `shop.ini` | `ShippingSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/shippinghandlers` |
| `shop.ini` | `VATSettings` | `ExtensionDirectories` | `kernel` | leer |
| `shop.ini` | `VATSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/vathandlers` |
| `shopaccount.ini` | `HandlerSettings` | `ExtensionRepositories` | `kernel` | leer |
| `site.ini` | `DesignSettings` | `DesignExtensions` | `expsite_app` | `expsite_app` |
| `site.ini` | `DesignSettings` | `DesignLocationCache` | `kernel` | `disabled` |
| `site.ini` | `DesignSettings` | `DesignLocationCache` | `override` | `enabled` |
| `site.ini` | `ExtensionSettings` | `ActiveAccessExtensions` | `kernel` | leer |
| `site.ini` | `ExtensionSettings` | `ActiveExtensions` | `expsite_app` | `expsite_app` |
| `site.ini` | `ExtensionSettings` | `ActiveExtensions` | `kernel` | `xrowmetadata` |
| `site.ini` | `ExtensionSettings` | `ActiveExtensions` | `override` | `ezjscore`, `ezoe`, `ezformtoken`, `xrowmetadata`, `expui`, `expservices`, `expqueue`, `ezoracle`, `exp_oe_tiptap`, `expwt`, `ezstarrating`, `ezgmaplocation`, `ezautosave`, `ezodf`, `ezie`, `ezprestapi`, `ezpaypal`, `owsimpleoperator`, `swark`, `bcgooglesitemaps`, `bcwebsitestatistics`, `bccie`, `xrowextract`, `enhancedezbinaryfile`, `enhancedselection2`, `birthday`, `ezwebin`, `ezmultiupload`, `syndication`, `ezupdate`, `git_manager`, `eztags`, `ngclasslist`, `explayouts`, `explayouts_core`, `explayouts_api`, `explayouts_standard`, `explayouts_site_api`, `explayouts_relation_list_query`, `explayouts_tags_query`, `explayouts_content_browser_core`, `explayouts_content_browser`, `explayouts_content_browser_ui`, `explayouts_ui`, `explayouts_ui_api`, `expquery_translator`, `expsite_core`, `expsite_api`, `expsite_app`, `exp_enhanced_link`, `exp_request_shield`, `exp_app_store`, `tron`, `exponential_editor_assets`, `exp_code`, `exp_proxy_purge`, `expchangeclass`, `ezownerchange`, `cjw_newsletter`, `recaptcha`, `hcaptcha`, `sevenx_authentication_2fa`, `powercontent`, `sevenx_dse`, `sevenx_themes_media`, `sevenx_themes_simple`, `ezurlmultisite`, `expimageeditor` |
| `site.ini` | `ExtensionSettings` | `AdditionalExtensionDirectories` | `kernel` | leer |
| `site.ini` | `ExtensionSettings` | `ExtensionDirectory` | `kernel` | `extension` |
| `site.ini` | `RSSSettings` | `ActiveExtensions` | `kernel` | leer |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `bccie` | `bccie` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `bcwebsitestatistics` | `bcwebsitestatistics` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `birthday` | `birthday` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `cjw_newsletter` | `cjw_newsletter` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `enhancedselection2` | `enhancedselection2` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `exp_enhanced_link` | `exp_enhanced_link` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `exp_matrix` | `exp_matrix` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `exp_oe_tiptap` | `exp_oe_tiptap` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `exp_request_shield` | `exp_request_shield` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expai` | `expai` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expchangeclass` | `expchangeclass` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expimageeditor` | `expimageeditor` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `explayouts_content_browser_ui` | `explayouts_content_browser_ui` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `explayouts_ui_api` | `explayouts_ui_api` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `explayouts_ui` | `explayouts_ui` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `explayouts` | `explayouts` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expqueue` | `expqueue` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expui` | `expui` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expworkflow` | `expworkflow` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `expwt` | `expwt` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezautosave` | `ezautosave` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezdemo` | `ezdemo` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezfind` | `ezfind` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezflow` | `ezflow` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezgmaplocation` | `ezgmaplocation` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezie` | `ezie` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezjscore` | `ezjscore` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezmbpaex` | `ezmbpaex` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezmultiupload` | `ezmultiupload` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezodf` | `ezodf` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezoe` | `ezoe` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezownerchange` | `ezownerchange` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezstarrating` | `ezstarrating` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `eztags` | `eztags` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezupdate` | `ezupdate` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ezwebin` | `ezwebin` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `git_manager` | `git_manager` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `hcaptcha` | `hcaptcha` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `kernel` | leer |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `ngclasslist` | `ngclasslist` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `powercontent` | `powercontent` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `recaptcha` | `recaptcha` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `sevenx_dse` | `sevenx_dse` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `sevenx_themes_simple` | `sevenx_themes_simple` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `sqliimport` | `sqliimport` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `syndication` | `syndication` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `tron` | `tron` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `xrowextract` | `xrowextract` |
| `site.ini` | `RegionalSettings` | `TranslationExtensions` | `xrowmetadata` | `xrowmetadata` |
| `site.ini` | `SearchSettings` | `ExtensionDirectories` | `ezfind` | `ezfind` |
| `site.ini` | `SearchSettings` | `ExtensionDirectories` | `kernel` | leer |
| `site.ini` | `TemplateSettings` | `AutoloadPathList` | `bcwebsitestatistics` | `extension/bcwebsitestatistics/autoloads/` |
| `site.ini` | `TemplateSettings` | `AutoloadPathList` | `kernel` | `lib/eztemplate/classes/`, `kernel/common/`, `lib/ezpdf/classes/`, `lib/smarty/classes/`, `lib/twig/classes/`, `kernel/private/eztemplate/` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `cjw_newsletter` | `cjw_newsletter` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `enhancedezbinaryfile` | `enhancedezbinaryfile` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `exp_matrix` | `exp_matrix` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `expai` | `expai` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `explayouts_ui` | `explayouts_ui` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `explayouts` | `explayouts` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `expui` | `expui` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `expwt` | `expwt` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezdemo` | `ezdemo` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezfind` | `ezfind` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezflow` | `ezflow` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezjscore` | `ezjscore` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezoe` | `ezoe` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezstarrating` | `ezstarrating` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `eztags` | `eztags` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezurlmultisite` | `ezurlmultisite` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `ezwebin` | `ezwebin` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `hcaptcha` | `hcaptcha` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `kernel` | leer |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `owsimpleoperator` | `owsimpleoperator` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `powercontent` | `powercontent` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `recaptcha` | `recaptcha` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `sevenx_themes_media` | `sevenx_themes_media` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `swark` | `swark` |
| `site.ini` | `TemplateSettings` | `ExtensionAutoloadPath` | `xrowmetadata` | `xrowmetadata` |
| `site.ini` | `TemplateSettings` | `ExtensionRepositories` | `bcwebsitestatistics` | `bcwebsitestatistics` |
| `site.ini` | `UserSettings` | `ExtensionDirectory` | `ezmbpaex` | `ezmbpaex` |
| `site.ini` | `UserSettings` | `ExtensionDirectory` | `kernel` | leer |
| `site.ini` | `UserSettings` | `ExtensionDirectory` | `sevenx_authentication_2fa` | `sevenx_authentication_2fa` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `bcwebsitestatistics` | `bcwebsitestatistics` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `exp_matrix` | `exp_matrix` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `expai` | `expai` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `expworkflow` | `expworkflow` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `ezflow` | `ezflow` |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `kernel` | leer |
| `workflow.ini` | `EventSettings` | `ExtensionDirectories` | `swark` | `swark` |
| `workflow.ini` | `EventSettings` | `RepositoryDirectories` | `bcwebsitestatistics` | `extension/bcwebsitestatistics/workflowtypes` |
| `workflow.ini` | `EventSettings` | `RepositoryDirectories` | `kernel` | `kernel/classes/workflowtypes` |

<!-- generated: exp:rad:survey repositories (end) -->

## Schnittstellen und abstrakte Klassen

Was der Kernel deklariert, damit jemand anderes es implementiert, die schwersten zuerst. Die mit vielen Methoden und
einer Implementierung sind das tiefe Wasser: Sie zu ersetzen heißt, für alles einzustehen, wofür die ausgelieferte
bereits einsteht.

<!-- generated: exp:rad:survey contracts (start) -->

| Vertrag | Art | Methoden | Implementiert von |
| --- | --- | --- | --- |
| `eZClusterFileHandlerInterface` | Schnittstelle | 44 | `eZFSFileHandler`, `expDispatchClusterFileHandler` |
| `expExtensionWizard` | abstrakte Klasse | 33 | `expContentExtensionWizard`, `expDatatypeWizard`, `expDesignExtensionWizard`, `expHandlerWizard`, `expKernelOverrideWizard`, `expModuleExtensionWizard`, `expModuleTableWizard`, `expModuleWizard`, `expSettingsExtensionWizard`, `expTemplateExtensionWizard`, `expWorkflowEventWizard` |
| `expSubitemsColumn` | abstrakte Klasse | 32 | `expSubitemsAttributeColumn`, `expSubitemsBuiltinColumn`, `expSubitemsCallableColumn`, `expSubitemsReadingTimeColumn`, `expSubitemsTemplateColumn` |
| `expGraphDocumentStore` | abstrakte Klasse | 27 | `expArangoDBStore`, `expSurrealDBStore` |
| `expDFSFileHandlerDBBackendInterface` | Schnittstelle | 26 | `eZDFSFileHandlerMySQLiBackend`, `expDFSFileHandlerMongoDBBackend`, `expDFSFileHandlerOracleBackend`, `expDFSFileHandlerPostgresqlBackend`, `expDFSFileHandlerSQLServerBackend`, `expDFSFileHandlerSQLiteBackend` |
| `expMigrationPhp` | abstrakte Klasse | 24 | *noch nichts* |
| `ExpurlBase` | abstrakte Klasse | 22 | `Expurlbatches`, `Expurlexport`, `Expurlfrom404`, `Expurlfromsitemap`, `Expurlimport`, `Expurlsuggest`, `Expurltest`, `Expurlundo` |
| `ExpuserBase` | abstrakte Klasse | 21 | `Expuser2fa`, `Expuserapprove`, `Expuseraudit`, `Expuserbulk`, `Expuserchecklogin`, `Expusercreate`, `Expuserdelete`, `Expuserdisable`, `Expuseredit`, `Expuserenable`, `Expuserexport`, `Expusergroups`, `Expuserhygiene`, `Expuserimport`, `Expuserlist`, `Expuserpending`, `Expuserpurgeleftovers`, `Expuserrequirepasswordchange`, `Expuserresendactivation`, `Expuserresetpassword`, `Expuserroles`, `Expusersessions`, `Expusershow`, `Expuserunlock`, `Expuserwhoami` |
| `ExpmigrationBase` | abstrakte Klasse | 20 | `Expmigrationcaption`, `Expmigrationcheck`, `Expmigrationconvert`, `Expmigrationdeploy`, `Expmigrationdryrun`, `Expmigrationgenerate`, `Expmigrationheal`, `Expmigrationmigrate`, `Expmigrationpush`, `Expmigrationreposplit`, `Expmigrationresume`, `Expmigrationrollback`, `Expmigrationstatus` |
| `ExpstaticBase` | abstrakte Klasse | 20 | `Expstaticbuild`, `Expstaticdiff`, `Expstaticdns`, `Expstaticgithub`, `Expstatickeys`, `Expstaticpublish`, `Expstaticpush`, `Expstaticrollback`, `Expstaticserve`, `Expstaticstatus`, `Expstatictargets` |
| `expContentJobBatchType` | abstrakte Klasse | 19 | `expContentJobAddLocation`, `expContentJobHideSubtree`, `expContentJobMoveSubtree`, `expContentJobRemoveLocation`, `expContentJobSectionSubtree`, `expContentJobStateSubtree` |
| `expMigrationStepContentBase` | abstrakte Klasse | 19 | `expMigrationStepContentVersion`, `expMigrationStepFile` |
| `expSubitemsFieldColumn` | abstrakte Klasse | 18 | `expSubitemsDateColumn`, `expSubitemsMediaColumn`, `expSubitemsNodeColumn`, `expSubitemsObjectColumn`, `expSubitemsPermissionColumn`, `expSubitemsRelationColumn`, `expSubitemsSEOColumn`, `expSubitemsURLColumn`, `expSubitemsUserColumn`, `expSubitemsVersionColumn` |
| `expHANATransport` | abstrakte Klasse | 17 | `expHANAODBCTransport` |
| `expRequestPatternRuleSet` | abstrakte Klasse | 17 | `expRequestRuleSetInjection`, `expRequestRuleSetProbes`, `expRequestRuleSetScanner`, `expRequestRuleSetTraversal` |
| `ezpClusterGateway` | abstrakte Klasse | 17 | `expDfsMongoDBClusterGateway`, `expDfsOracleClusterGateway`, `expDfsPostgresqlClusterGateway`, `expDfsSQLServerClusterGateway`, `expDfsSQLiteClusterGateway`, `ezpDbOracleClusterGateway`, `ezpDfsMySQLiClusterGateway`, `ezpDfsOracleClusterGateway` |
| `ezpSessionHandler` | abstrakte Klasse | 17 | `ezpSessionHandlerDB`, `ezpSessionHandlerPHP`, `ezpSessionHandlerSymfony` |
| `expDb2Transport` | abstrakte Klasse | 16 | `expDb2IbmDb2Transport`, `expDb2PDOTransport` |
| `expFirebirdTransport` | abstrakte Klasse | 16 | `expFirebirdPDOTransport` |
| `expUpgradeSchemaStep` | abstrakte Klasse | 16 | `expUpgradeStepBookmarkFolders`, `expUpgradeStepBookmarkViewColumns`, `expUpgradeStepContentLockTable`, `expUpgradeStepContentObjectModifiedIndex`, `expUpgradeStepDataTableTables`, `expUpgradeStepEncryptionTables`, `expUpgradeStepExtraLanguageTables`, `expUpgradeStepHelpContentTables`, `expUpgradeStepKernelTables`, `expUpgradeStepMailPreferenceTables`, `expUpgradeStepMigrationDeployTables`, `expUpgradeStepMigrationRecordingTables`, `expUpgradeStepMigrationTables`, `expUpgradeStepOAuthOpenIDConnect`, `expUpgradeStepOAuthPkceColumns`, `expUpgradeStepOAuthPublicClients`, `expUpgradeStepOrderSiteaccessColumn`, `expUpgradeStepPdfExportFooter`, `expUpgradeStepRssOpmlPodcast`, `expUpgradeStepStaticPublishTables`, `expUpgradeStepTrashColumns`, `expUpgradeStepUrlMapTables`, `expUpgradeStepUserNotificationTables`, `expUpgradeStepUserSessionTable`, `expUpgradeStepWebhookEndpointTable` |
| `UpgradeBase` | abstrakte Klasse | 15 | `Upgrade`, `Upgradebackup`, `Upgradecaptions`, `Upgradecode`, `Upgradedatabase`, `Upgradefinish`, `Upgradelibraries`, `Upgraderollback`, `Upgradescripts`, `Upgradestatus`, `Upgradesteps`, `Upgradeverify` |
| `expMigrationStepLayoutBase` | abstrakte Klasse | 15 | *noch nichts* |
| `expSysCardBaseProvider` | abstrakte Klasse | 15 | `expSysCardAboutProvider`, `expSysCardCacheProvider`, `expSysCardComposerProvider`, `expSysCardCronProvider`, `expSysCardDatabaseProvider`, `expSysCardExponentialProvider`, `expSysCardExtensionsProvider`, `expSysCardHelpProvider`, `expSysCardHostProvider`, `expSysCardPhpProvider`, `expSysCardQueueProvider`, `expSysCardSettingsProvider`, `expSysCardSiteAccessProvider`, `expSysCardSiteProvider`, `expSysCardVelocityProvider`, `expSysCardWebServerProvider` |
| `Command` | abstrakte Klasse | 14 | `Accesscheck`, `Addanonymouspublicpolicies`, `Adddefaultstates`, `Addeditorpolicies`, `Addexphelpreadpolicy`, `Addmembermanagement`, `Addoauthauthorizepolicy`, `Addpolicies`, `Adduserapproval`, `Archive`, `Audit`, `Autoloadoverrides`, `BackupCreate`, `BackupDelete`, `BackupInfo`, `BackupList`, `Benchmark`, `Cache`, `Changeclass`, `Changelog`, `Changelog2xmltext`, `Checkclasses`, `Checkdbfiles`, `ClassLanguages`, `Cleanuppolicies`, `Cleanuprss`, `Cleanupversions`, `Clusterize`, `Clusterpurge`, `Collaborationsampledata`, `Configphp`, `Contentcheck`, `Convertezenumtoezselection`, `Convertezkeyword`, `Convertprice2multiprice`, `Createoutput`, `Csv`, `Dbschema`, `Deliverability`, `Destination`, `Dfscleanup`, `Expaccessimport`, `Expapicontract`, `Expapicontractcheck`, `Expapiezjscoreinventory`, `Expapiopenapiexport`, `Expapioperationsexport`, `Expbackfillordersiteaccess`, `Expbuild`, `Expcassandraimport`, `Expclusterdisable`, `Expclusterenable`, `Expclusters3check`, `Expclusters3migrate`, `Expcontentjob`, `Expcouchbaseimport`, `Expcustomtagexport`, `Expcustomtagparity`, `Expcustomtagscan`, `Expcustomtagstrings`, `Expencryption`, `Expgraphqlbench`, `Expgraphqldisable`, `Expgraphqlenable`, `Expgraphqlkeys`, `Expgraphqlpersist`, `Expgraphqlpublickey`, `Expgraphqlquery`, `Expgraphqlschema`, `Expgraphqlschemaexport`, `Expgraphqlstarter`, `Expgraphqlstatus`, `Expgraphqlwebhooks`, `Exphelp`, `Exphelpcontent`, `Exphelpexamples`, `Expi18ndraft`, `Expimagealias`, `Expimagealiasdrain`, `Explanguageextra`, `Explanguagepurgeleftovers`, `Explogs`, `Exploremipsumfill`, `Explovestack`, `Expoauthclient`, `Expoauthkeys`, `Export`, `Expradsurvey`, `Expreadonlycheck`, `Exptemplatecheck`, `Exptemplateconvert`, `Exptemplateconvertdiff`, `Exptemplateconvertstpltotpl`, `Exptemplateconvertstpltotwig`, `Exptemplateconverttpltostpl`, `Exptemplateconverttpltotwig`, `Exptemplateconverttwigtostpl`, `Exptemplateconverttwigtotpl`, `Exptemplateengines`, `Exptroncatalogueexport`, `Expviewcountcollect`, `Expviewcountupdate`, `Expwtmigratefromezwt`, `Ezapplytemplate`, `Ezasynchronouspublisher`, `Ezcache`, `Ezcheckphptag`, `Ezchecktranslation`, `Ezcontentcache`, `Ezconvert2isbn13`, `Ezconvertdbcharset`, `Ezconvertmysqltabletype`, `Ezcreatedeactivatedusergroup`, `Ezcsvexport`, `Ezcsvimport`, `Ezexec`, `Ezflowupgrade`, `Ezgeneratetranslationcache`, `Ezimportdbafile`, `Ezpgenerateautoloads`, `Ezpm`, `Ezpublishingbenchmark`, `Ezrequestrules`, `Ezrestcall`, `Ezsessiongc`, `Ezsqldiff`, `Ezsqldumpisbndata`, `Ezsqldumpschema`, `Ezsqlinsertschema`, `Ezsubtreecopy`, `Ezsubtreeremove`, `Eztc`, `Eztemplatecheck`, `Ezupdate`, `Ezwebincommon`, `Ezwebininstall`, `Ezwebinupgrade`, `Flatten`, `Frankenphp`, `History`, `I18n`, `Import`, `ImportEznewsletter`, `Ini`, `Iniloader`, `Install`, `Installcrontab`, `Job`, `Kickstarter`, `Layouts`, `LayoutsSiteSpec`, `Mailbounces`, `Mailbox`, `Mailconsent`, `Mailgate`, `Mailpreferences`, `Mailstatus`, `Mailsuppression`, `Maintenance`, `Makestaticcache`, `MigrateToDatabase`, `Notificationevents`, `Notificationrun`, `Notificationstatus`, `Notificationsubscriptions`, `Package`, `Phar`, `Preload`, `Preloadjob`, `PublishContent`, `Purge`, `Queue`, `Remote`, `Repair`, `Requirements`, `Resetuserpassword`, `Runcronjobs`, `Schedule`, `Services`, `Setupfiles`, `Solr`, `Statistics`, `Status`, `Submodule`, `Syscard`, `Systeminfo`, `TranslatableFields`, `Trashpurge`, `Updatecomponentblockidentifiers`, `Updateenhancedselection`, `Updateisbn13`, `Updatelinklocationreferences`, `Updateniceurls`, `Updatesearchindex`, `Upgrade`, `UpgradePolicyDumpToBackup`, `Userlogincheck`, `Usernotificationsubscriptions`, `Userpasswordchangerequired`, `Velocity`, `VelocityWarmup`, `VerifyAliases`, `Warm`, `Webserver`, `WorkingCopy`, `expRequestShieldBrowsersCommand` |
| `expCypherStore` | abstrakte Klasse | 14 | `expNeo4jStore`, `expNeptuneStore` |
| `expKeyValueReader` | abstrakte Klasse | 14 | `expRavenDBReader`, `expRedisReader`, `expRethinkDBReader`, `expRiakReader` |
| `expUISwitchProvider` | abstrakte Klasse | 14 | `expUISwitchDesignProvider`, `expUISwitchLanguageProvider` |
| `expCloudNoSQLReader` | abstrakte Klasse | 13 | `expCosmosDBReader`, `expDatastoreReader`, `expDynamoDBReader`, `expFirestoreReader` |
| `expSQLServerTransport` | abstrakte Klasse | 13 | `expSQLServerPDOTransport`, `expSQLServerSqlsrvTransport` |
| `eZDFSFileHandlerDFSBackendInterface` | Schnittstelle | 12 | `eZDFSFileHandlerDFSBackend` |
| `expMigration` | Schnittstelle | 12 | `expMigrationUpgradeStep`, `expMigrationYaml` |
| `ezpRestMvcController` | abstrakte Klasse | 12 | `expContentApiRestController`, `expGraphQLRestController`, `expHelpRestController`, `expMigrationRestController`, `expwtRestController`, `ezp7xRestContentController` |
| `expCassandraTransport` | abstrakte Klasse | 11 | `expCassandraPHPTransport` |
| `expEncryptionDriver` | Schnittstelle | 11 | `expEncryptionOpenPGPDriver`, `expEncryptionSSHDriver`, `expEncryptionSodiumDriver`, `expEncryptionX509Driver` |
| `expUrlMapEnvironment` | Schnittstelle | 11 | `expUrlMapKernelEnvironment` |
| `Expclusterbase` | abstrakte Klasse | 10 | `Expclustercache`, `Expclusterdeploy`, `Expclusterhosts`, `Expclusterrun`, `Expclusterstatus`, `Exphostrun` |
| `expAuditSourceBase` | abstrakte Klasse | 10 | `expAiAuditSource` |
| `expIniActionBase` | abstrakte Klasse | 10 | `expIniActionActions`, `expIniActionAdd`, `expIniActionClear`, `expIniActionCopy`, `expIniActionGet`, `expIniActionList`, `expIniActionMove`, `expIniActionMoveAll`, `expIniActionRem`, `expIniActionScopes`, `expIniActionSet`, `expIniActionToggle`, `expIniActionWhere` |
| `expMigrationRecordingSource` | Schnittstelle | 10 | `expMigrationRecordingResolver` |
| `expUpgradeStep` | Schnittstelle | 10 | *noch nichts* |
| `ezpAutoloadOutput` | Schnittstelle | 10 | `ezpAutoloadCliOutput` |
| `Runnable` | abstrakte Klasse | 9 | *noch nichts* |
| `eZClusterEventListener` | Schnittstelle | 9 | *noch nichts* |
| `expAccessReader` | abstrakte Klasse | 9 | `expAccessMdbToolsReader`, `expAccessODBCReader`, `expCassandraReader`, `expCouchDBReader`, `expCouchbaseReader`, `expGraphReader`, `expODBCPlatformReader` |
| `expAuditSource` | Schnittstelle | 9 | *noch nichts* |
| `expLogManagerInterface` | Schnittstelle | 9 | `expLogManager`, `expLogManagerFallback` |
| `expMigrationStepStructureBase` | abstrakte Klasse | 9 | *noch nichts* |
| `expUISwitchProviderInterface` | Schnittstelle | 9 | *noch nichts* |
| `expAuditFormatBase` | abstrakte Klasse | 8 | `expAuditBzip2Format`, `expAuditGzipFormat`, `expAuditXzFormat`, `expAuditZipFormat`, `expAuditZstdFormat` |
| `expContentJobType` | Schnittstelle | 8 | `expChangeClassJob`, `expContentJobAuditExport`, `expContentJobContentExport`, `expContentJobContentImport`, `expContentJobCopySubtree`, `expContentJobHelpManuals`, `expContentJobModeration`, `expContentJobPackageInstall`, `expContentJobPdfExport`, `expContentJobRemoveSubtree`, `expContentJobTransfer` |
| `expGraphDB` | abstrakte Klasse | 8 | `expArangoDBDB`, `expNeo4jDB`, `expNeptuneDB`, `expSurrealDBDB` |
| `expUpgradeScriptStep` | abstrakte Klasse | 8 | `expUpgradeStepAnonymousPublicPolicies`, `expUpgradeStepBookmarkViewFill`, `expUpgradeStepEditorPolicies`, `expUpgradeStepHelpClassMetaData`, `expUpgradeStepHelpReadPolicy`, `expUpgradeStepMemberEzjscoreCall`, `expUpgradeStepMemberManagement`, `expUpgradeStepMissingUserSettings`, `expUpgradeStepOAuthAuthorizePolicy`, `expUpgradeStepOrderSiteaccessBackfill`, `expUpgradeStepReviewHold`, `expUpgradeStepTrashRecordsToColumns`, `expUpgradeStepUserApproval`, `expUpgradeStepWebsiteSidebar` |
| `ezpRestCacheStorageCluster` | abstrakte Klasse | 8 | `ezpRestCacheStorageClusterObject` |
| `ezpSearchEngine` | Schnittstelle | 8 | `eZSearchEngine`, `eZSolr` |
| `Page` | abstrakte Klasse | 7 | `Admin`, `Build`, `Catalog`, `Confirm`, `Dashboard`, `Export`, `Form`, `History`, `Keys`, `Log`, `Manage`, `Presets`, `Preview`, `Request`, `Serve`, `Settings`, `Stream`, `Tag`, `Target`, `Unsubscribe`, `Usage` |
| `expAuditSinkBase` | abstrakte Klasse | 7 | `expAuditMailSink`, `expAuditSyslogSink`, `expAuditUserAuditSink`, `expAuditWebhookSink` |
| `expUserNotificationType` | Schnittstelle | 7 | *noch nichts* |
| `ezpRestPrefixFilterInterface` | abstrakte Klasse | 7 | `ezpRestDefaultRegexpPrefixFilter` |
| `Expgraphimportbase` | abstrakte Klasse | 6 | `Exparangodbimport`, `Expneo4jimport`, `Expneptuneimport`, `Expsurrealdbimport` |
| `expApiOperationProvider` | Schnittstelle | 6 | `eZTagsApiOperations`, `expAiApiOperations`, `expApiAccessOperations`, `expApiAnalyticsOperations`, `expApiAuditOperations`, `expApiBookmarkOperations`, `expApiCacheOperations`, `expApiCommerceOperations`, `expApiCommunityOperations`, `expApiContentClassOperations`, `expApiCoreOperations`, `expApiEventOperations`, `expApiExportOperations`, `expApiEzjscoreBridge`, `expApiFeedOperations`, `expApiFormOperations`, `expApiHealthOperations`, `expApiI18nOperations`, `expApiLinkOperations`, `expApiMailPreferenceOperations`, `expApiMediaOperations`, `expApiMigrationOperations`, `expApiNavigationOperations`, `expApiObjectOperations`, `expApiRoleOperations`, `expApiSeoOperations`, `expApiSiteOperations`, `expApiTronOperations`, `expApiUrlAliasOperations`, `expApiUserOperations`, `expApiViewOperations`, `expApiWebhookOperations`, `expApiWorkflowOperations`, `expAppStoreApiOperations`, `expQueueApiOperations`, `expRequestShieldApiOperations`, `ezsrApiOperations`, `xrowMetaDataApiOperations` |
| `expAuditAlertRuleBase` | abstrakte Klasse | 6 | `expAuditMatchRule`, `expAuditScheduleRule`, `expAuditThresholdRule` |
| `expGraphQLSchemaExtension` | Schnittstelle | 6 | `CjwNewsletterGraphQLEventKindsBase`, `expGraphQLAccountFormsExtension`, `expGraphQLTagsExtension`, `expMigrationGraphQLExtension` |
| `expMigrationStepType` | Schnittstelle | 6 | *noch nichts* |
| `expSysCardProvider` | Schnittstelle | 6 | *noch nichts* |
| `expUpgradeBaseStep` | abstrakte Klasse | 6 | `expCodeUpgradeStepDraftTable`, `expLayoutsCoreUpgradeStepSpecHistoryTable`, `expLayoutsUpgradeStepSchema`, `expReactUpgradeStepSsrBundle`, `expUpgradeStepActiveExtensionTables`, `expUpgradeStepCodeUpdate`, `expUpgradeStepLibrariesInstall`, `expUpgradeStepLibrariesUpdate`, `expUpgradeStepMongoDBCorrections`, `expUpgradeStepOrderStatuses`, `expUpgradeStepPasswordHashWidth`, `expUpgradeStepRecordTable`, `expUpgradeStepSiteVersion`, `expUpgradeStepSqliteCompositeKeys`, `expUpgradeStepUserLoginUniqueIndex` |
| `ezpKernelHandler` | Schnittstelle | 6 | `ezpKernelRest`, `ezpKernelTreeMenu` |
| `ezpStaticCache` | Schnittstelle | 6 | `eZStaticCache` |
| `expAuditFormatHandler` | Schnittstelle | 5 | *noch nichts* |
| `expBookmarkType` | abstrakte Klasse | 5 | `expBookmarkTypeSearch`, `expBookmarkTypeSystemPage` |
| `expCronLock` | Schnittstelle | 5 | `expCronLockDB` |
| `expCustomTagAttributeType` | Schnittstelle | 5 | *noch nichts* |
| `expDebugBarPanelInterface` | Schnittstelle | 5 | `expLayoutsDebugBarPanel` |
| `expExpiryStorage` | Schnittstelle | 5 | *noch nichts* |
| `expUpgradeFinishStep` | abstrakte Klasse | 5 | `expUpgradeStepFinishDeploy`, `expUpgradeStepFinishSmoke` |
| `ezpLanguageSwitcherCapable` | Schnittstelle | 5 | `ezpLanguageSwitcher` |
| `ExpmigrationrecordBase` | abstrakte Klasse | 4 | `Expmigrationrecorddiscard`, `Expmigrationrecordlist`, `Expmigrationrecordshow`, `Expmigrationrecordstart`, `Expmigrationrecordstatus`, `Expmigrationrecordstop` |
| `expEncryptionKmsProvider` | Schnittstelle | 4 | `expEncryptionKmsCommandProvider` |
| `expIniAction` | Schnittstelle | 4 | *noch nichts* |
| `expMigrationStepTypeBase` | abstrakte Klasse | 4 | `expChangeClassMigrationStep`, `expMigrationStepCommand`, `expMigrationStepData`, `expMigrationStepGraphql`, `expMigrationStepHttp`, `expMigrationStepMail`, `expMigrationStepSettings`, `expMigrationStepSql` |
| `expUrlMapReader` | abstrakte Klasse | 4 | `expUrlMapApacheReader`, `expUrlMapCsvReader`, `expUrlMapJsonReader`, `expUrlMapNginxReader`, `expUrlMapOdsReader`, `expUrlMapXlsxReader` |
| `expUrlMapWriter` | abstrakte Klasse | 4 | `expUrlMapApacheWriter`, `expUrlMapCsvWriter`, `expUrlMapJsonWriter`, `expUrlMapNginxWriter`, `expUrlMapSpreadsheetWriter` |
| `ezpMobileDeviceDetectFilterInterface` | Schnittstelle | 4 | `ezpMobileDeviceRegexpFilter` |
| `ezpRestAuthenticationStyleInterface` | Schnittstelle | 4 | `ezpRestBasicAuthStyle`, `ezpRestNoAuthStyle`, `ezpRestOauthAuthenticationStyle` |
| `ModuleView` | abstrakte Klasse | 3 | `AbTest`, `About`, `Action`, `Activate`, `Add`, `Addsynonym`, `Addtonotification`, `Adminneo`, `Advancedsearch`, `AiAssist`, `Alerts`, `Aliases`, `Aliasesfeed`, `App`, `Approval`, `Archive`, `Archivelist`, `Archiveorder`, `Archives`, `ArticlePool`, `ArticlePoolEdit`, `ArticlePoolList`, `Asset`, `Assign`, `Audience`, `Audit`, `Backup`, `Basket`, `BlacklistItemAdd`, `BlacklistItemList`, `BlacklistItemRemove`, `BlockEdit`, `Blocks`, `Bookmark`, `Brokenrelations`, `Browse`, `BrowseFile`, `Browser`, `Bulk`, `Cache`, `Cachetoolbar`, `Call`, `Charts`, `CheckChanges`, `Checkout`, `Classlist`, `Code`, `Codeapi`, `Codepreviewrender`, `Codereauth`, `Collectedinfo`, `Collectinformation`, `Collectionlist`, `CommitDetails`, `Compare`, `Components`, `Configure`, `Confirmorder`, `Conflicts`, `Connection`, `Connections`, `Console`, `Contentextension`, `Contents`, `Context`, `Copy`, `Copyright`, `Copysubtree`, `Create`, `Cronjobs`, `Cronjobsstream`, `Csv`, `Currencylist`, `Customerlist`, `Customerorderview`, `Dashboard`, `Datatype`, `Deactivate`, `Delete`, `Deletesynonym`, `Deletetags`, `Deploy`, `Deployment`, `Designextension`, `Destinations`, `Dialog`, `Discountgroup`, `Discountgroupedit`, `Discountgroupmembershipview`, `Discountruleedit`, `Doexport`, `Download`, `Draft`, `Dryrun`, `Dump`, `Edit`, `EditExport`, `EditImport`, `Editcurrency`, `Editor`, `Editsynonym`, `Editvatrule`, `EmbedView`, `Event`, `Export`, `Extensions`, `Ezsetup`, `Feed`, `Feedback`, `FilterBrightness`, `FilterBw`, `FilterContrast`, `FilterSepia`, `Fixfiles`, `Forgotpassword`, `Fund`, `Group`, `GroupEdit`, `Groupedit`, `Grouplist`, `Groups`, `Handlerextension`, `Hello`, `Hide`, `History`, `Hostpreview`, `Hygiene`, `Id`, `Image`, `Import`, `ImportList`, `ImportMapping`, `ImportView`, `Index`, `Info`, `Install`, `Installed`, `InterestEdit`, `InterestList`, `Isalive`, `Item`, `Job`, `JobDownload`, `JobStatus`, `Jobs`, `Kerneloverride`, `Keyword`, `Languages`, `Layout`, `LayoutCreate`, `LayoutEdit`, `LayoutHistory`, `LayoutList`, `Layouts`, `ListObjects`, `ListView`, `Load`, `Log`, `Login`, `Logout`, `Logs`, `Logsaction`, `Logsdigest`, `Logsfeed`, `Logshealth`, `Logsmanage`, `MailboxEdit`, `MailboxItemList`, `MailboxItemView`, `MailboxList`, `MailinAddressEdit`, `MailinAddressList`, `Maintenance`, `Makesynonym`, `Manual`, `MapAttributes`, `Megamenu`, `Menuconfig`, `Merge`, `MigrationLog`, `Moduleextension`, `Moduletable`, `Modulewizard`, `Move`, `Movetags`, `Multiedit`, `Myorders`, `Navigation`, `Newcontent`, `NoSaveAndQuit`, `NotifyUrl`, `O`, `Orderlist`, `Orderreceipt`, `Orderreciept`, `Orderstatistics`, `Orderview`, `Overview`, `Package`, `Packages`, `Password`, `Pdf`, `Pendinglist`, `Playground`, `Policyedit`, `Preferences`, `Preferredcurrency`, `Preload`, `Preloadjob`, `Preloadstream`, `Prepare`, `Preview`, `PreviewArchive`, `PreviewAs`, `Process`, `Processlist`, `Productcategories`, `Productsoverview`, `Query`, `Queued`, `R`, `Rad`, `Radsurvey`, `Recent`, `Recording`, `Register`, `Registration`, `Relations`, `Remote`, `Remotes`, `Removeassignment`, `Removeclass`, `Removeeditversion`, `Removegroup`, `Removenode`, `Removeobject`, `Removeorder`, `Report`, `Restore`, `Result`, `Reverserelatedlist`, `Robots`, `Rollback`, `Rows`, `RuleEdit`, `RuleList`, `Rules`, `Run`, `Runfilter`, `Save`, `SaveAndQuit`, `ScheduleEdit`, `ScheduleList`, `Schedules`, `Schema`, `Scope`, `Search`, `SecretList`, `Security`, `SegmentEdit`, `SegmentList`, `SelectClass`, `Send`, `SendAbort`, `SendUnknown`, `SeriesEdit`, `Servers`, `Service`, `Session`, `Sessionreport`, `Sessions`, `Set`, `Setpreferredcurrency`, `Setstatus`, `Setting`, `Settings`, `Settingsextension`, `Settingstoolbar`, `Setup`, `Setupmenu`, `Setusercountry`, `SharedLayoutsList`, `Sharedpreview`, `Shop`, `SiteSuggest`, `Sitedata`, `Sitemap`, `SkinPreview`, `SmsConfirm`, `SmsInbound`, `SmsSend`, `SpellcheckRpc`, `State`, `Staticcachestream`, `StatisticsExport`, `Stats`, `Status`, `Storage`, `Storageaction`, `Stream`, `Subitemsexport`, `Submit`, `Subscribe`, `SubscribeInfomail`, `SubscriberExport`, `SubscriptionList`, `SubscriptionListCsvexport`, `SubscriptionListCsvimport`, `SubscriptionView`, `SubtreeClasses`, `Success`, `Suggest`, `SuppressionImport`, `Sync`, `Syncs`, `Systemupgrade`, `Table`, `Tags`, `Telemetry`, `TemplateEditor`, `Templatecreate`, `Templateedit`, `Templatelist`, `Templateoperator`, `Templateview`, `Test`, `TestGroupEdit`, `TestGroupList`, `Throttle`, `Tipafriend`, `Token`, `ToolCrop`, `ToolFlipHor`, `ToolFlipVer`, `ToolPixelate`, `ToolRotation`, `ToolWatermark`, `Toolbar`, `Toolbarlist`, `Topic`, `TransferExport`, `TransferImport`, `Translation`, `Translations`, `Trash`, `Treemenu`, `Trigger`, `Unactivated`, `Unarchiveorder`, `Uninstall`, `Unreferenced`, `Unsubscribe`, `Updatebasket`, `Upload`, `UploadChunk`, `UrlExport`, `UrlImport`, `UrlImportHistory`, `UrlRedirects`, `Urlalias`, `UrlaliasGlobal`, `UrlaliasWildcard`, `UserCreate`, `UserEdit`, `UserKeys`, `UserList`, `UserRemove`, `UserView`, `Userregister`, `Vatrules`, `Vattype`, `Versionview`, `View`, `Viewer`, `Viewfile`, `Viewmodal`, `Wishlist`, `Workflowevent`, `Workflowlist` |
| `expAuditSink` | Schnittstelle | 3 | *noch nichts* |
| `expContentCheckFileHandler` | Schnittstelle | 3 | `expContentCheckFileImage`, `expContentCheckFileTable` |
| `expI18nDraftEngine` | Schnittstelle | 3 | `expI18nDraftEngineExpai` |
| `expMailCategoryHandler` | Schnittstelle | 3 | `CjwNewsletterMailCategoryHandler`, `CjwNewsletterSmsCategoryHandler`, `CjwNewsletterStatisticsCategoryHandler`, `expNotificationMailCategoryHandler` |
| `ezpAttributeOperatorFormatterInterface` | Schnittstelle | 3 | `ezpAttributeOperatorHTMLFormatter`, `ezpAttributeOperatorTextFormatter` |
| `ezpRestAuthenticationStyle` | abstrakte Klasse | 3 | *noch nichts* |
| `CronjobPart` | abstrakte Klasse | 2 | `Accountdeletions`, `Archivesitemap`, `Audit`, `BasketCleanup`, `Cachecleanup`, `CjwNewsletterMailbox`, `CjwNewsletterMailqueueCreate`, `CjwNewsletterMailqueueProcess`, `Cleanuprss`, `Clusterpurge`, `Contentcheck`, `Contentjobs`, `Datatablesync`, `DirectUploadCleanup`, `Exphelp`, `Explogrotate`, `ExportFeed`, `Exportcsv`, `Exportsylk`, `Generate`, `Generatemultilingual`, `Graphqlwebhooks`, `Hide`, `HttpcacheCleanup`, `Imagealiasbacklog`, `ImportFeed`, `Indexcontent`, `InternalDraftsCleanup`, `Linkcheck`, `Mailbounces`, `Mailpreferences`, `Migrationpush`, `Mobilesitemap`, `Newssitemap`, `Notification`, `OldDraftsCleanup`, `QuerycacheCleanup`, `Rssimport`, `Searchalerts`, `SessionGc`, `Sitemap`, `StaticcacheCleanup`, `Staticpublish`, `Subtreeexpirycleanup`, `Trashpurge`, `Unlock`, `Unpublish`, `Updateviewcount`, `Useraudit`, `Usernotification`, `Usersessions`, `Viewcountcollect`, `Workflow`, `Xrowextract` |
| `eZMySQLCharset` | abstrakte Klasse | 2 | *noch nichts* |
| `eZURLAliasFilter` | abstrakte Klasse | 2 | `eZURLAliasFilterAppendNodeID` |
| `expCacheClearListener` | Schnittstelle | 2 | *noch nichts* |
| `expDataTableFieldSource` | Schnittstelle | 2 | `expDataTableClassFieldSource`, `expDataTableTableFieldSource` |
| `expPersistentStoreHooks` | Schnittstelle | 2 | `eZContentObjectAttribute`, `eZInformationCollectionAttribute`, `eZOrder`, `eZProductCollectionItemOption` |
| `expReauthCodeHandler` | Schnittstelle | 2 | `expReauthTotpCode` |
| `expRequestRuleSetInterface` | Schnittstelle | 2 | `expRequestRuleSetThreshold` |
| `expSignInSecondFactorHandler` | Schnittstelle | 2 | `sevenxAuthentication2faSignIn` |
| `expTemplateEngineChecker` | Schnittstelle | 2 | `expSmartyTemplateChecker`, `expTplTemplateChecker`, `expTwigTemplateChecker` |
| `expUpgradeTableInstallerStep` | abstrakte Klasse | 2 | `expUpgradeStepApiKeyTable`, `expUpgradeStepAuditIndexTables`, `expUpgradeStepBookmarkViewTable`, `expUpgradeStepPasskeyTable`, `expUpgradeStepTransferRunTable`, `expUpgradeStepUserAuditTable` |
| `expUserNotificationBaseType` | abstrakte Klasse | 2 | `expSearchAlertNotificationType`, `expUserNotificationUnknownType`, `expWorkflowRegistrationWaitingType`, `expWorkflowRequestRefusedType`, `expWorkflowSubmittedType`, `expWorkflowTaskWaitingType`, `expWorkflowTimerExpiredType` |
| `ezpContentLimitationHandler` | Schnittstelle | 2 | `expWorkflowStageLimitation` |
| `ezpMultivariateTestHandlerInterface` | Schnittstelle | 2 | `ezpMultivariateTestHandler` |
| `ezpRestContentRendererInterface` | abstrakte Klasse | 2 | `ezpContentXHTMLRenderer` |
| `ezpRestPreRoutingFilterInterface` | Schnittstelle | 2 | *noch nichts* |
| `ezpRestProviderInterface` | Schnittstelle | 2 | `expContentApiRestProvider`, `expContentApiSpecProvider`, `expGraphQLRestProvider`, `expHelpRestProvider`, `expMigrationRestProvider`, `expwtRestProvider`, `ezp7xRestApiProvider`, `ezpRestAuthProvider` |
| `ezpRestRequestFilterInterface` | Schnittstelle | 2 | *noch nichts* |
| `ezpRestResponseFilterInterface` | Schnittstelle | 2 | *noch nichts* |
| `ezpRestResultFilterInterface` | Schnittstelle | 2 | *noch nichts* |
| `ezpRestRouteFilterInterface` | abstrakte Klasse | 2 | `ezpRestIniRouteFilter` |
| `ezpUpdatedContent` | abstrakte Klasse | 2 | *noch nichts* |
| `eZClusterEventLogger` | Schnittstelle | 1 | `eZClusterEventLoggerEzdebug`, `eZClusterEventLoggerPhp` |
| `eZClusterEventNotifier` | Schnittstelle | 1 | *noch nichts* |
| `eZDFSFileHandlerDFSBackendFactoryInterface` | Schnittstelle | 1 | `expDFSFileHandlerS3Backend` |
| `expApiFormFieldState` | Schnittstelle | 1 | `eZImageType` |
| `expApiOperationEventProvider` | Schnittstelle | 1 | `expApiAccountOperations`, `expApiBulkOperations`, `expApiCollaborationOperations`, `expApiEditorialOperations`, `expApiNotificationOperations`, `expApiSearchOperations` |
| `expAuditAlertRule` | Schnittstelle | 1 | *noch nichts* |
| `expAuditTaxonomyBranch` | Schnittstelle | 1 | `cjwNewsletterAuditBranch`, `expAiAuditBranch`, `expChangeClassAuditBranch`, `expImportAuditBranch`, `expLayoutsAuditBranch`, `expLayoutsCoreAuditBranch`, `expOEAuditBranch`, `expOwnerChangeAuditBranch`, `expQueueAuditBranch`, `expServicesAuditBranch`, `expwtAuditBranch`, `gitManagerAuditBranch` |
| `expCustomTagConsentHandler` | Schnittstelle | 1 | `expCustomTagConsentEmbed`, `expCustomTagConsentFrame`, `expCustomTagConsentMap`, `expCustomTagConsentRoute`, `expCustomTagConsentStreetView`, `expCustomTagConsentVideo`, `expCustomTagConsentWeather` |
| `expCustomTagDataProvider` | Schnittstelle | 1 | `expCustomTagHeadings` |
| `expGraphQLEventExtension` | Schnittstelle | 1 | `expApiOperationGraphQLExtension`, `expGraphQLLayoutsExtension` |
| `expGraphQLMutationExtension` | Schnittstelle | 1 | `CjwNewsletterGraphQLExtension`, `expwtGraphQLExtension` |
| `expGraphQLUploadCheck` | Schnittstelle | 1 | *noch nichts* |
| `expHelpContextPageInterface` | Schnittstelle | 1 | `expHelpContentProvider` |
| `expHelpContextProviderInterface` | Schnittstelle | 1 | *noch nichts* |
| `expI18nFallbackRuleInterface` | Schnittstelle | 1 | `expI18nFallbackConfiguredRule`, `expI18nFallbackSameLanguageRule` |
| `expIniScopeProvider` | Schnittstelle | 1 | `expIniCoreScopeProvider`, `expIniExtensionScopeProvider` |
| `expKernelTransferTask` | Schnittstelle | 1 | `expDataSyncTask` |
| `expMigrationPartlyRevertibleStepType` | Schnittstelle | 1 | `expMigrationStepContent`, `expMigrationStepContentClass`, `expMigrationStepContentClassGroup`, `expMigrationStepLanguage`, `expMigrationStepLayout`, `expMigrationStepLayoutBlock`, `expMigrationStepLayoutRule`, `expMigrationStepLocation`, `expMigrationStepObjectStateGroup`, `expMigrationStepRole`, `expMigrationStepSchemaChange`, `expMigrationStepSection`, `expMigrationStepTag`, `expMigrationStepTrash`, `expMigrationStepUrlAlias` |
| `expMigrationRevertibleStepType` | Schnittstelle | 1 | `expMigrationStepAssert`, `expMigrationStepAutoload`, `expMigrationStepCache`, `expMigrationStepCodeFile`, `expMigrationStepReference`, `expMigrationStepSearch` |
| `expNamePatternResolverInterface` | Schnittstelle | 1 | *noch nichts* |
| `expOutlineDatatypeHandler` | abstrakte Klasse | 1 | `expOutlineAuthorHandler`, `expOutlineDateHandler`, `expOutlineEmailHandler`, `expOutlineFileHandler`, `expOutlineImageHandler`, `expOutlineKeywordHandler`, `expOutlineRelationHandler`, `expOutlineRichTextHandler`, `expOutlineStringHandler`, `expOutlineTagsHandler`, `expOutlineTextHandler`, `expOutlineUrlHandler`, `expOutlineValueHandler` |
| `expPasskeyPolicyHandler` | Schnittstelle | 1 | *noch nichts* |
| `expReauthTriggerHandler` | Schnittstelle | 1 | `expwtReauthTriggerHandler` |
| `expRequestVerdictListenerInterface` | Schnittstelle | 1 | *noch nichts* |
| `ezpAsynchronousPublisherOutput` | Schnittstelle | 1 | `ezpAsynchronousPublisherCliOutput`, `ezpAsynchronousPublisherLogOutput` |
| `ezpAsynchronousPublishingFilter` | abstrakte Klasse | 1 | *noch nichts* |
| `ezpAsynchronousPublishingFilterInterface` | Schnittstelle | 1 | *noch nichts* |
| `ezpContentCriteriaInterface` | Schnittstelle | 1 | `ezpContentClassCriteria`, `ezpContentDepthCriteria`, `ezpContentFieldCriteria`, `ezpContentLimitCriteria`, `ezpContentLocationCriteria`, `ezpContentSortingCriteria` |
| `ezpContentLimitationSolrHandler` | Schnittstelle | 1 | *noch nichts* |
| `ezpDatabaseBasedClusterFileHandler` | Schnittstelle | 1 | `eZDFSFileHandler` |
| `ezpRequestFactProvider` | Schnittstelle | 1 | *noch nichts* |
| `ezpRequestRuleAction` | Schnittstelle | 1 | `ezpRequestActionAllow`, `ezpRequestActionForbidden`, `ezpRequestActionLog`, `ezpRequestActionLogin`, `ezpRequestActionNotFound`, `ezpRequestActionRedirect`, `ezpRequestActionRedirectToAlias`, `ezpRequestActionRewrite` |
| `ezpRequestRuleCondition` | Schnittstelle | 1 | `ezpRequestConditionIp`, `ezpRequestFactCondition` |
| `ezpRequestRuleProvider` | Schnittstelle | 1 | *noch nichts* |
| `ezpRestViewControllerInterface` | Schnittstelle | 1 | `expGraphQLRestViewController`, `expHelpRestViewController`, `expMigrationRestViewController`, `expwtRestViewController`, `ezpRestApiViewController` |
| `ezpWebBasedKernelHandler` | Schnittstelle | 1 | `ezpKernel`, `ezpKernelWeb` |
| `ezpRequestRuleStableCondition` | Schnittstelle | 0 | `ezpRequestConditionClass`, `ezpRequestConditionHost`, `ezpRequestConditionMethod`, `ezpRequestConditionModule`, `ezpRequestConditionModuleView`, `ezpRequestConditionNode`, `ezpRequestConditionParam`, `ezpRequestConditionPolicy`, `ezpRequestConditionRequestedVia`, `ezpRequestConditionResolvedUri`, `ezpRequestConditionRole`, `ezpRequestConditionScheme`, `ezpRequestConditionSection`, `ezpRequestConditionSiteAccess`, `ezpRequestConditionState`, `ezpRequestConditionSubtree`, `ezpRequestConditionUri`, `ezpRequestConditionUser`, `ezpRequestConditionViewMode` |
| `ezpRestCacheStorageFile` | abstrakte Klasse | 0 | *noch nichts* |
| `ezpRestModel` | abstrakte Klasse | 0 | `ezpOauthUtility`, `ezpRestContentModel` |

<!-- generated: exp:rad:survey contracts (end) -->

## Module und ihre Views

Jede Seite, die das System ausliefert. Eine View kann durch eine Erweiterung ersetzt werden, die ein Modul gleichen
Namens mitbringt, und ein eigenes Modul kann Views daneben hinzufügen. Eine View ohne aufgeführte Richtlinie ist für
jeden erreichbar, der das Modul erreichen kann.

<!-- generated: exp:rad:survey modules (start) -->

### analytics

`kernel/analytics`; Richtlinien: `read`

### apikey

`kernel/apikey`; Richtlinien: `create`; Einschränkungen: `create/Scope`

| View | Braucht | Parameter |
| --- | --- | --- |
| `apikey/list` |  | 0 |

### appstore

`extension/exp_app_store/modules/appstore`; Richtlinien: `read`, `install`, `buy`

| View | Braucht | Parameter |
| --- | --- | --- |
| `appstore/view` | `read` | 1 + 14 benannt |
| `appstore/search` | `read` | 0 |
| `appstore/action` | `install` | 0 |
| `appstore/progress` | `read` | 1 + 1 benannt |
| `appstore/buy` | `buy` | 1 + 2 benannt |
| `appstore/bought` | `buy` | 1 + 3 benannt |
| `appstore/request` | `read` | 0 |

### audit

`kernel/audit`; Richtlinien: `read`, `manage`; Einschränkungen: `read/Channel`

| View | Braucht | Parameter |
| --- | --- | --- |
| `audit/dashboard` | `read` | 0 |
| `audit/console` | `read` | 0 + 19 benannt |
| `audit/event` | `read` | 1 + 1 benannt |
| `audit/charts` | `read` | 0 + 20 benannt |
| `audit/alerts` | `read` | 0 + 2 benannt |
| `audit/export` | `read` | 0 + 21 benannt |
| `audit/archives` | `manage` | 0 + 1 benannt |
| `audit/settings` | `manage` | 0 |
| `audit/recent` | `read` | 0 + 1 benannt |

### bccie

`extension/bccie/modules/bccie`; Richtlinien: `read`, `remove`

| View | Braucht | Parameter |
| --- | --- | --- |
| `bccie/overview` | `read` | 0 + 1 benannt |
| `bccie/export` | `read` | 1 |
| `bccie/doexport` | `read` | 1 |
| `bccie/download` | `read` | 1 |
| `bccie/job` | `read` | 1 |

### changeclass

`extension/expchangeclass/modules/changeclass`; Richtlinien: `convert`, `restore`, `bulk`, `administrate`; Einschränkungen: `convert/Class`, `convert/NewClass`, `convert/Section`, `convert/Node`, `convert/Subtree`, `restore/Class`, `restore/NewClass`, `restore/Section`, `restore/Node`, `restore/Subtree`, `bulk/Class`, `bulk/NewClass`

| View | Braucht | Parameter |
| --- | --- | --- |
| `changeclass/select_class` | `convert` | 1 |
| `changeclass/map_attributes` | `convert` | 2 |
| `changeclass/result` | `convert` | 1 |
| `changeclass/dashboard` | `convert` | 0 + 2 benannt |
| `changeclass/bulk` | `bulk` | 3 |
| `changeclass/action` | `convert` | 0 |

### cjw_paging

`extension/cjw_themes_jumper/modules/cjw_paging`

| View | Braucht | Parameter |
| --- | --- | --- |
| `cjw_paging/page` |  | 1 |

### cjw_tmv

`extension/cjw_tmv/modules/cjw_tmv`

### class

`kernel/class`

| View | Braucht | Parameter |
| --- | --- | --- |
| `class/edit` |  | 3 + 1 benannt |
| `class/view` |  | 1 + 2 benannt |
| `class/copy` |  | 1 |
| `class/down` |  | 2 |
| `class/up` |  | 2 |
| `class/removeclass` |  | 1 |
| `class/removegroup` |  | 0 |
| `class/classlist` |  | 1 |
| `class/grouplist` |  | 0 |
| `class/datatype` |  | 2 |
| `class/groupedit` |  | 1 |
| `class/translation` |  | 0 |

### collaboration

`kernel/collaboration`

| View | Braucht | Parameter |
| --- | --- | --- |
| `collaboration/action` |  | 0 |
| `collaboration/view` |  | 1 + 6 benannt |
| `collaboration/item` |  | 2 + 2 benannt |
| `collaboration/group` |  | 2 + 5 benannt |

### content

`kernel/content`; Richtlinien: `bookmark`, `move`, `read`, `diff`, `view_embed`, `create`, `edit`, `publish`, `manage_locations`, `hide`, `reverserelatedlist`, `translate`, `remove`, `versionread`, `versionremove`, `pdf`, `translations`, `urltranslator`, `urltranslator_import`, `pendinglist`, `restore`, `cleantrash`, `tipafriend`, `dashboard`, `view_system_url`, `jobs`, `publish_without_notification`, `unlock`; Einschränkungen: `read/Class`, `read/Section`, `read/Owner`, `read/Group`, `read/Node`, `read/Subtree`, `read/StateGroup_review_hold`, `read/StateGroup_help_status`, `diff/Class`, `diff/Section`, `diff/Owner`, `diff/Node`, `diff/Subtree`, `view_embed/Class`, `view_embed/Section`, `view_embed/Owner`, `view_embed/Node`, `view_embed/Subtree`, `create/Class`, `create/Section`, `create/ParentOwner`, `create/ParentGroup`, `create/ParentClass`, `create/ParentDepth`, `create/Node`, `create/Subtree`, `create/Language`, `edit/Class`, `edit/Section`, `edit/Owner`, `edit/Group`, `edit/Node`, `edit/Subtree`, `edit/Language`, `edit/StateGroup_review_hold`, `edit/StateGroup_help_status`, `publish/Class`, `publish/Section`, `publish/Owner`, `publish/Group`, `publish/Node`, `publish/Subtree`, `publish/Language`, `publish/StateGroup_review_hold`, `publish/StateGroup_help_status`, `manage_locations/Class`, `manage_locations/Section`, `manage_locations/Owner`, `manage_locations/Subtree`, `manage_locations/StateGroup_review_hold`, `manage_locations/StateGroup_help_status`, `hide/Class`, `hide/Section`, `hide/Owner`, `hide/Group`, `hide/Node`, `hide/Subtree`, `hide/Language`, `translate/Class`, `translate/Section`, `translate/Owner`, `translate/Node`, `translate/Subtree`, `translate/Language`, `remove/Class`, `remove/Section`, `remove/Owner`, `remove/Node`, `remove/Subtree`, `remove/StateGroup_review_hold`, `remove/StateGroup_help_status`, `versionread/Class`, `versionread/Section`, `versionread/Owner`, `versionread/Status`, `versionread/Node`, `versionread/Subtree`, `versionremove/Class`, `versionremove/Section`, `versionremove/Owner`, `versionremove/Status`, `versionremove/Node`, `versionremove/Subtree`, `pdf/Class`, `pdf/Section`, `pdf/Owner`, `pdf/Node`, `pdf/Subtree`

| View | Braucht | Parameter |
| --- | --- | --- |
| `content/multiedit` | `edit` | 0 + 1 benannt |
| `content/edit` | `edit or create` | 4 |
| `content/removenode` | `edit` | 4 |
| `content/removeassignment` | `edit` | 0 |
| `content/pdf` | `pdf` | 1 + 5 benannt |
| `content/view` | `read` | 2 + 5 benannt |
| `content/copy` | `read` | 1 |
| `content/copysubtree` | `create` | 1 |
| `content/versionview` | `versionread` | 4 + 4 benannt |
| `content/sharedpreview` | `read` | 1 |
| `content/hostpreview` | `read` | 1 |
| `content/restore` | `restore` | 1 |
| `content/search` | `read` | 0 + 1 benannt |
| `content/suggest` | `read` | 0 + 1 benannt |
| `content/sitesuggest` | `read` | 0 + 1 benannt |
| `content/urlalias` | `edit` | 1 + 1 benannt |
| `content/urltranslator` | `urltranslator` | 0 + 2 benannt |
| `content/urlwildcards` | `urltranslator` | 0 + 2 benannt |
| `content/urlimport` | `urltranslator_import` | 0 + 7 benannt |
| `content/urlimporthistory` | `urltranslator_import` | 1 + 2 benannt |
| `content/urlexport` | `urltranslator` | 0 |
| `content/urlredirects` | `urltranslator` | 0 + 2 benannt |
| `content/advancedsearch` | `read` | 1 + 1 benannt |
| `content/browse` | `read` | 3 + 1 benannt |
| `content/upload` | `create` | 0 |
| `content/removeobject` | `read` | 0 |
| `content/removeuserobject` | `read` | 0 |
| `content/removemediaobject` | `read` | 0 |
| `content/removeeditversion` | `read` | 0 |
| `content/download` | `read` | 2 + 1 benannt |
| `content/image` | `read` | 6 |
| `content/action` | `read` | 0 |
| `content/collectinformation` | `read` | 0 |
| `content/draft` | `edit` | 0 + 2 benannt |
| `content/history` | `read or edit` | 2 + 1 benannt |
| `content/trash` | `restore` | 0 + 1 benannt |
| `content/translations` | `translations` | 1 |
| `content/tipafriend` | `tipafriend`, `read` | 1 |
| `content/keyword` | `read` | 1 + 2 benannt |
| `content/collectedinfo` | `read` | 1 |
| `content/bookmark` | `bookmark` | 0 + 2 benannt |
| `content/pendinglist` | `pendinglist` | 0 + 1 benannt |
| `content/new` | `read` | 0 |
| `content/hide` | `hide` | 1 |
| `content/move` | `edit` | 1 |
| `content/reverserelatedlist` | `reverserelatedlist` | 1 + 1 benannt |
| `content/translation` | `read` | 0 |
| `content/treemenu` | `read` | 4 |
| `content/subitemsexport` | `read` | 1 + 3 benannt |
| `content/dashboard` | `dashboard` | 0 |
| `content/queued` | `edit` | 2 |
| `content/job` | `read` | 1 + 2 benannt |
| `content/jobs` | `read` | 0 + 7 benannt |

### contentcheck

`kernel/contentcheck`; Richtlinien: `unreferenced`, `trash`, `brokenrelations`, `fixfiles`, `storage`, `quarantine`, `permissions`

| View | Braucht | Parameter |
| --- | --- | --- |
| `contentcheck/unreferenced` | `unreferenced` | 1 + 6 benannt |
| `contentcheck/trash` | `unreferenced`, `trash` | 0 |
| `contentcheck/brokenrelations` | `brokenrelations` | 1 + 8 benannt |
| `contentcheck/fixfiles` | `brokenrelations`, `fixfiles` | 0 |
| `contentcheck/scope` |  | 3 |
| `contentcheck/storage` | `storage` | 1 + 6 benannt |
| `contentcheck/storageaction` | `storage` | 0 |

### contentfinder

`kernel/contentfinder`; Richtlinien: `search`, `delete`

| View | Braucht | Parameter |
| --- | --- | --- |
| `contentfinder/search` | `search` | 0 + 2 benannt |
| `contentfinder/action` | `search`, `delete` | 0 |

### csp

`kernel/csp`

| View | Braucht | Parameter |
| --- | --- | --- |
| `csp/report` |  | 0 |

### customtag

`kernel/customtag`; Richtlinien: `use`, `trusted`, `manage`; Einschränkungen: `use/Tag`, `use/Section`, `use/Subtree`, `trusted/Tag`, `trusted/Section`, `trusted/Subtree`

| View | Braucht | Parameter |
| --- | --- | --- |
| `customtag/catalog` | `manage` | 0 + 5 benannt |
| `customtag/tag` | `manage` | 1 + 1 benannt |
| `customtag/preview` | `manage` | 1 + 2 benannt |
| `customtag/usage` | `manage` | 0 |
| `customtag/presets` | `manage` | 0 + 2 benannt |

### datatable

`kernel/datatable`; Richtlinien: `read`, `manage`, `connections`, `sync`

| View | Braucht | Parameter |
| --- | --- | --- |
| `datatable/dashboard` | `read` | 0 + 2 benannt |
| `datatable/table` | `read` | 1 |
| `datatable/rows` | `read` | 1 + 1 benannt |
| `datatable/schema` | `manage` | 0 + 3 benannt |
| `datatable/syncs` | `sync` | 0 |
| `datatable/sync` | `sync` | 1 + 2 benannt |
| `datatable/conflicts` | `sync` | 0 + 2 benannt |
| `datatable/connections` | `connections` | 0 |
| `datatable/connection` | `connections` | 1 |

### directupload

`kernel/directupload`; Richtlinien: `presign`

| View | Braucht | Parameter |
| --- | --- | --- |
| `directupload/presign` | `presign` | 0 |

### dse

`extension/sevenx_dse/modules/dse`; Richtlinien: `dse`, `dump`

| View | Braucht | Parameter |
| --- | --- | --- |
| `dse/dashboard` | `dse` | 0 |
| `dse/adminneo` | `dse` | 0 |

### encryption

`kernel/encryption`; Richtlinien: `decrypt`, `manage`, `userkeys`, `audit`; Einschränkungen: `decrypt/Class`, `decrypt/Section`, `decrypt/Subtree`, `decrypt/SiteAccess`

| View | Braucht | Parameter |
| --- | --- | --- |
| `encryption/setup` | `manage` | 0 |
| `encryption/shop` | `manage` | 0 + 1 benannt |
| `encryption/userkeys` | `userkeys` | 0 |
| `encryption/audit` | `audit` | 0 + 2 benannt |

### enhancedezbinaryfile

`extension/enhancedezbinaryfile/modules/enhancedezbinaryfile`; Richtlinien: `download`

| View | Braucht | Parameter |
| --- | --- | --- |
| `enhancedezbinaryfile/download` | `download` | 1 |

### error

`kernel/error`

| View | Braucht | Parameter |
| --- | --- | --- |
| `error/view` |  | 3 |

### exp_oe_tiptap

`extension/exp_oe_tiptap/modules/exp_oe_tiptap`; Richtlinien: `switch`, `ai`

| View | Braucht | Parameter |
| --- | --- | --- |
| `exp_oe_tiptap/switch` | `switch` | 0 |

### exp_proxy_purge

`extension/exp_proxy_purge/modules/exp_proxy_purge`; Richtlinien: `status`, `purge`

| View | Braucht | Parameter |
| --- | --- | --- |
| `exp_proxy_purge/status` | `status` | 0 |
| `exp_proxy_purge/litespeed` | `purge` | 0 |
| `exp_proxy_purge/lspurge` |  | 0 |

### expai

`extension/expai/modules/expai`; Richtlinien: `write`, `log`, `settings`, `model_use`, `model_manage`, `lane_fast`, `mcp`, `chain`, `vector`, `web`, `translation_sync`, `translation_review`, `services`, `summary`, `layouts`; Einschränkungen: `model_use/Provider`, `mcp/Server`, `chain/Chain`, `vector/Subtree`, `vector/Section`, `vector/Scope`, `vector/Review`, `web/Tool`, `services/Domain`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expai/log` | `write` | 0 + 17 benannt |
| `expai/budgets` | `log` | 0 |
| `expai/dashboard` | `write` | 0 + 6 benannt |
| `expai/models` | `model_manage` | 0 + 1 benannt |
| `expai/chain` | `chain` | 0 + 2 benannt |
| `expai/translation_review` | `translation_review` | 2 + 1 benannt |
| `expai/vector` | `vector` | 0 + 4 benannt |
| `expai/stream` | `vector` | 0 + 2 benannt |
| `expai/summary` | `summary` | 0 |
| `expai/alttext` | `write` | 0 + 1 benannt |

### exphelp

`kernel/exphelp`; Richtlinien: `read`, `context`, `feedback`

| View | Braucht | Parameter |
| --- | --- | --- |
| `exphelp/dashboard` | `read` | 0 |
| `exphelp/audience` | `read` | 1 + 2 benannt |
| `exphelp/viewer` | `read` | 0 + 1 benannt |
| `exphelp/contents` | `read` | 0 |
| `exphelp/navigation` | `read` | 0 + 1 benannt |
| `exphelp/search` | `read` | 0 + 8 benannt |
| `exphelp/extensions` | `read` | 1 |
| `exphelp/asset` | `read` | 0 |
| `exphelp/image` | `read` | 0 + 1 benannt |
| `exphelp/pdf` | `read` | 0 |
| `exphelp/report` | `read` | 0 + 1 benannt |
| `exphelp/topic` | `read` | 0 + 2 benannt |
| `exphelp/state` | `read` | 0 |
| `exphelp/feedback` |  | 0 |
| `exphelp/manual` | `read` | 0 + 2 benannt |
| `exphelp/context` | `context` | 0 |

### expimageeditor

`extension/expimageeditor/modules/expimageeditor`; Richtlinien: `edit`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expimageeditor/save` | `edit` | 2 |

### explayouts

`extension/explayouts/modules/explayouts`; Richtlinien: `read`, `edit`; Einschränkungen: `edit/Language`

| View | Braucht | Parameter |
| --- | --- | --- |
| `explayouts/dashboard` | `read` | 0 |
| `explayouts/setup` | `edit` | 0 |
| `explayouts/template_editor` | `read`, `edit` | 1 |
| `explayouts/layout_list` | `read` | 0 |
| `explayouts/layout_edit` | `edit` | 1 |
| `explayouts/layout_preview` | `read` | 2 + 2 benannt |
| `explayouts/layout_history` | `read` | 1 |
| `explayouts/block_edit` | `edit` | 1 + 1 benannt |
| `explayouts/rule_list` | `read` | 0 |
| `explayouts/rule_edit` | `edit` | 1 |
| `explayouts/check_changes` | `read` | 0 |

### explayouts_content_browser_ui

`extension/explayouts_content_browser_ui/modules/explayouts_content_browser_ui`; Richtlinien: `read`

| View | Braucht | Parameter |
| --- | --- | --- |
| `explayouts_content_browser_ui/browser` | `read` | 1 |

### explayouts_ui

`extension/explayouts_ui/modules/explayouts_ui`; Richtlinien: `read`, `edit`, `transfer_export`, `transfer_import`; Einschränkungen: `edit/Language`

| View | Braucht | Parameter |
| --- | --- | --- |
| `explayouts_ui/layout_list` | `read` | 0 |
| `explayouts_ui/layout_create` | `edit` | 0 |
| `explayouts_ui/layout_edit` | `edit` | 1 |
| `explayouts_ui/rule_list` | `read` | 0 |
| `explayouts_ui/shared_layouts_list` | `read` | 0 |
| `explayouts_ui/rule_edit` | `edit` | 1 |
| `explayouts_ui/block_edit` | `edit` | 1 |
| `explayouts_ui/dashboard` | `read` | 0 |
| `explayouts_ui/layout_preview` | `read` | 2 + 1 benannt |
| `explayouts_ui/setup` | `edit` | 0 |
| `explayouts_ui/template_editor` | `read`, `edit` | 0 + 2 benannt |
| `explayouts_ui/transfer_export` | `transfer_export` | 0 |
| `explayouts_ui/transfer_import` | `transfer_import` | 0 |
| `explayouts_ui/components` | `read` | 0 |

### explayouts_ui_api

`extension/explayouts_ui_api/modules/explayouts_ui_api`; Richtlinien: `read`, `edit`; Einschränkungen: `edit/Language`

| View | Braucht | Parameter |
| --- | --- | --- |
| `explayouts_ui_api/layouts` | `read` | 1 |
| `explayouts_ui_api/rules` | `read` | 1 |
| `explayouts_ui_api/blocks` | `read` | 1 |
| `explayouts_ui_api/app` | `read` | 0 |

### expmatrix

`extension/exp_matrix/modules/expmatrix`; Richtlinien: `download`, `read`, `upload`, `manage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expmatrix/download` | `download` | 2 |
| `expmatrix/files` | `read` | 0 + 3 benannt |
| `expmatrix/file` | `read` | 1 |
| `expmatrix/preview` | `read` | 1 |
| `expmatrix/open` | `read` | 1 |
| `expmatrix/panel` | `read` | 1 + 4 benannt |

### expqueue

`extension/expqueue/modules/expqueue`; Richtlinien: `view`, `manage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expqueue/dashboard` | `view` | 0 |
| `expqueue/list` | `view` | 0 + 6 benannt |
| `expqueue/job` | `view` | 1 |
| `expqueue/group` | `view` | 1 + 1 benannt |
| `expqueue/action` | `manage` | 0 |

### expui

`extension/expui/modules/expui`; Richtlinien: `test`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expui/test` | `test` | 1 |

### expworkflow

`extension/expworkflow/modules/expworkflow`; Richtlinien: `transition`, `start`, `cancel`, `design`, `hooks`, `dashboard`; Einschränkungen: `transition/Workflow`, `transition/Transition`, `transition/Class`, `transition/Section`, `transition/Subtree`, `start/Workflow`, `start/Class`, `start/Section`, `start/Subtree`, `cancel/Workflow`, `cancel/Class`, `cancel/Section`, `cancel/Subtree`, `dashboard/Workflow`, `dashboard/Class`, `dashboard/Section`, `dashboard/Subtree`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expworkflow/list` | `design` | 0 |
| `expworkflow/edit` | `design` | 1 |
| `expworkflow/overview` | `design` | 0 |
| `expworkflow/hooks` | `hooks` | 0 |
| `expworkflow/hooksedit` | `hooks` | 1 |
| `expworkflow/hookslog` | `hooks` | 1 |
| `expworkflow/hookstest` | `hooks` | 1 |
| `expworkflow/dashboard` | `dashboard` | 0 |
| `expworkflow/revieweredit` |  | 1 |
| `expworkflow/approve` |  | 1 |
| `expworkflow/callback` |  | 1 |

### expwt

`extension/expwt/modules/expwt`; Richtlinien: `use`, `edit`, `create`, `structure`, `layouts`, `templates`, `shop`, `admin`, `insights`, `performance`

| View | Braucht | Parameter |
| --- | --- | --- |
| `expwt/api` | `use` | 1 + 1 benannt |
| `expwt/reauth` | `use` | 1 |
| `expwt/field` | `edit` | 4 + 2 benannt |
| `expwt/panels` | `admin` | 2 |

### ezfind

`extension/ezfind/modules/ezfind`; Richtlinien: `elevate`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezfind/elevate` | `elevate` | 0 + 5 benannt |
| `ezfind/elevation_detail` | `elevate` | 1 + 5 benannt |
| `ezfind/remove_elevation` | `elevate` | 3 |

### ezflow

`extension/ezflow/modules/ezflow`; Richtlinien: `timeline`, `edit`, `call`, `changelayout`; Einschränkungen: `changelayout/Class`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezflow/get` | `edit` | 0 |
| `ezflow/timeline` | `timeline` | 2 |
| `ezflow/preview` | `timeline` | 2 |
| `ezflow/zone` | `edit` | 3 |
| `ezflow/request` | `edit` | 0 + 2 benannt |
| `ezflow/push` | `edit` | 1 |
| `ezflow/block` | `call` | 2 |

### ezgmaplocation

`extension/ezgmaplocation/modules/ezgmaplocation`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezgmaplocation/geocode` |  | 0 |

### ezie

`extension/ezie/modules/ezie`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezie/prepare` |  | 4 |
| `ezie/filter_bw` |  | 0 |
| `ezie/filter_sepia` |  | 0 |
| `ezie/filter_contrast` |  | 0 |
| `ezie/filter_brightness` |  | 0 |
| `ezie/tool_flip_hor` |  | 0 |
| `ezie/tool_flip_ver` |  | 0 |
| `ezie/tool_rotation` |  | 0 |
| `ezie/tool_pixelate` |  | 0 |
| `ezie/tool_crop` |  | 0 |
| `ezie/tool_watermark` |  | 0 |
| `ezie/no_save_and_quit` |  | 0 |
| `ezie/save_and_quit` |  | 0 |

### ezinfo

`kernel/ezinfo`; Richtlinien: `read`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezinfo/copyright` | `read` | 0 |
| `ezinfo/about` | `read` | 0 |
| `ezinfo/is_alive` | `read` | 0 |

### ezjscore

`extension/ezjscore/modules/ezjscore`; Richtlinien: `run`, `call`; Einschränkungen: `call/FunctionList`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezjscore/hello` |  | 1 |
| `ezjscore/call` | `call` | 4 |
| `ezjscore/run` | `run` | 0 |

### ezmultiupload

`extension/ezmultiupload/modules/ezmultiupload`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezmultiupload/upload` |  | 1 |
| `ezmultiupload/service` |  | 0 |

### ezodf

`extension/ezodf/modules/ezodf`; Richtlinien: `import`, `export`, `converter`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezodf/import` | `import` | 0 + 2 benannt |
| `ezodf/export` | `export` | 0 + 2 benannt |
| `ezodf/upload` | `import` | 0 |
| `ezodf/batch` | `import` | 1 |
| `ezodf/batchstatus` | `import` | 1 |
| `ezodf/runs` | `import` | 0 |
| `ezodf/exportfile` | `export` | 1 |
| `ezodf/exportstatus` | `export` | 0 |
| `ezodf/converter` | `converter` | 0 |
| `ezodf/converterstatus` | `converter` | 0 |
| `ezodf/converterfile` | `converter` | 1 |

### ezoe

`extension/ezoe/modules/ezoe`; Richtlinien: `relations`, `editor`, `search`, `browse`, `disable_editor`

| View | Braucht | Parameter |
| --- | --- | --- |
| `ezoe/relations` | `editor` | 6 |
| `ezoe/upload` | `editor` | 4 |
| `ezoe/tags` | `editor` | 4 |
| `ezoe/dialog` | `editor` | 3 |
| `ezoe/embed_view` | `editor` | 1 |
| `ezoe/load` | `editor` | 3 |
| `ezoe/spellcheck_rpc` | `editor` | 0 |
| `ezoe/engine` | `editor` | 0 |

### flash

`extension/ezflow/modules/flash`

| View | Braucht | Parameter |
| --- | --- | --- |
| `flash/embed` |  | 1 |

### git_manager

`extension/git_manager/modules/git_manager`; Richtlinien: `git_manager`, `backup`, `push`, `remotes`, `submodules`, `dump`

| View | Braucht | Parameter |
| --- | --- | --- |
| `git_manager/dashboard` | `git_manager` | 0 |
| `git_manager/commit_details` | `git_manager` | 1 |
| `git_manager/backup` |  | 0 |
| `git_manager/dump` |  | 0 |
| `git_manager/download` |  | 2 |

### googlesitemapdynamic

`extension/bcgooglesitemaps/modules/googlesitemapdynamic`; Richtlinien: `sitemap`

| View | Braucht | Parameter |
| --- | --- | --- |
| `googlesitemapdynamic/sitemap` | `sitemap` | 1 |

### graphql

`kernel/graphql`; Richtlinien: `playground`, `query`, `administrate`

| View | Braucht | Parameter |
| --- | --- | --- |
| `graphql/playground` | `playground` | 0 |
| `graphql/query` | `query` | 0 |
| `graphql/token` | `query` | 0 |

### hcaptcha

`extension/hcaptcha/modules/hcaptcha`; Richtlinien: `bypass_captcha`

### info-collection

`extension/sevenx_themes_media/modules/info-collection`; Richtlinien: `read`

| View | Braucht | Parameter |
| --- | --- | --- |
| `info-collection/view-modal` | `read` | 2 |
| `info-collection/submit` | `read` | 1 |

### infocollector

`kernel/infocollector`; Richtlinien: `read`

| View | Braucht | Parameter |
| --- | --- | --- |
| `infocollector/overview` | `read` | 0 + 1 benannt |
| `infocollector/collectionlist` | `read` | 1 + 1 benannt |
| `infocollector/view` | `read` | 1 |
| `infocollector/export` | `read` | 1 |

### layout

`kernel/layout`

| View | Braucht | Parameter |
| --- | --- | --- |
| `layout/set` |  | 1 |

### mailpreferences

`kernel/mailpreferences`; Richtlinien: `administrate`, `export`

| View | Braucht | Parameter |
| --- | --- | --- |
| `mailpreferences/settings` |  | 0 |
| `mailpreferences/manage` |  | 1 |
| `mailpreferences/unsubscribe` |  | 1 |
| `mailpreferences/confirm` |  | 1 |
| `mailpreferences/request` |  | 0 |
| `mailpreferences/export` |  | 1 + 1 benannt |
| `mailpreferences/admin` | `administrate` | 2 + 8 benannt |

### migration

`kernel/migration`; Richtlinien: `read`, `run`, `rollback`, `edit`, `remotes`, `deploy`

| View | Braucht | Parameter |
| --- | --- | --- |
| `migration/status` | `read` | 0 |
| `migration/history` | `read` | 0 + 1 benannt |
| `migration/log` | `read` | 1 |
| `migration/stream` | `read` | 1 + 2 benannt |
| `migration/dryrun` | `read` | 0 |
| `migration/run` | `run` | 0 |
| `migration/rollback` | `rollback` | 1 |
| `migration/recording` | `edit` | 1 |
| `migration/remotes` | `read` | 0 |
| `migration/remote` | `remotes` | 1 |
| `migration/deploy` | `read` | 0 |
| `migration/deployment` | `read` | 1 |
| `migration/editor` | `edit` | 1 |
| `migration/trigger` |  | 0 |

### moderation

`kernel/moderation`; Richtlinien: `read`, `act`, `personaldata`

| View | Braucht | Parameter |
| --- | --- | --- |
| `moderation/recent` | `read` | 0 + 13 benannt |
| `moderation/action` | `act` | 0 |
| `moderation/report` | `act` | 1 |

### newsletter

`extension/cjw_newsletter/modules/newsletter`; Richtlinien: `subscribe`, `configure`, `unsubscribe`, `subscription_list_csvimport`, `subscription_list_csvimport_import`, `subscription_list_csvexport`, `subscription_list`, `subscription_view`, `user_list`, `user_view`, `user_remove`, `user_edit`, `user_create`, `preview`, `archive`, `index`, `settings`, `send`, `mailbox_item_list`, `mailbox_item_view`, `mailbox_list`, `mailbox_edit`, `blacklist_item`, `import_list`, `import_view`, `admin`, `deliverability`, `editorial`, `approve`, `rendering`, `statistics`, `track`, `sms`, `sms_public`, `import_export`

| View | Braucht | Parameter |
| --- | --- | --- |
| `newsletter/index` | `index` | 0 |
| `newsletter/job` | `index` | 1 |
| `newsletter/settings` | `settings` | 0 |
| `newsletter/mailbox_item_list` | `mailbox_item_list` | 0 |
| `newsletter/mailbox_list` | `mailbox_list` | 0 |
| `newsletter/mailbox_edit` | `mailbox_edit` | 1 |
| `newsletter/mailbox_item_view` | `mailbox_item_view` | 1 |
| `newsletter/blacklist_item_list` | `blacklist_item` | 0 |
| `newsletter/blacklist_item_add` | `blacklist_item` | 0 |
| `newsletter/blacklist_item_remove` | `blacklist_item` | 0 |
| `newsletter/import_list` | `import_list` | 0 |
| `newsletter/import_view` | `import_view` | 1 |
| `newsletter/user_list` | `user_list` | 0 |
| `newsletter/user_view` | `user_view` | 1 |
| `newsletter/user_remove` | `user_remove` | 1 |
| `newsletter/user_edit` | `user_edit` | 1 |
| `newsletter/user_create` | `user_create`, `user_edit` | 0 |
| `newsletter/subscription_list` | `subscription_list` | 1 |
| `newsletter/subscription_view` | `subscription_view` | 1 |
| `newsletter/subscription_list_csvimport` | `subscription_list_csvimport` | 2 |
| `newsletter/subscription_list_csvexport` | `subscription_list_csvexport` | 1 |
| `newsletter/subscribe` | `subscribe` | 0 |
| `newsletter/subscribe_infomail` | `subscribe` | 0 |
| `newsletter/configure` | `configure` | 2 |
| `newsletter/unsubscribe` | `unsubscribe` | 1 |
| `newsletter/preview` | `preview` | 5 |
| `newsletter/preview_archive` | `preview` | 3 |
| `newsletter/send` | `send` | 1 |
| `newsletter/send_abort` | `send` | 1 |
| `newsletter/send_unknown` | `send` | 1 |
| `newsletter/archive` | `archive` | 3 |
| `newsletter/test_group_list` | `deliverability` | 0 |
| `newsletter/test_group_edit` | `deliverability` | 1 |
| `newsletter/segment_list` | `editorial` | 1 |
| `newsletter/segment_edit` | `editorial` | 2 |
| `newsletter/series_edit` | `editorial` | 1 |
| `newsletter/mailin_address_list` | `deliverability` | 0 |
| `newsletter/mailin_address_edit` | `deliverability` | 1 |
| `newsletter/throttle` | `deliverability` | 0 |
| `newsletter/suppression_import` | `deliverability` | 0 |
| `newsletter/schedule_list` | `editorial` | 0 |
| `newsletter/schedule_edit` | `editorial` | 1 |
| `newsletter/article_pool_list` | `editorial` | 0 |
| `newsletter/article_pool_edit` | `editorial` | 1 |
| `newsletter/article_pool` | `editorial` | 1 |
| `newsletter/approval` |  | 2 |
| `newsletter/preview_as` | `preview` | 3 |
| `newsletter/interest_list` | `rendering` | 0 |
| `newsletter/interest_edit` | `rendering` | 1 |
| `newsletter/skin_preview` | `rendering` | 2 |
| `newsletter/r` | `track` | 3 |
| `newsletter/o` | `track` | 2 |
| `newsletter/report` | `statistics` | 1 |
| `newsletter/statistics_export` | `statistics` | 1 |
| `newsletter/ab_test` | `statistics` | 1 |
| `newsletter/sms_send` | `sms` | 1 |
| `newsletter/sms_confirm` | `sms_public` | 1 |
| `newsletter/sms_inbound` | `sms_public` | 1 |
| `newsletter/import_mapping` | `import_export` | 1 |
| `newsletter/subscriber_export` | `import_export` | 1 |
| `newsletter/migration_log` | `import_export` | 1 |
| `newsletter/ai_assist` | `send` | 0 |
| `newsletter/layout` | `editorial` | 2 |

### notification

`kernel/notification`; Richtlinien: `use`, `administrate`

| View | Braucht | Parameter |
| --- | --- | --- |
| `notification/settings` | `use` | 0 + 3 benannt |
| `notification/runfilter` | `administrate` | 0 |
| `notification/status` | `administrate` | 0 |
| `notification/job` | `administrate` | 2 |
| `notification/addtonotification` | `use` | 1 |

### oauth

`kernel/private/modules/oauth`; Richtlinien: `authorize`; Einschränkungen: `authorize/SiteAccess`

| View | Braucht | Parameter |
| --- | --- | --- |
| `oauth/authorize` |  | 0 |
| `oauth/logout` |  | 0 |

### oauthadmin

`kernel/private/modules/oauthadmin`

| View | Braucht | Parameter |
| --- | --- | --- |
| `oauthadmin/list` |  | 0 |
| `oauthadmin/edit` |  | 1 |
| `oauthadmin/action` |  | 0 |
| `oauthadmin/view` |  | 1 |
| `oauthadmin/keys` |  | 0 + 4 benannt |
| `oauthadmin/keyaction` |  | 0 |

### osm_proxy

`extension/cjw_themes_jumper/modules/osm_proxy`; Richtlinien: `tiles`

| View | Braucht | Parameter |
| --- | --- | --- |
| `osm_proxy/tiles` | `tiles` | 3 + 1 benannt |

### owner

`extension/ezownerchange/modules/owner`; Richtlinien: `change`, `subtree`

| View | Braucht | Parameter |
| --- | --- | --- |
| `owner/change` | `change` | 1 + 3 benannt |

### package

`kernel/package`; Richtlinien: `read`, `list`, `create`, `edit`, `remove`, `install`, `import`, `export`, `export_extension`; Einschränkungen: `read/Type`, `list/Type`, `create/Type`, `create/CreatorType`, `create/Role`, `edit/Type`, `remove/Type`, `install/Type`, `import/Type`, `export/Type`

| View | Braucht | Parameter |
| --- | --- | --- |
| `package/list` | `list` | 1 + 6 benannt |
| `package/upload` | `import` | 0 |
| `package/create` | `create` | 0 + 5 benannt |
| `package/export` | `export` | 2 + 1 benannt |
| `package/view` | `read` | 3 + 6 benannt |
| `package/viewfile` | `read` | 3 |
| `package/compare` | `read` | 1 + 8 benannt |
| `package/install` | `install` | 1 |
| `package/uninstall` | `install` | 1 |

### paypal

`extension/ezpaypal/modules/paypal`

| View | Braucht | Parameter |
| --- | --- | --- |
| `paypal/notify_url` |  | 0 |

### pdf

`kernel/pdf`; Richtlinien: `create`, `edit`

| View | Braucht | Parameter |
| --- | --- | --- |
| `pdf/edit` | `edit` | 2 + 1 benannt |
| `pdf/list` | `edit` | 0 + 7 benannt |

### powercontent

`extension/powercontent/modules/powercontent`

| View | Braucht | Parameter |
| --- | --- | --- |
| `powercontent/action` |  | 0 |

### recaptcha

`extension/recaptcha/modules/recaptcha`; Richtlinien: `bypass_captcha`

### requestshield

`extension/exp_request_shield/modules/requestshield`; Richtlinien: `read`, `manage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `requestshield/dashboard` | `read` | 0 |
| `requestshield/log` | `read` | 0 + 3 benannt |
| `requestshield/rules` | `read` | 0 |
| `requestshield/switch` | `manage` | 0 |

### role

`kernel/role`

| View | Braucht | Parameter |
| --- | --- | --- |
| `role/list` |  | 0 + 4 benannt |
| `role/edit` |  | 1 |
| `role/copy` |  | 1 |
| `role/policyedit` |  | 1 |
| `role/view` |  | 1 |
| `role/assign` |  | 3 |

### rss

`kernel/rss`; Richtlinien: `feed`, `edit`

| View | Braucht | Parameter |
| --- | --- | --- |
| `rss/list` | `edit` | 0 + 8 benannt |
| `rss/edit_export` | `edit` | 3 |
| `rss/edit_import` | `edit` | 2 |
| `rss/feed` | `feed` | 1 |

### search

`kernel/search`; Richtlinien: `stats`

| View | Braucht | Parameter |
| --- | --- | --- |
| `search/stats` |  | 0 + 4 benannt |

### secrets

`kernel/secrets`; Richtlinien: `manage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `secrets/list` | `manage` | 0 + 1 benannt |

### section

`kernel/section`; Richtlinien: `assign`, `edit`, `view`; Einschränkungen: `assign/Class`, `assign/Section`, `assign/Owner`, `assign/NewSection`

| View | Braucht | Parameter |
| --- | --- | --- |
| `section/list` | `view or edit or assign` | 0 + 1 benannt |
| `section/view` | `view or assign` | 1 + 1 benannt |
| `section/edit` | `edit` | 1 |
| `section/assign` | `assign` | 1 |

### settings

`kernel/settings`

| View | Braucht | Parameter |
| --- | --- | --- |
| `settings/view` |  | 2 + 4 benannt |
| `settings/edit` |  | 5 |

### setup

`kernel/setup`; Richtlinien: `administrate`, `install`, `logs`, `managelogs`, `unmasklogs`, `managecache`, `aliases`, `managealiases`, `managecronjobs`, `preload`, `setup`, `system_info`

| View | Braucht | Parameter |
| --- | --- | --- |
| `setup/init` | `install` | 0 |
| `setup/cache` | `managecache` | 0 |
| `setup/aliases` | `aliases` | 0 + 9 benannt |
| `setup/aliasesfeed` | `aliases` | 0 + 7 benannt |
| `setup/maintenance` | `administrate` | 0 |
| `setup/telemetry` | `administrate` | 0 |
| `setup/cachetoolbar` | `managecache` | 0 |
| `setup/settingstoolbar` | `setup` | 0 |
| `setup/session` | `administrate` | 1 |
| `setup/info` | `system_info` | 1 |
| `setup/sitedata` | `system_info` | 0 + 2 benannt |
| `setup/languages` | `system_info` | 0 + 2 benannt |
| `setup/rad` | `setup` | 0 + 1 benannt |
| `setup/radsurvey` | `setup` | 0 + 5 benannt |
| `setup/settingsextension` | `setup` | 0 |
| `setup/contentextension` | `setup` | 0 |
| `setup/modulewizard` | `setup` | 0 |
| `setup/kerneloverride` | `setup` | 0 |
| `setup/designextension` | `setup` | 0 |
| `setup/handlerextension` | `setup` | 1 |
| `setup/workflowevent` | `setup` | 0 |
| `setup/moduletable` | `setup` | 0 + 3 benannt |
| `setup/moduleextension` | `setup` | 0 |
| `setup/datatype` | `setup` | 0 |
| `setup/templateoperator` | `setup` | 0 |
| `setup/reauth` | `setup` | 1 |
| `setup/extensions` | `setup` | 2 |
| `setup/menu` | `setup or administrate or managecache or managecronjobs or preload or system_info or logs or aliases` | 0 |
| `setup/preload` | `preload` | 0 |
| `setup/preloadjob` | `preload` | 2 |
| `setup/preloadstream` | `preload` | 0 + 2 benannt |
| `setup/cronjobs` | `managecronjobs` | 0 |
| `setup/cronjobsstream` | `managecronjobs` | 0 + 1 benannt |
| `setup/staticcachestream` | `managecache` | 0 + 4 benannt |
| `setup/systemupgrade` | `setup` | 0 |
| `setup/logs` | `logs` | 2 + 21 benannt |
| `setup/logsmanage` | `managelogs` | 1 + 2 benannt |
| `setup/logshealth` | `logs` | 0 |
| `setup/logsdigest` | `logs` | 1 + 2 benannt |
| `setup/logsfeed` | `logs` | 0 + 18 benannt |
| `setup/logsaction` | `logs` | 0 |
| `setup/toolbarlist` | `setup` | 1 |
| `setup/toolbar` | `setup` | 2 |
| `setup/menuconfig` | `setup` | 0 |
| `setup/templatelist` | `setup` | 0 + 1 benannt |
| `setup/templateview` | `setup` | 0 |
| `setup/templateedit` | `setup` | 0 |
| `setup/templatecreate` | `setup` | 0 |

### shop

`kernel/shop`; Richtlinien: `setup`, `administrate`, `buy`, `myorders`, `edit_status`, `setstatus`; Einschränkungen: `setstatus/FromStatus`, `setstatus/ToStatus`

| View | Braucht | Parameter |
| --- | --- | --- |
| `shop/add` | `buy` | 2 |
| `shop/orderview` | `buy` | 1 |
| `shop/orderreceipt` |  | 1 + 1 benannt |
| `shop/orderreciept` |  | 1 |
| `shop/updatebasket` | `buy` | 0 |
| `shop/basket` | `buy` | 0 + 1 benannt |
| `shop/cart` | `buy` | 0 + 1 benannt |
| `shop/register` | `buy` | 0 |
| `shop/userregister` | `buy` | 0 |
| `shop/wishlist` | `buy` | 0 + 1 benannt |
| `shop/myorders` | `myorders` | 0 + 1 benannt |
| `shop/dashboard` | `administrate` | 0 |
| `shop/orderlist` | `administrate` | 0 + 1 benannt |
| `shop/archivelist` | `administrate` | 0 + 1 benannt |
| `shop/removeorder` | `administrate` | 0 |
| `shop/archiveorder` | `administrate` | 0 |
| `shop/unarchiveorder` | `administrate` | 0 |
| `shop/customerlist` | `administrate` | 0 + 1 benannt |
| `shop/customerorderview` | `administrate` | 2 |
| `shop/statistics` | `administrate` | 2 |
| `shop/confirmorder` | `buy` | 0 |
| `shop/checkout` | `buy` | 0 |
| `shop/vattype` | `setup` | 0 |
| `shop/vatrules` | `setup` | 0 |
| `shop/editvatrule` | `setup` | 1 + 1 benannt |
| `shop/productcategories` | `setup` | 0 |
| `shop/discountgroup` | `setup` | 0 |
| `shop/discountgroupedit` | `setup` | 1 |
| `shop/discountruleedit` | `setup` | 2 |
| `shop/discountgroupview` | `setup` | 1 |
| `shop/status` | `edit_status` | 0 |
| `shop/setstatus` | `setstatus` | 0 |
| `shop/currencylist` | `setup` | 0 + 1 benannt |
| `shop/editcurrency` | `setup` | 0 + 1 benannt |
| `shop/preferredcurrency` | `buy` | 0 |
| `shop/productsoverview` | `administrate` | 0 + 2 benannt |
| `shop/setpreferredcurrency` | `buy` | 0 + 1 benannt |
| `shop/setusercountry` | `buy` | 0 + 1 benannt |

### sitemaps

`extension/xrowmetadata/modules/sitemaps`

| View | Braucht | Parameter |
| --- | --- | --- |
| `sitemaps/index` |  | 0 |
| `sitemaps/robots` |  | 0 |

### sqliimport

`extension/sqliimport/modules/sqliimport`; Richtlinien: `manage`, `run`, `listimports`, `manageimports`; Einschränkungen: `manage/SQLIImport_Type`, `run/SQLIImport_Type`, `manageimports/SQLIImport_Type`

| View | Braucht | Parameter |
| --- | --- | --- |
| `sqliimport/list` | `manage or run or listimports or manageimports` | 0 + 5 benannt |
| `sqliimport/run` | `manage or run or listimports or manageimports` | 1 + 2 benannt |
| `sqliimport/mapping` | `manage or run or listimports or manageimports` | 1 |
| `sqliimport/report` | `manage or run or listimports or manageimports` | 1 + 1 benannt |
| `sqliimport/statistics` | `manage or run or listimports or manageimports` | 0 + 12 benannt |
| `sqliimport/action` | `manage or run or listimports or manageimports` | 0 |
| `sqliimport/edit` | `manage or manageimports` | 1 + 7 benannt |
| `sqliimport/schedules` | `manage or run or listimports or manageimports` | 0 + 1 benannt |
| `sqliimport/catalogue` | `manage or run or listimports or manageimports` | 0 + 2 benannt |
| `sqliimport/settings` | `manage or manageimports` | 0 |
| `sqliimport/transfer` | `manage or manageimports` | 0 |
| `sqliimport/templates` | `manage or manageimports` | 0 + 2 benannt |
| `sqliimport/trigger` |  | 3 |
| `sqliimport/items` | `manage or run or listimports or manageimports` | 0 + 1 benannt |
| `sqliimport/scheduledlist` | `manage or run or listimports or manageimports` | 0 |
| `sqliimport/addimport` | `manage or manageimports` | 0 |
| `sqliimport/addscheduled` | `manage or manageimports` | 1 |
| `sqliimport/removescheduled` | `manage or manageimports` | 1 |
| `sqliimport/alterimport` | `manage or manageimports` | 2 |
| `sqliimport/purgelist` | `manage or manageimports` | 0 |

### state

`kernel/state`; Richtlinien: `administrate`, `assign`; Einschränkungen: `assign/Class`, `assign/Section`, `assign/Owner`, `assign/Group`, `assign/Node`, `assign/Subtree`, `assign/StateGroup_review_hold`, `assign/StateGroup_help_status`, `assign/NewState`

| View | Braucht | Parameter |
| --- | --- | --- |
| `state/assign` | `assign` | 2 |
| `state/groups` | `administrate` | 0 + 1 benannt |
| `state/group` | `administrate` | 2 |
| `state/group_edit` | `administrate` | 1 |
| `state/view` | `administrate` | 3 |
| `state/edit` | `administrate` | 2 |

### staticpublish

`kernel/staticpublish`; Richtlinien: `read`, `build`, `publish`, `setup`; Einschränkungen: `read/Target`, `build/Target`, `publish/Target`, `setup/Target`

| View | Braucht | Parameter |
| --- | --- | --- |
| `staticpublish/dashboard` | `read` | 0 |
| `staticpublish/target` | `setup` | 1 |
| `staticpublish/build` | `build` | 1 |
| `staticpublish/stream` | `read` | 1 + 1 benannt |
| `staticpublish/preview` | `read` | 1 |
| `staticpublish/serve` | `read` | 0 |
| `staticpublish/history` | `read` | 1 |
| `staticpublish/log` | `read` | 1 |
| `staticpublish/keys` | `setup` | 1 |
| `staticpublish/form` |  | 0 |

### switchlanguage

`kernel/private/modules/switchlanguage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `switchlanguage/to` |  | 1 |

### syndication

`extension/syndication/modules/syndication`; Richtlinien: `import_object_status`, `view_export`, `edit_export`, `remove_feed`, `create_feed`, `menu`, `view_import`, `edit_import`, `view_export_info`, `create_import`, `fetch_feed`; Einschränkungen: `fetch_feed/FeedID`

| View | Braucht | Parameter |
| --- | --- | --- |
| `syndication/menu` | `menu` | 0 |
| `syndication/list` | `view_export` | 0 + 1 benannt |
| `syndication/import_list` | `view_export` | 0 + 1 benannt |
| `syndication/import_edit` | `edit_import` | 1 + 1 benannt |
| `syndication/pending_edit` | `import_object_status` | 1 + 2 benannt |
| `syndication/edit` | `edit_export` | 1 |
| `syndication/add_feed_source` | `edit_export` | 2 + 1 benannt |
| `syndication/list_source_filter` | `edit_export` | 1 |
| `syndication/edit_source_filter` | `edit_export` | 1 |
| `syndication/edit_import_filter` | `edit_import` | 1 |
| `syndication/import_info` | `view_import` | 1 + 1 benannt |
| `syndication/feed_info` | `view_export_info` | 1 + 1 benannt |
| `syndication/job` | `menu` | 1 |

### tags

`extension/eztags/modules/tags`; Richtlinien: `read`, `dashboard`, `id`, `view`, `add`, `addsynonym`, `edit`, `editsynonym`, `delete`, `deletesynonym`, `makesynonym`, `merge`, `search`; Einschränkungen: `add/Tag`

| View | Braucht | Parameter |
| --- | --- | --- |
| `tags/treemenu` | `read` | 4 |
| `tags/dashboard` | `dashboard` | 0 + 2 benannt |
| `tags/id` | `id` | 2 + 2 benannt |
| `tags/list_objects` | `id` | 2 + 1 benannt |
| `tags/view` | `view` | 1 + 1 benannt |
| `tags/add` | `add` | 2 |
| `tags/addsynonym` | `addsynonym` | 2 |
| `tags/edit` | `edit` | 2 |
| `tags/movetags` | `edit` | 0 |
| `tags/translation` | `edit` | 0 |
| `tags/editsynonym` | `editsynonym` | 2 |
| `tags/delete` | `delete` | 1 |
| `tags/deletetags` | `delete` | 0 |
| `tags/deletesynonym` | `deletesynonym` | 1 |
| `tags/makesynonym` | `makesynonym` | 1 |
| `tags/merge` | `merge` | 1 |
| `tags/search` | `search` | 0 + 1 benannt |

### trigger

`kernel/trigger`

| View | Braucht | Parameter |
| --- | --- | --- |
| `trigger/list` |  | 0 |

### tron

`extension/tron/modules/tron`; Richtlinien: `use`, `admin`, `tokens`, `audit`, `centre_read`, `centre_write`, `centre_decide`, `katalyst_read`, `katalyst_detail`, `web`, `browser`, `browser_install`, `validate`, `diff`, `api_read`, `api_write`, `api_http`, `users`

| View | Braucht | Parameter |
| --- | --- | --- |
| `tron/mcp` |  | 1 |
| `tron/dashboard` | `admin` | 0 |
| `tron/tokens` | `tokens` | 0 + 2 benannt |
| `tron/programs` | `admin` | 0 |
| `tron/audit` | `audit` | 0 + 7 benannt |
| `tron/activity` | `audit` | 0 + 11 benannt |
| `tron/settings` | `admin` | 0 |
| `tron/rules` | `admin` | 0 |
| `tron/skills` | `admin` | 0 + 6 benannt |
| `tron/diff` | `diff` | 0 |

### uiswitch

`kernel/uiswitch`; Richtlinien: `language`, `design`

| View | Braucht | Parameter |
| --- | --- | --- |
| `uiswitch/set` |  | 0 |
| `uiswitch/state` |  | 0 |

### update

`extension/ezupdate/modules/update`; Richtlinien: `ezupdate`, `manage`

| View | Braucht | Parameter |
| --- | --- | --- |
| `update/dashboard` | `ezupdate` | 0 |
| `update/installed` | `ezupdate` | 1 |
| `update/browse` | `ezupdate` | 0 + 1 benannt |
| `update/package` | `ezupdate` | 2 |
| `update/servers` | `manage` | 0 |
| `update/packages` | `ezupdate` | 1 |
| `update/fund` | `ezupdate` | 1 + 1 benannt |
| `update/job` | `ezupdate` | 2 |

### url

`kernel/url`

| View | Braucht | Parameter |
| --- | --- | --- |
| `url/list` |  | 1 + 3 benannt |
| `url/view` |  | 1 + 1 benannt |
| `url/edit` |  | 1 |

### user

`kernel/user`; Richtlinien: `login`, `password`, `preferences`, `register`, `selfedit`, `activation`, `hygiene`, `deactivate`, `sessions`, `audit`, `sessions_manage`, `passkeys_manage`; Einschränkungen: `login/SiteAccess`

| View | Braucht | Parameter |
| --- | --- | --- |
| `user/logout` | `login` | 0 |
| `user/login` | `login` | 0 |
| `user/setting` | `preferences` | 1 |
| `user/preferences` | `login` | 3 |
| `user/megamenu` | `login` | 1 |
| `user/passkeys` | `login` | 1 |
| `user/password` | `password` | 1 |
| `user/forgotpassword` | `password` | 1 |
| `user/edit` | `login` | 1 |
| `user/register` | `register` | 1 |
| `user/activate` | `login` | 2 |
| `user/success` | `register` | 0 |
| `user/unactivated` | `activation` | 2 + 2 benannt |
| `user/hygiene` | `hygiene` | 0 + 1 benannt |
| `user/deactivate` | `deactivate` | 0 |
| `user/registration` | `login` | 1 |
| `user/sessions` | `login` | 1 |
| `user/security` | `login` | 1 + 2 benannt |
| `user/audit` | `audit` | 0 + 1 benannt |
| `user/sessionreport` | `sessions_manage` | 0 |

### user2fa

`extension/sevenx_authentication_2fa/modules/user2fa`; Richtlinien: `verify`, `setup`, `callback`, `oauth`

| View | Braucht | Parameter |
| --- | --- | --- |
| `user2fa/verify` | `verify` | 0 + 1 benannt |
| `user2fa/setup` | `setup` | 0 |
| `user2fa/callback` | `callback` | 1 |
| `user2fa/oauth` | `oauth` | 1 |

### usernotification

`kernel/usernotification`; Richtlinien: `use`

| View | Braucht | Parameter |
| --- | --- | --- |
| `usernotification/list` | `use` | 0 + 6 benannt |
| `usernotification/open` | `use` | 1 |
| `usernotification/action` | `use` | 0 |
| `usernotification/preferences` | `use` | 0 + 1 benannt |

### userpaex

`extension/ezmbpaex/modules/userpaex`; Richtlinien: `password`, `editpaex`

| View | Braucht | Parameter |
| --- | --- | --- |
| `userpaex/password` | `password` | 1 |
| `userpaex/forgotpassword` | `password` | 1 |

### visual

`extension/exp_code/modules/visual`; Richtlinien: `read`, `edit`, `publish`, `git`, `shell`, `secrets`; Einschränkungen: `read/Scope`, `edit/Scope`, `publish/Scope`

| View | Braucht | Parameter |
| --- | --- | --- |
| `visual/toolbarlist` |  | 1 |
| `visual/toolbar` |  | 2 |
| `visual/menuconfig` |  | 0 + 1 benannt |
| `visual/templatelist` | `read` | 0 + 2 benannt |
| `visual/templateview` |  | 0 |
| `visual/templateedit` | `read` | 0 + 2 benannt |
| `visual/templatecreate` |  | 0 + 4 benannt |
| `visual/code` | `read` | 0 + 3 benannt |
| `visual/codeapi` | `read` | 0 |
| `visual/codereauth` | `read` | 0 |
| `visual/codepreviewrender` |  | 1 |

### visual

`kernel/visual`

| View | Braucht | Parameter |
| --- | --- | --- |
| `visual/toolbarlist` |  | 1 |
| `visual/toolbar` |  | 2 |
| `visual/menuconfig` |  | 0 + 1 benannt |
| `visual/templatelist` |  | 0 + 2 benannt |
| `visual/templateview` |  | 0 |
| `visual/templateedit` |  | 0 + 1 benannt |
| `visual/templatecreate` |  | 0 + 4 benannt |

### webhook

`kernel/webhook`; Richtlinien: `read`, `manage`

### workflow

`kernel/workflow`

| View | Braucht | Parameter |
| --- | --- | --- |
| `workflow/view` |  | 1 |
| `workflow/edit` |  | 3 |
| `workflow/groupedit` |  | 1 |
| `workflow/down` |  | 2 |
| `workflow/up` |  | 2 |
| `workflow/workflowlist` |  | 1 |
| `workflow/grouplist` |  | 0 |
| `workflow/process` |  | 1 |
| `workflow/run` |  | 1 |
| `workflow/event` |  | 2 |
| `workflow/processlist` |  | 0 + 2 benannt |

### xrowextract

`extension/xrowextract/modules/xrowextract`; Richtlinien: `schedule`, `destinations`, `history`, `csv`, `password_hash`, `jobs`, `all_jobs`, `import`

| View | Braucht | Parameter |
| --- | --- | --- |
| `xrowextract/csv` | `csv` | 0 + 4 benannt |
| `xrowextract/subtree_classes` | `csv` | 1 |
| `xrowextract/archive` | `csv` | 0 |
| `xrowextract/jobs` | `jobs` | 0 |
| `xrowextract/job_status` | `jobs` | 1 |
| `xrowextract/job_download` | `jobs` | 2 |
| `xrowextract/import` | `import` | 0 + 1 benannt |
| `xrowextract/upload_chunk` | `import` | 0 |
| `xrowextract/package` | `import` | 1 |
| `xrowextract/schedules` | `schedule` | 1 |
| `xrowextract/destinations` | `destinations` | 1 |
| `xrowextract/history` | `history` | 0 |
| `xrowextract/browse` | `import` | 3 |
| `xrowextract/compare` | `import` | 2 |
| `xrowextract/browse_file` | `import` | 2 |

<!-- generated: exp:rad:survey modules (end) -->

## Befehle, Cronjob-Teile und Views als Klassen

Jeder Befehl, jeder Cronjob-Teil und jede Modul-View, deren Code eine Klasse ist. Eine eigene Klasse, die eine davon
erweitert, wird in `site.ini` genannt und läuft an ihrer Stelle:
[Befehle, Cronjob-Teile und Modul-Views als Klassen](cli-cronjob-und-view-abstraktionen.md).

<!-- generated: exp:rad:survey runnables (start) -->

| Art | Aus | Anzahl | Klassen |
| --- | --- | --- | --- |
| Befehle | `bccie` | 3 | `Exponential\Command\Extension\Bccie\Export`, `Exponential\Command\Extension\Bccie\Purge`, `Exponential\Command\Extension\Bccie\Status` |
| Befehle | `cjw_newsletter` | 14 | `Exponential\Command\Extension\CjwNewsletter\ClassLanguages`, `Exponential\Command\Extension\CjwNewsletter\Createoutput`, `Exponential\Command\Extension\CjwNewsletter\Dbschema`, `Exponential\Command\Extension\CjwNewsletter\Deliverability`, `Exponential\Command\Extension\CjwNewsletter\ImportEznewsletter`, `Exponential\Command\Extension\CjwNewsletter\Import`, `Exponential\Command\Extension\CjwNewsletter\Iniloader`, `Exponential\Command\Extension\CjwNewsletter\Mailbox`, `Exponential\Command\Extension\CjwNewsletter\Queue`, `Exponential\Command\Extension\CjwNewsletter\Repair`, `Exponential\Command\Extension\CjwNewsletter\Schedule`, `Exponential\Command\Extension\CjwNewsletter\Statistics`, `Exponential\Command\Extension\CjwNewsletter\Status`, `Exponential\Command\Extension\CjwNewsletter\TranslatableFields` |
| Befehle | `enhancedselection2` | 2 | `Exponential\Command\Extension\Enhancedselection2\MigrateToDatabase`, `Exponential\Command\Extension\Enhancedselection2\Updateenhancedselection` |
| Befehle | `expchangeclass` | 2 | `Exponential\Command\Extension\Expchangeclass\Addpolicies`, `Exponential\Command\Extension\Expchangeclass\Changeclass` |
| Befehle | `explayouts` | 3 | `Exponential\Command\Extension\Explayouts\Updatecomponentblockidentifiers`, `Exponential\Command\Extension\Explayouts\Updatelinklocationreferences`, `Exponential\Command\Extension\Explayouts\Upgrade` |
| Befehle | `explayouts_core` | 14 | `Exponential\Command\Extension\ExplayoutsCore\LayoutsApply`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsBlock`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsBlocks`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsDraft`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsGet`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsHistory`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsPublish`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsRevert`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsRule`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsSchema`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsSiteSpec`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsSpecCommand`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsTypes`, `Exponential\Command\Extension\ExplayoutsCore\LayoutsValidate` |
| Befehle | `explayouts_ui` | 1 | `Exponential\Command\Extension\ExplayoutsUi\Layouts` |
| Befehle | `ezprestapi` | 1 | `Exponential\Command\Extension\Ezprestapi\Ezrestcall` |
| Befehle | `eztags` | 1 | `Exponential\Command\Extension\Eztags\Convertezkeyword` |
| Befehle | `ezupdate` | 1 | `Exponential\Command\Extension\Ezupdate\Ezupdate` |
| Befehle | `git_manager` | 8 | `Exponential\Command\Extension\GitManager\BackupCreate`, `Exponential\Command\Extension\GitManager\BackupDelete`, `Exponential\Command\Extension\GitManager\BackupInfo`, `Exponential\Command\Extension\GitManager\BackupList`, `Exponential\Command\Extension\GitManager\Remote`, `Exponential\Command\Extension\GitManager\Submodule`, `Exponential\Command\Extension\GitManager\UpgradePolicyDumpToBackup`, `Exponential\Command\Extension\GitManager\WorkingCopy` |
| Befehle | `kernel` | 168 | `Exponential\Command\Kernel\Accesscheck`, `Exponential\Command\Kernel\Addanonymouspublicpolicies`, `Exponential\Command\Kernel\Adddefaultstates`, `Exponential\Command\Kernel\Addeditorpolicies`, `Exponential\Command\Kernel\Addexphelpreadpolicy`, `Exponential\Command\Kernel\Addmembermanagement`, `Exponential\Command\Kernel\Addoauthauthorizepolicy`, `Exponential\Command\Kernel\Adduserapproval`, `Exponential\Command\Kernel\Audit`, `Exponential\Command\Kernel\Autoloadoverrides`, `Exponential\Command\Kernel\Benchmark`, `Exponential\Command\Kernel\Cache`, `Exponential\Command\Kernel\Changelog2xmltext`, `Exponential\Command\Kernel\Changelog`, `Exponential\Command\Kernel\Checkclasses`, `Exponential\Command\Kernel\Checkdbfiles`, `Exponential\Command\Kernel\Cleanuppolicies`, `Exponential\Command\Kernel\Cleanuprss`, `Exponential\Command\Kernel\Cleanupversions`, `Exponential\Command\Kernel\Clusterize`, `Exponential\Command\Kernel\Clusterpurge`, `Exponential\Command\Kernel\Collaborationsampledata`, `Exponential\Command\Kernel\Configphp`, `Exponential\Command\Kernel\Contentcheck`, `Exponential\Command\Kernel\Convertezenumtoezselection`, `Exponential\Command\Kernel\Convertprice2multiprice`, `Exponential\Command\Kernel\Dfscleanup`, `Exponential\Command\Kernel\Expaccessimport`, `Exponential\Command\Kernel\Expapicontract`, `Exponential\Command\Kernel\Expapicontractcheck`, `Exponential\Command\Kernel\Expapiezjscoreinventory`, `Exponential\Command\Kernel\Expapiopenapiexport`, `Exponential\Command\Kernel\Expapioperationsexport`, `Exponential\Command\Kernel\Expbackfillordersiteaccess`, `Exponential\Command\Kernel\Expbuild`, `Exponential\Command\Kernel\Expcassandraimport`, `Exponential\Command\Kernel\Expclusterbase`, `Exponential\Command\Kernel\Expclusterdisable`, `Exponential\Command\Kernel\Expclusterenable`, `Exponential\Command\Kernel\Expclusters3check`, `Exponential\Command\Kernel\Expclusters3migrate`, `Exponential\Command\Kernel\Expcontentjob`, `Exponential\Command\Kernel\Expcouchbaseimport`, `Exponential\Command\Kernel\Expcustomtagexport`, `Exponential\Command\Kernel\Expcustomtagparity`, `Exponential\Command\Kernel\Expcustomtagscan`, `Exponential\Command\Kernel\Expcustomtagstrings`, `Exponential\Command\Kernel\Expencryption`, `Exponential\Command\Kernel\Expgraphqlbench`, `Exponential\Command\Kernel\Expgraphqldisable`, `Exponential\Command\Kernel\Expgraphqlenable`, `Exponential\Command\Kernel\Expgraphqlkeys`, `Exponential\Command\Kernel\Expgraphqlpersist`, `Exponential\Command\Kernel\Expgraphqlpublickey`, `Exponential\Command\Kernel\Expgraphqlquery`, `Exponential\Command\Kernel\Expgraphqlschema`, `Exponential\Command\Kernel\Expgraphqlschemaexport`, `Exponential\Command\Kernel\Expgraphqlstarter`, `Exponential\Command\Kernel\Expgraphqlstatus`, `Exponential\Command\Kernel\Expgraphqlwebhooks`, `Exponential\Command\Kernel\Exphelp`, `Exponential\Command\Kernel\Exphelpcontent`, `Exponential\Command\Kernel\Exphelpexamples`, `Exponential\Command\Kernel\Expi18ndraft`, `Exponential\Command\Kernel\Expimagealias`, `Exponential\Command\Kernel\Expimagealiasdrain`, `Exponential\Command\Kernel\Explanguageextra`, `Exponential\Command\Kernel\Explanguagepurgeleftovers`, `Exponential\Command\Kernel\Explogs`, `Exponential\Command\Kernel\Exploremipsumfill`, `Exponential\Command\Kernel\Explovestack`, `Exponential\Command\Kernel\ExpmigrationBase`, `Exponential\Command\Kernel\Expoauthclient`, `Exponential\Command\Kernel\Expoauthkeys`, `Exponential\Command\Kernel\Expradsurvey`, `Exponential\Command\Kernel\Expreadonlycheck`, `Exponential\Command\Kernel\ExpstaticBase`, `Exponential\Command\Kernel\Exptemplatecheck`, `Exponential\Command\Kernel\Exptemplateconvert`, `Exponential\Command\Kernel\Exptemplateconvertdiff`, `Exponential\Command\Kernel\Exptemplateconvertstpltotpl`, `Exponential\Command\Kernel\Exptemplateconvertstpltotwig`, `Exponential\Command\Kernel\Exptemplateconverttpltostpl`, `Exponential\Command\Kernel\Exptemplateconverttpltotwig`, `Exponential\Command\Kernel\Exptemplateconverttwigtostpl`, `Exponential\Command\Kernel\Exptemplateconverttwigtotpl`, `Exponential\Command\Kernel\Exptemplateengines`, `Exponential\Command\Kernel\Exptroncatalogueexport`, `Exponential\Command\Kernel\ExpurlBase`, `Exponential\Command\Kernel\ExpuserBase`, `Exponential\Command\Kernel\Expviewcountcollect`, `Exponential\Command\Kernel\Expviewcountupdate`, `Exponential\Command\Kernel\Expwtmigratefromezwt`, `Exponential\Command\Kernel\Ezapplytemplate`, `Exponential\Command\Kernel\Ezasynchronouspublisher`, `Exponential\Command\Kernel\Ezcache`, `Exponential\Command\Kernel\Ezcheckphptag`, `Exponential\Command\Kernel\Ezchecktranslation`, `Exponential\Command\Kernel\Ezcontentcache`, `Exponential\Command\Kernel\Ezconvert2isbn13`, `Exponential\Command\Kernel\Ezconvertdbcharset`, `Exponential\Command\Kernel\Ezconvertmysqltabletype`, `Exponential\Command\Kernel\Ezcreatedeactivatedusergroup`, `Exponential\Command\Kernel\Ezcsvexport`, `Exponential\Command\Kernel\Ezcsvimport`, `Exponential\Command\Kernel\Ezexec`, `Exponential\Command\Kernel\Ezflowupgrade`, `Exponential\Command\Kernel\Ezgeneratetranslationcache`, `Exponential\Command\Kernel\Ezimportdbafile`, `Exponential\Command\Kernel\Ezpgenerateautoloads`, `Exponential\Command\Kernel\Ezpm`, `Exponential\Command\Kernel\Ezpublishingbenchmark`, `Exponential\Command\Kernel\Ezrequestrules`, `Exponential\Command\Kernel\Ezsessiongc`, `Exponential\Command\Kernel\Ezsqldiff`, `Exponential\Command\Kernel\Ezsqldumpisbndata`, `Exponential\Command\Kernel\Ezsqldumpschema`, `Exponential\Command\Kernel\Ezsqlinsertschema`, `Exponential\Command\Kernel\Ezsubtreecopy`, `Exponential\Command\Kernel\Ezsubtreeremove`, `Exponential\Command\Kernel\Eztc`, `Exponential\Command\Kernel\Eztemplatecheck`, `Exponential\Command\Kernel\Ezwebincommon`, `Exponential\Command\Kernel\Ezwebininstall`, `Exponential\Command\Kernel\Ezwebinupgrade`, `Exponential\Command\Kernel\Flatten`, `Exponential\Command\Kernel\Frankenphp`, `Exponential\Command\Kernel\I18n`, `Exponential\Command\Kernel\Ini`, `Exponential\Command\Kernel\Install`, `Exponential\Command\Kernel\Installcrontab`, `Exponential\Command\Kernel\Kickstarter`, `Exponential\Command\Kernel\Mailbounces`, `Exponential\Command\Kernel\Mailconsent`, `Exponential\Command\Kernel\Mailgate`, `Exponential\Command\Kernel\Mailpreferences`, `Exponential\Command\Kernel\Mailstatus`, `Exponential\Command\Kernel\Mailsuppression`, `Exponential\Command\Kernel\Maintenance`, `Exponential\Command\Kernel\Makestaticcache`, `Exponential\Command\Kernel\Notificationevents`, `Exponential\Command\Kernel\Notificationrun`, `Exponential\Command\Kernel\Notificationstatus`, `Exponential\Command\Kernel\Notificationsubscriptions`, `Exponential\Command\Kernel\Phar`, `Exponential\Command\Kernel\Preload`, `Exponential\Command\Kernel\Preloadjob`, `Exponential\Command\Kernel\PublishContent`, `Exponential\Command\Kernel\Resetuserpassword`, `Exponential\Command\Kernel\Runcronjobs`, `Exponential\Command\Kernel\Services`, `Exponential\Command\Kernel\Setupfiles`, `Exponential\Command\Kernel\Solr`, `Exponential\Command\Kernel\Syscard`, `Exponential\Command\Kernel\Systeminfo`, `Exponential\Command\Kernel\Trashpurge`, `Exponential\Command\Kernel\Updateisbn13`, `Exponential\Command\Kernel\Updateniceurls`, `Exponential\Command\Kernel\Updatesearchindex`, `Exponential\Command\Kernel\UpgradeBase`, `Exponential\Command\Kernel\Userlogincheck`, `Exponential\Command\Kernel\Usernotificationsubscriptions`, `Exponential\Command\Kernel\Userpasswordchangerequired`, `Exponential\Command\Kernel\VelocityWarmup`, `Exponential\Command\Kernel\Velocity`, `Exponential\Command\Kernel\VerifyAliases`, `Exponential\Command\Kernel\Warm`, `Exponential\Command\Kernel\Webserver` |
| Befehle | `syndication` | 4 | `Exponential\Command\Extension\Syndication\Export`, `Exponential\Command\Extension\Syndication\Import`, `Exponential\Command\Extension\Syndication\Install`, `Exponential\Command\Extension\Syndication\Status` |
| Befehle | `xrowextract` | 9 | `Exponential\Command\Extension\Xrowextract\Archive`, `Exponential\Command\Extension\Xrowextract\Csv`, `Exponential\Command\Extension\Xrowextract\Destination`, `Exponential\Command\Extension\Xrowextract\History`, `Exponential\Command\Extension\Xrowextract\Import`, `Exponential\Command\Extension\Xrowextract\Job`, `Exponential\Command\Extension\Xrowextract\Package`, `Exponential\Command\Extension\Xrowextract\Requirements`, `Exponential\Command\Extension\Xrowextract\Schedule` |
| Cronjob-Teile | `bccie` | 2 | `Exponential\Cronjob\Extension\Bccie\Exportcsv`, `Exponential\Cronjob\Extension\Bccie\Exportsylk` |
| Cronjob-Teile | `bcgooglesitemaps` | 2 | `Exponential\Cronjob\Extension\Bcgooglesitemaps\Generate`, `Exponential\Cronjob\Extension\Bcgooglesitemaps\Generatemultilingual` |
| Cronjob-Teile | `cjw_newsletter` | 3 | `Exponential\Cronjob\Extension\CjwNewsletter\CjwNewsletterMailbox`, `Exponential\Cronjob\Extension\CjwNewsletter\CjwNewsletterMailqueueCreate`, `Exponential\Cronjob\Extension\CjwNewsletter\CjwNewsletterMailqueueProcess` |
| Cronjob-Teile | `kernel` | 40 | `Exponential\Cronjob\Kernel\Accountdeletions`, `Exponential\Cronjob\Kernel\Audit`, `Exponential\Cronjob\Kernel\BasketCleanup`, `Exponential\Cronjob\Kernel\Cachecleanup`, `Exponential\Cronjob\Kernel\Cleanuprss`, `Exponential\Cronjob\Kernel\Clusterpurge`, `Exponential\Cronjob\Kernel\Contentcheck`, `Exponential\Cronjob\Kernel\Contentjobs`, `Exponential\Cronjob\Kernel\Datatablesync`, `Exponential\Cronjob\Kernel\DirectUploadCleanup`, `Exponential\Cronjob\Kernel\Exphelp`, `Exponential\Cronjob\Kernel\Explogrotate`, `Exponential\Cronjob\Kernel\Graphqlwebhooks`, `Exponential\Cronjob\Kernel\Hide`, `Exponential\Cronjob\Kernel\HttpcacheCleanup`, `Exponential\Cronjob\Kernel\Imagealiasbacklog`, `Exponential\Cronjob\Kernel\Indexcontent`, `Exponential\Cronjob\Kernel\InternalDraftsCleanup`, `Exponential\Cronjob\Kernel\Linkcheck`, `Exponential\Cronjob\Kernel\Mailbounces`, `Exponential\Cronjob\Kernel\Mailpreferences`, `Exponential\Cronjob\Kernel\Migrationpush`, `Exponential\Cronjob\Kernel\Notification`, `Exponential\Cronjob\Kernel\OldDraftsCleanup`, `Exponential\Cronjob\Kernel\QuerycacheCleanup`, `Exponential\Cronjob\Kernel\Rssimport`, `Exponential\Cronjob\Kernel\Searchalerts`, `Exponential\Cronjob\Kernel\SessionGc`, `Exponential\Cronjob\Kernel\StaticcacheCleanup`, `Exponential\Cronjob\Kernel\Staticpublish`, `Exponential\Cronjob\Kernel\Subtreeexpirycleanup`, `Exponential\Cronjob\Kernel\Trashpurge`, `Exponential\Cronjob\Kernel\Unlock`, `Exponential\Cronjob\Kernel\Unpublish`, `Exponential\Cronjob\Kernel\Updateviewcount`, `Exponential\Cronjob\Kernel\Useraudit`, `Exponential\Cronjob\Kernel\Usernotification`, `Exponential\Cronjob\Kernel\Usersessions`, `Exponential\Cronjob\Kernel\Viewcountcollect`, `Exponential\Cronjob\Kernel\Workflow` |
| Cronjob-Teile | `syndication` | 2 | `Exponential\Cronjob\Extension\Syndication\ExportFeed`, `Exponential\Cronjob\Extension\Syndication\ImportFeed` |
| Cronjob-Teile | `xrowextract` | 1 | `Exponential\Cronjob\Extension\Xrowextract\Xrowextract` |
| Cronjob-Teile | `xrowmetadata` | 4 | `Exponential\Cronjob\Extension\Xrowmetadata\Archivesitemap`, `Exponential\Cronjob\Extension\Xrowmetadata\Mobilesitemap`, `Exponential\Cronjob\Extension\Xrowmetadata\Newssitemap`, `Exponential\Cronjob\Extension\Xrowmetadata\Sitemap` |
| Views | `bccie` | 3 | `Exponential\View\Extension\Bccie\Bccie\Doexport`, `Exponential\View\Extension\Bccie\Bccie\Export`, `Exponential\View\Extension\Bccie\Bccie\Overview` |
| Views | `bcgooglesitemaps` | 1 | `Exponential\View\Extension\Bcgooglesitemaps\Googlesitemapdynamic\Sitemap` |
| Views | `cjw_newsletter` | 63 | `Exponential\View\Extension\CjwNewsletter\Newsletter\AbTest`, `Exponential\View\Extension\CjwNewsletter\Newsletter\AiAssist`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Approval`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Archive`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ArticlePoolEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ArticlePoolList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ArticlePool`, `Exponential\View\Extension\CjwNewsletter\Newsletter\BlacklistItemAdd`, `Exponential\View\Extension\CjwNewsletter\Newsletter\BlacklistItemList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\BlacklistItemRemove`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Configure`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ImportList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ImportMapping`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ImportView`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Index`, `Exponential\View\Extension\CjwNewsletter\Newsletter\InterestEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\InterestList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Job`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Layout`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailboxEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailboxItemList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailboxItemView`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailboxList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailinAddressEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MailinAddressList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\MigrationLog`, `Exponential\View\Extension\CjwNewsletter\Newsletter\O`, `Exponential\View\Extension\CjwNewsletter\Newsletter\PreviewArchive`, `Exponential\View\Extension\CjwNewsletter\Newsletter\PreviewAs`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Preview`, `Exponential\View\Extension\CjwNewsletter\Newsletter\R`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Report`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ScheduleEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\ScheduleList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SegmentEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SegmentList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SendAbort`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SendUnknown`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Send`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SeriesEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Settings`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SkinPreview`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SmsConfirm`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SmsInbound`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SmsSend`, `Exponential\View\Extension\CjwNewsletter\Newsletter\StatisticsExport`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscribeInfomail`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Subscribe`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscriberExport`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscriptionListCsvexport`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscriptionListCsvimport`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscriptionList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SubscriptionView`, `Exponential\View\Extension\CjwNewsletter\Newsletter\SuppressionImport`, `Exponential\View\Extension\CjwNewsletter\Newsletter\TestGroupEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\TestGroupList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Throttle`, `Exponential\View\Extension\CjwNewsletter\Newsletter\Unsubscribe`, `Exponential\View\Extension\CjwNewsletter\Newsletter\UserCreate`, `Exponential\View\Extension\CjwNewsletter\Newsletter\UserEdit`, `Exponential\View\Extension\CjwNewsletter\Newsletter\UserList`, `Exponential\View\Extension\CjwNewsletter\Newsletter\UserRemove`, `Exponential\View\Extension\CjwNewsletter\Newsletter\UserView` |
| Views | `exp_code` | 4 | `Exponential\View\Extension\ExpCode\Visual\Code`, `Exponential\View\Extension\ExpCode\Visual\Codeapi`, `Exponential\View\Extension\ExpCode\Visual\Codepreviewrender`, `Exponential\View\Extension\ExpCode\Visual\Codereauth` |
| Views | `expchangeclass` | 6 | `Exponential\View\Extension\Expchangeclass\Changeclass\Action`, `Exponential\View\Extension\Expchangeclass\Changeclass\Bulk`, `Exponential\View\Extension\Expchangeclass\Changeclass\Dashboard`, `Exponential\View\Extension\Expchangeclass\Changeclass\MapAttributes`, `Exponential\View\Extension\Expchangeclass\Changeclass\Result`, `Exponential\View\Extension\Expchangeclass\Changeclass\SelectClass` |
| Views | `expimageeditor` | 1 | `Exponential\View\Extension\Expimageeditor\Expimageeditor\Save` |
| Views | `explayouts` | 11 | `Exponential\View\Extension\Explayouts\Explayouts\BlockEdit`, `Exponential\View\Extension\Explayouts\Explayouts\CheckChanges`, `Exponential\View\Extension\Explayouts\Explayouts\Dashboard`, `Exponential\View\Extension\Explayouts\Explayouts\LayoutEdit`, `Exponential\View\Extension\Explayouts\Explayouts\LayoutHistory`, `Exponential\View\Extension\Explayouts\Explayouts\LayoutList`, `Exponential\View\Extension\Explayouts\Explayouts\Preview`, `Exponential\View\Extension\Explayouts\Explayouts\RuleEdit`, `Exponential\View\Extension\Explayouts\Explayouts\RuleList`, `Exponential\View\Extension\Explayouts\Explayouts\Setup`, `Exponential\View\Extension\Explayouts\Explayouts\TemplateEditor` |
| Views | `explayouts_content_browser_ui` | 1 | `Exponential\View\Extension\ExplayoutsContentBrowserUi\ExplayoutsContentBrowserUi\Browser` |
| Views | `explayouts_ui` | 14 | `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\BlockEdit`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\Components`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\Dashboard`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\LayoutCreate`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\LayoutEdit`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\LayoutList`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\Preview`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\RuleEdit`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\RuleList`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\Setup`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\SharedLayoutsList`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\TemplateEditor`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\TransferExport`, `Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi\TransferImport` |
| Views | `explayouts_ui_api` | 4 | `Exponential\View\Extension\ExplayoutsUiApi\ExplayoutsUiApi\App`, `Exponential\View\Extension\ExplayoutsUiApi\ExplayoutsUiApi\Blocks`, `Exponential\View\Extension\ExplayoutsUiApi\ExplayoutsUiApi\Layouts`, `Exponential\View\Extension\ExplayoutsUiApi\ExplayoutsUiApi\Rules` |
| Views | `expui` | 1 | `Exponential\View\Extension\Expui\Expui\Test` |
| Views | `ezie` | 13 | `Exponential\View\Extension\Ezie\Ezie\FilterBrightness`, `Exponential\View\Extension\Ezie\Ezie\FilterBw`, `Exponential\View\Extension\Ezie\Ezie\FilterContrast`, `Exponential\View\Extension\Ezie\Ezie\FilterSepia`, `Exponential\View\Extension\Ezie\Ezie\NoSaveAndQuit`, `Exponential\View\Extension\Ezie\Ezie\Prepare`, `Exponential\View\Extension\Ezie\Ezie\SaveAndQuit`, `Exponential\View\Extension\Ezie\Ezie\ToolCrop`, `Exponential\View\Extension\Ezie\Ezie\ToolFlipHor`, `Exponential\View\Extension\Ezie\Ezie\ToolFlipVer`, `Exponential\View\Extension\Ezie\Ezie\ToolPixelate`, `Exponential\View\Extension\Ezie\Ezie\ToolRotation`, `Exponential\View\Extension\Ezie\Ezie\ToolWatermark` |
| Views | `ezjscore` | 3 | `Exponential\View\Extension\Ezjscore\Ezjscore\Call`, `Exponential\View\Extension\Ezjscore\Ezjscore\Hello`, `Exponential\View\Extension\Ezjscore\Ezjscore\Run` |
| Views | `ezmultiupload` | 2 | `Exponential\View\Extension\Ezmultiupload\Ezmultiupload\Service`, `Exponential\View\Extension\Ezmultiupload\Ezmultiupload\Upload` |
| Views | `ezodf` | 2 | `Exponential\View\Extension\Ezodf\Ezodf\Export`, `Exponential\View\Extension\Ezodf\Ezodf\Import` |
| Views | `ezoe` | 7 | `Exponential\View\Extension\Ezoe\Ezoe\Dialog`, `Exponential\View\Extension\Ezoe\Ezoe\EmbedView`, `Exponential\View\Extension\Ezoe\Ezoe\Load`, `Exponential\View\Extension\Ezoe\Ezoe\Relations`, `Exponential\View\Extension\Ezoe\Ezoe\SpellcheckRpc`, `Exponential\View\Extension\Ezoe\Ezoe\Tags`, `Exponential\View\Extension\Ezoe\Ezoe\Upload` |
| Views | `ezpaypal` | 1 | `Exponential\View\Extension\Ezpaypal\Paypal\NotifyUrl` |
| Views | `eztags` | 17 | `Exponential\View\Extension\Eztags\Tags\Add`, `Exponential\View\Extension\Eztags\Tags\Addsynonym`, `Exponential\View\Extension\Eztags\Tags\Dashboard`, `Exponential\View\Extension\Eztags\Tags\Delete`, `Exponential\View\Extension\Eztags\Tags\Deletesynonym`, `Exponential\View\Extension\Eztags\Tags\Deletetags`, `Exponential\View\Extension\Eztags\Tags\Edit`, `Exponential\View\Extension\Eztags\Tags\Editsynonym`, `Exponential\View\Extension\Eztags\Tags\Id`, `Exponential\View\Extension\Eztags\Tags\ListObjects`, `Exponential\View\Extension\Eztags\Tags\Makesynonym`, `Exponential\View\Extension\Eztags\Tags\Merge`, `Exponential\View\Extension\Eztags\Tags\Movetags`, `Exponential\View\Extension\Eztags\Tags\Search`, `Exponential\View\Extension\Eztags\Tags\Translation`, `Exponential\View\Extension\Eztags\Tags\Treemenu`, `Exponential\View\Extension\Eztags\Tags\View` |
| Views | `ezupdate` | 8 | `Exponential\View\Extension\Ezupdate\Update\Browse`, `Exponential\View\Extension\Ezupdate\Update\Dashboard`, `Exponential\View\Extension\Ezupdate\Update\Fund`, `Exponential\View\Extension\Ezupdate\Update\Installed`, `Exponential\View\Extension\Ezupdate\Update\Job`, `Exponential\View\Extension\Ezupdate\Update\Package`, `Exponential\View\Extension\Ezupdate\Update\Packages`, `Exponential\View\Extension\Ezupdate\Update\Servers` |
| Views | `git_manager` | 5 | `Exponential\View\Extension\GitManager\GitManager\Backup`, `Exponential\View\Extension\GitManager\GitManager\CommitDetails`, `Exponential\View\Extension\GitManager\GitManager\Dashboard`, `Exponential\View\Extension\GitManager\GitManager\Download`, `Exponential\View\Extension\GitManager\GitManager\Dump` |
| Views | `kernel` | 310 | `Exponential\View\Kernel\Audit\Alerts`, `Exponential\View\Kernel\Audit\Archives`, `Exponential\View\Kernel\Audit\Charts`, `Exponential\View\Kernel\Audit\Console`, `Exponential\View\Kernel\Audit\Dashboard`, `Exponential\View\Kernel\Audit\Event`, `Exponential\View\Kernel\Audit\Export`, `Exponential\View\Kernel\Audit\Recent`, `Exponential\View\Kernel\Audit\Settings`, `Exponential\View\Kernel\Collaboration\Action`, `Exponential\View\Kernel\Collaboration\Group`, `Exponential\View\Kernel\Collaboration\Item`, `Exponential\View\Kernel\Collaboration\View`, `Exponential\View\Kernel\ContentClass\Classlist`, `Exponential\View\Kernel\ContentClass\Copy`, `Exponential\View\Kernel\ContentClass\Datatype`, `Exponential\View\Kernel\ContentClass\Edit`, `Exponential\View\Kernel\ContentClass\Groupedit`, `Exponential\View\Kernel\ContentClass\Grouplist`, `Exponential\View\Kernel\ContentClass\Removeclass`, `Exponential\View\Kernel\ContentClass\Removegroup`, `Exponential\View\Kernel\ContentClass\Translation`, `Exponential\View\Kernel\ContentClass\View`, `Exponential\View\Kernel\Content\Action`, `Exponential\View\Kernel\Content\Advancedsearch`, `Exponential\View\Kernel\Content\Bookmark`, `Exponential\View\Kernel\Content\Browse`, `Exponential\View\Kernel\Content\Collectedinfo`, `Exponential\View\Kernel\Content\Collectinformation`, `Exponential\View\Kernel\Content\Copy`, `Exponential\View\Kernel\Content\Copysubtree`, `Exponential\View\Kernel\Content\Dashboard`, `Exponential\View\Kernel\Content\Download`, `Exponential\View\Kernel\Content\Draft`, `Exponential\View\Kernel\Content\Edit`, `Exponential\View\Kernel\Content\Hide`, `Exponential\View\Kernel\Content\History`, `Exponential\View\Kernel\Content\Hostpreview`, `Exponential\View\Kernel\Content\Image`, `Exponential\View\Kernel\Content\Job`, `Exponential\View\Kernel\Content\Jobs`, `Exponential\View\Kernel\Content\Keyword`, `Exponential\View\Kernel\Content\Move`, `Exponential\View\Kernel\Content\Multiedit`, `Exponential\View\Kernel\Content\Newcontent`, `Exponential\View\Kernel\Content\Pdf`, `Exponential\View\Kernel\Content\Pendinglist`, `Exponential\View\Kernel\Content\Queued`, `Exponential\View\Kernel\Content\Removeassignment`, `Exponential\View\Kernel\Content\Removeeditversion`, `Exponential\View\Kernel\Content\Removenode`, `Exponential\View\Kernel\Content\Removeobject`, `Exponential\View\Kernel\Content\Restore`, `Exponential\View\Kernel\Content\Reverserelatedlist`, `Exponential\View\Kernel\Content\Search`, `Exponential\View\Kernel\Content\Sharedpreview`, `Exponential\View\Kernel\Content\SiteSuggest`, `Exponential\View\Kernel\Content\Subitemsexport`, `Exponential\View\Kernel\Content\Suggest`, `Exponential\View\Kernel\Content\Tipafriend`, `Exponential\View\Kernel\Content\Translation`, `Exponential\View\Kernel\Content\Translations`, `Exponential\View\Kernel\Content\Trash`, `Exponential\View\Kernel\Content\Treemenu`, `Exponential\View\Kernel\Content\Upload`, `Exponential\View\Kernel\Content\UrlExport`, `Exponential\View\Kernel\Content\UrlImportHistory`, `Exponential\View\Kernel\Content\UrlImport`, `Exponential\View\Kernel\Content\UrlRedirects`, `Exponential\View\Kernel\Content\UrlaliasGlobal`, `Exponential\View\Kernel\Content\UrlaliasWildcard`, `Exponential\View\Kernel\Content\Urlalias`, `Exponential\View\Kernel\Content\Versionview`, `Exponential\View\Kernel\Content\View`, `Exponential\View\Kernel\Contentcheck\Brokenrelations`, `Exponential\View\Kernel\Contentcheck\Fixfiles`, `Exponential\View\Kernel\Contentcheck\Scope`, `Exponential\View\Kernel\Contentcheck\Storage`, `Exponential\View\Kernel\Contentcheck\Storageaction`, `Exponential\View\Kernel\Contentcheck\Trash`, `Exponential\View\Kernel\Contentcheck\Unreferenced`, `Exponential\View\Kernel\Contentfinder\Action`, `Exponential\View\Kernel\Contentfinder\Search`, `Exponential\View\Kernel\Csp\Report`, `Exponential\View\Kernel\Customtag\Page`, `Exponential\View\Kernel\Customtag\Preview`, `Exponential\View\Kernel\Datatable\Conflicts`, `Exponential\View\Kernel\Datatable\Connection`, `Exponential\View\Kernel\Datatable\Connections`, `Exponential\View\Kernel\Datatable\Dashboard`, `Exponential\View\Kernel\Datatable\Rows`, `Exponential\View\Kernel\Datatable\Schema`, `Exponential\View\Kernel\Datatable\Sync`, `Exponential\View\Kernel\Datatable\Syncs`, `Exponential\View\Kernel\Datatable\Table`, `Exponential\View\Kernel\Encryption\Audit`, `Exponential\View\Kernel\Encryption\Setup`, `Exponential\View\Kernel\Encryption\Shop`, `Exponential\View\Kernel\Encryption\UserKeys`, `Exponential\View\Kernel\Error\View`, `Exponential\View\Kernel\Exphelp\Asset`, `Exponential\View\Kernel\Exphelp\Audience`, `Exponential\View\Kernel\Exphelp\Contents`, `Exponential\View\Kernel\Exphelp\Context`, `Exponential\View\Kernel\Exphelp\Dashboard`, `Exponential\View\Kernel\Exphelp\Extensions`, `Exponential\View\Kernel\Exphelp\Feedback`, `Exponential\View\Kernel\Exphelp\Image`, `Exponential\View\Kernel\Exphelp\Manual`, `Exponential\View\Kernel\Exphelp\Navigation`, `Exponential\View\Kernel\Exphelp\Pdf`, `Exponential\View\Kernel\Exphelp\Report`, `Exponential\View\Kernel\Exphelp\Search`, `Exponential\View\Kernel\Exphelp\State`, `Exponential\View\Kernel\Exphelp\Topic`, `Exponential\View\Kernel\Exphelp\Viewer`, `Exponential\View\Kernel\Ezinfo\About`, `Exponential\View\Kernel\Ezinfo\Copyright`, `Exponential\View\Kernel\Ezinfo\Isalive`, `Exponential\View\Kernel\GraphQL\Playground`, `Exponential\View\Kernel\GraphQL\Query`, `Exponential\View\Kernel\GraphQL\Token`, `Exponential\View\Kernel\Infocollector\Collectionlist`, `Exponential\View\Kernel\Infocollector\Export`, `Exponential\View\Kernel\Infocollector\Overview`, `Exponential\View\Kernel\Infocollector\View`, `Exponential\View\Kernel\Layout\Set`, `Exponential\View\Kernel\Mailpreferences\Page`, `Exponential\View\Kernel\Migration\Deploy`, `Exponential\View\Kernel\Migration\Deployment`, `Exponential\View\Kernel\Migration\Dryrun`, `Exponential\View\Kernel\Migration\Editor`, `Exponential\View\Kernel\Migration\History`, `Exponential\View\Kernel\Migration\Log`, `Exponential\View\Kernel\Migration\Recording`, `Exponential\View\Kernel\Migration\Remote`, `Exponential\View\Kernel\Migration\Remotes`, `Exponential\View\Kernel\Migration\Rollback`, `Exponential\View\Kernel\Migration\Run`, `Exponential\View\Kernel\Migration\Status`, `Exponential\View\Kernel\Migration\Stream`, `Exponential\View\Kernel\Migration\Trigger`, `Exponential\View\Kernel\Moderation\Action`, `Exponential\View\Kernel\Moderation\Recent`, `Exponential\View\Kernel\Moderation\Report`, `Exponential\View\Kernel\Notification\Addtonotification`, `Exponential\View\Kernel\Notification\Job`, `Exponential\View\Kernel\Notification\Runfilter`, `Exponential\View\Kernel\Notification\Settings`, `Exponential\View\Kernel\Notification\Status`, `Exponential\View\Kernel\Package\Compare`, `Exponential\View\Kernel\Package\Create`, `Exponential\View\Kernel\Package\Export`, `Exponential\View\Kernel\Package\Install`, `Exponential\View\Kernel\Package\ListView`, `Exponential\View\Kernel\Package\Uninstall`, `Exponential\View\Kernel\Package\Upload`, `Exponential\View\Kernel\Package\View`, `Exponential\View\Kernel\Package\Viewfile`, `Exponential\View\Kernel\Pdf\Edit`, `Exponential\View\Kernel\Pdf\ListView`, `Exponential\View\Kernel\Role\Assign`, `Exponential\View\Kernel\Role\Copy`, `Exponential\View\Kernel\Role\Edit`, `Exponential\View\Kernel\Role\ListView`, `Exponential\View\Kernel\Role\Policyedit`, `Exponential\View\Kernel\Role\View`, `Exponential\View\Kernel\Rss\EditExport`, `Exponential\View\Kernel\Rss\EditImport`, `Exponential\View\Kernel\Rss\Feed`, `Exponential\View\Kernel\Rss\ListView`, `Exponential\View\Kernel\Search\Stats`, `Exponential\View\Kernel\Secrets\SecretList`, `Exponential\View\Kernel\Section\Assign`, `Exponential\View\Kernel\Section\Edit`, `Exponential\View\Kernel\Section\ListView`, `Exponential\View\Kernel\Section\View`, `Exponential\View\Kernel\Settings\Edit`, `Exponential\View\Kernel\Settings\View`, `Exponential\View\Kernel\Setup\Aliases`, `Exponential\View\Kernel\Setup\Aliasesfeed`, `Exponential\View\Kernel\Setup\Cache`, `Exponential\View\Kernel\Setup\Cachetoolbar`, `Exponential\View\Kernel\Setup\Contentextension`, `Exponential\View\Kernel\Setup\Cronjobs`, `Exponential\View\Kernel\Setup\Cronjobsstream`, `Exponential\View\Kernel\Setup\Datatype`, `Exponential\View\Kernel\Setup\Designextension`, `Exponential\View\Kernel\Setup\Extensions`, `Exponential\View\Kernel\Setup\Ezsetup`, `Exponential\View\Kernel\Setup\Handlerextension`, `Exponential\View\Kernel\Setup\Info`, `Exponential\View\Kernel\Setup\Kerneloverride`, `Exponential\View\Kernel\Setup\Languages`, `Exponential\View\Kernel\Setup\Logs`, `Exponential\View\Kernel\Setup\Logsaction`, `Exponential\View\Kernel\Setup\Logsdigest`, `Exponential\View\Kernel\Setup\Logsfeed`, `Exponential\View\Kernel\Setup\Logshealth`, `Exponential\View\Kernel\Setup\Logsmanage`, `Exponential\View\Kernel\Setup\Maintenance`, `Exponential\View\Kernel\Setup\Menuconfig`, `Exponential\View\Kernel\Setup\Moduleextension`, `Exponential\View\Kernel\Setup\Moduletable`, `Exponential\View\Kernel\Setup\Modulewizard`, `Exponential\View\Kernel\Setup\Preload`, `Exponential\View\Kernel\Setup\Preloadjob`, `Exponential\View\Kernel\Setup\Preloadstream`, `Exponential\View\Kernel\Setup\Rad`, `Exponential\View\Kernel\Setup\Radsurvey`, `Exponential\View\Kernel\Setup\Session`, `Exponential\View\Kernel\Setup\Settingsextension`, `Exponential\View\Kernel\Setup\Settingstoolbar`, `Exponential\View\Kernel\Setup\Setupmenu`, `Exponential\View\Kernel\Setup\Sitedata`, `Exponential\View\Kernel\Setup\Staticcachestream`, `Exponential\View\Kernel\Setup\Systemupgrade`, `Exponential\View\Kernel\Setup\Telemetry`, `Exponential\View\Kernel\Setup\Templatecreate`, `Exponential\View\Kernel\Setup\Templateedit`, `Exponential\View\Kernel\Setup\Templatelist`, `Exponential\View\Kernel\Setup\Templateoperator`, `Exponential\View\Kernel\Setup\Templateview`, `Exponential\View\Kernel\Setup\Toolbar`, `Exponential\View\Kernel\Setup\Toolbarlist`, `Exponential\View\Kernel\Setup\Workflowevent`, `Exponential\View\Kernel\Shop\Add`, `Exponential\View\Kernel\Shop\Archivelist`, `Exponential\View\Kernel\Shop\Archiveorder`, `Exponential\View\Kernel\Shop\Basket`, `Exponential\View\Kernel\Shop\Checkout`, `Exponential\View\Kernel\Shop\Confirmorder`, `Exponential\View\Kernel\Shop\Currencylist`, `Exponential\View\Kernel\Shop\Customerlist`, `Exponential\View\Kernel\Shop\Customerorderview`, `Exponential\View\Kernel\Shop\Dashboard`, `Exponential\View\Kernel\Shop\Discountgroup`, `Exponential\View\Kernel\Shop\Discountgroupedit`, `Exponential\View\Kernel\Shop\Discountgroupmembershipview`, `Exponential\View\Kernel\Shop\Discountruleedit`, `Exponential\View\Kernel\Shop\Editcurrency`, `Exponential\View\Kernel\Shop\Editvatrule`, `Exponential\View\Kernel\Shop\Myorders`, `Exponential\View\Kernel\Shop\Orderlist`, `Exponential\View\Kernel\Shop\Orderreceipt`, `Exponential\View\Kernel\Shop\Orderreciept`, `Exponential\View\Kernel\Shop\Orderstatistics`, `Exponential\View\Kernel\Shop\Orderview`, `Exponential\View\Kernel\Shop\Preferredcurrency`, `Exponential\View\Kernel\Shop\Productcategories`, `Exponential\View\Kernel\Shop\Productsoverview`, `Exponential\View\Kernel\Shop\Register`, `Exponential\View\Kernel\Shop\Removeorder`, `Exponential\View\Kernel\Shop\Setpreferredcurrency`, `Exponential\View\Kernel\Shop\Setstatus`, `Exponential\View\Kernel\Shop\Setusercountry`, `Exponential\View\Kernel\Shop\Status`, `Exponential\View\Kernel\Shop\Unarchiveorder`, `Exponential\View\Kernel\Shop\Updatebasket`, `Exponential\View\Kernel\Shop\Userregister`, `Exponential\View\Kernel\Shop\Vatrules`, `Exponential\View\Kernel\Shop\Vattype`, `Exponential\View\Kernel\Shop\Wishlist`, `Exponential\View\Kernel\State\Assign`, `Exponential\View\Kernel\State\Edit`, `Exponential\View\Kernel\State\GroupEdit`, `Exponential\View\Kernel\State\Group`, `Exponential\View\Kernel\State\Groups`, `Exponential\View\Kernel\State\View`, `Exponential\View\Kernel\Staticpublish\Page`, `Exponential\View\Kernel\Trigger\ListView`, `Exponential\View\Kernel\Uiswitch\Set`, `Exponential\View\Kernel\Uiswitch\State`, `Exponential\View\Kernel\Url\Edit`, `Exponential\View\Kernel\Url\ListView`, `Exponential\View\Kernel\Url\View`, `Exponential\View\Kernel\User\Activate`, `Exponential\View\Kernel\User\Audit`, `Exponential\View\Kernel\User\Deactivate`, `Exponential\View\Kernel\User\Edit`, `Exponential\View\Kernel\User\Forgotpassword`, `Exponential\View\Kernel\User\Hygiene`, `Exponential\View\Kernel\User\Login`, `Exponential\View\Kernel\User\Logout`, `Exponential\View\Kernel\User\Megamenu`, `Exponential\View\Kernel\User\Password`, `Exponential\View\Kernel\User\Preferences`, `Exponential\View\Kernel\User\Register`, `Exponential\View\Kernel\User\Registration`, `Exponential\View\Kernel\User\Security`, `Exponential\View\Kernel\User\Sessionreport`, `Exponential\View\Kernel\User\Sessions`, `Exponential\View\Kernel\User\Setting`, `Exponential\View\Kernel\User\Success`, `Exponential\View\Kernel\User\Unactivated`, `Exponential\View\Kernel\Visual\Menuconfig`, `Exponential\View\Kernel\Visual\Templatecreate`, `Exponential\View\Kernel\Visual\Templateedit`, `Exponential\View\Kernel\Visual\Templatelist`, `Exponential\View\Kernel\Visual\Templateview`, `Exponential\View\Kernel\Visual\Toolbar`, `Exponential\View\Kernel\Visual\Toolbarlist`, `Exponential\View\Kernel\Workflow\Edit`, `Exponential\View\Kernel\Workflow\Groupedit`, `Exponential\View\Kernel\Workflow\Grouplist`, `Exponential\View\Kernel\Workflow\Process`, `Exponential\View\Kernel\Workflow\Processlist`, `Exponential\View\Kernel\Workflow\Run`, `Exponential\View\Kernel\Workflow\View`, `Exponential\View\Kernel\Workflow\Workflowlist` |
| Views | `powercontent` | 1 | `Exponential\View\Extension\Powercontent\Powercontent\Action` |
| Views | `sevenx_dse` | 2 | `Exponential\View\Extension\SevenxDse\Dse\Adminneo`, `Exponential\View\Extension\SevenxDse\Dse\Dashboard` |
| Views | `sevenx_themes_media` | 2 | `Exponential\View\Extension\SevenxThemesMedia\InfoCollection\Submit`, `Exponential\View\Extension\SevenxThemesMedia\InfoCollection\Viewmodal` |
| Views | `xrowextract` | 15 | `Exponential\View\Extension\Xrowextract\Xrowextract\Archive`, `Exponential\View\Extension\Xrowextract\Xrowextract\BrowseFile`, `Exponential\View\Extension\Xrowextract\Xrowextract\Browse`, `Exponential\View\Extension\Xrowextract\Xrowextract\Compare`, `Exponential\View\Extension\Xrowextract\Xrowextract\Csv`, `Exponential\View\Extension\Xrowextract\Xrowextract\Destinations`, `Exponential\View\Extension\Xrowextract\Xrowextract\History`, `Exponential\View\Extension\Xrowextract\Xrowextract\Import`, `Exponential\View\Extension\Xrowextract\Xrowextract\JobDownload`, `Exponential\View\Extension\Xrowextract\Xrowextract\JobStatus`, `Exponential\View\Extension\Xrowextract\Xrowextract\Jobs`, `Exponential\View\Extension\Xrowextract\Xrowextract\Package`, `Exponential\View\Extension\Xrowextract\Xrowextract\Schedules`, `Exponential\View\Extension\Xrowextract\Xrowextract\SubtreeClasses`, `Exponential\View\Extension\Xrowextract\Xrowextract\UploadChunk` |
| Views | `xrowmetadata` | 2 | `Exponential\View\Extension\Xrowmetadata\Sitemaps\Index`, `Exponential\View\Extension\Xrowmetadata\Sitemaps\Robots` |

<!-- generated: exp:rad:survey runnables (end) -->

## Was ein Template aufrufen kann

Jeder Operator und jede Funktion, die der Engine beigebracht wurden, ausgelesen aus den Autoload-Arrays, in denen sie
wirklich deklariert sind - es gibt keine INI, die sie aufführt, und deshalb wird ein nicht gefundener Operator so oft
an der falschen Stelle gesucht.

<!-- generated: exp:rad:survey callables (start) -->

### Operatoren (467)

| Name | Klasse | Deklariert in |
| --- | --- | --- |
| `abs` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `absolute_url` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `action_icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `add_view_parameters` | `SwarkAddViewParametersOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `addcslashes` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `addslashes` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `alphabet` | `eZAlphabetOperator` | `kernel/common/eztemplateautoload.php` |
| `anchor_id` | `expPageAnchorsOperator` | `kernel/common/eztemplateautoload.php` |
| `anchors` | `expPageAnchorsOperator` | `kernel/common/eztemplateautoload.php` |
| `and` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `app` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `append` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `array_append` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `array_merge` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `array_prepend` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `array_search` | `SwarkArraySearchOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `array_sum` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `array` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `arsort` | `SwarkARSortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `asort` | `SwarkASortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `asset` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `attribute` | `eZTemplateAttributeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `audit_label` | `expAuditTemplateOperator` | `kernel/common/eztemplateautoload.php` |
| `autolink` | `eZAutoLinkOperator` | `kernel/common/eztemplateautoload.php` |
| `aws_s3_policydoc64` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `aws_s3_sigpolicydoc` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `bc_ga_formatNumericDecimal` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `bc_ga_jsEscapedString` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `bc_ga_script_url` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `bc_ga_urchinOrder` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `bc_ga_urchin` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `bc_ga_xmlAttributeValue` | `BCWebsiteStatisticsOperators` | `extension/bcwebsitestatistics/autoloads/eztemplateautoload.php` |
| `begins_with` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `bin2hex` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `break` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `cache_until` | `expCacheUntilOperator` | `kernel/common/eztemplateautoload.php` |
| `ceil` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `charset` | `SwarkCharsetOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `choose` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `chr` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `chunk_split` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `cjw_newsletter_preg_replace` | `CjwNewsletterOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjw_newsletter_str_replace` | `CjwNewsletterOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjw_newsletter_variable` | `CjwNewsletterOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_abs_url` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_condition_close` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_condition_else` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_condition_open` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_interests_block` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_plaintext` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_rendering_data` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_richtext` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_text_underline` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `cjwnl_text_wrap` | `CjwNewsletterRenderingOperators` | `extension/cjw_newsletter/autoloads/eztemplateautoload.php` |
| `class_icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `classgroup_icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `clear_object_cache` | `SwarkClearObjectCacheOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `compare` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `component_content` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `concat` | `eZTemplateTextOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `cond` | `eZTemplateControlOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `contains` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `content_link` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `content_structure_tree` | `eZContentStructureTreeOperator` | `kernel/common/eztemplateautoload.php` |
| `content_tags` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `controller` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `convert_uudecode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `convert_uuencode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `cookie` | `SwarkCookieOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `count_chars` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `count_words` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `count` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `crc32` | `eZTemplateDigestOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `csp_nonce` | `expContentSecurityPolicyOperator` | `kernel/common/eztemplateautoload.php` |
| `current_layout` | `SwarkCurrentLayoutOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `current_siteaccess` | `SwarkCurrentSiteaccessOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `currentdate` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `d18n` | `eZi18nOperator` | `kernel/common/eztemplateautoload.php` |
| `datetime` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `debug_attributes` | `SwarkDebugAttributesOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `debug` | `SwarkDebugOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `dec` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `div` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `downcase` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `dump` | `eZTemplateAttributeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `embed_image` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ends_with` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `enhanced_link` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `eq` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `exp_can_login_to_siteaccess` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `exp_config` | `expUITemplateOperators` | `extension/expui/autoloads/eztemplateautoload.php` |
| `exp_decrypt` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `exp_demo_mode` | `expDemoModeOperator` | `kernel/common/eztemplateautoload.php` |
| `exp_encrypt` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `exp_encryption_browser_key` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `exp_encryption_protected` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `exp_environment_badge` | `expEnvironmentOperator` | `kernel/common/eztemplateautoload.php` |
| `exp_environment` | `expEnvironmentOperator` | `kernel/common/eztemplateautoload.php` |
| `exp_focal_point` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `exp_node_site_url` | `expNodeSiteURLOperator` | `kernel/common/eztemplateautoload.php` |
| `exp_path` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `exp_sign` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `exp_smarty_render` | `expSmartyOperator` | `lib/smarty/classes/eztemplateautoload.php` |
| `exp_twig_render` | `expTwigOperator` | `lib/twig/classes/eztemplateautoload.php` |
| `exp_url` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `exp_verify` | `expEncryptionOperators` | `kernel/common/eztemplateautoload.php` |
| `expai_help_url` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expai_json` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expai_money` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expai_number` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expai_retention` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expai_tokens` | `expAiTemplateOperators` | `extension/expai/autoloads/eztemplateautoload.php` |
| `expinfo` | `eZTemplateExpInfoOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `expl_first` | `ExplBlockOperator` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `expl_has` | `ExplBlockOperator` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `expl_parse` | `ExplBlockOperator` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `expl_strip` | `ExplBlockOperator` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_render_result` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `explayouts_render_zone` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `explayouts_safe_color` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_safe_css_class` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_safe_embed_url` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_safe_tag` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_safe_template_name` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_safe_url` | `expLayoutsSafeValue` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_slider_settings` | `expLayoutsSliderSettings` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `explayouts_ui_has_template` | `expLayoutsUiTemplateOperators` | `extension/explayouts_ui/autoloads/eztemplateautoload.php` |
| `explode` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `expmatrix_edit_info` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `expmatrix_link` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `expmatrix_signed_url` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `exponential` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `expwt_markup` | `expwtTemplateOperator` | `extension/expwt/autoloads/eztemplateautoload.php` |
| `expwt_sidebar_on` | `expwtTemplateOperator` | `extension/expwt/autoloads/eztemplateautoload.php` |
| `extract_left` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `extract_right` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `extract` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `exturl` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `exturl` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezarchive` | `eZArchive` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `ezarchive` | `eZArchive` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `ezcss_load` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezcss_require` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezcss` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezcssfiles` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezdesign` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezdesign` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezhttp_hasvariable` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezhttp_hasvariable` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezhttp` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezhttp` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezimage` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezimage` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezini_hasvariable` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezini_hasvariable` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezini` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezini` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezkeywordlist` | `eZKeywordList` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `ezkeywordlist` | `eZKeywordList` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `ezmodule` | `eZModuleOperator` | `kernel/common/eztemplateautoload.php` |
| `ezoe_ini_section` | `eZOETemplateUtils` | `extension/ezoe/autoloads/eztemplateautoload.php` |
| `ezpackage` | `eZPackageOperator` | `kernel/common/eztemplateautoload.php` |
| `ezpagedata_append` | `eZPageData` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `ezpagedata_append` | `eZPageData` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `ezpagedata_set` | `eZPageData` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `ezpagedata_set` | `eZPageData` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `ezpagedata` | `eZPageData` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `ezpagedata` | `eZPageData` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `ezpreference` | `eZKernelOperator` | `kernel/common/eztemplateautoload.php` |
| `ezroot` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezroot` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `ezscript_load` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezscript_require` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezscript` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezscriptfiles` | `ezjscPackerTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `ezsr_structured_data` | `ezsrTemplateOperators` | `extension/ezstarrating/autoloads/eztemplateautoload.php` |
| `ezsys` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezsys` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `eztagcloud` | `eZTagCloud` | `extension/ezdemo/autoloads/eztemplateautoload.php` |
| `eztagcloud` | `eZTagCloud` | `extension/ezwebin/autoloads/eztemplateautoload.php` |
| `eztags_parent_string` | `eZTagsTemplateFunctions` | `extension/eztags/autoloads/eztemplateautoload.php` |
| `eztagscloud` | `eZTagsCloud` | `extension/eztags/autoloads/eztemplateautoload.php` |
| `eztoc` | `eZTOCOperator` | `kernel/common/eztemplateautoload.php` |
| `ezurl_path` | `eZURLMultisiteOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezurl_roots` | `eZURLMultisiteOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezurl_siteaccess` | `eZURLMultisiteOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezurl` | `eZURLMultisiteURLOperator` | `extension/ezurlmultisite/autoloads/eztemplateautoload.php` |
| `ezurl` | `eZURLOperator` | `kernel/common/eztemplateautoload.php` |
| `false` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `feedreader` | `eZFeedReader` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `fetch_alias` | `eZTemplateExecuteOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `fetch_by_starrating` | `ezsrTemplateOperators` | `extension/ezstarrating/autoloads/eztemplateautoload.php` |
| `fetch_starrating_data` | `ezsrTemplateOperators` | `extension/ezstarrating/autoloads/eztemplateautoload.php` |
| `fetch_starrating_stats` | `ezsrTemplateOperators` | `extension/ezstarrating/autoloads/eztemplateautoload.php` |
| `fetch` | `eZTemplateExecuteOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `fieldRelation` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `fieldRelations` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `fieldValue` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `filecheck` | `TemplateParseXMLOperator` | `extension/enhancedezbinaryfile/autoloads/eztemplateautoload.php` |
| `filterChildren` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `filterFieldRelationLocations` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `filterFieldRelations` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `firstNonEmptyField` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `first_set` | `eZTemplateControlOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `flag_icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `float` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `floor` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ge` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `getParameter` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `get_class` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `get_netgen_open_graph` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `get_type` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `getdate` | `PHPFunctionOperator` | `extension/owsimpleoperator/autoloads/eztemplateautoload.php` |
| `gettime` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `gt` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `hasField` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `hasParameter` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `has_access_to_limitation` | `ezjscAccessTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `has_any_role` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_policy_by_user` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_policy` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_role_by_user_id` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_role_by_user` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_role_id` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `has_role` | `eZTemplateRoleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `hash` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `haveToPaginate` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `hcaptcha_get_html` | `hCaptchaTemplateOperator` | `extension/hcaptcha/autoloads/eztemplateautoload.php` |
| `hebrev` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `hex2bin` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `html_entity_decode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `htmlentities` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `htmlspecialchars_decode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `i18n` | `eZi18nOperator` | `kernel/common/eztemplateautoload.php` |
| `ibexa_path` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ibexa_url` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ibexa` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `icon_info` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `image_link` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `image` | `eZTemplateImageOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `image` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `imagefile` | `eZTemplateImageOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `implode` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `inc` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `indent` | `eZTemplateTextOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `insert` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `installation_name` | `ExpInstallationOperator` | `kernel/common/eztemplateautoload.php` |
| `int` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `intro` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `is_array` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_boolean` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_class` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_float` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_integer` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_mac_user` | `expMatrixTemplateFunctions` | `extension/exp_matrix/autoloads/eztemplateautoload.php` |
| `is_null` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_numeric` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_object` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_post_request` | `SwarkIsPostRequestOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `is_production_system` | `ExpInstallationOperator` | `kernel/common/eztemplateautoload.php` |
| `is_set` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_string` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `is_unset` | `eZTemplateTypeOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `item_content_link` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `item_image_link` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `item_params` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `item_view_template` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `json_encode` | `SwarkJSONEncodeOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `json_encode` | `ezjscEncodingTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `json_ld` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `json` | `eZJSON` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `krsort` | `SwarkKRSortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `ksort` | `SwarkKSortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `l10n` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `latest_tags` | `eZTagsTemplateFunctions` | `extension/eztags/autoloads/eztemplateautoload.php` |
| `layout_title` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `lcfirst` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `le` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `levenshtein` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `locale` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `lt` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ltrim` | `SwarkLTrimOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `ltrim` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `makedate` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `maketime` | `eZTemplateLocaleOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `max` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `md5` | `eZTemplateDigestOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `merge` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `metadata` | `xrowMetaDataOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `metaphone` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `mimetype_icon` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `min` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `mktime` | `PHPFunctionOperator` | `extension/owsimpleoperator/autoloads/eztemplateautoload.php` |
| `mod` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `modify_view_parameter` | `SwarkModifyViewParameterOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `module_params` | `eZModuleParamsOperator` | `kernel/common/eztemplateautoload.php` |
| `month_overview` | `eZDateOperatorCollection` | `kernel/common/eztemplateautoload.php` |
| `mul` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ne` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ng_image_alias` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ng_query` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ng_render_field` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ng_view_content` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `nglayouts_render_result` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `nglayouts_render_zone` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ngsite_group_fields` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ngsite_language_name` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ngsite_topic_path` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `ngsite` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `nl2br` | `eZTemplateNl2BrOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `node_encode` | `ezjscEncodingTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `not` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `null` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `number_format` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `or` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ord` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `pad` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `page_outline_tree` | `expPageOutlineTreeOperator` | `kernel/common/eztemplateautoload.php` |
| `page_outline` | `expPageOutlineOperator` | `kernel/common/eztemplateautoload.php` |
| `pagelink` | `eZPageLink` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `pagerfanta` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `parameter` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `parent` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `parsexml` | `TemplateParseXMLOperator` | `extension/enhancedezbinaryfile/autoloads/eztemplateautoload.php` |
| `path` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `pdf` | `eZPDF` | `lib/ezpdf/classes/eztemplateautoload.php` |
| `player_slide` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `player` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `poster_slide` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `poster` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `preg_match` | `SwarkPregMatchOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `preg_replace` | `SwarkPregReplaceOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `prepend` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `print_link_notes` | `expPageOutlineOperator` | `kernel/common/eztemplateautoload.php` |
| `quoted_printable_decode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `quoted_printable_encode` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `quotemeta` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `rand` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `range` | `SwarkRangeOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `recaptcha_get_html` | `reCAPTCHATemplateOperator` | `extension/recaptcha/autoloads/eztemplateautoload.php` |
| `recipe_schema` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `red5list` | `eZRed5StreamListOperator` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `redirect_to_site_root` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `redirect` | `SwarkRedirectOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `remove_array_element` | `SwarkRemoveArrayElementOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `remove` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `render_esi` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `render` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `repeat` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `replace` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `return` | `SwarkReturnOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `reverse` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ristring` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `roman` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `rot13` | `eZTemplateDigestOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `round` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `rsort` | `SwarkRSortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `rstring` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `rtrim` | `SwarkRTrimOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `rtrim` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `saveXML` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `seconds_until` | `expCacheUntilOperator` | `kernel/common/eztemplateautoload.php` |
| `server` | `SwarkServerOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `set_array_element` | `SwarkSetArrayElementOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `share_metadata` | `xrowMetadataShareOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `shorten` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `shortenw` | `SwarkShortenWOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `shuffle` | `SwarkShuffleOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `si` | `eZTemplateUnitOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `similar_text` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `simpletags` | `eZSimpleTagsOperator` | `kernel/common/eztemplateautoload.php` |
| `simplify` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `site_url` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `siteaccess_href` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `siteaccess_menu_key` | `ezpSiteAccessMenuOperator` | `kernel/common/eztemplateautoload.php` |
| `siteaccess_menu` | `ezpSiteAccessMenuOperator` | `kernel/common/eztemplateautoload.php` |
| `siteaccess_url` | `ezpSiteAccessURLOperator` | `kernel/common/eztemplateautoload.php` |
| `solr_escape` | `ezfTemplateOperators` | `extension/ezfind/autoloads/eztemplateautoload.php` |
| `solr_quotes_escape` | `ezfTemplateOperators` | `extension/ezfind/autoloads/eztemplateautoload.php` |
| `sort` | `SwarkSortOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `soundex` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `speculation_rules` | `expSpeculationRulesOperator` | `kernel/common/eztemplateautoload.php` |
| `split_by_length` | `SwarkSplitByLengthOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `sprintf` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_contains` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_ends_with` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_getcsv` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_replace` | `PHPFunctionOperator` | `extension/owsimpleoperator/autoloads/eztemplateautoload.php` |
| `str_replace` | `SwarkStrReplaceOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `str_rot13` | `PHPFunctionOperator` | `extension/owsimpleoperator/autoloads/eztemplateautoload.php` |
| `str_shuffle` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_split` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_starts_with` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `str_word_count` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strcasecmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strcmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strcoll` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strcspn` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strip_tags` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `stripcslashes` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `stripos` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `stripslashes` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `stristr` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strlen` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strnatcasecmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strnatcmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strncasecmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strncmp` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strpbrk` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strpos` | `SwarkStrPosOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `strpos` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strrchr` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strripos` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strrpos` | `SwarkStrRPosOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `strrpos` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strspn` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strstr` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strtok` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `strtr` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `sub` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `substr_compare` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `substr_count` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `substr_replace` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `substr` | `SwarkSubStrOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `substr` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `sum` | `eZTemplateArithmeticOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `tag_icon` | `eZTagsTemplateFunctions` | `extension/eztags/autoloads/eztemplateautoload.php` |
| `tag_url` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `texttoimage` | `eZTemplateImageOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `time` | `PHPFunctionOperator` | `extension/owsimpleoperator/autoloads/eztemplateautoload.php` |
| `title` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `topmenu` | `eZTopMenuOperator` | `kernel/common/eztemplateautoload.php` |
| `tpl_block_template` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `trans` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `transfer_actions` | `expKernelTransferOperator` | `kernel/common/eztemplateautoload.php` |
| `transfer_related` | `expKernelTransferOperator` | `kernel/common/eztemplateautoload.php` |
| `transfer_tool` | `expKernelTransferOperator` | `kernel/common/eztemplateautoload.php` |
| `transfer_tools` | `expKernelTransferOperator` | `kernel/common/eztemplateautoload.php` |
| `treemenu` | `eZTreeMenuOperator` | `kernel/common/eztemplateautoload.php` |
| `trim` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `trim` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `true` | `eZTemplateLogicOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `unique` | `eZTemplateArrayOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `unserialize` | `eZUnserialize` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `upcase` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `upfirst` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `upword` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `uri_path_segment` | `SwarkURIPathSegmentOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `user_id_by_login` | `SwarkUserIDByLoginOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `user_limitations` | `eZTagsTemplateFunctions` | `extension/eztags/autoloads/eztemplateautoload.php` |
| `variable_names` | `SwarkVariableNamesOperator` | `extension/swark/autoloads/eztemplateautoload.php` |
| `video_thumbnail` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |
| `view_parameter` | `expViewParameterOperator` | `kernel/common/eztemplateautoload.php` |
| `vsprintf` | `eZTemplateStringsOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `wash` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `wordtoimage` | `eZWordToImageOperator` | `kernel/common/eztemplateautoload.php` |
| `wrap` | `eZTemplateStringOperator` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `x18n` | `eZi18nOperator` | `kernel/common/eztemplateautoload.php` |
| `xml_encode` | `ezjscEncodingTemplateFunctions` | `extension/ezjscore/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license_choices` | `xrowMetaDataLicensePickerOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license_class_settings` | `xrowMetaDataLicensePickerOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license_enabled` | `xrowMetaDataLicensePickerOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license_info` | `xrowMetaDataLicensePickerOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license_inherited` | `xrowMetaDataLicensePickerOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `xrowmetadata_license` | `xrowMetaDataLicenseOperator` | `extension/xrowmetadata/autoloads/eztemplateautoload.php` |
| `youtube_id` | `sevenxThemesMediaOperators` | `extension/sevenx_themes_media/autoloads/eztemplateautoload.php` |

### Funktionen (50)

| Name | Klasse | Deklariert in |
| --- | --- | --- |
| `append-block` | `eZTemplateBlockFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `attribute_diff_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `attribute_edit_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `attribute_pdf_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `attribute_result_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `attribute_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `block_edit_gui` | `eZPageForwardInit` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `block_view_gui` | `eZPageForwardInit` | `extension/ezflow/autoloads/eztemplateautoload.php` |
| `cache-block` | `eZTemplateCacheFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `class_attribute_edit_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `class_attribute_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `collaboration_icon` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `collaboration_participation_view` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `collaboration_simple_message_view` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `collaboration_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `content_pdf_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `content_version_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `content_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `debug-accumulator` | `eZTemplateDebugFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `debug-log` | `eZTemplateDebugFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `debug-timing-point` | `eZTemplateDebugFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `debug-trace` | `eZTemplateDebugFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `def` | `eZTemplateDefFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `default` | `eZTemplateSetFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `do` | `eZTemplateDoFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `event_edit_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `event_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `explblock` | `ExplBlockFunction` | `extension/explayouts/autoloads/eztemplateautoload.php` |
| `for` | `eZTemplateForFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `foreach` | `eZTemplateForeachFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `if` | `eZTemplateIfFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `include` | `eZTemplateIncludeFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `ldelim` | `eZTemplateDelimitFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `let` | `eZTemplateSetFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `menu` | `eZTemplateMenuFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `node_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `powercontent_attribute_create_gui` | `eZPowercontentForwardInit` | `extension/powercontent/autoloads/eztemplateautoload.php` |
| `powercontent_create_gui` | `eZPowercontentForwardInit` | `extension/powercontent/autoloads/eztemplateautoload.php` |
| `rdelim` | `eZTemplateDelimitFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `related_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `run-once` | `eZTemplateBlockFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `section` | `eZTemplateSectionFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `sequence` | `eZTemplateSequenceFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `set-block` | `eZTemplateBlockFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `set` | `eZTemplateSetFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `shop_account_view_gui` | `eZObjectForwardInit` | `kernel/common/eztemplateautoload.php` |
| `switch` | `eZTemplateSwitchFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `tool_bar` | `eZTemplateToolbarFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `undef` | `eZTemplateDefFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |
| `while` | `eZTemplateWhileFunction` | `lib/eztemplate/classes/eztemplateautoload.php` |

<!-- generated: exp:rad:survey callables (end) -->

## Ereignisse, auf die etwas hören kann

Registriert als `site.ini [Event] Listeners[]=<event>@<Class>::<method>`. Der leichteste Weg, Verhalten hinzuzufügen,
den es gibt: kein Modul, kein Handler, keine zu ersetzende Klasse, nur eine statische Methode, die läuft, wenn etwas
geschieht.

Ein Ereignis **filter** verwendet, was der Listener zurückgibt; einer, der vergisst, den Wert zurückzugeben, zerstört
ihn also. Ein Ereignis **notify** ignoriert ihn.

<!-- generated: exp:rad:survey events (start) -->

| Ereignis | Art | Angekündigt in |
| --- | --- | --- |
| `cluster/deleteByDirList` | notify | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `cluster/deleteByLike` | notify | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `cluster/deleteByNametrunk` | notify | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `cluster/deleteFile` | notify | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `cluster/fileExists` | filter | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php`, `kernel/setup/expradsurvey.php` |
| `cluster/loadMetadata` | filter | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `cluster/storeMetadata` | notify | `kernel/private/classes/clusterfilehandlers/dfsbackends/mongodb.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/oracle.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlite.php`, `kernel/private/classes/clusterfilehandlers/dfsbackends/sqlserver.php` |
| `collaboration/item/access` | filter | `kernel/classes/expcollaborationactions.php` |
| `content/cache` | filter | `extension/expservices/classes/content/expurlaliasservices.php`, `extension/expworkflow/classes/expworkflowvisibilityaction.php`, `extension/expwt/classes/expwtgateway.php`, `kernel/classes/contentjob/expcontentjobhidesubtree.php`, `kernel/classes/ezcontentcachemanager.php`, `kernel/content/ezcontentoperationcollection.php`, `kernel/private/classes/views/content/urlalias.php` |
| `content/cache/all` | notify | `kernel/classes/ezcache.php`, `kernel/classes/ezcontentcachemanager.php` |
| `content/cache/version` | notify | `extension/expwt/classes/expwtgateway.php`, `extension/expwt/modules/expwt/field.php`, `extension/ezautosave/classes/ezjscserverfunctionsautosave.php`, `kernel/content/attribute_edit.php`, `kernel/content/multiedit_functions.php` |
| `content/class/cache` | notify | `extension/expservices/classes/content/expclassservices.php`, `extension/tron/classes/programs/classedit/tronclasseditkernelsource.php`, `kernel/private/classes/views/class/edit.php`, `kernel/private/classes/views/class/removeclass.php`, `kernel/private/classes/views/class/removegroup.php` |
| `content/class/cache/all` | notify | `kernel/classes/ezcache.php` |
| `content/class/group/cache` | notify | `kernel/private/classes/views/class/groupedit.php`, `kernel/private/classes/views/class/removegroup.php` |
| `content/download` | notify | `kernel/private/classes/views/content/download.php` |
| `content/download/access` | filter | `kernel/private/classes/views/content/download.php` |
| `content/edit/access` | filter | `kernel/classes/ezcontentobject.php` |
| `content/hide` | notify | `extension/expworkflow/classes/expworkflowvisibilityaction.php`, `kernel/classes/contentjob/expcontentjobhidesubtree.php`, `kernel/content/ezcontentoperationcollection.php` |
| `content/location/remove` | notify | `kernel/classes/ezcontentobjecttreenode.php` |
| `content/move` | notify | `kernel/classes/ezcontentobjecttreenode.php` |
| `content/notification/create` | filter | `kernel/content/ezcontentoperationcollection.php` |
| `content/pre_rendering` | notify | `kernel/classes/eznodeviewfunctions.php`, `kernel/setup/expradsurvey.php` |
| `content/publish` | notify | `kernel/content/ezcontentoperationcollection.php` |
| `content/relocate` | filter | `kernel/classes/ezcontentobjecttreenodeoperations.php`, `kernel/content/ezcontentoperationcollection.php` |
| `content/remove` | notify | `kernel/content/ezcontentoperationcollection.php` |
| `content/section/cache` | notify | `extension/expservices/classes/content/expsectionservices.php`, `kernel/private/classes/views/section/edit.php`, `kernel/private/classes/views/section/list.php` |
| `content/show` | filter | `kernel/classes/contentjob/expcontentjobhidesubtree.php`, `kernel/private/classes/views/content/edit.php` |
| `content/state/assign` | notify | `kernel/classes/expreviewholdauto.php`, `kernel/content/ezcontentoperationcollection.php` |
| `content/state/cache` | notify | `extension/expservices/classes/content/expstateservices.php`, `kernel/private/classes/views/state/edit.php`, `kernel/private/classes/views/state/group.php` |
| `content/state/cache/all` | notify | `kernel/classes/ezcache.php` |
| `content/state/group/cache` | notify | `extension/expservices/classes/content/expstateservices.php`, `kernel/private/classes/views/state/group.php`, `kernel/private/classes/views/state/group_edit.php`, `kernel/private/classes/views/state/groups.php` |
| `content/translations/cache` | notify | `kernel/private/classes/views/content/translations.php` |
| `content/view` | filter | `kernel/private/classes/views/content/view.php` |
| `content/view/cachekeys` | filter | `kernel/classes/eznodeviewfunctions.php` |
| `cronjob/part/run` | filter | `kernel/private/classes/commands/runcronjobs.php` |
| `httpcache/store/headers` | filter | `kernel/private/classes/httpcache/ezphttpcachelistener.php` |
| `image/alias` | notify | `lib/ezimage/classes/ezimagemanager.php` |
| `image/invalidateAliases` | notify | `kernel/classes/ezcache.php` |
| `image/purgeAliases` | notify | `kernel/classes/datatypes/ezimage/ezimagealiashandler.php` |
| `image/removeAliases` | notify | `kernel/classes/datatypes/ezimage/ezimagealiashandler.php` |
| `image/trashAliases` | notify | `kernel/classes/datatypes/ezimage/ezimagetype.php` |
| `migration/run/after` | notify | `kernel/classes/migration/expmigrationrunner.php` |
| `migration/run/before` | notify | `kernel/classes/migration/expmigrationrunner.php` |
| `migration/step/after` | notify | `kernel/classes/migration/expmigrationrunner.php` |
| `migration/step/before` | notify | `kernel/classes/migration/expmigrationrunner.php` |
| `module/functionlist` | filter | `lib/ezutils/classes/ezmodule.php` |
| `package/install/drafts` | notify | `kernel/classes/ezpackage.php`, `kernel/setup/expradsurvey.php` |
| `request/input` | notify | `kernel/private/classes/ezpkernelweb.php` |
| `request/preinput` | notify | `kernel/private/classes/ezpkernelweb.php` |
| `response/output` | filter | `extension/ezjscore/classes/runnable/views/ezjscore/run.php`, `kernel/private/classes/global_functions.php`, `lib/ezutils/classes/ezdebug.php` |
| `response/preoutput` | filter | `kernel/private/classes/global_functions.php` |
| `runnable/command/after` | filter | `kernel/private/classes/runnable/runnable.php` |
| `runnable/command/before` | notify | `kernel/private/classes/runnable/runnable.php` |
| `runnable/cronjob/after` | filter | `kernel/private/classes/runnable/runnable.php` |
| `runnable/cronjob/before` | notify | `kernel/private/classes/runnable/runnable.php` |
| `runnable/view/after` | filter | `kernel/private/classes/runnable/runnable.php` |
| `runnable/view/before` | notify | `kernel/private/classes/runnable/runnable.php` |
| `session/cleanup` | notify | `lib/ezsession/classes/ezpsessionhandlerdb.php`, `lib/ezsession/classes/ezpsessionhandlerphp.php` |
| `session/destroy` | notify | `lib/ezsession/classes/ezpsessionhandlerdb.php`, `lib/ezsession/classes/ezpsessionhandlerphp.php`, `lib/ezsession/classes/ezpsessionhandlersymfony.php` |
| `session/gc` | notify | `lib/ezsession/classes/ezpsessionhandlerdb.php`, `lib/ezsession/classes/ezpsessionhandlerphp.php`, `lib/ezsession/classes/ezpsessionhandlersymfony.php` |
| `session/regenerate` | notify | `lib/ezsession/classes/ezpsessionhandlerdb.php`, `lib/ezsession/classes/ezpsessionhandlerphp.php`, `lib/ezsession/classes/ezpsessionhandlersymfony.php` |
| `tag/add` | filter | `extension/eztags/classes/runnable/views/tags/add.php`, `extension/eztags/classes/runnable/views/tags/addsynonym.php`, `extension/eztags/datatypes/eztags/eztags.php`, `kernel/classes/migration/steps/expmigrationsteptag.php` |
| `tag/delete` | filter | `extension/eztags/classes/runnable/views/tags/delete.php`, `extension/eztags/classes/runnable/views/tags/deletesynonym.php`, `extension/eztags/classes/runnable/views/tags/deletetags.php`, `kernel/classes/migration/steps/expmigrationsteptag.php` |
| `tag/edit` | filter | `extension/eztags/classes/runnable/views/tags/edit.php`, `extension/eztags/classes/runnable/views/tags/editsynonym.php`, `extension/eztags/classes/runnable/views/tags/movetags.php`, `kernel/classes/migration/steps/expmigrationsteptag.php` |
| `tag/makesynonym` | filter | `extension/eztags/classes/runnable/views/tags/addsynonym.php`, `extension/eztags/classes/runnable/views/tags/makesynonym.php` |
| `tag/merge` | filter | `extension/eztags/classes/runnable/views/tags/merge.php`, `kernel/classes/migration/steps/expmigrationsteptag.php` |
| `tag/transferobjects` | filter | `extension/eztags/classes/runnable/views/tags/deletesynonym.php` |
| `user/cache/all` | notify | `kernel/classes/ezcache.php` |

<!-- generated: exp:rad:survey events (end) -->

## Bereits ersetzte Templates

Jedes ist eine Stelle, an der ein Template bereits überschrieben wurde - etwas, wovon man lernen kann, und etwas, womit
man kollidieren kann, denn über zwei Overrides, die auf dasselbe passen, entscheidet die Ladereihenfolge statt der
Absicht.

<!-- generated: exp:rad:survey overrides (start) -->

| Name | Ersetzt | Durch | Anzahl |
| --- | --- | --- | --- |
| `admin_preview_cjw_newsletter_article` | `node/view/admin_preview.tpl` | `node/view/admin_preview/cjw_newsletter_article.tpl` | 1 |
| `article` | `node/view/admin_preview.tpl` | `admin_preview/article.tpl` | 3 |
| `block_5_items2` | `block/view/view.tpl` | `block/5_items2.tpl` | 1 |
| `block_testimonials` | `block/view/view.tpl` | `block/testimonials.tpl` | 1 |
| `comment` | `node/view/admin_preview.tpl` | `admin_preview/comment.tpl` | 3 |
| `company` | `node/view/admin_preview.tpl` | `admin_preview/company.tpl` | 3 |
| `edit_comment` | `content/edit.tpl` | `edit/comment.tpl` | 1 |
| `embed-inline_image` | `content/view/embed-inline.tpl` | `embed-inline_image.tpl` | 3 |
| `embed-inline_node_image` | `node/view/embed-inline.tpl` | `embed-inline_image.tpl` | 3 |
| `embed_image` | `content/view/embed.tpl` | `embed/image.tpl` | 1 |
| `embed_image` | `content/view/embed.tpl` | `embed_image.tpl` | 3 |
| `embed_node_image` | `node/view/embed.tpl` | `embed_image.tpl` | 3 |
| `expwt_frame_eztags_edit_scripts` | `eztags/edit_scripts.tpl` | `expwt/eztags_edit_scripts.tpl` | 1 |
| `expwt_frame_eztags_edit` | `content/datatype/edit/eztags.tpl` | `expwt/eztags_edit.tpl` | 1 |
| `expwt_frame_eztags_modal_dialog` | `ezjsctemplate/modal_dialog.tpl` | `expwt/eztags_modal_dialog.tpl` | 1 |
| `feedback_form` | `node/view/admin_preview.tpl` | `admin_preview/feedback_form.tpl` | 3 |
| `file` | `node/view/admin_preview.tpl` | `admin_preview/file.tpl` | 3 |
| `flash` | `node/view/admin_preview.tpl` | `admin_preview/flash.tpl` | 3 |
| `folder` | `node/view/admin_preview.tpl` | `admin_preview/folder.tpl` | 3 |
| `forum_reply` | `node/view/admin_preview.tpl` | `admin_preview/forum_reply.tpl` | 3 |
| `forum_topic` | `node/view/admin_preview.tpl` | `admin_preview/forum_topic.tpl` | 3 |
| `forum` | `node/view/admin_preview.tpl` | `admin_preview/forum.tpl` | 3 |
| `full_help_concept` | `node/view/full.tpl` | `help/full_topic.tpl` | 1 |
| `full_help_manual` | `node/view/full.tpl` | `help/full_map.tpl` | 1 |
| `full_help_reference` | `node/view/full.tpl` | `help/full_topic.tpl` | 1 |
| `full_help_section` | `node/view/full.tpl` | `help/full_map.tpl` | 1 |
| `full_help_task` | `node/view/full.tpl` | `help/full_topic.tpl` | 1 |
| `full_help_troubleshooting` | `node/view/full.tpl` | `help/full_topic.tpl` | 1 |
| `gallery` | `node/view/admin_preview.tpl` | `admin_preview/gallery.tpl` | 3 |
| `googlesitemap_node_view` | `node/view/googlesitemap.tpl` | `googlesitemapdynamic/sitemap.tpl` | 1 |
| `googlesitemap_view` | `googlesitemapdynamic/sitemap.tpl` | `googlesitemapdynamic/sitemap.tpl` | 1 |
| `image` | `node/view/admin_preview.tpl` | `admin_preview/image.tpl` | 3 |
| `line_help_concept` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_help_manual` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_help_reference` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_help_section` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_help_task` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_help_troubleshooting` | `node/view/line.tpl` | `help/line.tpl` | 1 |
| `line_thumbnail_article` | `content/view/line_thumbnail.tpl` | `content/view/line_thumbnail/article.tpl` | 1 |
| `line_thumbnail_file` | `content/view/line_thumbnail.tpl` | `content/view/line_thumbnail/file.tpl` | 1 |
| `line_thumbnail_flash_player` | `content/view/line_thumbnail.tpl` | `content/view/line_thumbnail/flash_player.tpl` | 1 |
| `line_thumbnail_image` | `content/view/line_thumbnail.tpl` | `content/view/line_thumbnail/image.tpl` | 1 |
| `link` | `node/view/admin_preview.tpl` | `admin_preview/link.tpl` | 3 |
| `node/view/full#cjw_newsletter_edition` | `node/view/full.tpl` | `node/view/full/cjw_newsletter_edition.tpl` | 1 |
| `node/view/full#cjw_newsletter_list_virtual` | `node/view/full.tpl` | `node/view/full/cjw_newsletter_list_virtual.tpl` | 1 |
| `node/view/full#cjw_newsletter_list` | `node/view/full.tpl` | `node/view/full/cjw_newsletter_list.tpl` | 1 |
| `node/view/line#cjw_newsletter_edition` | `node/view/line.tpl` | `node/view/line/cjw_newsletter_edition.tpl` | 1 |
| `pdf_category` | `node/view/pdf.tpl` | `pdf_category.tpl` | 2 |
| `pdf_recipe` | `node/view/pdf.tpl` | `pdf_recipe.tpl` | 2 |
| `person` | `node/view/admin_preview.tpl` | `admin_preview/person.tpl` | 3 |
| `poll` | `node/view/admin_preview.tpl` | `admin_preview/poll.tpl` | 3 |
| `product` | `node/view/admin_preview.tpl` | `admin_preview/product.tpl` | 3 |
| `quicktime` | `node/view/admin_preview.tpl` | `admin_preview/quicktime.tpl` | 3 |
| `real_video` | `node/view/admin_preview.tpl` | `admin_preview/real_video.tpl` | 3 |
| `review` | `node/view/admin_preview.tpl` | `admin_preview/review.tpl` | 3 |
| `thumbnail_banner_browse` | `node/view/browse_thumbnail.tpl` | `thumbnail/image_browse.tpl` | 3 |
| `thumbnail_banner` | `node/view/thumbnail.tpl` | `thumbnail/image.tpl` | 3 |
| `thumbnail_image_browse` | `node/view/browse_thumbnail.tpl` | `thumbnail/image_browse.tpl` | 3 |
| `thumbnail_image` | `node/view/thumbnail.tpl` | `thumbnail/image.tpl` | 3 |
| `tiny_image` | `content/view/tiny.tpl` | `tiny_image.tpl` | 6 |
| `weblog` | `node/view/admin_preview.tpl` | `admin_preview/weblog.tpl` | 3 |
| `windows_media` | `node/view/admin_preview.tpl` | `admin_preview/windows_media.tpl` | 3 |

<!-- generated: exp:rad:survey overrides (end) -->

## Vollständig ersetzte Kernel-Klassen

Der schwerste Mechanismus, den es gibt, und das Erste, was man wissen muss, bevor irgendetwas anderes untersucht wird:
Eine ersetzte Kernel-Klasse ist nicht mehr der Kernel, was auch immer der Quelltext des Kernels sagt.

<!-- generated: exp:rad:survey replaced (start) -->

*nichts*

<!-- generated: exp:rad:survey replaced (end) -->

## In rad.ini deklarierte Registries

Eine Registry ist eine Liste von Implementierungen, die etwas aus seinen Einstellungen oder aus seinem Code liest: die
Spalten der Tabelle der Unterelemente, die Typen von Inhalts-Jobs, die KI-Provider oder Typen von Warteschlangen-Jobs
einer Erweiterung. Der Abschnitt **Registries** der Übersicht (`setup/radsurvey/(show)/registries`) führt jeden
Eintrag jeder Registry auf, prüft ihn und fügt die Einträge, die nicht bereits als Einstellungen gezählt sind, zur
Gesamtzahl hinzu, die `setup/rad` zeigt.

Die eigenen Registries des Kernels (Spalten der Unterelemente, Typen von Inhalts-Jobs, `exp:ini`, die Debug-Leiste, das
Audit) sind in `kernel/setup/expradsurvey.php` eingebaut. Jede andere Registry ist **in rad.ini deklariert**, damit
der Kernel nie eine Erweiterung nennen muss: `settings/rad.ini` enthält die Deklarationen des Kernels und beschreibt
das Format, und eine Erweiterung fügt ihre eigenen in `extension/<name>/settings/rad.ini.append.php` hinzu. Nur die
Deklarationen aktiver Erweiterungen werden gelesen, und eine deklarierte Registry liest nur die Einstellungen aktiver
Erweiterungen, da die anderen nicht in Kraft sind. Die beiden im Kernel-Repository mitgelieferten Erweiterungen
deklarieren ihre auf dieselbe Weise: ezjscore seine Server-Funktionen (`extension/ezjscore/settings/rad.ini.append.php`,
Schlüssel `ezjscserver`; die Übersicht leitet die **Remote-Dienste (expservices)** weiterhin aus den Klassen dieser
Registry ab) und ezoe die Engines des Online-Editors (`extension/ezoe/settings/rad.ini.append.php`, Schlüssel
`ezoeengines`). Ist ezjscore oder ezoe inaktiv, wird ihre Registry nicht aufgeführt, da ihre Einstellungen dann nicht
in Kraft sind.

**Eine Zeile zum Zurücksetzen leert die Liste.** Wie überall in den Einstellungen vergisst eine Zeile `Registries[]`
ohne Wert (und ebenso `Sections[]` in einem Block), was frühere Dateien gesagt haben, und die Zeilen darüber in
derselben Datei: `settings/rad.ini` beginnt mit einer, eine Erweiterung tut es nie, sonst würde sie die Registries des
Kernels und die jeder anderen Erweiterung verwerfen, die vor ihr kam. Vor #390 fügte die Übersicht die Werte nach
einer solchen Zeile zu den früheren hinzu.

```ini
[RegistrySettings]
Registries[]=myext_widgets
Registries[]=myext_commands

# entries read from ini blocks: every value of Class= in [Widget_<name>] of myext.ini
[Registry_myext_widgets]
Title=My widgets
Description=The widgets of myext.ini [Widget_<name>], each a class implementing myExtWidget.
Doc=extension/myext/doc/widgets.md
TranslationContext=extension/myext/rad
Ini=myext.ini
Section=Widget_*
Entries[Class]=myExtWidget
Entries[Mode]=one-of:inline,block

# entries a class gives: name => class, name => array( 'class' => ... ), or a list of names
[Registry_myext_commands]
Title=My commands
List=myExtCommand::COMMANDS
```

| Variable | Bedeutung |
| --- | --- |
| `Title` | Was die Einträge sind, angezeigt auf `setup/rad` und `setup/radsurvey` (erforderlich). |
| `Description` | Ein Satz, angezeigt, wenn der Mauszeiger auf `setup/rad` über der Registry ruht. |
| `Doc` | Wo die Registry dokumentiert ist. |
| `TranslationContext` | Der Kontext von `Title` und `Description` in den Übersetzungen der Erweiterung (Standard `kernel/setup/rad`). |
| `Ini` | Die INI-Datei; die Kopie des Kernels, des Overrides und jeder aktiven Erweiterung wird gelesen. |
| `Section`, `Sections[]` | Ein Block (`ToolSettings`), eine Familie von Blöcken (`Tool_*`: der Rest des Namens ist der Name des Eintrags) oder ein Muster (`/^Tool_(.+)$/`). |
| `Entries[<variable>]` | Jeder Wert von `<variable>` in diesen Blöcken ist ein Eintrag und muss die angegebene Prüfung bestehen. |
| `Skip` | Eine Variable, die, auf true gesetzt, einen Block zu keinem Punkt macht (einem eingebauten). |
| `List`, `Implements` | Eine Registry, die im Code lebt: eine Klassenkonstante oder eine öffentliche statische Methode ohne Argumente, und was jede Klasse, die sie nennt, erweitern oder implementieren muss. |
| `InTotal` | `disabled`: Die Einträge werden aufgeführt und geprüft, aber nicht zur Gesamtzahl hinzugefügt, für eine Liste, die nur auf anderswo gezählte Punkte verweist. |

Die Prüfungen: ein Klassen- oder Schnittstellenname (der Wert ist eine Klasse, die ihn erweitert oder implementiert),
`class` (irgendeine Klasse), `callable` (`<class>::<method>`), `listener` (`<event>@<callback>`, wie
`[Event] Listeners[]`), `template` (ein Template, das irgendein Design hat), `section:<prefix>` (dieselbe INI-Datei hat
einen Block `[<prefix><value>]`), `in:<class>::<NAME>` (ein Schlüssel oder ein Wert dieser Konstante oder statischen
Methode), `one-of:<a>,<b>` und `name` (gezählt, nicht geprüft). Ein Eintrag, der seine Prüfung nicht besteht, wird mit
dem Grund als defekt angezeigt. Ein Eintrag, der mit `in:` gegen eine Klasse einer anderen Erweiterung geprüft wird,
wartet, solange keine aktive Erweiterung diese Klasse mitbringt: Er wird getrennt von den defekten gezählt und nennt
die Klasse, die er braucht. Defekt ist auch eine Deklaration, die sich nicht lesen lässt: ein aufgeführter Schlüssel ohne
seinen Block, ein Block ohne `Title`, einer, der weder `Ini`, `Section` und `Entries[]` noch `List` nennt, ein `List`,
dessen Klasse oder Konstante fehlt.

Ein Eintrag, dessen Wert eine Klasse nennt, ist meist zugleich eine Einstellung, die eine Klasse nennt, und wird dort
gezählt; die Übersicht markiert ihn als „zugleich eine Einstellung, die eine Klasse nennt“ und zählt ihn nicht doppelt.
Die Deklarationen selbst sind keine Einstellungen der Installation und fehlen in der Gruppe der Einstellungen.

Die Registries der Referenzinstallation, die eingebauten des Kernels eingeschlossen:

<!-- generated: exp:rad:survey registries (start) -->

| Registry | Deklariert von | INI-Datei | Einträge | Zugleich eine Einstellung, die eine Klasse nennt | Zur Gesamtzahl addiert | Wartet | Kann nicht funktionieren |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Subitems table columns | `kernel` | `subitemscolumns.ini` | 114 | 112 | 2 | 0 | 0 |
| Content job types | `kernel` | `content.ini` | 18 | 18 | 0 | 0 | 0 |
| exp:ini actions and scope providers | `kernel` | `ini.ini` | 15 | 15 | 0 | 0 | 0 |
| Debug bar settings | `kernel` | `debugbar.ini` | 39 | 0 | 39 | 0 | 0 |
| Debug bar presets | `kernel` | `debugbar.ini` | 4 | 0 | 4 | 0 | 0 |
| Audit taxonomy branches | `kernel` | `audit.ini` | 12 | 12 | 0 | 0 | 0 |
| Audit sinks | `kernel` | `audit.ini` | 4 | 4 | 0 | 0 | 0 |
| Audit alert rule classes | `kernel` | `audit.ini` | 3 | 3 | 0 | 0 | 0 |
| Audit archive formats | `kernel` | `audit.ini` | 5 | 5 | 0 | 0 | 0 |
| Event listeners | `kernel` | `site.ini` | 25 | 0 | 25 | 0 | 0 |
| Cronjob part scripts | `kernel` | `cronjob.ini` | 87 | 0 | 0 | 0 | 0 |
| Audit console sources | `kernel` | `audit.ini` | 1 | 1 | 0 | 0 | 0 |
| Library custom tags | `kernel` | `content.ini` | 1003 | 0 | 1003 | 0 | 0 |
| Custom tag aliases | `kernel` | `content.ini` | 5 | 0 | 5 | 0 | 0 |
| Custom tag output templates | `kernel` | `content.ini` | 277 | 0 | 277 | 0 | 0 |
| Custom tag consent facade kinds | `kernel` | `content.ini` | 7 | 7 | 0 | 0 | 0 |
| Custom tag schema.org types | `kernel` | `content.ini` | 260 | 0 | 260 | 0 | 0 |
| Custom tag script modules | `kernel` | `content.ini` | 260 | 0 | 260 | 0 | 0 |
| AI provider types | `expai` | `rad.ini` | 2 | 0 | 2 | 0 | 0 |
| AI providers | `expai` | `expai.ini` | 7 | 0 | 7 | 0 | 0 |
| AI models | `expai` | `expai.ini` | 8 | 0 | 8 | 0 | 0 |
| AI batch APIs | `expai` | `rad.ini` | 5 | 0 | 5 | 0 | 0 |
| AI lanes | `expai` | `expai.ini` | 10 | 0 | 10 | 0 | 0 |
| AI tools | `expai` | `expai.ini` | 14 | 14 | 0 | 0 | 0 |
| AI web search providers | `expai` | `expai.ini` | 1 | 1 | 0 | 0 | 0 |
| AI translation services | `expai` | `expai.ini` | 3 | 3 | 0 | 0 | 0 |
| AI MCP servers | `expai` | `expai.ini` | 0 | 0 | 0 | 0 | 0 |
| AI tools taken from the MCP bridge | `expai` | `expai.ini` | 8 | 0 | 0 | 8 | 0 |
| AI service tools | `expai` | `expai.ini` | 0 | 0 | 0 | 0 | 0 |
| AI chains | `expai` | `expai.ini` | 2 | 0 | 2 | 0 | 0 |
| AI chain steps | `expai` | `expai.ini` | 11 | 0 | 11 | 0 | 0 |
| AI field actions | `expai` | `expai.ini` | 6 | 6 | 0 | 0 | 0 |
| AI presets | `expai` | `expai.ini` | 12 | 12 | 0 | 0 | 0 |
| AI request appliers | `expai` | `expai.ini` | 3 | 3 | 0 | 0 | 0 |
| AI diff segmenters | `expai` | `expai.ini` | 8 | 8 | 0 | 0 | 0 |
| AI panel sections and panes | `expai` | `expai.ini` | 10 | 0 | 10 | 0 | 0 |
| AI history repositories | `expai` | `expai.ini` | 0 | 0 | 0 | 0 | 0 |
| AI data policy rules | `expai` | `expai.ini` | 0 | 0 | 0 | 0 | 0 |
| AI request veto rules | `expai` | `expai.ini` | 0 | 0 | 0 | 0 | 0 |
| Queue job types | `expqueue` | `expqueue.ini` | 32 | 32 | 0 | 0 | 0 |
| Queue job type priority classes | `expqueue` | `expqueue.ini` | 29 | 0 | 0 | 0 | 0 |
| Queue priority classes | `expqueue` | `expqueue.ini` | 7 | 0 | 7 | 0 | 0 |
| Queue resources | `expqueue` | `expqueue.ini` | 11 | 0 | 11 | 0 | 0 |
| Queue commands | `expqueue` | `rad.ini` | 13 | 0 | 13 | 0 | 0 |
| Server functions of ezjscore | `ezjscore` | `ezjscore.ini` | 95 | 95 | 0 | 0 | 0 |
| Online editor engines | `ezoe` | `ezoe.ini` | 3 | 3 | 0 | 0 | 0 |
| Remote services (expservices) | `kernel` | `ezjscore.ini` | 1153 | 0 | 1153 | 0 | 0 |

Einträge, die auf eine nicht aktive Erweiterung warten:

- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_content_query` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_content_get` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_search` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_content_relations` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_content_versions` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_content_meta` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_class_list` (`expai`), braucht die Klasse `expMcpBridge`
- AI tools taken from the MCP bridge: `expai.ini [McpBridge] Tools[]=exp_class_describe` (`expai`), braucht die Klasse `expMcpBridge`

<!-- generated: exp:rad:survey registries (end) -->

Deklariert vom Kernel und von Erweiterungen, die oft aktiv sind:

| Deklariert von | Registries |
| --- | --- |
| Kernel (`settings/rad.ini`) | Event-Listener (`site.ini [Event] Listeners[]`, `[RunnableSettings] Listeners[]`), Skripte von Cronjob-Teilen (aufgeführt, nicht hinzugezählt), Quellen der Audit-Konsole (`audit.ini [AuditSourceSettings] Sources[]`), und seit 6.0.15 die Custom-Tag-Bibliothek: Bibliothekstags (`content.ini [<tag>] Label`), ihre Aliase (`Aliases[]`), Ausgabe-Templates (`Outputs[]`), schema.org-Typen (`SchemaType`), Skriptmodule (`JavaScript[]`) und Arten der Einwilligungsfassade (`[CustomTagSettings] ConsentHandlers[]`, implementieren `expCustomTagConsentHandler`); siehe [Custom Tags: die Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md) |
| ezjscore | Server-Funktionen (`ezjscore.ini [ezjscServer_<name>] Class=`) und daraus die Remote-Dienste (expservices) |
| ezoe | Engines des Online-Editors (`ezoe.ini [EditorSettings] Engines[<id>]=`, die `expOEEditorEngine` implementieren; tinymce3, tinymce8 und tiptap von exp_oe_tiptap) |
| expai | Provider-Typen, Provider, Modelle, Batch-APIs, Lanes, Werkzeuge, Provider für die Websuche, MCP-Server, Werkzeuge der MCP-Brücke (aufgeführt, nicht hinzugezählt), Dienstwerkzeuge (aufgeführt, nicht hinzugezählt), Ketten, Kettenschritte, Feldaktionen, Voreinstellungen, Anwender von Anfragen, Diff-Segmentierer, Abschnitte und Bereiche des Panels, Verlaufs-Repositorys, Regeln der Datenrichtlinie, Veto-Regeln für Anfragen |
| expqueue | Job-Typen, die Prioritätsklasse jedes Job-Typs (aufgeführt, nicht hinzugezählt), Prioritätsklassen, Ressourcen, Befehle |

Neben den Registries zählt die Übersicht jede **Richtlinien-Einschränkung** jedes Moduls (`module.php` `FunctionList`,
mit der Klasse und Methode, die ihre Werte liefern; eine, deren Klasse fehlt, ist defekt) in der Gruppe
**Richtlinien-Einschränkungen**, und ihr Durchlauf nach Ereignissen findet Ereignisse, die über eine Variable oder eine
Eigenschaft mit `ezpEvent` angekündigt werden (`$event->notify( $name, ... )` mit `$name = 'package/install/drafts';`),
nicht nur über `ezpEvent::getInstance()`.

## Verwandte Seiten

- [Erweiterungspunkte](rad-erweiterungspunkte.md)
- [Sicherheit der RAD-Werkzeuge](rad-sicherheit.md)
- [Befehle, Cronjob-Teile und Modul-Views als Klassen](cli-cronjob-und-view-abstraktionen.md)
- [Anleitung zu Erweiterungen](../../anleitungen/extensions.md)
