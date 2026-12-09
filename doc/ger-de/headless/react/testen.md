# Testen: Unit, PHP und Parität

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`sevenx_themes_react` wird in drei Schichten getestet: Unit-Tests des SSR-Dienstes mit dem eingebauten Test-Runner von
Node, PHP-Tests der Paritätswerkzeuge und des Upgrade-Schritts, und der Paritätsnachweis, der eine ganze Site
installiert und ihre Seiten mit dem PHP-Design media vergleicht. Alle drei laufen in der CI der Erweiterung, alle drei
auch auf dem Rechner eines Entwicklers.

## Schicht 1: der SSR-Dienst (`node --test`)

```bash
cd extension/sevenx_themes_react/ssr
npm run deps
npm run typecheck        # tsc --noEmit, strict
npm test                 # npm run build, then node --test test/*.test.mjs
```

Die Tests importieren den **Build** (`dist/lib.js`, `dist/apicache.js`, `dist/webhook.js`, `dist/selfsign.js`,
`dist/render.js`, `dist/loadmore.js` ...), prüfen also genau das, was ausgeliefert wird; deshalb baut `npm test` zuerst.

| Datei | Tests | Prüft |
|---|---|---|
| `lib.test.mjs` | 28 | `readConfig` (nur Loopback, Origin Pflicht), `parseRequestPath`, `aliasHref`, Blockklassen, Links, `layoutDeclineReason` |
| `apicache.test.mjs` | 10 | den API-Antwortcache: was behalten wird, Tags, Leeren |
| `basket.test.mjs` | 8 | die Ansichten von Sitzungswarenkorb und Merkliste |
| `loadmore.test.mjs` | 7 | das Markup seitenweiser Sammlungen und das Anhängen einer Seite |
| `module.test.mjs` | 6 | welche Modulseiten React zeichnet (`moduleRoute`), `hasSession` |
| `nodeview.test.mjs` | 5 | die Routen von Sitemap und Tag-Wolke und ihre Schalter |
| `webhook.test.mjs` | 5 | signierte Webhooks leeren, unsignierte werden abgelehnt |
| `search.test.mjs` | 4 | View-Parameter und Daten der Suchseite |
| `theme.test.mjs` | 4 | das Lesen der Stylesheets aus dem Kopfbereich von media |
| `errors.test.mjs` | 3 | die Fehlerseiten von media für `kernelError` 20 und 3 |
| `head.test.mjs` | 3 | den Kopfbereich des Dokuments (Titel, Open Graph) |
| `selfsign.test.mjs` | 2 | die Signatur `X-Exp-Self` |

Ein neuer Test folgt demselben Muster; halten Sie neue Logik als reine Funktionen in `lib.ts`, damit sie so testbar
ist:

```js
// ssr/test/prefix.test.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { aliasHref, normalizePrefix } from '../dist/lib.js';

test('a prefix without slashes still links inside the siteaccess', () => {
  assert.equal(aliasHref(normalizePrefix('react/'), 'recipes'), '/react/recipes');
});
```

## Schicht 2: PHP

```bash
php tests/parity-dom-test.php          # the normalized DOM tokens of exp:react:parity
php tests/ssr-bundle-unpack-test.php   # the upgrade step that unpacks the prebuilt bundle
```

Die CI der Erweiterung führt beide über den gemeinsamen Erweiterungs-Workflow aus (PHP-Lint auf jeder Version, die
`composer.json` zulässt), prüft, dass `ezinfo.php`, `extension.xml`, `composer.json` und `ssr/package.json` bei Version
und Lizenz übereinstimmen, und führt Schicht 1 auf Node.js 22 und 24 aus.

## Schicht 3: Parität

```bash
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes \
    --ssr=http://127.0.0.1:7390 --min=99
./console exp:react:parity --url=https://www.example.com/react/ --screens=var/parity-screens
```

Jede Seite wird als PHP media (`X-Exp-SSR: off`) und als React geholt, beide werden in Tokens zerlegt (Elemente,
maßgebliche Attribute, Text), und die Ähnlichkeit des Body muss `--min` Prozent erreichen (Standard 100);
unterschiedliche Statuscodes lassen den Test ebenfalls scheitern. `--screens` ergänzt Bildschirmfotos (1440 sowie 960
mit Skalierung 2, hell und dunkel; braucht Playwright in `ssr/`). Die vollständige Methode mit dem breiteren Gate (375,
768 und 1440 px, ohne JavaScript, Hydrations- und Konsolenprüfung) steht in [Das Paritäts-Gate](paritaets-gate.md).

Der Workflow `.github/workflows/parity.yml` installiert `sevenx_multisite_react` aus dem Hauptzweig des Kernels auf
sieben Datenbank-Engines (SQLite, MySQL 8.4, PostgreSQL 17, MongoDB 7, Oracle Free 23, SQL Server 2022, Firebird 5),
startet den Dienst mit Valkey, registriert den Webhook, prüft seinen signierten Ping und führt den Paritätsbefehl mit
der Untergrenze `PARITY_MIN` aus (heute 96; Ziel 99,9). Er läuft bei Pushes, Pull Requests und nachts um 03:17 UTC.

## Eine Änderung testen, bevor sie Besucher erreicht

1. Bauen Sie und starten Sie einen zweiten Dienst auf einem anderen Port mit `EXP_SSR_WARM=off` und eigenem
   `EXP_SSR_CACHE_DIR`.
2. Vergleichen Sie mit `--ssr=http://127.0.0.1:<port>` dagegen: Die Front liefert weiter den alten Build.
3. Liefern Sie den Build aus und starten Sie den echten Dienst erst neu, wenn die Parität hält.

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
- [Hydrationsabweichungen](hydration-abweichungen.md)
- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
- [Referenz: Quelldateien](referenz-quelldateien.md)
