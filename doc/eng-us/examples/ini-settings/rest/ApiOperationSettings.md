---
title: rest.ini [ApiOperationSettings]
audience: developer, admin
category: examples
summary: "The settings of [ApiOperationSettings] in rest.ini: ProviderList, EnabledSetList, ValidateAnswers"
keywords: rest.ini, ApiOperationSettings, INI, setting, ProviderList, EnabledSetList, ValidateAnswers
type: generated
generated: exp:help:examples
---
# rest.ini [ApiOperationSettings]

The block `[ApiOperationSettings]` of `settings/rest.ini`, with 3 setting(s).

Never edit `settings/rest.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/rest.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in an extension (read when the extension is active).

## ProviderList

> The feature sets of the API contract (doc/eng-us/headless/feature-sets.md): operations that the kernel and extensions  
> add to the content API beside the content classes. Every operation is a route /api/content/v1/<set>/..., a root  
> field of the GraphQL API, part of the OpenAPI document, the SDL and the schema hash. They answer only where the  
> content API is on (\[ContentApiSettings\] Enabled) and only for the sets switched on here.  
>
> The classes implementing expApiOperationProvider; an extension appends its own in settings/rest.ini.append.php.  
> the set services: the ezjscore server functions of \[EzjscoreBridgeSettings\] ExposedFunctionList\[\]  
> the set health: live, ready and status of the installation, for monitors (doc/eng-us/headless/health-and-status.md)  
> the set tron: tron's tool catalogue with JSON Schemas and hashes, where the tron extension is installed  
> (doc/eng-us/headless/tron-tools.md)  
> the set search: hits with highlights, sort and facets, type-ahead, top phrases (doc/eng-us/headless/search.md)  
> the set media: the image alias catalogue, srcset and focal point of an image field, file metadata  
> (doc/eng-us/headless/media.md)  
> the set i18n: the fallback order of the siteaccess, the translations of an item, coverage (doc/eng-us/headless/i18n.md)  
> the set seo: resolve an address as the site does, alternates per language, sitemap entries, redirects  
> (doc/eng-us/headless/seo-and-routing.md)  
> the set view: the location, view mode, template override and view parameters of an address, as the site's design  
> renders it (doc/eng-us/headless/view-resolve.md)  
> the set webhooks: end points, the delivery log, test pings, event kinds (doc/eng-us/headless/webhooks-api.md)  
> the set account: who am I, profile and picture, e-mail address, password, sessions, preferences opened by  
> \[AccountApiSettings\], the own API keys, data export and deletion requests (doc/eng-us/headless/accounts.md)  
> the set sites: the siteaccesses a requester may see, reviewed settings (doc/eng-us/headless/multi-site.md)  
> the sets audit and analytics: the audit log as the console reads it; view counts and publishing activity  
> (doc/eng-us/headless/analytics-and-audit.md)  
> the set bulk: the content jobs (subtree remove, copy, move, hide, section, state, locations) planned, started,  
> followed and cancelled (doc/eng-us/headless/bulk-and-jobs.md)  
> the set events: the event journal as a paged feed after a cursor, as the requester may read it  
> (doc/eng-us/headless/events-feed.md)  
> the set forms: the fields and JSON Schema of an information collection form, submitting it, its submissions  
> (doc/eng-us/headless/forms.md)  
> the set commerce: products with prices and options, the customer's own orders, the basket, checkout and the wish  
> list (doc/eng-us/headless/commerce.md)  
> the set access: what the requester may do per node and per module function (doc/eng-us/headless/access.md)  
> the set navigation: menus and the breadcrumb (doc/eng-us/headless/navigation.md)  
> the set objects: relations both ways, states, sections and the trash (doc/eng-us/headless/objects.md)  
> the set cache: the state of the HTTP caches and purging them by cache tag (doc/eng-us/headless/cache.md)  
> the set mailpreferences: a person's e-mail preferences and consent (doc/eng-us/headless/mail-preferences.md)  
> the set bookmarks: the signed-in user's bookmarks of content and their folders (doc/eng-us/headless/bookmarks.md)  
> the set community: comments, reviews with stars, poll results (doc/eng-us/headless/community.md)  
> the set feeds: the RSS exports as JSON Feed 1.1 (doc/eng-us/headless/feeds.md)  
> the set migration: the state of the migrations, the GraphQL fields migrationStatus, migrations, migrationRuns and  
> migrationRun taken over unchanged (doc/eng-us/headless/bulk-and-jobs.md)  
> the set export: content as PDF, a background job with a signed download (doc/eng-us/headless/pdf-export.md)  
> the set editorial: versions, drafts, differences, the schedule, the collaboration inbox and approvals  
> (doc/eng-us/headless/versions-and-editorial.md)  
> the set notifications: the requester's user notifications (doc/eng-us/headless/notifications.md)  
> the set links: the external links of the content, broken or not, and where they are used (url/\*; doc/eng-us/headless/links.md)  
> the set roles: roles with their policies and limitations, and to whom each is assigned; read only (role/\*;  
> doc/eng-us/headless/roles.md)  
> the set urlaliases: the generated and custom aliases of a node and the URL wildcards, read and managed as the URL  
> alias pages do (content/urltranslator; doc/eng-us/headless/url-aliases.md)  
> the set contentclasses: the class definitions as the class pages show them: groups, patterns, default sort,  
> translations, object counts, every attribute definition; read only (class/\*; doc/eng-us/headless/content-classes.md)  
> the set users: the directory of user accounts for administrators, as the page Check user accounts lists them: state,  
> last sign-in, groups, roles and role assignments, the user groups; read only (user/hygiene; e-mail addresses only with  
> role/assign; doc/eng-us/headless/users.md)  
> the set workflows: workflows with their events and triggers, the workflow processes and what each waits for, cancel  
> a waiting one (workflow/\*, triggers trigger/\*; doc/eng-us/headless/workflows.md)  
> the set collaboration: the requester's collaboration groups, the items in them with state and read state, one item  
> with its participants and messages; groups managed, items filed, messages added, items marked read as the  
> collaboration pages do (collaboration/\*; doc/eng-us/headless/collaboration.md)  

Default: a list of 36: `expApiEzjscoreBridge`, `expApiHealthOperations`, `expApiTronOperations`, `expApiSearchOperations`, `expApiMediaOperations`, `expApiI18nOperations`, `expApiSeoOperations`, `expApiViewOperations`, `expApiWebhookOperations`, `expApiAccountOperations`, `expApiSiteOperations`, `expApiAuditOperations` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
# an empty "ProviderList[]" first replaces the shipped list; without it the items are added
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
# ... 16 more in the shipped file
*/ ?>
```

## EnabledSetList

> The sets switched on, by name (none by default: every set is off). The set operations (the list of what a request  
> may call, /api/content/v1/operations) comes with the first one. Example: EnabledSetList\[\]=health  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
# an empty "EnabledSetList[]" first replaces the shipped list; without it the items are added
EnabledSetList[]
*/ ?>
```

## ValidateAnswers

> enabled: check every answer against the output schema of its operation and answer 500 contract\_violation when it  
> does not fit (for development and tests; costs time). disabled (the default): answers are not checked.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ApiOperationSettings]
ValidateAnswers=disabled
*/ ?>
```

## Related

- [All blocks of rest.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/rest.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
