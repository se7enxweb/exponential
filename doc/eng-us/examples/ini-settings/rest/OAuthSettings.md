---
title: rest.ini [OAuthSettings]
audience: developer, admin
category: examples
summary: "The settings of [OAuthSettings] in rest.ini: TokenTTL, AuthCodeTTL, RefreshTokenTTL, AllowTokenInQuery, AllowTokenInBody, AuthorizeRequiresPolicy, RequirePkceForPublicClients, RequirePkceForConfidentialClients ..."
keywords: rest.ini, OAuthSettings, INI, setting, TokenTTL, AuthCodeTTL, RefreshTokenTTL, AllowTokenInQuery, AllowTokenInBody, AuthorizeRequiresPolicy, RequirePkceForPublicClients, RequirePkceForConfidentialClients, AllowPlainPkce, ImplicitGrant, PublicClientConsent, RefreshTokenReuseDetection, ServerMetadata, Issuer, AuthorizationEndpoint, PasswordGrantClients, PasswordGrantMaxFailures, PasswordGrantFailureWindow
type: generated
generated: exp:help:examples
---
# rest.ini [OAuthSettings]

The block `[OAuthSettings]` of `settings/rest.ini`, with 18 setting(s).

Never edit `settings/rest.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/rest.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in an extension (read when the extension is active).

## TokenTTL

> OAuth token/authcode time to live, in seconds  
> Default is one hour  

Default: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
TokenTTL=3600
*/ ?>
```

## AuthCodeTTL

> How long an authorization code of oauth/authorize can be redeemed, in seconds (6.0.15; before, TokenTTL). RFC 6749,  
> section 4.1.2, recommends at most ten minutes.  

Default: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthCodeTTL=600
*/ ?>
```

## RefreshTokenTTL

> Refresh token time to live, in seconds; 0 = refresh tokens do not expire (as in earlier versions).  
> Default is 30 days. Every refresh issues a new refresh token, so the lifetime counts from the last  
> refresh. The issue time is derived from the access token's expiry and TokenTTL: changing TokenTTL  
> shifts the deadline of refresh tokens issued before by the difference.  

Default: `2592000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RefreshTokenTTL=2592000
*/ ?>
```

## AllowTokenInQuery

> Where an access token is taken from. The Authorization header ("Bearer <token>" or "OAuth <token>")  
> is always read and is the recommended way.  
> AllowTokenInQuery: enabled or disabled (the default). Enabled: the oauth\_token query parameter  
> (?oauth\_token=...) is accepted as well, as in earlier versions. A token in the address ends up in  
> access logs, the browser history and Referer headers (RFC 6750, section 2.3); enable it only for  
> old clients that cannot send the header.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowTokenInQuery=disabled
*/ ?>
```

## AllowTokenInBody

> AllowTokenInBody: enabled (the default) or disabled. Enabled: the oauth\_token parameter of a POST  
> form body is accepted when there is no Authorization header (RFC 6750, section 2.2).  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowTokenInBody=enabled
*/ ?>
```

## AuthorizeRequiresPolicy

> enabled or disabled. Enabled (the default): a signed in user may authorize an OAuth client at oauth/authorize only  
> with the policy oauth/authorize (optionally limited by siteaccess); without it the client gets error=access\_denied.  
> disabled: every signed in user may authorize clients, as before 6.0.15. Use it only for a short time during an  
> upgrade, until "php bin/php/addoauthauthorizepolicy.php --apply" has granted the policy (doc/eng-us/bc/6.0/oauth-authorize-policy.md).  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthorizeRequiresPolicy=enabled
*/ ?>
```

## RequirePkceForPublicClients

> PKCE (RFC 7636) for the authorization code flow. A client sends code\_challenge and code\_challenge\_method to  
> oauth/authorize and the matching code\_verifier to the token end point (/api/auth/v1/oauth/token); the code is refused  
> there without it. doc/eng-us/bc/6.0/oauth-pkce.md  
> enabled (the default) or disabled. Enabled: a public client (one stored without a client secret, such as a mobile  
> or browser application) must use PKCE; oauth/authorize answers error=invalid\_request without a code\_challenge.  
> A public client authenticates with its client\_id alone, so without PKCE anyone who sees its code can redeem it.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RequirePkceForPublicClients=enabled
*/ ?>
```

## RequirePkceForConfidentialClients

> enabled or disabled (the default). Enabled: every client must use PKCE, also one with a client secret.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RequirePkceForConfidentialClients=disabled
*/ ?>
```

## AllowPlainPkce

> enabled or disabled (the default). The challenge method "plain" sends the verifier itself and protects nothing  
> against an attacker who can read the authorization request; only S256 is accepted unless this is enabled.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowPlainPkce=disabled
*/ ?>
```

## ImplicitGrant

> OAuth for public applications (6.0.15): mobile, desktop and browser applications that cannot keep a secret, such as  
> the Exponential App. Register one in Setup > oAuth admin (client type "Public") or with exp:oauth:client.  
> doc/eng-us/headless/oauth-for-apps.md  
> A public client always uses PKCE with S256 (AllowPlainPkce applies to confidential clients only), and its redirect  
> URIs are https addresses, http on 127.0.0.1 or \[::1\] (any port) or a scheme in reverse domain order.  
> The implicit grant (response\_type=token at oauth/authorize): enabled or disabled (the default since 6.0.15; before,  
> it was always on). The token is handed over in the redirect address, where logs, the history and Referer headers  
> see it (RFC 9700, section 2.1.2); a site whose old clients still use it switches it on. It is never offered to a  
> public client while RequirePkceForPublicClients is enabled: the token would bypass PKCE.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
ImplicitGrant=disabled
*/ ?>
```

## PublicClientConsent

> always (the default) or remembered. always: a public client is confirmed by the user on every sign-in, because  
> another application on the device can use its client\_id and claim its redirect URI (RFC 8252, section 8.6).  
> remembered: asked once, as for confidential clients.  

Default: `always`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PublicClientConsent=always
*/ ?>
```

## RefreshTokenReuseDetection

> Refresh token reuse detection (RFC 9700, section 4.14.2). Every refresh issues a new refresh token; the one it  
> replaces is remembered by its hash (ezprest\_token\_rotated) until it would have expired. Presented again, it was  
> stolen or copied: every token of that client and user is revoked and the user signs in again.  
> public (the default): for public clients; all: for every client; disabled: not detected (the old token is still  
> removed on every refresh).  

Default: `public`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RefreshTokenReuseDetection=public
*/ ?>
```

## ServerMetadata

> OAuth 2.0 Authorization Server Metadata (RFC 8414) at /.well-known/oauth-authorization-server and at  
> /api/auth/v1/oauth/metadata: enabled (the default) or disabled.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
ServerMetadata=enabled
*/ ?>
```

## Issuer

> The issuer named in the metadata, such as https://www.example.com. Empty (the default): site.ini \[SiteSettings\]  
> SiteURL with https:// in front, never the Host header of the request. Without either the metadata is not served.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
Issuer=
*/ ?>
```

## AuthorizationEndpoint

> The authorization end point named in the metadata. Empty (the default): {issuer}/oauth/authorize. Set it when users  
> sign in on another siteaccess, such as https://www.example.com/en/oauth/authorize.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthorizationEndpoint=
*/ ?>
```

## PasswordGrantClients

> The password grant (RFC 6749, section 4.3: grant\_type=password with username and password) at the token end point,  
> for the clients listed here only (their client identifier, ezprest\_clients.client\_id): first-party applications the  
> site trusts with its users' passwords, such as its own mobile app. Every other client gets unauthorized\_client; with  
> the list empty (the default) the grant is not offered (unsupported\_grant\_type). The user signs in as with the REST  
> interface's basic authentication: failed logins count, a disabled or locked account gets no token, and the second  
> sign-in step is asked where the REST channel is guarded (code in X-Exp-OTP or the field otp, or an app password).  
> doc/eng-us/guides/rest-api-v1-and-v2.md, section 3.1  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
# an empty "PasswordGrantClients[]" first replaces the shipped list; without it the items are added
PasswordGrantClients[]
*/ ?>
```

## PasswordGrantMaxFailures

> Failed password grants allowed per login name within PasswordGrantFailureWindow seconds; after that the grant is  
> refused (invalid\_grant) until the window is over. 0 = no limit. Independent of site.ini \[UserSettings\]  
> MaxNumberOfFailedLogin, which locks the account itself and is off (0) by default.  

Default: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PasswordGrantMaxFailures=10
*/ ?>
```

## PasswordGrantFailureWindow

Default: `900`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PasswordGrantFailureWindow=900
*/ ?>
```

## Related

- [All blocks of rest.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/rest.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
