---
title: rest.ini [OAuthSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [OAuthSettings] in rest.ini: TokenTTL, AuthCodeTTL, RefreshTokenTTL, AllowTokenInQuery, AllowTokenInBody, AuthorizeRequiresPolicy, RequirePkceForPublicClients, RequirePkceForConfidentialClients ..."
keywords: Einstellung, rest.ini, OAuthSettings, INI, setting, TokenTTL, AuthCodeTTL, RefreshTokenTTL, AllowTokenInQuery, AllowTokenInBody, AuthorizeRequiresPolicy, RequirePkceForPublicClients, RequirePkceForConfidentialClients, AllowPlainPkce, ImplicitGrant, PublicClientConsent, RefreshTokenReuseDetection, ServerMetadata, Issuer, AuthorizationEndpoint, PasswordGrantClients, PasswordGrantMaxFailures, PasswordGrantFailureWindow
type: generated
generated: exp:help:examples
---
# rest.ini [OAuthSettings]

Der Block `[OAuthSettings]` von `settings/rest.ini`, mit 18 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## TokenTTL

> Lebensdauer von OAuth-Token/Autorisierungscode, in Sekunden  
> Standard ist eine Stunde  

Standard: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
TokenTTL=3600
*/ ?>
```

## AuthCodeTTL

> Wie lange ein Autorisierungscode von oauth/authorize eingelöst werden kann, in Sekunden (6.0.15; vorher TokenTTL). RFC 6749,  
> Abschnitt 4.1.2, empfiehlt höchstens zehn Minuten.  

Standard: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthCodeTTL=600
*/ ?>
```

## RefreshTokenTTL

> Lebensdauer eines Refresh-Tokens, in Sekunden; 0 = Refresh-Tokens laufen nicht ab (wie in früheren Versionen).  
> Standard sind 30 Tage. Jede Erneuerung stellt ein neues Refresh-Token aus, die Lebensdauer zählt also ab der letzten  
> Erneuerung. Die Ausstellungszeit wird aus dem Ablauf des Zugriffstokens und TokenTTL abgeleitet: Eine Änderung von TokenTTL  
> verschiebt die Frist früher ausgestellter Refresh-Tokens um die Differenz.  

Standard: `2592000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RefreshTokenTTL=2592000
*/ ?>
```

## AllowTokenInQuery

> Woher ein Zugriffstoken genommen wird. Der Header Authorization ("Bearer <token>" oder "OAuth <token>")  
> wird immer gelesen und ist der empfohlene Weg.  
> AllowTokenInQuery: enabled oder disabled (der Standard). enabled: Der Query-Parameter oauth\_token  
> (?oauth\_token=...) wird ebenfalls angenommen, wie in früheren Versionen. Ein Token in der Adresse landet in  
> Zugriffslogs, im Browserverlauf und in Referer-Headern (RFC 6750, Abschnitt 2.3); schalten Sie es nur für  
> alte Clients ein, die den Header nicht senden können.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowTokenInQuery=disabled
*/ ?>
```

## AllowTokenInBody

> AllowTokenInBody: enabled (der Standard) oder disabled. enabled: Der Parameter oauth\_token eines POST-Formulars  
> wird angenommen, wenn es keinen Header Authorization gibt (RFC 6750, Abschnitt 2.2).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowTokenInBody=enabled
*/ ?>
```

## AuthorizeRequiresPolicy

> enabled oder disabled. Enabled (der Standard): Ein angemeldeter Benutzer darf einen OAuth-Client unter oauth/authorize nur  
> mit der Richtlinie oauth/authorize (optional nach Siteaccess eingeschränkt) autorisieren; ohne sie erhält der Client error=access\_denied.  
> disabled: Jeder angemeldete Benutzer darf Clients autorisieren, wie vor 6.0.15. Nutzen Sie es nur kurz während eines  
> Upgrades, bis "php bin/php/addoauthauthorizepolicy.php --apply" die Richtlinie gewährt hat (doc/eng-us/bc/6.0/oauth-authorize-policy.md).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthorizeRequiresPolicy=enabled
*/ ?>
```

## RequirePkceForPublicClients

> PKCE (RFC 7636) für den Authorization-Code-Flow. Ein Client sendet code\_challenge und code\_challenge\_method an  
> oauth/authorize und den passenden code\_verifier an den Token-Endpunkt (/api/auth/v1/oauth/token); ohne ihn wird der Code  
> dort abgelehnt. doc/eng-us/bc/6.0/oauth-pkce.md  
> enabled (der Standard) oder disabled. enabled: Ein öffentlicher Client (einer, der ohne Client-Secret gespeichert ist, etwa eine mobile  
> oder Browser-Anwendung) muss PKCE verwenden; oauth/authorize antwortet ohne code\_challenge mit error=invalid\_request.  
> Ein öffentlicher Client authentifiziert sich allein mit seiner client\_id; ohne PKCE kann also jeder, der seinen Code sieht, ihn einlösen.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RequirePkceForPublicClients=enabled
*/ ?>
```

## RequirePkceForConfidentialClients

> enabled oder disabled (der Standard). enabled: Jeder Client muss PKCE verwenden, auch einer mit einem Client-Secret.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RequirePkceForConfidentialClients=disabled
*/ ?>
```

## AllowPlainPkce

> enabled oder disabled (der Standard). Die Challenge-Methode "plain" sendet den Verifier selbst und schützt nicht  
> gegen einen Angreifer, der die Autorisierungsanfrage lesen kann; nur S256 wird akzeptiert, solange dies nicht aktiviert ist.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AllowPlainPkce=disabled
*/ ?>
```

## ImplicitGrant

> OAuth für öffentliche Anwendungen (6.0.15): Mobil-, Desktop- und Browser-Anwendungen, die kein Geheimnis bewahren können, etwa  
> die Exponential App. Registrieren Sie eine unter Setup > oAuth admin (Client-Typ "Public") oder mit exp:oauth:client.  
> doc/eng-us/headless/oauth-for-apps.md  
> Ein öffentlicher Client verwendet immer PKCE mit S256 (AllowPlainPkce gilt nur für vertrauliche Clients), und seine  
> Weiterleitungs-URIs sind https-Adressen, http auf 127.0.0.1 oder \[::1\] (beliebiger Port) oder ein Schema in umgekehrter Domain-Reihenfolge.  
> Der Implicit Grant (response\_type=token bei oauth/authorize): enabled oder disabled (der Standard seit 6.0.15; vorher  
> war er immer eingeschaltet). Das Token wird in der Weiterleitungsadresse übergeben, wo Logs, der Verlauf und Referer-Header  
> es sehen (RFC 9700, Abschnitt 2.1.2); eine Website, deren alte Clients ihn noch verwenden, schaltet ihn ein. Er wird einem  
> öffentlichen Client nie angeboten, solange RequirePkceForPublicClients aktiviert ist: Das Token würde PKCE umgehen.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
ImplicitGrant=disabled
*/ ?>
```

## PublicClientConsent

> always (der Standard) oder remembered. always: Ein öffentlicher Client wird vom Benutzer bei jeder Anmeldung bestätigt, weil  
> eine andere Anwendung auf dem Gerät seine client\_id verwenden und seine Weiterleitungs-URI beanspruchen kann (RFC 8252, Abschnitt 8.6).  
> remembered: einmal gefragt, wie bei vertraulichen Clients.  

Standard: `always`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PublicClientConsent=always
*/ ?>
```

## RefreshTokenReuseDetection

> Erkennung wiederverwendeter Refresh-Tokens (RFC 9700, Abschnitt 4.14.2). Jede Erneuerung gibt ein neues Refresh-Token aus; das  
> ersetzte wird anhand seines Hashes (ezprest\_token\_rotated) gemerkt, bis es abgelaufen wäre. Wird es erneut vorgelegt, wurde es  
> gestohlen oder kopiert: Jedes Token dieses Clients und Benutzers wird widerrufen, und der Benutzer meldet sich erneut an.  
> public (der Standard): für öffentliche Clients; all: für jeden Client; disabled: nicht erkannt (das alte Token wird weiterhin  
> bei jeder Erneuerung entfernt).  

Standard: `public`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
RefreshTokenReuseDetection=public
*/ ?>
```

## ServerMetadata

> OAuth 2.0 Authorization Server Metadata (RFC 8414) unter /.well-known/oauth-authorization-server und unter  
> /api/auth/v1/oauth/metadata: enabled (der Standard) oder disabled.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
ServerMetadata=enabled
*/ ?>
```

## Issuer

> Der in den Metadaten genannte Aussteller, etwa https://www.example.com. Leer (der Standard): site.ini \[SiteSettings\]  
> SiteURL mit vorangestelltem https://, nie der Host-Header der Anfrage. Ohne beides werden die Metadaten nicht ausgeliefert.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
Issuer=
*/ ?>
```

## AuthorizationEndpoint

> Der in den Metadaten genannte Autorisierungsendpunkt. Leer (der Standard): {issuer}/oauth/authorize. Setzen Sie ihn, wenn sich Benutzer  
> in einem anderen Siteaccess anmelden, etwa https://www.example.com/en/oauth/authorize.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
AuthorizationEndpoint=
*/ ?>
```

## PasswordGrantClients

> Der Password-Grant (RFC 6749, Abschnitt 4.3: grant\_type=password mit username und password) am Token-Endpunkt,  
> nur für die hier eingetragenen Clients (ihre Client-Kennung, ezprest\_clients.client\_id): eigene Anwendungen, denen  
> die Site die Passwörter ihrer Benutzer anvertraut, etwa ihre eigene mobile App. Jeder andere Client erhält  
> unauthorized\_client; ist die Liste leer (Standard), wird der Grant nicht angeboten (unsupported\_grant\_type). Der  
> Benutzer meldet sich an wie bei der Basic-Authentifizierung der REST-Schnittstelle: fehlgeschlagene Anmeldungen  
> zählen, ein deaktiviertes oder gesperrtes Konto erhält kein Token, und der zweite Anmeldeschritt wird verlangt, wo  
> der REST-Weg geschützt ist (Code in X-Exp-OTP oder im Feld otp, oder ein App-Passwort).  
> doc/eng-us/guides/rest-api-v1-and-v2.md, Abschnitt 3.1  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
# ein leeres "PasswordGrantClients[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PasswordGrantClients[]
*/ ?>
```

## PasswordGrantMaxFailures

> Erlaubte fehlgeschlagene Password-Grants je Login-Name innerhalb von PasswordGrantFailureWindow Sekunden; danach  
> wird der Grant abgelehnt (invalid\_grant), bis das Zeitfenster vorbei ist. 0 = keine Grenze. Unabhängig von  
> site.ini \[UserSettings\] MaxNumberOfFailedLogin, das das Konto selbst sperrt und standardmäßig aus ist (0).  

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PasswordGrantMaxFailures=10
*/ ?>
```

## PasswordGrantFailureWindow

Standard: `900`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OAuthSettings]
PasswordGrantFailureWindow=900
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
