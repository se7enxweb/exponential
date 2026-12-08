---
title: Das vorgebaute SSR-Bundle
audience: admin, hosting
category: hosting
order: 87
summary: Der gebaute SSR-Dienst an jedem Release von sevenx_themes_react - sein Name, die SHA-256, die in der getaggten Erweiterung festgehalten ist (ssr/bundle.sha256), wer ihn installiert (der Installer des Seitenpakets, der Upgrade-Schritt), die Markierung, die Ihren eigenen Build schützt, und selbst bauen.
keywords: vorgebautes Bundle, ssr/dist, sevenx_themes_react-ssr-dist, tar.gz, SHA-256, bundle.sha256, .bundle.sha256, Release-Asset, GitHub-Release, npm run build, npm run deps, Offline-Installation, Prüfsumme, abgelehnt
type: help
---
# Das vorgebaute SSR-Bundle

Jedes Release von `sevenx_themes_react` hat den gebauten Dienst auf GitHub angehängt:
`sevenx_themes_react-ssr-dist-<Version>.tar.gz`. Damit kann ein Server ohne npm, oder ohne Zugang zu npm, React
betreiben.

## Wie es geprüft wird

Die SHA-256 des Bundles ist **in der Erweiterung selbst festgehalten**, in `ssr/bundle.sha256`, eingecheckt im
Versions-Commit vor dem Tag des Releases. Installer und Upgrade-Schritt nehmen den Download nur an, wenn seine SHA-256
diesem Wert entspricht, und lehnen ihn sonst ab. Die `.sha256`-Datei neben dem Bundle auf GitHub dient nur der
Bequemlichkeit und wird nie als vertrauenswürdig behandelt.

## Wer es verwendet

| Wer | Wann |
|---|---|
| Der Installer von `sevenx_multisite_react` | wenn npm nicht erreichbar ist oder der Build fehlschlägt (oder `EXP_REACT_SSR_NO_NPM=1`) |
| Der Upgrade-Schritt `expReactUpgradeStepSsrBundle` | wenn `ssr/dist` fehlt oder ein älteres Release-Bundle ist, nach einem Composer- oder xne-Update |

Die entpackte Kopie ist mit ihrer Prüfsumme markiert (`ssr/dist/.bundle.sha256`); das nächste Release ersetzt sie.

## Ihr eigener Build bleibt unberührt

Ein mit npm gebauter Stand hat keine Markierung und wird nie ersetzt:

```bash
cd extension/sevenx_themes_react/ssr
npm run deps && npm run build        # Node.js 22 oder neuer
```

## Nach einer Änderung

Starten Sie den Dienst neu, damit er das neue `ssr/dist` lädt.

## Verwandte Seiten

- [Mit xne aktualisieren](mit-xne-aktualisieren.md)
- [Was der Installer tut](was-der-installer-tut.md)
