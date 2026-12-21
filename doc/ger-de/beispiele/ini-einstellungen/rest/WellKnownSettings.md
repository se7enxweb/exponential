---
title: rest.ini [WellKnownSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [WellKnownSettings] in rest.ini: Map"
keywords: Einstellung, rest.ini, WellKnownSettings, INI, setting, Map
type: generated
generated: exp:help:examples
---
# rest.ini [WellKnownSettings]

Der Block `[WellKnownSettings]` von `settings/rest.ini`, mit 1 Einstellung(en).

> Well-known-URIs (RFC 8615), die der REST-Kernel beantwortet: /.well-known/<name> wird zur REST-Route (unterhalb von  
> \[System\] ApiPrefix) geleitet, die Map\[<name>\] nennt; jeder andere Name wird nicht gefunden. Eine Datei unterhalb von /.well-known auf der Festplatte (eine  
> ACME-Challenge, security.txt) liefert zuerst der Webserver aus (.htaccess\_root, das nginx-Beispiel). Eine Erweiterung fügt  
> ihre eigenen Namen in ihrer settings/rest.ini.append.php hinzu, mit einer Route ihres eigenen REST-Providers (doc/eng-us/headless/oauth-for-apps.md).  

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Map

> OAuth 2.0 Authorization Server Metadata (RFC 8414), \[OAuthSettings\] ServerMetadata  
> OpenID Connect Discovery 1.0, \[OpenIDConnectSettings\] OpenIDConnect  

Standard: ein Hash mit 2: `oauth-authorization-server=/auth/v1/oauth/metadata`, `openid-configuration=/auth/v1/oauth/openid-configuration`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[WellKnownSettings]
# ein leeres "Map[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Map[]
Map[oauth-authorization-server]=/auth/v1/oauth/metadata
Map[openid-configuration]=/auth/v1/oauth/openid-configuration
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
