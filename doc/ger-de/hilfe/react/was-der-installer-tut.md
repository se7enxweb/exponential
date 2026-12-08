---
title: Was der Installer von sevenx_multisite_react tut
audience: website-creator, admin, hosting
category: website-creation
order: 42
summary: Die React-Schritte des Installers von sevenx_multisite_react - Designlisten, GraphQL für React-Siteaccesses, exp:react:config, der npm-Build oder das geprüfte vorgebaute Bundle, der Rückfall auf PHP - und die Protokolle, die er schreibt.
keywords: Installer, Post-Install, postInstallBuildReactSSR, npm run deps, npm run build, vorgebautes Bundle, SHA-256, bundle.sha256, EXP_REACT_SSR_NO_NPM, GraphQL, graphql.ini, exp:react:config, site.config.json, Protokoll, sevenx_themes_react-ssr-build.log
type: help
---
# Was der Installer von sevenx_multisite_react tut

Zusätzlich zu allem, was `sevenx_multisite` installiert, tut das React-Paket Folgendes:

1. **Es aktiviert die Erweiterung** `sevenx_themes_react`, nach `sevenx_themes_media`.
2. **Es setzt die Designliste** des öffentlichen Siteaccess `site` (und seiner Übersetzung `ger`) auf `react_media`,
   dann `media`, `ezwebin`, `standard`, `base`. Die zweite Site (`bold`, `bold_ger`) bleibt bei media; die
   Versionsansicht erlaubt `react_media`.
3. **Es schaltet GraphQL ein** in jedem Siteaccess auf `react_media`: Es schreibt dort `graphql.ini.append.php` mit
   `[GraphQLSettings] Enabled=enabled`, sofern die Datei nicht existiert.
4. **Es schreibt die Site-Einstellungen** für den Dienst: `exp:react:config --siteaccess=site` füllt
   `ssr/site.config.json` mit Site-Name, Beschreibung, Sprache, Menüs und Richtlinienseiten der installierten Site.
5. **Es baut den SSR-Dienst**, in dieser Reihenfolge:
   - npm ist erreichbar und Node.js ist 22 oder neuer: `npm run deps && npm run build` in
     `extension/sevenx_themes_react/ssr` (Protokoll: `var/log/sevenx_themes_react-ssr-build.log`);
   - sonst, oder wenn der Build fehlschlägt: das **vorgebaute Bundle** des Releases der Erweiterung
     (`sevenx_themes_react-ssr-dist-<Version>.tar.gz`), nur angenommen, wenn seine SHA-256 dem Wert entspricht, der in
     der Erweiterung festgehalten ist (`ssr/bundle.sha256`);
   - sonst nichts: Die Website liefert PHP-media aus und kann später gebaut werden.
6. **Es gibt aus, wie der Dienst läuft**, zum Beispiel:

```text
  with vcc:     vcc node enable <site> --prefix=/ --siteaccess=site --entry=<root>/extension/sevenx_themes_react/ssr/dist/server.js
  with systemd: the unit template in <root>/extension/sevenx_themes_react/ssr/systemd/ (README.md there), with EXP_SSR_SITEACCESS=site and EXP_SSR_PATH_PREFIX=/
```

Jede Meldung steht auch in `var/log/sevenx_themes_react-install.log`.

## Den npm-Build überspringen

Auf einem Server ohne Node.js-Werkzeuge, oder um gezielt das geprüfte Bundle zu verwenden, setzen Sie
`EXP_REACT_SSR_NO_NPM=1` in der Umgebung des Installers.

## Verwandte Seiten

- [Das vorgebaute SSR-Bundle](das-vorgebaute-ssr-bundle.md)
- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md)
