# Multi-site

**What this is.** The feature set `sites` ([Feature sets](feature-sets.md)) tells a front end which siteaccesses an
installation has and how they are set up, through the API contract: languages, root node, design, address, and a
reviewed set of settings. A front end serving several sites or languages builds its routing and language switcher from
it instead of copying settings.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `sites.list` | `GET /api/content/v1/sites/sites` | `sitesList` | the siteaccesses the requester may see, and the one the request reached |
| `sites.site` | `GET /api/content/v1/sites/sites/{name}` | `sitesSite` | one: locale, `SiteLanguageList[]` in fallback order, root node, design, address (`siteaccess_url()`), `requireLogin` |
| `sites.config` | `GET /api/content/v1/sites/sites/{name}/config` | `sitesConfig` | the settings of `[SitesApiSettings] ExposedSettingList[]` as that siteaccess sees them |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=sites

[SitesApiSettings]
PublicSiteAccessList[]=eng
PublicSiteAccessList[]=ger
```

## Who sees which siteaccess

- A request without `setup/system_info` (anonymous, a public read key, an editor) sees the siteaccess it reached and
  those of `PublicSiteAccessList[]` (none by default). Any other name answers 404, as if it did not exist.
- A request with `setup/system_info` that is not public sees every siteaccess of `AvailableSiteAccessList[]`,
  administrations included.

## Settings

`ExposedSettingList[]` names settings as `<file>/<group>/<name>`. The shipped list: `site.ini/SiteSettings/SiteName`,
`site.ini/RegionalSettings/Locale`, `site.ini/RegionalSettings/SiteLanguageList`, `content.ini/NodeSettings/RootNode`,
`image.ini/AliasSettings/AliasList`, `rest.ini/ApiOperationSettings/EnabledSetList`, `rest.ini/CorsSettings/AllowedOrigins`.
**A name of a database, mail, password, secret, key, token, salt, server, user or port is never answered**, even when a
site lists it: the allowlist cannot open them. Each value is read with the settings of that siteaccess (its override,
its siteaccess folder, its extensions).

```bash
curl -s https://www.example.com/api/content/v1/sites/sites/bold_ger/config
```

```json
{"name":"bold_ger","settings":[{"file":"site.ini","group":"SiteSettings","name":"SiteName","value":"Bold Agency"},
 {"file":"site.ini","group":"RegionalSettings","name":"Locale","value":"ger-DE"},
 {"file":"site.ini","group":"RegionalSettings","name":"SiteLanguageList","value":["ger-DE","eng-US"]}]}
```

```graphql
{ sitesList { current items { name locale languages url rootNodeId } } }
```

## Errors

| HTTP | `code` | When |
|---|---|---|
| 404 | `not_found` | a siteaccess the requester may not see, or the set is off |

## Next in this set

Domains from Katalyst and ezurlmultisite (`sites.domains`).

## Tests

`tests/tests/kernel/classes/api/expApiSiteOperationsTest.php`: descriptors, which siteaccesses a requester sees, an
allowlist that never opens secrets, every shipped entry allowed.

## Related pages

- [Languages (i18n)](i18n.md)
- [Feature sets: operations on the contract](feature-sets.md)
