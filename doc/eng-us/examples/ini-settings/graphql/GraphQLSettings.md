---
title: graphql.ini [GraphQLSettings]
audience: developer, admin
category: examples
summary: "The settings of [GraphQLSettings] in graphql.ini: Enabled, SiteAccessList, LibraryPath, NamingStyle, ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList ..."
keywords: graphql.ini, GraphQLSettings, INI, setting, Enabled, SiteAccessList, LibraryPath, NamingStyle, ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList, DeprecatedFieldList, AnonymousHiddenDatatypeList, AnonymousAllowedFieldList, Introspection, MaxDepth, MaxComplexity, MaxListLimit, DefaultListLimit, PersistedQueries, AutomaticPersistedQueries, MaxPersistedQueries, PersistedQueriesOnly, PersistedQueryDirectoryList, MaxQueryLength, ResponseCache, ResponseCacheTtl, ResponseCacheSharedDirectory, ResponseCacheLayoutRuleTtl, CredentialCacheTtl, CacheTags, RateLimit, RateLimitAnonymous
type: generated
generated: exp:help:examples
---
# graphql.ini [GraphQLSettings]

The block `[GraphQLSettings]` of `settings/graphql.ini`, with 54 setting(s).

Never edit `settings/graphql.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/graphql.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/graphql.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/graphql.ini.append.php` in an extension (read when the extension is active).

## Enabled

> enabled (the default) or disabled. On in every siteaccess of SiteAccessList\[\] (empty: every siteaccess), with the  
> content REST API (rest.ini \[ContentApiSettings\] Enabled=graphql) and the contract documents. Switch it off for every  
> siteaccess in settings/override or for one in settings/siteaccess/<siteaccess>/graphql.ini.append.php (or with  
> ./console exp:graphql:disable). Disabled: /api/graphql, the session end point graphql/query, the content API and the  
> contract documents answer 404, nothing else changes.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Enabled=enabled
*/ ?>
```

## SiteAccessList

> The siteaccesses that answer when Enabled=enabled; empty: every siteaccess. A request is answered by the  
> siteaccess it matches (host, path or the X-Siteaccess header, as every REST request).  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "SiteAccessList[]" first replaces the shipped list; without it the items are added
SiteAccessList[]
*/ ?>
```

## LibraryPath

> Where webonyx/graphql-php 15 is loaded from when the installation's Composer autoload has no GraphQL\\GraphQL: a  
> directory with vendor/autoload.php (a Composer directory that requires webonyx/graphql-php), or the package  
> itself (the directory holding src/GraphQL.php). Relative to the installation root, or absolute. The environment  
> variable GRAPHQL\_LIBRARY\_PATH is read the same way when this is empty.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
LibraryPath=
*/ ?>
```

## NamingStyle

> How content classes and their attributes are named in the schema:  
>   identifier  (the default) as in the administration: the class ng\_article is the type ng\_article, its attribute  
>               short\_title the field short\_title  
>   pascal      types in PascalCase (NgArticle), fields in camelCase (shortTitle)  
>   map         as identifier, but the names of \[GraphQLNaming\] TypeNames\[\] and FieldNames\[\] win  
> A name that is not a valid GraphQL name (a digit first, a dash) has every other character replaced by \_ and a \_  
> in front when it starts with a digit. An attribute named like a field every content has (id, name, children ...)  
> gets the suffix \_field (name\_field).  

Default: `identifier`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
NamingStyle=identifier
*/ ?>
```

## ClassList

> The classes the schema shows. Empty: every class except those of ExcludedClassList\[\]. Policies always apply:  
> a class in the schema is still read only by who may read its objects.  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "ClassList[]" first replaces the shipped list; without it the items are added
ClassList[]
*/ ?>
```

## ExcludedClassList

> Never in the schema (unless ClassList\[\] names them): the user accounts, the user groups and the classes of  
> settings.  

Default: a list of 4: `user`, `user_group`, `common_ini_settings`, `template_look`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "ExcludedClassList[]" first replaces the shipped list; without it the items are added
ExcludedClassList[]
ExcludedClassList[]=user
ExcludedClassList[]=user_group
ExcludedClassList[]=common_ini_settings
ExcludedClassList[]=template_look
*/ ?>
```

## HiddenFieldList

> Attributes never in the schema, <class>/<attribute> or \*/<attribute> for every class. By default the addresses the  
> forms of the standard classes send their mail to (recipient) and the sender's address they collect.  

Default: a list of 12: `feedback_form/recipient`, `feedback_form/email`, `ng_feedback_form/recipient`, `ng_contact_form/recipient`, `ng_contact_form/sender_email`, `ng_job_application_form/recipient`, `ng_job_application_form/sender_email`, `ng_lead_form/recipient`, `ng_lead_form/sender_email`, `cjw_feedback_form/recipient`, `cjw_feedback_form/recipients_cc`, `cjw_feedback_form/recipients_bcc`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "HiddenFieldList[]" first replaces the shipped list; without it the items are added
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

> Datatypes never in the schema: the user account (login, e-mail, password hash), the password field and the  
> second sign-in step of sevenx\_authentication\_2fa (whether it is on, and its stored secret and recovery data).  

Default: a list of 3: `ezuser`, `ezpassword`, `sevenxauthentication2fa`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "HiddenDatatypeList[]" first replaces the shipped list; without it the items are added
HiddenDatatypeList[]
HiddenDatatypeList[]=ezuser
HiddenDatatypeList[]=ezpassword
HiddenDatatypeList[]=sevenxauthentication2fa
*/ ?>
```

## DeprecatedFieldList

> Fields on their way out, <class>/<attribute>=<reason> or \*/<attribute>=<reason>: still served, marked @deprecated in  
> the GraphQL schema and deprecated: true in the OpenAPI document of the content API, so clients move off them before the  
> attribute is removed in a later release (./console exp:api:contract:check refuses a removal that was not deprecated).  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "DeprecatedFieldList[]" first replaces the shipped list; without it the items are added
DeprecatedFieldList[]
*/ ?>
```

## AnonymousHiddenDatatypeList

> Datatypes that anonymous requests never read: the field is in the schema, but reads as null (an empty list for a  
> list field) unless the request is signed in (a token, a personal API key, a session or the console). By default  
> every e-mail address (ezemail). AnonymousHiddenDatatypeList\[\] alone (an empty list) lets anonymous requests read  
> them all again.  

Default: a list of 1: `ezemail`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "AnonymousHiddenDatatypeList[]" first replaces the shipped list; without it the items are added
AnonymousHiddenDatatypeList[]
AnonymousHiddenDatatypeList[]=ezemail
*/ ?>
```

## AnonymousAllowedFieldList

> The attributes of those datatypes that anonymous requests may read all the same: an address that is meant to be  
> public (a contact address on a page). <class>/<attribute> or \*/<attribute> for every class.  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "AnonymousAllowedFieldList[]" first replaces the shipped list; without it the items are added
AnonymousAllowedFieldList[]
*/ ?>
```

## Introspection

> Introspection (the schema read by a client, as the playground does), and with rest.ini \[ContentApiSettings\]  
> SchemaAccess=graphql the OpenAPI document and the SDL. Every requester gets only the classes and fields it may read;  
> a public request (anonymous, a public read key) never the classes of ExcludedClassList\[\]:  
>   enabled    (the default) for every request: anonymous requests read the public contract  
>   signed-in  for a request signed in by a token, a personal API key or a session; refused for anonymous requests  
>   disabled   for none (the console commands still print the schema)  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Introspection=enabled
*/ ?>
```

## MaxDepth

> The deepest nesting of fields a query may have, and the highest complexity (every field counts 1, a list field  
> counts its limit or first argument times the fields below it). A query over the limit is refused before it runs  
> (extensions.code DEPTH\_LIMIT or COMPLEXITY\_LIMIT).  

Default: `12`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxDepth=12
*/ ?>
```

## MaxComplexity

Default: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxComplexity=1000
*/ ?>
```

## MaxListLimit

> The most items one list field returns (limit, first); a bigger value is lowered to it.  

Default: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxListLimit=100
*/ ?>
```

## DefaultListLimit

> The items a list field returns when the query does not say.  

Default: `25`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
DefaultListLimit=25
*/ ?>
```

## PersistedQueries

> Persisted queries: queries stored on the server (var/<site>/graphql/persisted/) and called by a name  
> (GET /api/graphql?id=articles) or by their SHA-256 (Apollo's extensions.persistedQuery.sha256Hash). Stored with  
> ./console exp:graphql:persist <file or directory> --apply. enabled (the default) or disabled.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PersistedQueries=enabled
*/ ?>
```

## AutomaticPersistedQueries

> Who may store a query by sending its text with its SHA-256 (Apollo's automatic persisted queries):  
>   signed-in  (the default) a request signed in by a token, a personal API key or a session  
>   enabled    every request, the anonymous one too (at most MaxPersistedQueries are stored)  
>   disabled   nobody; queries are stored with exp:graphql:persist only  
> A query that may not be stored still runs, as an ad-hoc query.  

Default: `signed-in`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AutomaticPersistedQueries=signed-in
*/ ?>
```

## MaxPersistedQueries

> The most queries the store holds before an automatic persisted query is no longer stored (exp:graphql:persist  
> stores regardless).  

Default: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxPersistedQueries=1000
*/ ?>
```

## PersistedQueriesOnly

> Only persisted queries are run at /api/graphql (an ad-hoc query is refused with PERSISTED\_QUERY\_REQUIRED):  
>   disabled   (the default) any query  
>   anonymous  anonymous requests may run persisted queries only, signed-in ones any query  
>   enabled    every request to /api/graphql runs persisted queries only  
> The session end point (the playground of Setup > GraphQL) and the console always run any query.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PersistedQueriesOnly=disabled
*/ ?>
```

## PersistedQueryDirectoryList

> Directories of persisted queries shipped with the code: every <name>.graphql file is the persisted query <name>,  
> read only (exp:graphql:persist --list shows them). Relative to the installation root, or absolute; an extension  
> adds its own directory in its settings/graphql.ini.append.php.  
> PersistedQueryDirectoryList\[\]=extension/myfrontend/graphql  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "PersistedQueryDirectoryList[]" first replaces the shipped list; without it the items are added
PersistedQueryDirectoryList[]
*/ ?>
```

## MaxQueryLength

> The longest query text accepted, in bytes.  

Default: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxQueryLength=100000
*/ ?>
```

## ResponseCache

> The response cache: the answers of persisted queries, kept per siteaccess, schema, user rights (roles and their  
> limitations, as the view cache), variables and address, in var/cache/graphql/responses/. An anonymous GET of a  
> persisted query is answered from it at the start of index\_rest.php, before the settings and the database. Every  
> answer is expired when content is published (whenever view caches are cleared), when a class changes, when  
> persisted queries are stored or removed, and by ezcache --clear-id=graphql (also --clear-tag=ini and content).  
> Ad-hoc queries are never kept. enabled (the default) or disabled.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCache=enabled
*/ ?>
```

## ResponseCacheTtl

> Seconds an answer is kept at most, also without a publish; 0: until it is expired.  

Default: `86400`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheTtl=86400
*/ ?>
```

## ResponseCacheSharedDirectory

> A directory every node of a cluster shares (a shared disk, e.g. the DFS mount), for the time of the last expiry:  
> the answers stay on each node, but a publish, a class change or a cache clear on one node expires them on all. Empty  
> (the default): each node expires its own answers only, which is right for one node. Absolute, or relative to the  
> installation root. When the directory cannot be reached, no kept answer is used until it can.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheSharedDirectory=
*/ ?>
```

## ResponseCacheLayoutRuleTtl

> Seconds an answer that names the layout the rules give a page (layout(urlAlias:), Location.layout) is kept at most:  
> a rule change does not expire the cache in every version of explayouts. 0: as long as any other answer.  

Default: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
ResponseCacheLayoutRuleTtl=600
*/ ?>
```

## CredentialCacheTtl

> A signed-in GET of a persisted query is answered at the start of index\_rest.php too, once the kernel has checked its  
> token or key: the rights of the credentials (their user's roles) are remembered this many seconds  
> (var/cache/graphql/credentials/), and forgotten at once when an API key, a role or a user's rights change. A token  
> revoked otherwise still reads the answers cached for its rights until then. 0: signed-in requests always go  
> through the kernel.  

Default: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
CredentialCacheTtl=60
*/ ?>
```

## CacheTags

> Cache tags: the answer of a query names the purge tags of what it shows, as the kernel's HTTP cache names them  
> (ez-all, c<object>, ct<class>, s<section>, l<location>, pl<parent location>, p<node of the path>, dq for search),  
> separated by spaces, in the header X-Exponential-Cache-Tags, so a client (the TypeScript SDK, a Next.js front end,  
> a CDN worker) can tag its own cache and purge it on the events of the API. When httpcache.ini \[HttpCacheSettings\]  
> TagHeader names a header for a purging proxy (xkey, Surrogate-Key, Cache-Tag), the same tags go there too. A  
> mutation names none. enabled (the default) or disabled.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
CacheTags=enabled
*/ ?>
```

## RateLimit

> Rate limits: the requests one signed-in user or one personal API key (RateLimit), or one IP address of anonymous  
> requests (RateLimitAnonymous), may send in RateLimitWindow seconds; 0: no limit. A request over its limit is  
> answered 429 with RATE\_LIMITED and Retry-After; every answer carries X-RateLimit-Limit, X-RateLimit-Remaining and  
> X-RateLimit-Reset. Counted in var/cache/graphql/rate/ by every web server worker alike. The console is not limited.  

Default: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimit=600
*/ ?>
```

## RateLimitAnonymous

Default: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitAnonymous=120
*/ ?>
```

## RateLimitWindow

Default: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitWindow=60
*/ ?>
```

## RateLimitPublicKey

> The requests one public read key (exp:graphql:keys --create --public) may send in RateLimitWindow seconds: it  
> serves every visitor of a front end, so it has a limit of its own; 0: no limit.  

Default: `3000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
RateLimitPublicKey=3000
*/ ?>
```

## SchemaExtensionList

> Schema extensions: classes implementing expGraphQLSchemaExtension that add root queries, fields of Location and the  
> types of their datatypes; each answers only where it is available (its extension active). The kernel ships the one  
> of eztags (the root queries tag and tags, the eztags fields as \[Tag\]), the one of explayouts (the root query  
> layout, Location.layout) and the one of the migrations (the read-only root queries migrationStatus, migrations,  
> migrationRuns and migrationRun, for users with migration/read). An extension adds its own in its  
> settings/graphql.ini.append.php. A schema extension that also implements expGraphQLEventExtension registers event  
> kinds of its package for the event journal (\[GraphQLEvents\]); exp:graphql:status lists them.  
> What the user pages of a design drawn from the API need (sign-in, profile), on the session end point only.  
> The operations of the feature sets (rest.ini \[ApiOperationSettings\]); available only when a set is switched on.  

Default: a list of 5: `expGraphQLTagsExtension`, `expGraphQLLayoutsExtension`, `expGraphQLAccountFormsExtension`, `expApiOperationGraphQLExtension`, `expMigrationGraphQLExtension`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "SchemaExtensionList[]" first replaces the shipped list; without it the items are added
SchemaExtensionList[]
SchemaExtensionList[]=expGraphQLTagsExtension
SchemaExtensionList[]=expGraphQLLayoutsExtension
SchemaExtensionList[]=expGraphQLAccountFormsExtension
SchemaExtensionList[]=expApiOperationGraphQLExtension
SchemaExtensionList[]=expMigrationGraphQLExtension
*/ ?>
```

## ImageAliasList

> Image aliases (settings/image.ini) the field variations lists when the query names none; url(alias:) takes any  
> alias of image.ini.  

Default: a list of 3: `small`, `medium`, `large`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "ImageAliasList[]" first replaces the shipped list; without it the items are added
ImageAliasList[]
ImageAliasList[]=small
ImageAliasList[]=medium
ImageAliasList[]=large
*/ ?>
```

## MutationsEnabled

> Mutations (createContent, updateContent, translateContent, publishDraft, deleteContent, moveContent, hideContent,  
> revealContent, addLocation, uploadImage, uploadFromUrl, createPreviewToken): enabled (the default) or disabled.  
> They come on together with the end point (Enabled above). Enabled: each mutation checks the policies of the user on  
> the content it changes, runs the kernel's operations (the workflows of content/publish, content/move ... included),  
> is recorded in the audit (content.graphql.mutation) and expires the response cache. A mutation is sent with POST  
> only, by a signed-in user (AnonymousMutations below); with a personal API key it needs the scope graphql:write; with  
> the session of the web interface it needs the form token (header X-CSRF-Token). Disabled: the schema has no type  
> Mutation and a mutation is refused with DISABLED. For a read-only API, disable it per siteaccess  
> (./console exp:graphql:disable --siteaccess=<name> --mutations).  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MutationsEnabled=enabled
*/ ?>
```

## AnonymousMutations

> Mutations of anonymous requests (they run with the Anonymous role's policies): disabled (the default) refuses  
> them with FORBIDDEN; enabled lets them through to the policy checks (a guest book, a form that creates content).  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AnonymousMutations=disabled
*/ ?>
```

## DraftEditing

> The drafts of one editor (6.0.15): enabled adds the mutations updateDraft (fields written into a draft of the user's  
> own, the same version) and discardDraft (a draft removed) to the schema; disabled (the default) leaves them out.  
> Content.currentVersion and publishDraft(expectedVersion:), which answers CONFLICT when another version was published  
> in between, are there either way. Needs MutationsEnabled=enabled. Switch on with  
> ./console exp:graphql:enable --draft-editing \[--siteaccess=<name>\] --apply.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
DraftEditing=disabled
*/ ?>
```

## LayoutEditor

> The layout editor of Exponential Layouts in the API (6.0.15; explayouts and explayouts\_core active): enabled adds  
> the queries layoutDraft and layoutPreview, the mutations createLayoutDraft, updateLayoutBlock, publishLayout,  
> discardLayoutDraft and createLayoutPreviewToken (each needs the policy explayouts\_ui\_api/edit), and the event kind  
> layout.publish; disabled (the default) leaves them all out. A publish notes layout.publish in the siteaccess it runs  
> in: switch it on there too (the administration's, for the layout editor), or for every siteaccess. Switch on with  
> ./console exp:graphql:enable --layout-editor \[--siteaccess=<name>\] --apply.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
LayoutEditor=disabled
*/ ?>
```

## MaxUploadSize

> The largest file a mutation accepts (uploadImage, a FieldInput upload, uploadFromUrl), in bytes or with k, M, G.  
> PHP's own upload\_max\_filesize and post\_max\_size limit a request before it gets here.  

Default: `32M`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxUploadSize=32M
*/ ?>
```

## UploadCheckList

> Checks every uploaded file passes before it is stored: classes implementing expGraphQLUploadCheck (a virus  
> scanner, a type filter). The first that gives a reason refuses the file; a class that is missing refuses every  
> file. UploadCheckList\[\]=myClamAvUploadCheck  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "UploadCheckList[]" first replaces the shipped list; without it the items are added
UploadCheckList[]
*/ ?>
```

## FileDatatypeList

> Datatypes whose value is a file, besides ezimage, ezbinaryfile and ezmedia: a FieldInput writes them with an  
> upload only, never with a value (a path in a value could import any file of the server).  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "FileDatatypeList[]" first replaces the shipped list; without it the items are added
FileDatatypeList[]
*/ ?>
```

## UploadFromUrlHostList

> The hosts uploadFromUrl may fetch files from (https only, no redirects, at most MaxUploadSize). Empty (the  
> default): uploadFromUrl is switched off. UploadFromUrlHostList\[\]=images.example.com  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
# an empty "UploadFromUrlHostList[]" first replaces the shipped list; without it the items are added
UploadFromUrlHostList[]
*/ ?>
```

## PreviewTokenTtl

> Preview tokens (createPreviewToken, the query preview(token:)): the seconds a token is valid when the mutation  
> does not say, and the longest it may ask for. The tokens are signed with the installation's secret key  
> (EXP\_SECRET\_KEY or var/secrets/exp\_secret.key); rotating it ends every token.  

Default: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
PreviewTokenTtl=3600
*/ ?>
```

## MaxPreviewTokenTtl

Default: `86400`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxPreviewTokenTtl=86400
*/ ?>
```

## Subscriptions

> Subscriptions (subscription { contentPublished(classes: \["article"\]) { objectId content { name } } }): enabled (the  
> default) or disabled. They come on with the end point, at /api/graphql/subscribe: an event stream (SSE, the protocol  
> graphql-sse) with PHP-FPM and with Velocity, and a WebSocket (graphql-transport-ws) through Velocity. Every event is  
> sent only when the subscriber may read its content (the rights of that moment). A stream holds one PHP process (or  
> Velocity worker) while it is open, but never a database connection: it follows the event journal (\[GraphQLEvents\])  
> and opens a connection for each event it sends. Disabled: the schema has no type Subscription and /subscribe answers  
> 404 with DISABLED.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Subscriptions=enabled
*/ ?>
```

## AnonymousSubscriptions

> Subscriptions of anonymous requests: disabled (the default) refuses them with FORBIDDEN; enabled lets a visitor  
> subscribe (a live page), within MaxSubscriptionsPerAddress and the Anonymous role's rights.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
AnonymousSubscriptions=disabled
*/ ?>
```

## MaxSubscriptions

> The most subscriptions open at once on the installation, for one signed-in user, and from one IP address; past a  
> limit a subscription is refused with SUBSCRIPTION\_LIMIT (HTTP 429). 0: no limit. Each open stream holds a process:  
> keep MaxSubscriptions below what PHP-FPM's pool (pm.max\_children) or Velocity's StreamShare leaves for pages.  

Default: `200`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptions=200
*/ ?>
```

## MaxSubscriptionsPerUser

Default: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptionsPerUser=5
*/ ?>
```

## MaxSubscriptionsPerAddress

Default: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
MaxSubscriptionsPerAddress=10
*/ ?>
```

## SubscriptionHeartbeat

> Seconds between two keep-alive comments of a stream; they keep proxies from closing it and find clients that left.  

Default: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionHeartbeat=15
*/ ?>
```

## SubscriptionMaxDuration

> Seconds a stream stays open; then it ends and the client opens it again with Last-Event-ID, missing no event the  
> journal still has (EventSource and graphql-sse clients do so by themselves; Velocity's WebSocket bridge too). Keep it  
> below Velocity's StreamTimeout (300 by default) and PHP's max\_execution\_time is raised to it.  

Default: `280`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionMaxDuration=280
*/ ?>
```

## SubscriptionIdleTimeout

> Seconds a stream may go without sending an event before it ends the same way; 0 (the default): only  
> SubscriptionMaxDuration ends it.  

Default: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionIdleTimeout=0
*/ ?>
```

## SubscriptionPollInterval

> Milliseconds between two looks at the journal while nothing happens.  

Default: `500`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
SubscriptionPollInterval=500
*/ ?>
```

## Debug

> enabled or disabled (the default). Enabled: an error carries the PHP exception and its trace in  
> extensions.debug. Only for a development siteaccess: a trace tells paths and code to whoever asks.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Debug=disabled
*/ ?>
```

## Related

- [All blocks of graphql.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/graphql.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
