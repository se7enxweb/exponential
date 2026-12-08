# Zurücknehmen: pro Seitentyp, pro Siteaccess, pro Release

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jeder Schritt einer React-Einführung lässt sich zurücknehmen, und die PHP-Seite von media steht immer bereit, um an
seiner Stelle zu antworten. Diese Seite listet die Wege zurück, vom kleinsten (eine Adresse) bis zum größten (ein
ganzes Upgrade), mit dem Befehl dafür und der Prüfung, ob es gewirkt hat.

## Die Stufen

| Umfang | Wie | Wirkt |
|---|---|---|
| Eine Adresse | in `holdAliases` von `site.config.json` aufnehmen | beim nächsten Rendern; für sofort leeren |
| Ein Seitentyp (Klasse) | aus `enabledTypes` entfernen | beim nächsten Rendern; für sofort leeren |
| Eine Modulseite oder Knotenansicht | aus `enabledModules` entfernen | bei der nächsten Anfrage |
| Der SSR-Build | das vorherige `ssr/dist` zurücklegen, Dienst neu starten | nach dem Neustart |
| Das Release der Erweiterung | das vorherige Release installieren (Composer oder Sicherungspunkt), neu starten | nach dem Neustart |
| Der ganze Siteaccess | nicht mehr an Node leiten oder `SiteDesign=media` | sofort / nach dem Leeren der Caches |
| Ein ganzes Upgrade | `xne rollback <Id des Sicherungspunkts>` | nach dem Rollback und einem Neustart |

## Eine Adresse oder ein Seitentyp

```json
"holdAliases": { "recipes/power-up-smoothie": "meta description differs from media" },
"enabledTypes": ["ng_frontpage", "ng_article", "ng_category"]
```

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
curl -sI http://127.0.0.1:7390/react/recipes/power-up-smoothie | grep -i '^x-exp-ssr-reason'
# X-Exp-SSR-Reason: held back: meta description differs from media
```

Die Datei wird neu gelesen, sobald sie sich ändert; kein Neustart. Bei mehreren Webknoten ändern Sie die Datei jedes
Knotens.

## Der SSR-Build

Ein Build ist ein Ordner. Bewahren Sie den vorherigen vor der Auslieferung daneben auf:

```bash
cd extension/sevenx_themes_react/ssr
cp -a dist dist.previous        # vor dem neuen Build
# ... der neue Build verhält sich nicht wie erwartet:
mv dist dist.failed && mv dist.previous dist
vcc node restart <site>         # oder: systemctl restart exp-react-ssr@<Site-Benutzer>
```

Ein vom Upgrade-Schritt installiertes Paket trägt seine Marke (`dist/.bundle.sha256`); nach der Rückkehr zu einem
Release-Paket findet der Schritt die Marke dieses Release und lässt es in Ruhe, solange die installierte Version es
festlegt.

## Das Release der Erweiterung

Releases sind dauerhaft; ein Zurücknehmen installiert die frühere Version und ändert nie einen Tag. Mit xne bewegt
sich ein Erweiterungspaket nur vorwärts (`--package=` lehnt eine ältere Version ab). Für den Stand vor einem Upgrade
nehmen Sie daher den Sicherungspunkt des Upgrades (unten) oder Composer mit einer genauen Version und danach den
Upgrade-Schritt:

```bash
composer require se7enxweb/sevenx-themes-react:0.0.1.4
./console exp:upgrade --stages=scripts --apply      # bringt das festgelegte Paket von 0.0.1.4 an seinen Platz
vcc node restart <site>
```

## Der ganze Siteaccess

Am schnellsten: nicht mehr an Node leiten. `vcc node disable <site>` (die nginx-Datei wird Byte für Byte wie
vorher), die Option `node` der Velocity-Site entfernen oder die nginx-Location auskommentieren. Der Siteaccess
rendert dann sofort mit PHP media, weil `react_media` auf `media` zurückfällt. Zum Zurückschalten des Designs selbst
siehe [Einen Siteaccess umschalten](siteaccess-umschalten.md).

Auch ohne all das gilt: Halten Sie den Dienst an, und jede Anfrage geht an PHP.

## Ein ganzes Upgrade

```bash
xne backups  --root=...
xne rollback --root=... <Id des Sicherungspunkts>      # Dateien (mit dem Erweiterungsordner) und Datenbank
vcc node restart <site>
```

## Bestätigen

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'   # php-fallback oder react-ssr, wie gewollt
curl -s http://127.0.0.1:7390/_ssr/health
```

## Siehe auch

- [Die Schalter](schalter.md)
- [Einen Siteaccess umschalten](siteaccess-umschalten.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
- [Checkliste für die Auslieferung](auslieferungs-checkliste.md)
- [Warum hat PHP geantwortet?](warum-php-antwortete.md)
