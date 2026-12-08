---
title: React zu einer bestehenden Media-Site hinzufügen
audience: website-creator, admin, hosting
category: website-creation
order: 43
summary: Eine laufende Media-Site Schritt für Schritt zur React-Site machen - Erweiterung installieren, Designliste setzen, GraphQL einschalten, site.config.json schreiben, den Dienst bauen und starten, das Präfix weiterleiten - ohne Inhalte anzufassen.
keywords: auf React umstellen, bestehende Site, media, react_media, composer require, ActiveExtensions, SiteDesign, AdditionalSiteDesignList, exp:graphql:enable, exp:react:config, npm run build, vcc node enable, Caches leeren, Schritt für Schritt
type: help
---
# React zu einer bestehenden Media-Site hinzufügen

Inhalte, Adressen und Einstellungen bleiben, wie sie sind. Bis zum letzten Schritt sieht die Website genauso aus und
funktioniert genauso wie vorher.

## Schritte

1. **Installieren Sie die Erweiterung**:

   ```bash
   composer require se7enxweb/sevenx-themes-react
   ```

2. **Aktivieren Sie sie**: `ActiveExtensions[]=sevenx_themes_react` in `settings/override/site.ini.append.php`, oder
   `ActiveAccessExtensions[]=sevenx_themes_react` im Siteaccess.
3. **Wählen Sie den Siteaccess**: einen neuen Test-Siteaccess `react` neben der Site
   ([wie](siteaccesses-react-site-admin-editor.md)), oder den eigenen Siteaccess der Site.
4. **Setzen Sie seine Designliste** auf `react_media`, dann `media`, `ezwebin`, `standard`, `base`.
5. **Schalten Sie die GraphQL-API** dafür ein:

   ```bash
   ./console exp:graphql:enable --siteaccess=react --apply
   ```

6. **Schreiben Sie die Site-Einstellungen** für den Dienst:

   ```bash
   ./console exp:react:config --siteaccess=react
   ```

7. **Bauen Sie den Dienst** (Node.js 22 oder neuer), oder lassen Sie den Upgrade-Schritt das vorgebaute Bundle
   einsetzen:

   ```bash
   cd extension/sevenx_themes_react/ssr && npm run deps && npm run build
   ```

8. **Leeren Sie die Caches** in dieser Reihenfolge: `--clear-tag=ini`, dann template, template-override und
   design_base.
9. **Starten Sie den Dienst und leiten Sie das Präfix** an ihn weiter: [mit vcc](mit-vcc-betreiben.md),
   [mit Velocity](mit-velocity-betreiben.md) oder [mit systemd und nginx](mit-systemd-und-nginx-betreiben.md).

## Prüfen

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'     # react-ssr
./console exp:react:parity --url=https://www.example.com/react/
```

## Danach

- Richten Sie den Veröffentlichungs-Webhook ein, damit Änderungen innerhalb einer Minute erscheinen:
  [Leeren mit dem Webhook](leeren-mit-dem-webhook.md).
- Schalten Sie Seitentypen einzeln ein, während Sie sie prüfen: [Seitentypen ein- und ausschalten](seitentypen-ein-und-ausschalten.md).

## Verwandte Seiten

- [Zurück zu media wechseln](zurueck-zu-media-wechseln.md)
