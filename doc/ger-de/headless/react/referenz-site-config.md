# Referenz: Schlüssel von site.config.json

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`ssr/site.config.json` enthält die Site-Einstellungen, mit denen der SSR-Dienst rendert: Menüs, Site-Informationen,
die Startseite und die Schalter, die festlegen, welche Seiten React zeichnet. Ein einziger Build bedient jede
Installation, weil diese Werte aus dieser Datei kommen. Der Dienst liest sie zur Laufzeit und erneut, sobald sich ihr
Änderungszeitpunkt ändert; ein Neustart ist nicht nötig. `EXP_SSR_SITE_CONFIG` nennt eine andere Datei.

## Die Datei schreiben

```bash
./console exp:react:config --siteaccess=react --dry-run      # print the JSON, write nothing
./console exp:react:config --siteaccess=react                # write extension/sevenx_themes_react/ssr/site.config.json
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
# PASS: wrote ... (main menu 6, footer menu 5 items, home node 89); restart the SSR service
```

Der Befehl liest die INI-Einstellungen des Siteaccess, in dem er läuft, und **behält** `holdAliases`, `enabledTypes`
und `enabledModules` aus der vorhandenen Datei. Führen Sie ihn nach einer Menüänderung erneut aus.

## Von `exp:react:config` geschriebene Schlüssel

| Schlüssel | Typ | Quelle | Verwendet für |
|---|---|---|---|
| `comment` | string | der Befehl | nennt den Siteaccess, aus dem geschrieben wurde |
| `siteName` | string | `site.ini [SiteSettings] SiteName` | Titel, das Logo, `og:site_name` |
| `siteDescription` | string | `site.ini [SiteSettings] MetaDataArray[description]`, sonst `SiteDescription` | Rückfall der Meta-Beschreibung |
| `language` | string | der HTTP-Code von `site.ini [RegionalSettings] Locale` (`en-US`) | `<html lang>`, `Content-Language` |
| `mainMenu` | `{nodeId, displayId}[]` | `menu.ini [SiteInfo] MainMenuID[]` gepaart mit `NexusMainMenuID[]` | das Hauptmenü im Kopfbereich |
| `footerMenu` | `{nodeId, displayId}[]` | `menu.ini [SiteInfo] FooterMenuID[]` gepaart mit `NexusFooterMenuID[]` | das Fußmenü |
| `siteInfoRemoteId` | string | `menu.ini [SiteInfo] RemoteID` (Standard `media-o-site-info`) | das Objekt der Site-Informationen (Social-Links) |
| `footerLinksRemoteId` | string | `menu.ini [SiteInfo] FooterLinksRemoteID` (Standard `media-o-footer-links`) | der Ordner der Fußlinks |
| `homeNodeId` | number | der Knoten von `site.ini [SiteSettings] IndexPage`, sonst `content.ini [NodeSettings] RootNode` | Brotkrumen, Sitemap, Themen |
| `cookiePolicyNodeId` | number | `menu.ini [SiteInfo] CookiePolicyID` | der Link des Cookie-Banners |
| `privacyPolicyNodeId` | number | `menu.ini [SiteInfo] PrivacyPolicyID` | der Datenschutz-Link |
| `basketViewName` | string | `eZBasket::viewName()` (`shop.ini [BasketSettings] BasketViewName`) | der Warenkorb-Link `/shop/<name>` im Kopfbereich; fehlt er: `basket` |
| `exponentialVersion` | string | `eZPublishSDK::version()` | zur Information |
| `siteaccesses` | string[] | `site.ini [SiteAccessSettings] AvailableSiteAccessList[]` | Links in einen anderen Siteaccess bleiben unverändert |
| `footerNotice` | string | die Übersetzung der Fußzeile im Siteaccess | die Fußzeile |

`displayId` ist der Knoten, dessen Name und Adresse das Menü zeigt; hat die `Nexus...`-Liste an dieser Stelle keinen
Eintrag, ist er gleich `nodeId`.

## Schlüssel, die Sie von Hand pflegen (die Schalter)

| Schlüssel | Typ | Fehlt er, gilt | Bedeutung |
|---|---|---|---|
| `enabledTypes` | string[] | jede Klasse, die der Dienst rendern kann | die Inhaltsklassen, die React rendert; jede andere Klasse antwortet `switched off: <class>` |
| `enabledModules` | string[] | keine | Modulseiten und Knotenansichten, die React zeichnet: `content/view/sitemap`, `content/view/tagcloud`, `user/forgotpassword`, `user/login`, `user/edit`, `user/register`, `shop/basket`, `shop/cart`, `shop/wishlist`, `content/search` |
| `holdAliases` | `{alias: reason}` | nichts zurückgehalten | URL-Aliase (ohne Präfix), die bei PHP bleiben; die Antwort lautet `held back: <reason>` |

Eine aus den Schaltern genommene Klasse oder Adresse geht bei ihrem nächsten Rendering an PHP; ein aus
`enabledModules` genommenes Modul geht sofort an PHP, bevor der Seitencache gefragt wird.

## Ein vollständiges Beispiel

```json
{
  "siteName": "Fit & Healthy",
  "siteDescription": "An Exponential multisite installation",
  "language": "en-US",
  "mainMenu": [{ "nodeId": 92, "displayId": 167 }, { "nodeId": 130, "displayId": 168 }],
  "footerMenu": [{ "nodeId": 163, "displayId": 195 }],
  "siteInfoRemoteId": "media-o-site-info",
  "footerLinksRemoteId": "media-o-footer-links",
  "homeNodeId": 89,
  "cookiePolicyNodeId": 91,
  "privacyPolicyNodeId": 90,
  "basketViewName": "cart",
  "footerNotice": "This demo site is built on Exponential 6.0.15+, Exponential Layouts, and React",
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe", "ng_landing_page",
                   "ng_topic", "ng_person", "ng_news", "ng_gallery", "ng_contact_form"],
  "enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"],
  "holdAliases": { "video": "its manual collection still shows more items than media" }
}
```

## Siehe auch

- [Die Schalter](schalter.md)
- [site.config.json und exp:react:config](site-konfiguration.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
