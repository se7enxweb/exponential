---
title: Die Datei site.config.json
audience: website-creator, admin
category: website-creation
order: 50
summary: Jeder Schlüssel von ssr/site.config.json - die Site-Einstellungen und Schalter, die der SSR-Dienst zur Laufzeit liest - welche exp:react:config schreibt und welche es behält, wo die Datei liegt, und dass eine Änderung keinen Neustart braucht.
keywords: site.config.json, EXP_SSR_SITE_CONFIG, siteName, siteDescription, language, mainMenu, footerMenu, siteInfoRemoteId, footerLinksRemoteId, homeNodeId, cookiePolicyNodeId, privacyPolicyNodeId, basketViewName, footerNotice, enabledTypes, enabledModules, holdAliases, exponentialVersion, siteaccesses
type: help
---
# Die Datei site.config.json

Der SSR-Dienst liest seine Site-Einstellungen und Schalter aus **`extension/sevenx_themes_react/ssr/site.config.json`**
(oder der Datei, die `EXP_SSR_SITE_CONFIG` nennt). Er liest die Datei neu, sobald sich ihr Änderungszeitpunkt ändert:
Nach einer Änderung ist **kein Neustart nötig**.

## Die Schlüssel

| Schlüssel | Von `exp:react:config` geschrieben aus | Bedeutung |
|---|---|---|
| `siteName` | `site.ini SiteName` | der Name in Titeln und im Logo |
| `siteDescription` | `MetaDataArray[description]` | die Beschreibung, wenn eine Seite keine Einleitung hat |
| `language` | dem Sprachcode des Locale | `<html lang>`, `Content-Language`, `og:locale` |
| `mainMenu`, `footerMenu` | `menu.ini [SiteInfo]` | die Menüs, als Listen `{ "nodeId": ..., "displayId": ... }` |
| `siteInfoRemoteId` | dem Site-Info-Objekt | Social-Links und Site-Informationen |
| `footerLinksRemoteId` | dem Ordner der Fußzeilen-Links | die Links der Fußzeile |
| `homeNodeId` | `IndexPage`, sonst `RootNode` | die Wurzel der Site, für Brotkrümelpfad, Sitemap und Themen |
| `cookiePolicyNodeId`, `privacyPolicyNodeId` | den Richtlinienseiten | die Links im Cookie-Banner und in der Fußzeile |
| `basketViewName` | `shop.ini [BasketSettings]` | der Warenkorb-Link `/shop/<Name>` |
| `footerNotice` | übersetzt pro Siteaccess | die Fußzeilenzeile |
| `exponentialVersion` | der installierten Version | dort gezeigt, wo media sie zeigt |
| `siteaccesses` | `AvailableSiteAccessList` | Links in einen anderen Siteaccess bleiben, wie sie sind |
| `enabledTypes` | bleibt erhalten | die Klassen, die React rendert ([Seitentypen](seitentypen-ein-und-ausschalten.md)) |
| `enabledModules` | bleibt erhalten | die Modulseiten, die React rendert ([Modulseiten](modulseiten-ein-und-ausschalten.md)) |
| `holdAliases` | bleibt erhalten | Adressen, die bei PHP bleiben, mit Grund ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)) |

## Ein Beispiel für die Schalter

```json
{
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_category"],
  "enabledModules": ["content/view/sitemap", "content/search"],
  "holdAliases": { "video": "its manual collection still shows more items than media" }
}
```

## Gut zu wissen

- Die Datei muss gültiges JSON bleiben. Prüfen Sie sie vor dem Speichern: `python3 -m json.tool ssr/site.config.json`.
- Ein Composer-Update der Erweiterung ersetzt die mitgelieferte Datei. Bewahren Sie Ihre eigene Kopie außerhalb der
  Erweiterung auf und lassen Sie `EXP_SSR_SITE_CONFIG` darauf zeigen, zum Beispiel `/etc/exp-react-ssr/react.json`.
- Etwas **auszuschalten** wirkt bei Modulseiten sofort; für Klassen und zurückgehaltene Adressen siehe
  [Von Hand leeren](von-hand-leeren.md), um bereits gecachte Kopien zu verwerfen.

## Verwandte Seiten

- [Site-Einstellungen schreiben: exp:react:config](site-einstellungen-schreiben-exp-react-config.md)
