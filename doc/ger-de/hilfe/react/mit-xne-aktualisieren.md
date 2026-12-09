---
title: Eine React-Site mit xne aktualisieren
audience: admin, hosting
category: hosting
order: 86
summary: Eine Installation mit Exponential React über xne aktualisieren - planen, Probelauf, Upgrade mit Sicherungspunkt und automatischer Rücknahme, sevenx_themes_react mit --package auf ein Release bringen, der Upgrade-Schritt, der das geprüfte SSR-Bundle einsetzt, und der Neustart danach.
keywords: Upgrade, aktualisieren, xne, xne plan, xne upgrade, xne rollback, --package, se7enxweb/sevenx-themes-react, exp:upgrade, expReactUpgradeStepSsrBundle, ssr/dist, Bundle, Neustart, Sicherungspunkt, Composer
type: help
---
# Eine React-Site mit xne aktualisieren

Aktualisieren Sie Exponential-Installationen mit **xne**, nie von Hand: xne plant das Upgrade, legt einen geprüften
Sicherungspunkt an, wendet das Upgrade an, prüft das Ergebnis und nimmt alles selbst zurück, wenn ein Schritt
fehlschlägt.

## Schritte

```bash
xne detect  --root=/var/www/vhosts/<Konto>/doc/<Host>
xne plan    --root=/var/www/vhosts/<Konto>/doc/<Host> --json
xne upgrade --root=/var/www/vhosts/<Konto>/doc/<Host> --dry-run
xne upgrade --root=/var/www/vhosts/<Konto>/doc/<Host> --json
```

Lesen Sie zuerst `blocked` und `warnings` im Plan.

## Die React-Erweiterung auf ein Release bringen

`--package` bringt ein installiertes Erweiterungspaket im selben Upgrade auf einen Release-Tag:

```bash
xne upgrade --root=/var/www/vhosts/<Konto>/doc/<Host> --package=se7enxweb/sevenx-themes-react:0.0.1.6 --dry-run
```

Der Tag muss im Repository der Erweiterung existieren; xne prüft danach `composer.lock` und nimmt sonst alles zurück.

## Der SSR-Dienst nach dem Upgrade

Composer bringt die Quellen der Erweiterung, nicht ihren Build (`ssr/dist`). Der Upgrade-Schritt
**`expReactUpgradeStepSsrBundle`** (`6.0.15-sevenx-themes-react-ssr-bundle`, Stufe scripts), den xne über
`exp:upgrade` des Kernels ausführt, setzt ihn wieder ein:

- wenn `ssr/dist/server.js` fehlt oder `ssr/dist` ein älteres Release-Bundle ist;
- er lädt `sevenx_themes_react-ssr-dist-<Version>.tar.gz` der installierten Version und nimmt es nur an, wenn seine
  SHA-256 `ssr/bundle.sha256` entspricht;
- ein eigener Build (`npm run build`, ohne die Bundle-Markierung) wird nie ersetzt.

Prüfen, ohne etwas zu ändern: `./console exp:upgrade --stages=scripts`.

## Danach

1. Starten Sie den SSR-Dienst neu: `vcc node restart <Site>` oder `systemctl restart exp-react-ssr@<Benutzer>`.
2. Führen Sie `exp:react:config` aus, wenn das Release die Site-Einstellungen geändert hat; Ihre Schalter bleiben.
3. Prüfen Sie: `curl -sI https://<Host>/ | grep -i '^x-exp-render'` und `exp:react:parity` für einige Seiten.

Wenn etwas schiefgeht: `xne rollback --root=...` bringt Dateien und Datenbank auf den Sicherungspunkt zurück.

## Verwandte Seiten

- [Das vorgebaute SSR-Bundle](das-vorgebaute-ssr-bundle.md)
- [Mit Git aktualisieren](../mit-git-aktualisieren.md)
