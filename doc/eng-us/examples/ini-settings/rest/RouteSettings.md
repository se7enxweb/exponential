---
title: rest.ini [RouteSettings]
audience: developer, admin
category: examples
summary: "The settings of [RouteSettings] in rest.ini: RouteSettingImpl, SkipFilter, OptionalAuthentication"
keywords: rest.ini, RouteSettings, INI, setting, RouteSettingImpl, SkipFilter, OptionalAuthentication
type: generated
generated: exp:help:examples
---
# rest.ini [RouteSettings]

The block `[RouteSettings]` of `settings/rest.ini`, with 3 setting(s).

Never edit `settings/rest.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/rest.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in an extension (read when the extension is active).

## RouteSettingImpl

Default: `ezpRestIniRouteFilter`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[RouteSettings]
RouteSettingImpl=ezpRestIniRouteFilter
*/ ?>
```

## SkipFilter

> Pattern for the skip filter  
> SkipFilter\[\]=controller\_action;version  
> If the version component is not listed version "1" is assumed.  
> OpenID Connect: discovery and the signing keys are public; userinfo and token revocation check the token or the  
> client themselves, with the errors of RFC 6750 and RFC 6749  

Default: a list of 9: `ezpRestErrorController_show`, `ezpRestAuthController_basicAuth`, `ezpRestAuthController_oauthRequired`, `ezpRestOauthTokenController_handleRequest`, `expOAuthMetadataController_metadata`, `expOAuthMetadataController_openidConfiguration`, `expOAuthMetadataController_jwks`, `expOAuthUserInfoController_userInfo`, `ezpRestOauthTokenController_revoke`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[RouteSettings]
# an empty "SkipFilter[]" first replaces the shipped list; without it the items are added
SkipFilter[]
SkipFilter[]=ezpRestErrorController_show
SkipFilter[]=ezpRestAuthController_basicAuth
SkipFilter[]=ezpRestAuthController_oauthRequired
SkipFilter[]=ezpRestOauthTokenController_handleRequest
SkipFilter[]=expOAuthMetadataController_metadata
SkipFilter[]=expOAuthMetadataController_openidConfiguration
SkipFilter[]=expOAuthMetadataController_jwks
SkipFilter[]=expOAuthUserInfoController_userInfo
SkipFilter[]=ezpRestOauthTokenController_revoke
*/ ?>
```

## OptionalAuthentication

> Routes authenticated only when the request presents credentials (an Authorization header, or a token or key  
> parameter); without any they run as the anonymous user (or \[Authentication\] DefaultUserID). controller\_action.  
> A request with a wrong or expired token is refused as on every other route, never run as anonymous.  
> the operations of the feature sets: each operation's policy decides (public, user or a module/function)  
> the file of an export of the API set bulk: its signed address is the permission (bulkContentJobsDownload)  
> the file of a signed upload of the API set media: its signed address is the permission (mediaUploadSign)  

Default: a list of 17: `expGraphQLRestController_query`, `expGraphQLRestController_subscribe`, `expContentApiRestController_version`, `expContentApiRestController_openapi`, `expContentApiRestController_classes`, `expContentApiRestController_class`, `expContentApiRestController_classItems`, `expContentApiRestController_content`, `expContentApiRestController_contentByRemoteId`, `expContentApiRestController_location`, `expContentApiRestController_children`, `expContentApiRestController_resolve` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[RouteSettings]
# an empty "OptionalAuthentication[]" first replaces the shipped list; without it the items are added
OptionalAuthentication[]
OptionalAuthentication[]=expGraphQLRestController_query
OptionalAuthentication[]=expGraphQLRestController_subscribe
OptionalAuthentication[]=expContentApiRestController_version
OptionalAuthentication[]=expContentApiRestController_openapi
OptionalAuthentication[]=expContentApiRestController_classes
OptionalAuthentication[]=expContentApiRestController_class
OptionalAuthentication[]=expContentApiRestController_classItems
OptionalAuthentication[]=expContentApiRestController_content
OptionalAuthentication[]=expContentApiRestController_contentByRemoteId
OptionalAuthentication[]=expContentApiRestController_location
OptionalAuthentication[]=expContentApiRestController_children
OptionalAuthentication[]=expContentApiRestController_resolve
OptionalAuthentication[]=expContentApiRestController_search
OptionalAuthentication[]=expContentApiRestController_sdl
OptionalAuthentication[]=expApiOperationRestController_operation
OptionalAuthentication[]=expApiOperationRestController_exportFile
OptionalAuthentication[]=expApiOperationRestController_uploadFile
*/ ?>
```

## Related

- [All blocks of rest.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/rest.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
