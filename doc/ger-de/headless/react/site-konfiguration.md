# site.config.json und exp:react:config

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst braucht einige Angaben zur Site, die er nicht bei jeder Seite über die API erfragt: den Namen der
Site, ihre Menüs, ihren Startknoten, die Seiten zu Cookies und Datenschutz. Sie stehen in einer JSON-Datei,
`extension/sevenx_themes_react/ssr/site.config.json`, die der Konsolenbefehl `exp:react:config` aus den Einstellungen
der Installation schreibt. Dieselbe Datei enthält auch die drei Schalter, die festlegen, welche Seiten React rendert.

## Die Datei schreiben

```bash
./console exp:react:config --siteaccess=react --dry-run     # JSON ausgeben, nichts schreiben
./console exp:react:config --siteaccess=react               # ssr/site.config.json schreiben
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
```

Der Befehl liest die Einstellungen des Siteaccess, in dem er läuft, und antwortet mit
`PASS: wrote <file> (main menu N, footer menu M items, home node H); restart the SSR service`. Führen Sie ihn nach
jeder Menüänderung, nach einer neuen Installation oder einem neuen Site-Namen erneut aus. Das Site-Paket ruft ihn bei
der Installation für den öffentlichen Siteaccess auf.

## Woher jeder Schlüssel kommt

| Schlüssel | Quelle in den Einstellungen |
|---|---|
| `siteName` | `site.ini [SiteSettings] SiteName` |
| `siteDescription` | `site.ini [SiteSettings] MetaDataArray[description]`, sonst `SiteDescription` |
| `language` | der HTTP-Code von `site.ini [RegionalSettings] Locale` (aus `eng-US` wird `en-US`) |
| `mainMenu`, `footerMenu` | `menu.ini [SiteInfo] MainMenuID[]` / `FooterMenuID[]`, gepaart mit `NexusMainMenuID[]` / `NexusFooterMenuID[]` als `displayId` |
| `siteInfoRemoteId`, `footerLinksRemoteId` | `menu.ini [SiteInfo] RemoteID`, `FooterLinksRemoteID` (Vorgaben `media-o-site-info`, `media-o-footer-links`) |
| `homeNodeId` | der Knoten von `site.ini [SiteSettings] IndexPage`, sonst `content.ini [NodeSettings] RootNode` |
| `cookiePolicyNodeId`, `privacyPolicyNodeId` | `menu.ini [SiteInfo] CookiePolicyID`, `PrivacyPolicyID` |
| `basketViewName` | `shop.ini [BasketSettings] BasketViewName` (der Warenkorb-Link im Kopf, `/shop/<name>`) |
| `exponentialVersion` | die Version des Kernels |
| `siteaccesses` | `site.ini [SiteAccessSettings] AvailableSiteAccessList` |
| `footerNotice` | die Fußzeile, übersetzt im Siteaccess (die Übersetzung von react_media nennt React) |

## Die Schlüssel, die der Befehl beibehält

`enabledTypes`, `enabledModules` und `holdAliases` sind keine Einstellungen der Installation, sondern Ihre
Entscheidungen darüber, welche Seiten React rendert. Der Befehl übernimmt sie aus der vorhandenen Datei in die neue;
ein erneutes Schreiben schaltet also nie eine Seite ab. Siehe [Die Schalter](schalter.md).

```json
{
  "siteName": "Fit & Healthy",
  "language": "en-US",
  "homeNodeId": 89,
  "basketViewName": "cart",
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_category"],
  "enabledModules": ["content/view/sitemap", "user/forgotpassword"],
  "holdAliases": { "video": "its manual collection shows more items than media" }
}
```

## Wie der Dienst sie liest

- Der Pfad ist `ssr/site.config.json` neben dem Build, oder die Datei, die `EXP_SSR_SITE_CONFIG` nennt.
- Der Dienst liest sie neu, sobald sich ihre Änderungszeit ändert. Ein neues Menü oder ein Schalter braucht keinen
  Neustart, ein neues `ssr/dist` schon.
- Eine Datei pro Site: Bekommen mehrere Siteaccesses einer Installation je einen eigenen SSR-Dienst, geben Sie jedem
  mit `--file=` und `EXP_SSR_SITE_CONFIG` eine eigene Datei.

## Composer und die Datei

Die Datei gehört zum Ordner der Erweiterung. Ein Composer-Lauf, der die Erweiterung ersetzt, bringt die
mitgelieferte Datei zurück. Bewahren Sie Ihre Schalter, indem Sie die Datei außerhalb der Erweiterung schreiben
(`--file=/etc/exp-react-ssr/<name>.json` und `EXP_SSR_SITE_CONFIG` darauf), oder führen Sie `exp:react:config` nach
einem Update erneut aus und tragen Sie Ihre Schalter wieder ein.

## Prüfen

```bash
./console exp:react:config --siteaccess=react --dry-run | head -20
python3 -m json.tool extension/sevenx_themes_react/ssr/site.config.json > /dev/null && echo valid
curl -s http://127.0.0.1:7390/_ssr/health
```

## Siehe auch

- [Die Schalter: enabledTypes, enabledModules, holdAliases](schalter.md)
- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md)
- [Das Site-Paket sevenx_multisite_react](site-paket.md)
- [Checkliste für die Auslieferung](auslieferungs-checkliste.md)
