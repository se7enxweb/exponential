---
title: rest.ini [OpenIDConnectSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [OpenIDConnectSettings] in rest.ini: OpenIDConnect, SigningAlgorithm, IdTokenTTL, KeyGracePeriod, KeyRotationDays, EndSessionEndpoint, GivenNameAttribute, FamilyNameAttribute ..."
keywords: Einstellung, rest.ini, OpenIDConnectSettings, INI, setting, OpenIDConnect, SigningAlgorithm, IdTokenTTL, KeyGracePeriod, KeyRotationDays, EndSessionEndpoint, GivenNameAttribute, FamilyNameAttribute, EmailVerified
type: generated
generated: exp:help:examples
---
# rest.ini [OpenIDConnectSettings]

Der Block `[OpenIDConnectSettings]` von `settings/rest.ini`, mit 9 Einstellung(en).

> OpenID Connect 1.0 auf dem OAuth-Server (6.0.15, doc/eng-us/headless/openid-connect.md): Eine Anwendung, die  
> oauth/authorize nach dem Scope openid fragt (mit profile und email für Name und Adresse des Benutzers), erhält ein signiertes ID-Token  
> vom Token-Endpunkt, liest die Claims unter /api/auth/v1/oauth/userinfo und meldet den Benutzer unter oauth/logout ab.  
> Discovery: /.well-known/openid-configuration (und das RFC-8414-Dokument oben); Schlüssel: /api/auth/v1/oauth/jwks.  

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## OpenIDConnect

> enabled (der Standard) oder disabled. disabled: Der Scope openid wird wie bisher ignoriert, Discovery, JWKS und userinfo  
> antworten mit 404.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
OpenIDConnect=enabled
*/ ?>
```

## SigningAlgorithm

> Der Algorithmus, mit dem ID-Tokens signiert werden: RS256 (der Standard; jede Client-Bibliothek unterstützt ihn) oder ES256.  

Standard: `RS256`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
SigningAlgorithm=RS256
*/ ?>
```

## IdTokenTTL

> Wie lange ein ID-Token gültig ist, in Sekunden.  

Standard: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
IdTokenTTL=3600
*/ ?>
```

## KeyGracePeriod

> Die Signierschlüssel werden beim ersten Gebrauch angelegt und im Geheimnisspeicher gehalten (Setup > Secrets, oauth.oidc.signing\_keys).  
> "./console exp:oauth:keys --rotate --apply" legt einen neuen Schlüssel an; der ersetzte bleibt für  
> KeyGracePeriod Sekunden (standardmäßig 7 Tage) im JWKS-Dokument, sodass damit signierte Tokens weiterhin geprüft werden können, und wird danach entfernt.  
> KeyRotationDays: Ein Schlüssel, der älter als so viele Tage ist, wird rotiert, wenn das nächste ID-Token signiert wird; 0 (der Standard) = nur  
> über den Befehl.  

Standard: `604800`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
KeyGracePeriod=604800
*/ ?>
```

## KeyRotationDays

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
KeyRotationDays=0
*/ ?>
```

## EndSessionEndpoint

> Der im Discovery-Dokument genannte End-Session-Endpunkt. Leer (der Standard): {issuer}/oauth/logout. Setzen Sie ihn, wenn sich  
> Benutzer in einem anderen Siteaccess anmelden, wie AuthorizationEndpoint.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
EndSessionEndpoint=
*/ ?>
```

## GivenNameAttribute

> Die Attribute der Benutzerklasse mit Vor- und Nachnamen (Scope profile: given\_name, family\_name).  

Standard: `first_name`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
GivenNameAttribute=first_name
*/ ?>
```

## FamilyNameAttribute

Standard: `last_name`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
FamilyNameAttribute=last_name
*/ ?>
```

## EmailVerified

> email\_verified des Scopes email: auto (der Standard: true, wenn site.ini \[UserSettings\] VerifyUserType email ist,  
> sodass jedes Konto seine Adresse bei der Registrierung bestätigt hat), true oder false.  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[OpenIDConnectSettings]
EmailVerified=auto
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
