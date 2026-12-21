---
title: graphql.ini [GraphQLSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [GraphQLSettings] in graphql.ini: Enabled, SiteAccessList, LibraryPath, NamingStyle, ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList ..."
keywords: Einstellung, graphql.ini, GraphQLSettings, INI, setting, Enabled, SiteAccessList, LibraryPath, NamingStyle, ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList, DeprecatedFieldList, AnonymousHiddenDatatypeList, AnonymousAllowedFieldList, Introspection, MaxDepth, MaxComplexity, MaxListLimit, DefaultListLimit, PersistedQueries, AutomaticPersistedQueries, MaxPersistedQueries, PersistedQueriesOnly, PersistedQueryDirectoryList, MaxQueryLength, ResponseCache, ResponseCacheTtl, ResponseCacheSharedDirectory, ResponseCacheLayoutRuleTtl, CredentialCacheTtl, CacheTags, RateLimit, RateLimitAnonymous
type: generated
generated: exp:help:examples
---
# graphql.ini [GraphQLSettings]

Der Block `[GraphQLSettings]` von `settings/graphql.ini`, mit 54 Einstellung(en).

Bearbeiten Sie `settings/graphql.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/graphql.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/graphql.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/graphql.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> enabled (der Standard) oder disabled. Eingeschaltet in jedem Siteaccess von SiteAccessList\[\] (leer: jeder Siteaccess), mit der  
> Content-REST-API (rest.ini \[ContentApiSettings\] Enabled=graphql) und den Vertragsdokumenten. Schalten Sie es für jeden  
> Siteaccess in settings/override aus oder für einen in settings/siteaccess/<siteaccess>/graphql.ini.append.php (oder mit  
> ./console exp:graphql:disable). disabled: /api/graphql, der Sitzungs-Endpunkt graphql/query, die Content-API und die  
> Vertragsdokumente antworten mit 404, sonst ändert sich nichts.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Enabled=enabled
*/ ?>
```

## SiteAccessList

> Die Siteaccesses, die bei Enabled=enabled antworten; leer: jeder Siteaccess. Eine Anfrage beantwortet der  
> Siteaccess, zu dem sie passt (Host, Pfad oder der Header X-Siteaccess, wie bei jeder REST-Anfrage).  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "SiteAccessList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SiteAccessList[]
*/ ?>
```

## LibraryPath

> Woher webonyx/graphql-php 15 geladen wird, wenn der Composer-Autoload der Installation kein GraphQL\\GraphQL hat:  
> ein Verzeichnis mit vendor/autoload.php (ein Composer-Verzeichnis, das webonyx/graphql-php verlangt) oder das Paket  
> selbst (das Verzeichnis mit src/GraphQL.php). Relativ zum Wurzelverzeichnis der Installation oder absolut. Die  
> Umgebungsvariable GRAPHQL\_LIBRARY\_PATH wird genauso gelesen, wenn diese Einstellung leer ist.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
LibraryPath=
*/ ?>
```

## NamingStyle

> Wie Inhaltsklassen und ihre Attribute im Schema heißen:  
>   identifier  (der Standard) wie in der Administration: Die Klasse ng\_article ist der Typ ng\_article, ihr  
>               Attribut short\_title das Feld short\_title  
>   pascal      Typen in PascalCase (NgArticle), Felder in camelCase (shortTitle)  
>   map         wie identifier, aber die Namen aus \[GraphQLNaming\] TypeNames\[\] und FieldNames\[\] haben Vorrang  
> In einem Namen, der kein gültiger GraphQL-Name ist (eine Ziffer vorn, ein Bindestrich), wird jedes andere Zeichen  
> durch \_ ersetzt, und vor eine führende Ziffer kommt ein \_. Ein Attribut, das wie ein Feld heißt, das jeder Inhalt  
> hat (id, name, children ...), erhält die Endung \_field (name\_field).  

Standard: `identifier`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
NamingStyle=identifier
*/ ?>
```

## ClassList

> Die Klassen, die das Schema zeigt. Leer: jede Klasse außer denen aus ExcludedClassList\[\]. Die Richtlinien gelten  
> immer: Eine Klasse im Schema liest trotzdem nur, wer ihre Objekte lesen darf.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "ClassList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ClassList[]
*/ ?>
```

## ExcludedClassList

> Nie im Schema (außer ClassList\[\] nennt sie): die Benutzerkonten, die Benutzergruppen und die Klassen der  
> Einstellungen.  

Standard: eine Liste mit 4: `user`, `user_group`, `common_ini_settings`, `template_look`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "ExcludedClassList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludedClassList[]
ExcludedClassList[]=user
ExcludedClassList[]=user_group
ExcludedClassList[]=common_ini_settings
ExcludedClassList[]=template_look
*/ ?>
```

## HiddenFieldList

> Attribute, die nie im Schema sind, <class>/<attribute> oder \*/<attribute> für jede Klasse. Standardmäßig die Adressen, an die die  
> Formulare der Standardklassen ihre Mail senden (recipient), und die Absenderadresse, die sie erfassen.  

Standard: eine Liste mit 12: `feedback_form/recipient`, `feedback_form/email`, `ng_feedback_form/recipient`, `ng_contact_form/recipient`, `ng_contact_form/sender_email`, `ng_job_application_form/recipient`, `ng_job_application_form/sender_email`, `ng_lead_form/recipient`, `ng_lead_form/sender_email`, `cjw_feedback_form/recipient`, `cjw_feedback_form/recipients_cc`, `cjw_feedback_form/recipients_bcc`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "HiddenFieldList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
HiddenFieldList[]
HiddenFieldList[]=feedback_form/recipient
HiddenFieldList[]=feedback_form/email
HiddenFieldList[]=ng_feedback_form/recipient
HiddenFieldList[]=ng_contact_form/recipient
HiddenFieldList[]=ng_contact_form/sender_email
HiddenFieldList[]=ng_job_application_form/recipient
HiddenFieldList[]=ng_job_application_form/sender_email
HiddenFieldList[]=ng_lead_form/recipient
HiddenFieldList[]=ng_lead_form/sender_email
HiddenFieldList[]=cjw_feedback_form/recipient
HiddenFieldList[]=cjw_feedback_form/recipients_cc
HiddenFieldList[]=cjw_feedback_form/recipients_bcc
*/ ?>
```

## HiddenDatatypeList

> Datentypen, die nie im Schema sind: das Benutzerkonto (Anmeldename, E-Mail, Passwort-Hash), das Passwortfeld und der  
> zweite Anmeldeschritt von sevenx\_authentication\_2fa (ob er eingeschaltet ist, und sein gespeichertes Geheimnis und seine Wiederherstellungsdaten).  

Standard: eine Liste mit 3: `ezuser`, `ezpassword`, `sevenxauthentication2fa`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "HiddenDatatypeList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
HiddenDatatypeList[]
HiddenDatatypeList[]=ezuser
HiddenDatatypeList[]=ezpassword
HiddenDatatypeList[]=sevenxauthentication2fa
*/ ?>
```

## DeprecatedFieldList

> Auslaufende Felder, <class>/<attribute>=<reason> oder \*/<attribute>=<reason>: weiterhin ausgeliefert, als @deprecated markiert im  
> GraphQL-Schema und mit deprecated: true im OpenAPI-Dokument der Content-API, damit Clients davon wegziehen, bevor das  
> Attribut in einem späteren Release entfernt wird (./console exp:api:contract:check verweigert eine Entfernung, die nicht als veraltet markiert war).  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "DeprecatedFieldList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
DeprecatedFieldList[]
*/ ?>
```

## AnonymousHiddenDatatypeList

> Datentypen, die anonyme Anfragen nie lesen: Das Feld ist im Schema, liest sich aber als null (eine leere Liste bei einem  
> Listenfeld), außer die Anfrage ist angemeldet (ein Token, ein persönlicher API-Schlüssel, eine Sitzung oder die Konsole). Standardmäßig  
> jede E-Mail-Adresse (ezemail). AnonymousHiddenDatatypeList\[\] allein (eine leere Liste) lässt anonyme Anfragen  
> wieder alle lesen.  

Standard: eine Liste mit 1: `ezemail`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "AnonymousHiddenDatatypeList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
AnonymousHiddenDatatypeList[]
AnonymousHiddenDatatypeList[]=ezemail
*/ ?>
```

## AnonymousAllowedFieldList

> Die Attribute dieser Datentypen, die anonyme Anfragen trotzdem lesen dürfen: eine Adresse, die öffentlich sein  
> soll (eine Kontaktadresse auf einer Seite). <class>/<attribute> oder \*/<attribute> für jede Klasse.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "AnonymousAllowedFieldList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
AnonymousAllowedFieldList[]
*/ ?>
```

## Introspection

> Introspektion (das von einem Client gelesene Schema, wie es der Playground tut) und mit rest.ini \[ContentApiSettings\]  
> SchemaAccess=graphql das OpenAPI-Dokument und die SDL. Jeder Anfragende erhält nur die Klassen und Felder, die er lesen darf;  
> eine öffentliche Anfrage (anonym, ein öffentlicher Leseschlüssel) nie die Klassen aus ExcludedClassList\[\]:  
>   enabled    (der Standard) für jede Anfrage: Anonyme Anfragen lesen den öffentlichen Vertrag  
>   signed-in  für eine durch ein Token, einen persönlichen API-Schlüssel oder eine Sitzung angemeldete Anfrage; für anonyme Anfragen verweigert  
>   disabled   für keine (die Konsolenbefehle geben das Schema trotzdem aus)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Introspection=enabled
*/ ?>
```

## MaxDepth

> Die tiefste Verschachtelung von Feldern, die eine Abfrage haben darf, und die höchste Komplexität (jedes Feld  
> zählt 1, ein Listenfeld zählt sein Argument limit oder first mal die Felder darunter). Eine Abfrage über der  
> Grenze wird abgelehnt, bevor sie läuft (extensions.code DEPTH\_LIMIT oder COMPLEXITY\_LIMIT).  

Standard: `12`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxDepth=12
*/ ?>
```

## MaxComplexity

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxComplexity=1000
*/ ?>
```

## MaxListLimit

> Die meisten Einträge, die ein Listenfeld liefert (limit, first); ein größerer Wert wird darauf gesenkt.  

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxListLimit=100
*/ ?>
```

## DefaultListLimit

> Die Zahl der Einträge, die ein Listenfeld liefert, wenn die Abfrage keine nennt.  

Standard: `25`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
DefaultListLimit=25
*/ ?>
```

## PersistedQueries

> Gespeicherte Abfragen: Abfragen, die auf dem Server liegen (var/<site>/graphql/persisted/) und mit einem Namen  
> (GET /api/graphql?id=articles) oder mit ihrem SHA-256 (extensions.persistedQuery.sha256Hash von Apollo) aufgerufen  
> werden. Gespeichert mit ./console exp:graphql:persist <Datei oder Verzeichnis> --apply. enabled (der Standard) oder  
> disabled.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PersistedQueries=enabled
*/ ?>
```

## AutomaticPersistedQueries

> Wer eine Abfrage speichern darf, indem er ihren Text mit ihrem SHA-256 sendet (die automatischen Persisted Queries von Apollo):  
>   signed-in  (der Standard) eine Anfrage, die mit einem Token, einem persönlichen API-Schlüssel oder einer Sitzung angemeldet ist  
>   enabled    jede Anfrage, auch die anonyme (es werden höchstens MaxPersistedQueries gespeichert)  
>   disabled   niemand; Abfragen werden nur mit exp:graphql:persist gespeichert  
> Eine Abfrage, die nicht gespeichert werden darf, läuft trotzdem, als Ad-hoc-Abfrage.  

Standard: `signed-in`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AutomaticPersistedQueries=signed-in
*/ ?>
```

## MaxPersistedQueries

> Die meisten Abfragen, die der Speicher hält, bevor eine automatische gespeicherte Abfrage nicht mehr gespeichert wird  
> (exp:graphql:persist speichert trotzdem).  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxPersistedQueries=1000
*/ ?>
```

## PersistedQueriesOnly

> Unter /api/graphql werden nur gespeicherte Abfragen ausgeführt (eine Ad-hoc-Abfrage wird mit PERSISTED\_QUERY\_REQUIRED abgelehnt):  
>   disabled   (der Standard) jede Abfrage  
>   anonymous  anonyme Anfragen dürfen nur gespeicherte Abfragen ausführen, angemeldete jede Abfrage  
>   enabled    jede Anfrage an /api/graphql führt nur gespeicherte Abfragen aus  
> Der Sitzungs-Endpunkt (der Playground unter Setup > GraphQL) und die Konsole führen immer jede Abfrage aus.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PersistedQueriesOnly=disabled
*/ ?>
```

## PersistedQueryDirectoryList

> Verzeichnisse gespeicherter Abfragen, die mit dem Code ausgeliefert werden: Jede Datei <name>.graphql ist die  
> gespeicherte Abfrage <name>, nur lesbar (exp:graphql:persist --list zeigt sie). Relativ zum Wurzelverzeichnis der  
> Installation oder absolut; eine Erweiterung fügt ihr eigenes Verzeichnis in ihrer settings/graphql.ini.append.php hinzu.  
> PersistedQueryDirectoryList\[\]=extension/myfrontend/graphql  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "PersistedQueryDirectoryList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PersistedQueryDirectoryList[]
*/ ?>
```

## MaxQueryLength

> Der längste angenommene Abfragetext, in Bytes.  

Standard: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxQueryLength=100000
*/ ?>
```

## ResponseCache

> Der Antwort-Cache: die Antworten gespeicherter Abfragen, gehalten je Siteaccess, Schema, Benutzerrechten (Rollen und  
> ihre Einschränkungen, wie beim View-Cache), Variablen und Adresse, in var/cache/graphql/responses/. Ein anonymes GET  
> einer gespeicherten Abfrage wird daraus am Anfang von index\_rest.php beantwortet, vor den Einstellungen und der  
> Datenbank. Jede Antwort läuft ab, wenn Inhalt veröffentlicht wird (wann immer View-Caches geleert werden), wenn sich  
> eine Klasse ändert, wenn gespeicherte Abfragen gespeichert oder entfernt werden, und mit ezcache --clear-id=graphql  
> (auch --clear-tag=ini und content). Ad-hoc-Abfragen werden nie behalten. enabled (der Standard) oder disabled.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCache=enabled
*/ ?>
```

## ResponseCacheTtl

> Die Sekunden, die eine Antwort höchstens gehalten wird, auch ohne Veröffentlichung; 0: bis sie abläuft.  

Standard: `86400`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheTtl=86400
*/ ?>
```

## ResponseCacheSharedDirectory

> Ein Verzeichnis, das jeder Knoten eines Clusters teilt (ein gemeinsamer Datenträger, z. B. der DFS-Mount), für den Zeitpunkt des letzten Ablaufs:  
> Die Antworten bleiben auf jedem Knoten, aber ein Veröffentlichen, eine Klassenänderung oder ein Cache-Leeren auf einem Knoten lässt sie auf allen ablaufen. Leer  
> (der Standard): Jeder Knoten lässt nur seine eigenen Antworten ablaufen, was für einen Knoten richtig ist. Absolut oder relativ zum  
> Wurzelverzeichnis der Installation. Ist das Verzeichnis nicht erreichbar, wird keine behaltene Antwort verwendet, bis es wieder erreichbar ist.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheSharedDirectory=
*/ ?>
```

## ResponseCacheLayoutRuleTtl

> Sekunden, die eine Antwort, die das von den Regeln einer Seite gegebene Layout nennt (layout(urlAlias:), Location.layout), höchstens behalten wird:  
> Eine Regeländerung lässt den Cache nicht in jeder Version von explayouts ablaufen. 0: so lange wie jede andere Antwort.  

Standard: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheLayoutRuleTtl=600
*/ ?>
```

## CredentialCacheTtl

> Ein angemeldetes GET einer gespeicherten Abfrage wird ebenfalls am Anfang von index\_rest.php beantwortet, sobald der  
> Kernel sein Token oder seinen Schlüssel geprüft hat: Die Rechte der Anmeldedaten (die Rollen ihres Benutzers) werden so  
> viele Sekunden gemerkt (var/cache/graphql/credentials/) und sofort vergessen, wenn sich ein API-Schlüssel, eine Rolle  
> oder die Rechte eines Benutzers ändern. Ein anders widerrufenes Token liest bis dahin noch die Antworten, die für seine  
> Rechte gecacht sind. 0: Angemeldete Anfragen gehen immer durch den Kernel.  

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
CredentialCacheTtl=60
*/ ?>
```

## CacheTags

> Cache-Tags: Die Antwort einer Abfrage nennt die Purge-Tags dessen, was sie zeigt, so wie der HTTP-Cache des Kernels  
> sie nennt (ez-all, c<Objekt>, ct<Klasse>, s<Sektion>, l<Ort>, pl<übergeordneter Ort>, p<Knoten des Pfads>, dq für die  
> Suche), durch Leerzeichen getrennt, im Header X-Exponential-Cache-Tags, damit ein Client (das TypeScript-SDK, ein  
> Next.js-Frontend, ein CDN-Worker) seinen eigenen Cache markieren und ihn bei den Ereignissen der API leeren kann. Nennt  
> httpcache.ini \[HttpCacheSettings\] TagHeader einen Header für einen purgenden Proxy davor (xkey, Surrogate-Key,  
> Cache-Tag), gehen dieselben Tags auch dorthin. Eine Mutation nennt keine. enabled (der Standard) oder disabled.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
CacheTags=enabled
*/ ?>
```

## RateLimit

> Ratenbegrenzung: die Anfragen, die ein angemeldeter Benutzer oder ein persönlicher API-Schlüssel (RateLimit) oder  
> eine IP-Adresse anonymer Anfragen (RateLimitAnonymous) in RateLimitWindow Sekunden senden darf; 0: keine Grenze. Eine  
> Anfrage über ihrer Grenze wird mit 429, RATE\_LIMITED und Retry-After beantwortet; jede Antwort trägt  
> X-RateLimit-Limit, X-RateLimit-Remaining und X-RateLimit-Reset. Gezählt in var/cache/graphql/rate/, von jedem Worker  
> des Webservers gleich. Die Konsole ist nicht begrenzt.  

Standard: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimit=600
*/ ?>
```

## RateLimitAnonymous

Standard: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitAnonymous=120
*/ ?>
```

## RateLimitWindow

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitWindow=60
*/ ?>
```

## RateLimitPublicKey

> Die Anfragen, die ein öffentlicher Leseschlüssel (exp:graphql:keys --create --public) in RateLimitWindow Sekunden  
> senden darf: Er bedient jeden Besucher eines Frontends und hat deshalb eine eigene Grenze; 0: keine Grenze.  

Standard: `3000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitPublicKey=3000
*/ ?>
```

## SchemaExtensionList

> Schema-Erweiterungen: Klassen, die expGraphQLSchemaExtension implementieren und Root-Abfragen, Felder von Location und die  
> Typen ihrer Datentypen hinzufügen; jede antwortet nur dort, wo sie verfügbar ist (ihre Erweiterung aktiv). Der Kernel liefert die  
> von eztags (die Root-Abfragen tag und tags, die eztags-Felder als \[Tag\]), die von explayouts (die Root-Abfrage  
> layout, Location.layout) und die der Migrationen (die schreibgeschützten Root-Abfragen migrationStatus, migrations,  
> migrationRuns und migrationRun, für Benutzer mit migration/read). Eine Erweiterung fügt ihre eigene in ihrer  
> settings/graphql.ini.append.php hinzu. Eine Schema-Erweiterung, die auch expGraphQLEventExtension implementiert, registriert Ereignis-  
> arten ihres Pakets für das Ereignisjournal (\[GraphQLEvents\]); exp:graphql:status listet sie.  
> Was die Benutzerseiten eines aus der API gezeichneten Designs brauchen (Anmeldung, Profil), nur am Sitzungs-Endpunkt.  
> Die Operationen der Funktionsgruppen (rest.ini \[ApiOperationSettings\]); nur verfügbar, wenn eine Gruppe eingeschaltet ist.  

Standard: eine Liste mit 5: `expGraphQLTagsExtension`, `expGraphQLLayoutsExtension`, `expGraphQLAccountFormsExtension`, `expApiOperationGraphQLExtension`, `expMigrationGraphQLExtension`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "SchemaExtensionList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SchemaExtensionList[]
SchemaExtensionList[]=expGraphQLTagsExtension
SchemaExtensionList[]=expGraphQLLayoutsExtension
SchemaExtensionList[]=expGraphQLAccountFormsExtension
SchemaExtensionList[]=expApiOperationGraphQLExtension
SchemaExtensionList[]=expMigrationGraphQLExtension
*/ ?>
```

## ImageAliasList

> Bildaliase (settings/image.ini), die das Feld variations liefert, wenn die Abfrage keine nennt; url(alias:)  
> nimmt jeden Alias aus image.ini.  

Standard: eine Liste mit 3: `small`, `medium`, `large`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "ImageAliasList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ImageAliasList[]
ImageAliasList[]=small
ImageAliasList[]=medium
ImageAliasList[]=large
*/ ?>
```

## MutationsEnabled

> Mutationen (createContent, updateContent, translateContent, publishDraft, deleteContent, moveContent, hideContent,  
> revealContent, addLocation, uploadImage, uploadFromUrl, createPreviewToken): enabled (der Standard) oder disabled.  
> Sie werden zusammen mit dem Endpunkt eingeschaltet (Enabled oben). Enabled: Jede Mutation prüft die Richtlinien des  
> Benutzers an dem Inhalt, den sie ändert, führt die Operationen des Kernels aus (samt den Workflows von content/publish,  
> content/move ...), wird im Audit aufgezeichnet (content.graphql.mutation) und lässt den Antwort-Cache verfallen. Eine  
> Mutation wird nur mit POST gesendet, von einem angemeldeten Benutzer (AnonymousMutations unten); mit einem persönlichen  
> API-Schlüssel braucht sie den Bereich graphql:write; mit der Sitzung der Weboberfläche braucht sie das Formular-Token  
> (Header X-CSRF-Token). Disabled: Das Schema hat keinen Typ Mutation, und eine Mutation wird mit DISABLED abgelehnt. Für  
> eine API, die nur liest, schalten Sie sie je Siteaccess aus  
> (./console exp:graphql:disable --siteaccess=<name> --mutations).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MutationsEnabled=enabled
*/ ?>
```

## AnonymousMutations

> Mutationen anonymer Anfragen (sie laufen mit den Richtlinien der Rolle Anonymous): disabled (der Standard) lehnt  
> sie mit FORBIDDEN ab; enabled lässt sie zu den Richtlinienprüfungen durch (ein Gästebuch, ein Formular, das Inhalte anlegt).  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AnonymousMutations=disabled
*/ ?>
```

## DraftEditing

> Die Entwürfe eines Redakteurs (6.0.15): enabled nimmt die Mutationen updateDraft (Felder in einen eigenen Entwurf  
> geschrieben, dieselbe Version) und discardDraft (ein Entwurf entfernt) ins Schema auf; disabled (der Standard) lässt sie  
> weg. Content.currentVersion und publishDraft(expectedVersion:), das mit CONFLICT antwortet, wenn inzwischen eine andere  
> Version veröffentlicht wurde, gibt es in beiden Fällen. Braucht MutationsEnabled=enabled. Einschalten mit  
> ./console exp:graphql:enable --draft-editing \[--siteaccess=<name>\] --apply.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
DraftEditing=disabled
*/ ?>
```

## LayoutEditor

> Der Layout-Editor von Exponential Layouts in der API (6.0.15; explayouts und explayouts\_core aktiv): enabled nimmt  
> die Abfragen layoutDraft und layoutPreview, die Mutationen createLayoutDraft, updateLayoutBlock, publishLayout,  
> discardLayoutDraft und createLayoutPreviewToken (jede braucht die Richtlinie explayouts\_ui\_api/edit) und die  
> Ereignisart layout.publish auf; disabled (der Standard) lässt sie alle weg. Ein Veröffentlichen vermerkt layout.publish  
> im Siteaccess, in dem es läuft: Schalten Sie es auch dort ein (in dem der Administration, für den Layout-Editor), oder für  
> jeden Siteaccess. Einschalten mit ./console exp:graphql:enable --layout-editor \[--siteaccess=<name>\] --apply.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
LayoutEditor=disabled
*/ ?>
```

## MaxUploadSize

> Die größte Datei, die eine Mutation annimmt (uploadImage, ein Upload in einem FieldInput, uploadFromUrl), in Bytes oder mit k, M, G.  
> upload\_max\_filesize und post\_max\_size von PHP begrenzen eine Anfrage, bevor sie hier ankommt.  

Standard: `32M`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxUploadSize=32M
*/ ?>
```

## UploadCheckList

> Prüfungen, die jede hochgeladene Datei besteht, bevor sie gespeichert wird: Klassen, die expGraphQLUploadCheck implementieren  
> (ein Virenscanner, ein Filter für Dateitypen). Die erste, die einen Grund nennt, lehnt die Datei ab; eine fehlende Klasse  
> lehnt jede Datei ab. UploadCheckList\[\]=myClamAvUploadCheck  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "UploadCheckList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
UploadCheckList[]
*/ ?>
```

## FileDatatypeList

> Datentypen, deren Wert eine Datei ist, neben ezimage, ezbinaryfile und ezmedia: Ein FieldInput schreibt sie nur mit  
> einem Upload, nie mit einem Wert (ein Pfad in einem Wert könnte jede Datei des Servers importieren).  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "FileDatatypeList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
FileDatatypeList[]
*/ ?>
```

## UploadFromUrlHostList

> Die Hosts, von denen uploadFromUrl Dateien holen darf (nur https, keine Weiterleitungen, höchstens MaxUploadSize). Leer  
> (der Standard): uploadFromUrl ist ausgeschaltet. UploadFromUrlHostList\[\]=images.example.com  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# ein leeres "UploadFromUrlHostList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
UploadFromUrlHostList[]
*/ ?>
```

## PreviewTokenTtl

> Vorschau-Token (createPreviewToken, die Abfrage preview(token:)): die Sekunden, die ein Token gilt, wenn die Mutation  
> nichts angibt, und das Längste, das sie verlangen darf. Die Token sind mit dem geheimen Schlüssel der Installation signiert  
> (EXP\_SECRET\_KEY oder var/secrets/exp\_secret.key); ihn zu rotieren beendet jedes Token.  

Standard: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PreviewTokenTtl=3600
*/ ?>
```

## MaxPreviewTokenTtl

Standard: `86400`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxPreviewTokenTtl=86400
*/ ?>
```

## Subscriptions

> Subscriptions (subscription { contentPublished(classes: \["article"\]) { objectId content { name } } }): enabled (der  
> Standard) oder disabled. Sie kommen mit dem Endpunkt, unter /api/graphql/subscribe: ein Event-Stream (SSE, das  
> Protokoll graphql-sse) mit PHP-FPM und mit Velocity und ein WebSocket (graphql-transport-ws) über Velocity. Jedes  
> Ereignis wird nur gesendet, wenn der Abonnent seinen Inhalt lesen darf (die Rechte dieses Moments). Ein Stream hält  
> einen PHP-Prozess (oder Velocity-Worker), solange er offen ist, aber nie eine Datenbankverbindung: Er folgt dem  
> Ereignisjournal (\[GraphQLEvents\]) und öffnet für jedes Ereignis, das er sendet, eine Verbindung. Disabled: Das Schema  
> hat keinen Typ Subscription, und /subscribe antwortet mit 404 und DISABLED.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Subscriptions=enabled
*/ ?>
```

## AnonymousSubscriptions

> Subscriptions anonymer Anfragen: disabled (der Standard) lehnt sie mit FORBIDDEN ab; enabled lässt einen Besucher  
> abonnieren (eine Live-Seite), innerhalb von MaxSubscriptionsPerAddress und den Rechten der Rolle Anonymous.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AnonymousSubscriptions=disabled
*/ ?>
```

## MaxSubscriptions

> Die meisten gleichzeitig offenen Subscriptions in der Installation, für einen angemeldeten Benutzer und von einer  
> IP-Adresse; über einer Grenze wird eine Subscription mit SUBSCRIPTION\_LIMIT (HTTP 429) abgelehnt. 0: keine Grenze.  
> Jeder offene Stream hält einen Prozess: Halten Sie MaxSubscriptions unter dem, was der Pool von PHP-FPM  
> (pm.max\_children) oder StreamShare von Velocity für Seiten übrig lässt.  

Standard: `200`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptions=200
*/ ?>
```

## MaxSubscriptionsPerUser

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptionsPerUser=5
*/ ?>
```

## MaxSubscriptionsPerAddress

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptionsPerAddress=10
*/ ?>
```

## SubscriptionHeartbeat

> Sekunden zwischen zwei Keep-alive-Kommentaren eines Streams; sie halten Proxys davon ab, ihn zu schließen, und finden Clients, die gegangen sind.  

Standard: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionHeartbeat=15
*/ ?>
```

## SubscriptionMaxDuration

> Sekunden, die ein Stream offen bleibt; dann endet er, und der Client öffnet ihn mit Last-Event-ID wieder, ohne ein  
> Ereignis zu verpassen, das das Journal noch hat (EventSource- und graphql-sse-Clients tun das selbst, die  
> WebSocket-Brücke von Velocity auch). Halten Sie den Wert unter StreamTimeout von Velocity (standardmäßig 300);  
> max\_execution\_time von PHP wird darauf angehoben.  

Standard: `280`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionMaxDuration=280
*/ ?>
```

## SubscriptionIdleTimeout

> Sekunden, die ein Stream ohne gesendetes Ereignis bleiben darf, bevor er auf dieselbe Weise endet; 0 (der Standard):  
> nur SubscriptionMaxDuration beendet ihn.  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionIdleTimeout=0
*/ ?>
```

## SubscriptionPollInterval

> Millisekunden zwischen zwei Blicken in das Journal, solange nichts geschieht.  

Standard: `500`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionPollInterval=500
*/ ?>
```

## Debug

> enabled oder disabled (der Standard). Eingeschaltet: Ein Fehler trägt die PHP-Exception und ihren Trace in  
> extensions.debug. Nur für einen Entwicklungs-Siteaccess: Ein Trace verrät jedem, der fragt, Pfade und Code.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Debug=disabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von graphql.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/graphql.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
