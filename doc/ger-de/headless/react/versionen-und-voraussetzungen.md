# Versionen und Voraussetzungen
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Welche Versionen von Exponential, PHP, Node.js und React das React-Design braucht, welche Kernel-Funktionen jeder
Teil nutzt und wie die Versionen der Erweiterung und ihres SSR-Pakets gezählt werden.

## Die Erweiterung

| Punkt | Wert |
|---|---|
| Erweiterung | `sevenx_themes_react` |
| Composer-Paket | `se7enxweb/sevenx-themes-react` |
| Aktuelle Version | 0.0.1.5 (die `composer.json` des Kernels verlangt `~0.0.1.5`) |
| PHP | `^7.4 \|\| ^8.0` (`composer.json`); PHP-Teile sind die beiden Konsolenbefehle und der Upgrade-Schritt |
| Lizenz | `MIT OR LGPL-2.1-or-later OR GPL-2.0-or-later` |
| Benötigt | `sevenx_themes_media` (das Design `media`: Stylesheets, Bilder, Templates, Rückfall) |

Die Versionsnummern zählen an der letzten Stelle weiter (0.0.1.4, 0.0.1.5, dann 0.0.1.6 ...). Die Version steht in
`ezinfo.php` und `extension.xml`, und die SHA-256 des vorgebauten SSR-Pakets der Version ist im selben getaggten
Commit in `ssr/bundle.sha256` festgeschrieben:

```text
4530f0e1600d6e2cb4b30dbc0265854e42fe456e8fdc6e4b882a58b8e6ba2514  sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz
```

## Der SSR-Dienst

| Punkt | Wert |
|---|---|
| Node.js | 22 oder neuer (`"engines": {"node": ">=22"}`); die CI der Erweiterung baut und testet mit 22 und 24 |
| React | `react` und `react-dom` `^19.2.0` |
| Build | Vite 7 (`vite.client.config.ts`, `vite.server.config.ts`), TypeScript 5.9 im strikten Modus |
| SDK | [`@exponentialcms/client`](https://www.npmjs.com/package/@exponentialcms/client), [`layouts`](https://www.npmjs.com/package/@exponentialcms/layouts), [`query`](https://www.npmjs.com/package/@exponentialcms/query), [`react`](https://www.npmjs.com/package/@exponentialcms/react), [`richtext`](https://www.npmjs.com/package/@exponentialcms/richtext), [`write`](https://www.npmjs.com/package/@exponentialcms/write), von npm mit `^1.0.2`-Bereichen (1.0.2 bei Release 0.0.1.16); `ssr/package-lock.json` löst sie aus `registry.npmjs.org` auf |
| Laufzeitdateien | `ssr/dist/server.js`, `ssr/dist/lib.js` und das Browser-Paket `ssr/dist/client/`; zur Laufzeit keine `node_modules` |

vcc wählt die Node-Builds von Plesk (`/opt/plesk/node/<major>/bin/node`), bevorzugt 24, dann 22, und lehnt einen
Knoten ohne Node 22 oder neuer ab.

## Der Kernel

Der Dienst liest alles über den API-Vertrag. Diese Kernel-Funktionen von Exponential 6.0.15 (Branch main,
Dezember 2026) werden genutzt:

| Kernel-Funktion | Genutzt für | Ohne sie |
|---|---|---|
| GraphQL-API für den Siteaccess (`exp:graphql:enable`) | jede Seite | jede Seite kommt von PHP |
| `view.resolve` mit `kernelError` (Bereich `view`) | 404-Seiten von media, gezeichnet von React | die 404-Seite kommt von PHP |
| `search.page` / `searchPage` (Bereich `search`) | die Suchseite | die Suchseite kommt von PHP |
| `accountForms` (`expGraphQLAccountFormsExtension`) | Anmeldung, Profil, Registrierung, Warenkorb für eine Sitzung | diese Seiten kommen von PHP |
| `Content.formFields` | Kontaktformulare | das Kontaktformular kommt von PHP |
| `LayoutBlock.totalCount` | seitenweise Layout-Sammlungen ("Mehr laden") | die Layout-Abfrage läuft ohne Summen; seitenweise Blöcke werden abgelehnt |

Die Pull Requests des Kernels, die sie gebracht haben: `kernelError` für `view.resolve` und `seo.resolve` (482),
`search.page` (479, verfeinert in 486), Kontoformulare (484), `Content.formFields` (478).

Einige davon prüft der Dienst zur Laufzeit: Eine Layout-Abfrage, die für `totalCount` abgelehnt wird, wiederholt er
ohne das Feld und fragt nach fünf Minuten erneut, und ein fehlendes `viewResolve` überlässt Fehlerseiten einfach PHP.
Ein neuerer Kernel erreicht die Seiten ohne Neustart des Dienstes.

## Das Frontend

| Frontend | Version |
|---|---|
| vcc-node-Engine (Plesk) | vcc 0.2.6 oder neuer; `--prefix=/` für einen ganzen Host ab der vcc-Version vom 07.12.2026 |
| node-Modul von Velocity | die Velocity-Version, die das Modul `node` enthält (`docs/node.md` im Velocity-Repository) |
| einfaches nginx | jedes nginx mit `proxy_intercept_errors` und benannten Locations |

## Browser

Die Seiten sind HTML und CSS von media. Die Hydration braucht einen Browser mit ES-Modulen (`type="module"`); ohne
sie oder mit abgeschaltetem JavaScript ist das HTML des Servers eine vollständige Seite.

## Siehe auch

- [Die Bestandteile](architektur-bestandteile.md)
- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [Das vorgebaute Paket](vorgebautes-paket.md)
- [Kompatibilität und Upgrades der API](../kompatibilitaet-und-upgrades.md)
