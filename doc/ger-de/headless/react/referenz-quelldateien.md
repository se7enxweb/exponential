# Referenz: Quelldateien des SSR-Dienstes

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Karte des Repositorys `sevenx_themes_react` (installiert unter `extension/sevenx_themes_react`): was jede Datei
tut und wann Sie sie öffnen. Der SSR-Dienst ist TypeScript (strict) mit React 19, gebaut mit Vite; ein Build bedient
jede Installation.

## Der Dienst: `ssr/src/`

| Datei | Aufgabe |
|---|---|
| `server.ts` | der HTTP-Server: Routing, Ablehnungen, Seitencache, Such-Cache, Sitzungsseiten, Aufwärmen, Purge, Health, Webhook, Auslieferung der Assets, Start und Stopp |
| `lib.ts` | reine Hilfsfunktionen ohne Netz und React, gebaut als `dist/lib.js` für die Tests: `readConfig`, `parseRequestPath`, `MODULE_PAGES`, `moduleRoute`, `RENDERED_BLOCKS`, `unportedBlock`, `layoutDeclineReason`, `kernelErrorPage`, `jsonForScript`, `linkHref`, `searchViewPath` und weitere |
| `data.ts` | alles, was aus der API gelesen wird: `makeClient`, `signedFetch`, `pageQuery`, `ITEM_SELECTION`, `toItem`, `toFull`, `loadPage`, `loadModulePage`, `loadNodeViewPage`, `loadSessionForms`, `whyNoContent`, `LAYOUT_PAGES`, `REDIRECT_TO_ROOT` |
| `types.ts` | die serialisierbaren Daten einer Seite (`PageData`, `DocumentData`, `BlockData`, `Item`, `FullData` ...), für die Hydration an den Browser gesendet |
| `Document.tsx` | das ganze HTML-Dokument: Kopfbereich von media, Layout- oder Modul-Body, die Hydrationsdaten `exp-react-data`, JSON-LD |
| `client.tsx` | der Einstieg im Browser: `hydrateRoot(document, ...)`, dann der Editor-Chunk für angemeldete Benutzer |
| `render.ts` | das Dokument einer Seite für die Tests (`dist/render.js`) |
| `siteconfig.ts` | liest `site.config.json` (oder `EXP_SSR_SITE_CONFIG`) erneut, wenn sie sich ändert |
| `theme.ts` | liest die Stylesheet-Links und das erste Kopf-Skript aus dem Kopfbereich von media (Cache fünf Minuten, `EXP_SSR_HEAD_TIMEOUT_MS`) |
| `apicache.ts` | der API-Antwortcache: Speicher-Store, Valkey-Store, `cacheKey`, `cacheable`, `cachingFetch`, Leeren nach Tag |
| `resp.ts` | ein minimaler Valkey/Redis-Client (RESP2 über TCP, TLS oder einen Unix-Socket) |
| `webhook.ts` | der Empfänger der Webhooks des Kernels, `MAX_WEBHOOK_BODY` 1 MiB |
| `selfsign.ts` | die Eigenanfrage-Signatur `X-Exp-Self` des Request Shield |
| `videothumb.ts` | das Vorschaubild eines YouTube-Videos, so gewählt wie `video_thumbnail()` von media |
| `tourdata.ts` | die Daten der Showcase-Tour |
| `pagelayout/Header.tsx`, `Footer.tsx`, `CookieControl.tsx` | Kopfbereich (Menüs, Suche, Benutzermenü, Farbmodus), Fußbereich und Cookie-Steuerung von media |
| `explayouts/Layout.tsx` | Layouts, Zonen und Blöcke mit dem Markup von media |
| `explayouts/LoadMore.tsx`, `loadmore-markup.ts` | seitenweise Sammlungen und ihr Link „Mehr laden“ |
| `content/full.tsx` | die Vollansichten (`FULL_VIEWS`) |
| `content/views.tsx` | die Listenansichten (`overlay`, `standard`, `line`, `mini` ...) |
| `content/ContactForm.tsx` | `ng_contact_form`, sendet an den Kernel |
| `content/tour.tsx` | die Seite der Showcase-Tour |
| `module/*.tsx` | Modulseiten: `Login`, `Profile`, `Register`, `ForgotPassword`, `Basket`, `Wishlist`, `Search`, `Navigator`, `Sitemap`, `TagCloud`, `ErrorPage` |
| `module/search.ts` | die Daten der Suchseite aus `searchPage` |
| `edit/index.ts` | Inline-Bearbeitung für angemeldete Benutzer (ein eigener Chunk) |

## Build, Tests und Betrieb

| Pfad | Aufgabe |
|---|---|
| `ssr/package.json` | Skripte `deps`, `typecheck`, `build`, `test`, `start`; Node `>=22`; die Pakete `@exponentialcms/*` von npm (`^1.0.2`) |
| `ssr/vite.client.config.ts` | das Browser-Bundle nach `dist/client/` mit seinem Manifest |
| `ssr/vite.server.config.ts` | `dist/server.js` und die Test-Einstiege `lib`, `apicache`, `webhook`, `selfsign`, `loadmore`, `render`, mit eingebautem React und SDK |
| `ssr/bundle.sha256` | der SHA-256 des vorgebauten Release-Pakets, festgelegt im getaggten Release |
| `ssr/site.config.json` | die Site-Einstellungen (geschrieben von `exp:react:config`) |
| `ssr/test/*.test.mjs` | die Unit-Tests (`node --test`) |
| `ssr/scripts/screens.mjs` | der Bildschirmfoto-Vergleich von `exp:react:parity --screens` |
| `ssr/systemd/exp-react-ssr@.service`, `example.env`, `README.md` | die systemd-Unit, ihre Umgebung und das nginx-Snippet |

## PHP und Einstellungen

| Pfad | Aufgabe |
|---|---|
| `bin/php/reactparity.php` | `exp:react:parity` |
| `bin/php/reactconfig.php` | `exp:react:config` |
| `classes/expreactparitydom.php` | die normalisierten DOM-Tokens des Paritätsvergleichs |
| `classes/expreactupgradestepssrbundle.php` | der Upgrade-Schritt `6.0.15-sevenx-themes-react-ssr-bundle` (Stufe `scripts`) |
| `settings/design.ini.append.php`, `settings/upgrade.ini.append.php`, `settings/siteaccess/react/*` | siehe [Referenz: INI-Einstellungen](referenz-ini-einstellungen.md) |
| `doc/siteaccess/react/` | eine Anleitung und ein Beispiel für einen Test-Siteaccess neben der media-Site |
| `design/react_media/` | das Design, bewusst leer: alles fällt auf media durch |
| `tests/parity-dom-test.php`, `tests/ssr-bundle-unpack-test.php` | PHP-Tests |
| `tests/ci/php-server-router.php`, `tests/ci/parity-report.php` | der Router des Paritäts-Workflows (leitet `/api/` an `index_rest.php`) und sein Bericht |
| `.github/workflows/ci.yml`, `parity.yml` | CI und der Paritätsnachweis auf sieben Datenbank-Engines |

## Siehe auch

- [Testen: Unit, PHP und Parität](testen.md)
- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
- [Die Bestandteile: Design, SSR-Dienst, Befehle, Site-Paket](architektur-bestandteile.md)
