# Das Site-Paket sevenx_multisite_react

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`sevenx_multisite_react` installiert eine vollständige Exponential-Site, deren öffentliche Seiten React rendert. Es
ist das Paket `sevenx_multisite` (die media-Multisite mit Demo-Inhalten, Benutzern und Rollen) plus die Erweiterung
`sevenx_themes_react`, das Design `react_media` für den öffentlichen Siteaccess und ein weiterer Schritt nach der
Installation, der den SSR-Dienst baut. Die öffentliche Demo react.demo.exponential.earth wird aus diesem Paket neu
aufgebaut.

## Was es gegenüber sevenx_multisite ändert

| Teil | sevenx_multisite_react |
|---|---|
| Erweiterungen | `sevenx_themes_react` in der Erweiterungsliste, direkt nach `sevenx_themes_media` (also in `ActiveExtensions[]`) |
| Öffentlicher Siteaccess und seine Übersetzung | `SiteDesign=react_media`, dann `media`, `ezwebin`, `standard`, `base` |
| Andere öffentliche Siteaccesses | bleiben bei `media` |
| Versionsansicht | erlaubt `react_media` |
| Nach der Installation | `postInstallBuildReactSSR` als letzter Schritt |

Alles andere (Namen der Siteaccesses, Benutzer, Rollen, Demo-Inhalte) entspricht `sevenx_multisite`.

## Installieren

Von der Konsole, so wie es die CI des Kernels und der Paritäts-Workflow der Erweiterung tun:

```bash
php bin/php/install.php --db=sqlite --package=sevenx_multisite_react --url=https://www.example.com \
    --password='<Admin-Passwort>' --title="Fit & Healthy" --apply --no-crontab
cat var/log/sevenx_themes_react-install.log
grep '^SiteDesign=' settings/siteaccess/site/site.ini.append.php
```

Die Erweiterung selbst kommt über Composer (`composer require se7enxweb/sevenx-themes-react`); die `composer.json`
des Kernels verlangt sie bereits.

## Der Schritt nach der Installation

`postInstallBuildReactSSR` lässt die Installation nie scheitern. Er meldet, was er getan hat, auf der Konsole und in
`var/log/sevenx_themes_react-install.log`:

1. **GraphQL an**: Jeder Siteaccess mit `react_media` erhält `settings/siteaccess/<name>/graphql.ini.append.php` mit
   `[GraphQLSettings] Enabled=enabled` (eine vorhandene Datei bleibt unberührt).
2. **Site-Einstellungen**: `exp:react:config --siteaccess=<öffentlicher Siteaccess>` schreibt
   `ssr/site.config.json`.
3. **Build**: Mit einem npm, dessen Node.js 22 oder neuer ist (aus dem `PATH`, `/opt/plesk/node/*/bin/npm` von
   Plesk, `/usr/bin/npm`, `/usr/local/bin/npm`), `npm run deps && npm run build` in `ssr/`, protokolliert in
   `var/log/sevenx_themes_react-ssr-build.log`. Die SDK-Pakete kommen von npm (`^1.0.2`); der Build braucht keinen
   Zugang zu GitHub. `EXP_REACT_SSR_NO_NPM=1` in der Umgebung des Installers überspringt den Build.
4. **Vorgebautes Paket**: Gibt es keinen Build, die Release-Datei `sevenx_themes_react-ssr-dist-<version>.tar.gz`
   der installierten Version, angenommen nur bei passender SHA-256.
5. **Sonst** liefert die Site das Design media über PHP aus; das Protokoll sagt, wie Sie später bauen.

Zum Schluss gibt er aus, wie Sie den Dienst betreiben:

```text
with vcc:     vcc node enable <site> --prefix=/ --siteaccess=<siteaccess> --entry=<ssr>/dist/server.js
with systemd: the unit template in <ssr>/systemd/ (README.md there), with EXP_SSR_SITEACCESS=<siteaccess> and EXP_SSR_PATH_PREFIX=/
```

## Woher Sie es bekommen

Das Paket liegt in `sevenx-ezpackage` und auf dem Paketserver von Exponential und wird zusammen mit der Erweiterung
aktualisiert. Wählen Sie es im Installer oder auf der Kommandozeile mit seinem Namen; das normale `sevenx_multisite`
bleibt die PHP-media-Site.

## Nach der Installation

```bash
curl -s http://127.0.0.1:7390/_ssr/health              # sobald der Dienst läuft
curl -sI https://www.example.com/ | grep -i '^x-exp-render'
./console exp:react:parity --url=https://www.example.com/ --min=96
```

## Siehe auch

- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [Das vorgebaute Paket und seine festgelegte SHA-256](vorgebautes-paket.md)
- [site.config.json und exp:react:config](site-konfiguration.md)
- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
- [Pakete](../../anleitungen/pakete.md)
