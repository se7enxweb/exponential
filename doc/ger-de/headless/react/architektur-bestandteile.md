# Die Bestandteile: Design, SSR-Dienst, Befehle, Site-Paket
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Was `sevenx_themes_react` enthält, was jeder Teil tut und wie die Teile vom Kernel und vom Design media abhängen.
Lesen Sie diese Seite, bevor Sie etwas ändern, damit Sie wissen, in welchen Teil eine Änderung gehört.

## Die Erweiterung auf einen Blick

```text
extension/sevenx_themes_react/
  design/react_media/                 das Design (absichtlich leer)
  settings/design.ini.append.php      DesignExtensions[]=sevenx_themes_react
  settings/upgrade.ini.append.php     ExtensionStepList[]=expReactUpgradeStepSsrBundle
  settings/siteaccess/react/          die Einstellungen der media-Site für einen Siteaccess namens react
  classes/expreactparitydom.php       die normalisierten DOM-Tokens von exp:react:parity
  classes/expreactupgradestepssrbundle.php
  bin/php/reactparity.php             exp:react:parity
  bin/php/reactconfig.php             exp:react:config
  ssr/                                der SSR-Dienst (Quellen, Tests, systemd-Unit, site.config.json)
  translations/                       die Fußzeile, die React nennt
  doc/                                Anleitungen für React-Designer und Integratoren (EN, DE)
```

## Das Design `react_media`

Der Design-Ordner enthält keine Templates. Ein Siteaccess nennt ihn zuerst und `media` direkt danach:

```ini
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

So kommen alle Templates, Stylesheets, Bilder und Schriften von media, und wann immer der SSR-Dienst nicht antwortet,
stellt derselbe Siteaccess mit PHP media dar. Siehe [Die Designkette](designkette.md).

## Der SSR-Dienst (`ssr/`)

| Datei | Aufgabe |
|---|---|
| `src/server.ts` | der HTTP-Server: Weiterleitung, Ablehnungen, Seitencache, Aufwärmen, Endpunkte für Leerung und Webhook |
| `src/lib.ts` | reine Hilfsfunktionen (kein Netz, kein React): Konfiguration, Pfade, Blockregeln, Modulrouten, Fehlerseiten |
| `src/data.ts` | die API-Abfragen: `loadPage()`, `loadModulePage()`, `loadNodeViewPage()`, `loadSessionForms()` |
| `src/Document.tsx` | das ganze HTML-Dokument: Kopfbereich von media, Pagelayout, Layout, Hydration-Daten |
| `src/explayouts/Layout.tsx` | Layouts, Zonen und Blöcke mit dem Markup von media |
| `src/content/full.tsx`, `views.tsx` | Vollansichten (`FULL_VIEWS`) und Listenansichten |
| `src/module/*` | Modulseiten: Suche, Anmeldung, Profil, Registrierung, Sitemap, Tag-Wolke, Fehlerseite |
| `src/apicache.ts`, `resp.ts` | der API-Antwortcache und sein kleiner Valkey/Redis-Client |
| `src/webhook.ts`, `selfsign.ts`, `theme.ts` | die Webhooks des Kernels, die Signatur `X-Exp-Self`, der Kopfbereich von media |
| `src/client.tsx`, `src/edit/` | der Browser-Einstieg (Hydration) und der Chunk des Inline-Editors |

Der Build ist eine Serverdatei plus das Browser-Paket; siehe [Den SSR-Dienst bauen](ssr-dienst-bauen.md).

## Die Konsolenbefehle

```bash
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --min=99
./console exp:react:config --siteaccess=react --dry-run
```

`exp:react:parity` holt jede Seite zweimal (PHP mit `X-Exp-SSR: off` und React) und vergleicht das normalisierte DOM
von Body und Kopfbereich; `--screens=<dir>` ergänzt Bildschirmfotos. `exp:react:config` schreibt
`ssr/site.config.json` aus `site.ini`, `menu.ini` und `shop.ini` des Siteaccess.

## Der Upgrade-Schritt

`expReactUpgradeStepSsrBundle` (ID `6.0.15-sevenx-themes-react-ssr-bundle`, Stufe `scripts`) lädt das vorgebaute
Paket der installierten Version, prüft es gegen `ssr/bundle.sha256` und entpackt es nach `ssr/dist`. Einen eigenen
Build ersetzt er nie. Siehe [Der Upgrade-Schritt](upgrade-schritt-ssr-paket.md).

## Das Site-Paket

`sevenx_multisite_react` ist das media-Multisite-Paket mit aktiver Erweiterung und `react_media` auf dem öffentlichen
Siteaccess. Sein Schritt nach der Installation schaltet GraphQL ein, führt `exp:react:config` aus, baut den Dienst mit
npm oder installiert das vorgebaute Paket der Version (geprüft gegen die festgeschriebene SHA-256) und gibt die Zeilen
aus, die ihn starten. Siehe [Das Site-Paket](site-paket.md).

## Was außerhalb der Erweiterung liegt

| Teil | Wo |
|---|---|
| Die API-Operationen (`viewResolve`, `searchPage`, `accountForms`, `formFields`) | im Kernel von Exponential |
| Die Route zu Node mit dem PHP-Rückfall | vcc, das node-Modul von Velocity oder Ihr nginx |
| Das SDK (`@exponentialcms/*`) | npm ([die veröffentlichten Pakete](../typescript-sdk.md#die-veröffentlichten-pakete)), in den Build eingebunden |
| Die Stylesheets, Bilder und PHP-Templates | `sevenx_themes_media` |

## Siehe auch

- [Anfrageablauf](anfrageablauf.md)
- [Von den Templates von media zu React-Komponenten](template-zu-komponente.md)
- [Referenz: Quelldateien](referenz-quelldateien.md)
- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
