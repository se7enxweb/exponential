---
title: "Site-Einstellungen schreiben: exp:react:config"
audience: website-creator, admin
category: website-creation
order: 54
summary: Der Befehl exp:react:config schreibt site.config.json aus den Einstellungen eines Siteaccess - Site-Name, Beschreibung, Sprache, Menüs, Richtlinienseiten, Warenkorb, Fußzeilenzeile - behält Ihre Schalter und hat einen Probelauf und eine Option für die Ausgabedatei.
keywords: exp:react:config, reactconfig.php, site.config.json, --siteaccess, --dry-run, --file, menu.ini, SiteInfo, site.ini, shop.ini, Menüs, Fußzeile, Schalter bleiben
type: help
---
# Site-Einstellungen schreiben: exp:react:config

Der SSR-Dienst liest keine INI-Dateien. `exp:react:config` liest sie für ihn und schreibt `ssr/site.config.json`.

```bash
./console exp:react:config --siteaccess=react --dry-run     # das JSON ausgeben, nichts ändern
./console exp:react:config --siteaccess=react               # ssr/site.config.json schreiben
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
```

## Was er schreibt

Site-Name, Beschreibung und Sprache; Haupt- und Fußzeilenmenü aus `menu.ini [SiteInfo]`; das Site-Info-Objekt und den
Ordner der Fußzeilen-Links; den Startknoten; die Cookie- und Datenschutzseite; den Ansichtsnamen des Warenkorbs aus
`shop.ini`; die für diesen Siteaccess übersetzte Fußzeilenzeile; die installierte Exponential-Version; die Liste der
Siteaccesses.

## Was er behält

`enabledTypes`, `enabledModules` und `holdAliases` aus der vorhandenen Datei bleiben, wie sie sind. Ihre Schalter
überstehen jeden Lauf.

## Wann Sie ihn ausführen

- Nach einer Änderung an einem Menü, am Site-Namen oder an der Beschreibung in den Einstellungen.
- Nachdem die Richtlinienseiten oder der Ordner der Fußzeilen-Links verschoben oder ersetzt wurden.
- Nachdem eine Installation eine Site auf einen anderen Server kopiert hat (Knoten-IDs können abweichen).

Der Installer von `sevenx_multisite_react` führt ihn einmal für den öffentlichen Siteaccess aus.

## Verwandte Seiten

- [Die Datei site.config.json](die-datei-site-config-json.md)
- [Menüs und Fußzeile](menues-und-fusszeile.md)
