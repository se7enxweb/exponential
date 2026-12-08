# Eine Installation mit React über xne aktualisieren

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Installation mit `react_media` wird wie jede andere Exponential-Installation aktualisiert: mit **xne**, dem
Upgrade-Werkzeug des Exponential Network. Es plant das Upgrade, legt einen geprüften Sicherungspunkt an, führt das
stufenweise Upgrade des Kernels aus und nimmt alles von selbst zurück, wenn ein Schritt scheitert. Diese Seite zeigt
die React-spezifischen Teile: das Erweiterungspaket, das SSR-Paket und den Neustart des Dienstes danach.

## Das stufenweise Upgrade in einer Tabelle

xne bewegt die Dateien und ruft dann das `exp:upgrade` des Kernels auf, dessen Schritte in Stufen gruppiert sind, die
immer in dieser Reihenfolge laufen (`expUpgradeRegistry::STAGES`):

| # | Stufe | Was sie tut | React-Anteil |
|---|---|---|---|
| 1 | `code` | der Checkout wird auf das Ziel bewegt | der Code des Kernels |
| 2 | `libraries` | `vendor/` und die Composer-Pakete, wie `composer.lock` sie nennt | die neuen Quellen von `sevenx_themes_react` (ohne Build) |
| 3 | `database` | Tabellen, Spalten, Zeilen, die das Release braucht | nichts von React |
| 4 | `scripts` | die PHP-Upgrade-Schritte des Kernels und der Erweiterungen | `expReactUpgradeStepSsrBundle` bringt das festgelegte `ssr/dist` an seinen Platz |
| 5 | `finish` | `exp:velocity deploy --kernel` und eine Anfrage an die Startseite | nur die PHP-Seite: der SSR-Dienst ist ein eigener Prozess |

## Schritt für Schritt

```bash
xne detect --root=/var/www/vhosts/example.com/doc/www.example.com
xne traps  --root=...
xne plan   --root=...                         # ändert nichts
xne upgrade --root=... --dry-run              # derselbe Plan, über den Upgrade-Befehl
xne upgrade --root=...                        # Sicherungspunkt, Dateien, Stufen, Gesundheitsprüfung
```

Das Ergebnis ist eine Zeile: `PASS: upgraded ... (backup <id>)`, `FAIL: <reason>; rolled back to backup <id>` oder
`REFUSED: ...`. Notieren Sie die Id des Sicherungspunkts; `xne rollback <id>` bringt Dateien und Datenbank später
dorthin zurück.

## Die Erweiterung auf ein Release bringen

Die Erweiterung ist ein Composer-Paket (`se7enxweb/sevenx-themes-react`). Die `composer.json` des Kernels legt die
Version fest, die zu einem Release gehört, zum Beispiel `~0.0.1.5`. Um die Erweiterung im selben Upgrade auf einen
neueren Release-Tag zu bringen:

```bash
xne plan    --root=... --package=se7enxweb/sevenx-themes-react:0.0.1.5
xne upgrade --root=... --package=se7enxweb/sevenx-themes-react:0.0.1.5
```

Der Plan lehnt ein Paket ab, das nicht installiert ist, keine Erweiterung ist, älter als die installierte Version ist
oder einen Tag nennt, den das Repository nicht hat. Nach dem Upgrade muss `composer.lock` diese Version nennen, sonst
scheitert die Gesundheitsprüfung und alles wird zurückgenommen.

Bei einer Installation, deren Erweiterungen lebendige Git-Checkouts sind, läuft Composer nie darüber:
`--skip-stage=libraries --reason="<warum>"`. Aktualisieren Sie dann den Checkout der Erweiterung selbst und lassen
Sie die Stufe scripts das Paket installieren.

## Das SSR-Paket im Upgrade

Die Stufe libraries ersetzt den Ordner der Erweiterung; danach fehlt `ssr/dist`. Die Stufe scripts bringt es zurück:
`expReactUpgradeStepSsrBundle` lädt das Paket der installierten Version und nimmt es nur an, wenn seine SHA-256
`ssr/bundle.sha256` entspricht. Das funktioniert, wenn die Erweiterung im Konsolenlauf aktiv ist (in
`ActiveExtensions[]`); die Prüfung und den Fall einer pro Siteaccess eingeschalteten Erweiterung beschreibt
[Der Upgrade-Schritt](upgrade-schritt-ssr-paket.md).

## Nach dem Upgrade

xne lädt die PHP-Seite neu (mit `Restart=auto` das PHP-FPM der Site und Velocity), startet aber den Node.js-Dienst
nicht neu. Tun Sie das und prüfen Sie dann:

```bash
vcc node restart <site>                         # oder: systemctl restart exp-react-ssr@<Site-Benutzer>
curl -s http://127.0.0.1:7390/_ssr/health       # Version, "client": true
./console exp:react:config --siteaccess=react --dry-run | head
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
```

Ein Blick auf `exp:react:config` lohnt sich, weil Composer die mitgelieferte `site.config.json` zurückbringt: Tragen
Sie Ihre Schalter wieder ein oder halten Sie die Datei außerhalb der Erweiterung
([site.config.json](site-konfiguration.md)).

## Zurücknehmen

```bash
xne backups  --root=...
xne rollback --root=... <Id des Sicherungspunkts>
vcc node restart <site>
```

Ein Rollback stellt Dateien (einschließlich des Erweiterungsordners) und Datenbank wieder her; starten Sie den
SSR-Dienst neu, damit er den Build der wiederhergestellten Version ausführt.

## Siehe auch

- [Der Upgrade-Schritt expReactUpgradeStepSsrBundle](upgrade-schritt-ssr-paket.md)
- [exp:velocity deploy und der Neustart der Dienste](velocity-deploy.md)
- [Zurücknehmen](zuruecknehmen.md)
- [Aktualisieren mit der Konsole](../../anleitungen/aktualisieren-mit-der-konsole.md)
- [Checkliste für die Auslieferung](auslieferungs-checkliste.md)
