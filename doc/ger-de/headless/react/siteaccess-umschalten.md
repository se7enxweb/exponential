# Einen Siteaccess zwischen media und react_media umschalten

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`react_media` ist das Design `media`, gerendert von React. Beide nutzen dieselben Inhalte, dieselben URL-Aliase und
dieselben Stylesheets; ein Siteaccess lässt sich daher jederzeit in beide Richtungen umschalten, und ein
Test-Siteaccess kann neben der media-Site auf denselben Inhalten laufen. Diese Seite beschreibt die Schritte für den
Betrieb in beiden Richtungen.

## Ein Test-Siteaccess neben der media-Site

1. Kopieren Sie den Siteaccess der media-Site: `settings/siteaccess/site/` nach `settings/siteaccess/react/`.
2. Setzen Sie in `settings/siteaccess/react/site.ini.append.php` die Designliste:

   ```ini
   [DesignSettings]
   SiteDesign=react_media
   AdditionalSiteDesignList[]
   AdditionalSiteDesignList[]=media
   AdditionalSiteDesignList[]=ezwebin
   AdditionalSiteDesignList[]=standard
   AdditionalSiteDesignList[]=base
   ```

3. In `settings/override/site.ini.append.php`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=sevenx_themes_react

   [SiteAccessSettings]
   AvailableSiteAccessList[]=react
   ```

   Mit `MatchOrder=uri;host` antwortet der Siteaccess unter `https://www.example.com/react/`. Nehmen Sie `react` in
   die Siteaccess-Beschränkung der Richtlinie `user/login` der Rolle Anonymous auf, damit sich Besucher dort anmelden
   können.
4. Schalten Sie die API dafür ein: `./console exp:graphql:enable --siteaccess=react --apply`, und in dessen
   `rest.ini.append.php` die Funktionsbereiche, die die Seiten nutzen (`[ApiOperationSettings] EnabledSetList[]=view`,
   und `search` für die Suchseite).
5. Leeren Sie die Caches in dieser Reihenfolge: `--clear-tag=ini`, dann template, template-override und
   design_base, dann content (`./console exp:velocity deploy` erledigt alles in dieser Reihenfolge).
6. Schreiben Sie die Site-Einstellungen und starten Sie den Dienst: `./console exp:react:config --siteaccess=react`,
   dann vcc, Velocity oder systemd ([vcc](betrieb-mit-vcc.md), [Velocity](betrieb-mit-velocity.md),
   [systemd](betrieb-mit-systemd-und-nginx.md)) mit `EXP_SSR_SITEACCESS=react` und `EXP_SSR_PATH_PREFIX=/react`.

Die Erweiterung bringt außerdem die Einstellungen der media-Site für einen Siteaccess namens `react` mit
(`settings/siteaccess/react/` der Erweiterung: Pfadpräfix, Übersetzungen, Menüs, Overrides, der Bereich `view`); die
eigenen Dateien der Installation haben Vorrang, deshalb gehört die Designliste in den Siteaccess der Installation.

Bis Schritt 6 erledigt ist, und immer wenn der Dienst nicht läuft, rendert der Siteaccess mit PHP media:
`react_media` hat keine eigenen Templates, die Designkette fällt also auf `media` zurück.

## Die Hauptsite umschalten

Genau dieselben Schritte im eigenen Siteaccess der Site (`site` und seine Übersetzungen). Das Site-Paket
`sevenx_multisite_react` tut das bei der Installation. Leiten Sie die ganze Site
(`vcc node enable <site> --prefix=/ ...`, `EXP_SSR_PATH_PREFIX=` leer) oder behalten Sie ein Präfix.

## Zurück zu media

1. Setzen Sie `SiteDesign=media` und nehmen Sie `media` aus `AdditionalSiteDesignList[]`.
2. Leeren Sie die Caches wie oben.
3. Leiten Sie das Präfix nicht mehr an Node: `vcc node disable <site>`, die nginx-Location entfernen oder die
   Option `node` der Velocity-Site.

Inhalte, URLs und Einstellungen sind gemeinsam; sonst ändert sich nichts. Um React zu behalten, aber für einige
Seiten auszusetzen, nutzen Sie stattdessen [die Schalter](schalter.md).

## Beide vergleichen

Jede Adresse lässt sich auf beide Arten abfragen: mit dem Request-Header `X-Exp-SSR: off` die PHP-Seite von media,
ohne ihn die React-Seite. `X-Exp-Render` in der Antwort sagt, wer geantwortet hat.

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-render'
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/recipes | grep -i '^x-exp-render'
./console exp:react:parity --url=https://www.example.com/react/recipes
```

## Siehe auch

- [Die Designkette](designkette.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Die Schalter](schalter.md)
- [Zurücknehmen](zuruecknehmen.md)
- [Das Paritäts-Gate](paritaets-gate.md)
