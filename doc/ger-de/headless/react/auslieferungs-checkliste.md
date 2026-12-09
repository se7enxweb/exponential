# Checkliste für die Auslieferung

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine kurze Liste für jede React-Auslieferung: einen neuen Build, ein neues Release der Erweiterung oder einen neu
eingeschalteten Seitentyp. Jede Zeile hat den Befehl, der sie belegt. Übernehmen Sie sie in Ihr Änderungsticket und
haken Sie sie ab.

## Vorher

- [ ] Die Quellen bestehen ihre Prüfungen:
      `cd extension/sevenx_themes_react/ssr && npm run typecheck && npm test && npm run build`
- [ ] Der Build ist vollständig: `ls dist/server.js dist/client/.vite/manifest.json`
- [ ] Eine Testinstanz rendert die geänderten Seiten (`EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_WARM=off ...`,
      siehe [Den SSR-Dienst bauen](ssr-dienst-bauen.md)).
- [ ] Die Parität der geänderten Seitentypen erreicht mindestens die Untergrenze:
      `./console exp:react:parity --url=<seite> --ssr=http://127.0.0.1:7399 --min=96`
- [ ] Das vorherige `ssr/dist` ist aufbewahrt (`cp -a dist dist.previous`), für einen schnellen Weg zurück.
- [ ] Bei einem Release: `ssr/bundle.sha256` nennt das Paket der neuen Version, und `ezinfo.php`,
      `extension.xml` und `composer.json` tragen dieselbe Version.

## PHP-Seite (wenn PHP, INI, Templates oder der Kernel sich geändert haben)

- [ ] `./console exp:velocity deploy --dry-run --allow-root-user`, dann ohne `--dry-run`
      (`--kernel` für eine neue Kernel-Klasse, `--packer` für Stylesheets oder Skripte von media).
- [ ] Jeder Schritt PASS oder SKIP.

## SSR-Seite

- [ ] Dasselbe `ssr/dist` auf jedem Webknoten.
- [ ] Neustart auf jedem Knoten: `vcc node restart <site>` oder `systemctl restart exp-react-ssr@<Site-Benutzer>`.
- [ ] Zustand: `curl -s http://127.0.0.1:7390/_ssr/health` zeigt `"status":"ok"`, `"client":true` und, wo
      eingerichtet, `"webhook":true` und den Valkey-Speicher in `apiCache`.
- [ ] `ssr/site.config.json` enthält noch Ihre Schalter (ein Composer-Lauf bringt die mitgelieferte Datei zurück):
      `grep -A3 enabledTypes extension/sevenx_themes_react/ssr/site.config.json`.
- [ ] Leeren: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## Nachher

- [ ] Die Seiten kommen dort von React, wo es gewollt ist:
      `curl -sI https://www.example.com/react/ | grep -i '^x-exp'` zeigt `X-Exp-Render: react-ssr`.
- [ ] Der Rückfall funktioniert weiter:
      `curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -i x-exp-render` zeigt `php-fallback`.
- [ ] Keine neuen Fehler im Protokoll: `journalctl -u <unit> -n 50 --no-pager | grep -E '"status":503|render-failed'`.
- [ ] Ein Formular sendet weiterhin (Suche, Kontakt): Die Antwort ist die Seite des Kernels.
- [ ] Parität auf der Live-Site: `./console exp:react:parity --url=https://www.example.com/react/ --min=96`.
- [ ] Ein Blick im Browser auf eine Seite je geändertem Typ, hell und dunkel, Telefon und Desktop; die Konsole zeigt
      keine Zeile `react_media: hydration`.

## Wenn etwas nicht stimmt

Gehen Sie den kleinsten Schritt zurück, der das Problem beseitigt ([Zurücknehmen](zuruecknehmen.md)): eine Adresse
in `holdAliases`, eine Klasse aus `enabledTypes`, das vorherige `dist/` oder die Route zu Node abschalten. Bis dahin
antwortet die PHP-Seite von media.

## Upgrades über xne

Für ein Kernel-Upgrade zusätzlich:

- [ ] `xne plan --root=...` geprüft; `xne upgrade --root=...` endet mit `PASS` und einer Id des Sicherungspunkts.
- [ ] `./console exp:upgrade --stages=scripts` führt `6.0.15-sevenx-themes-react-ssr-bundle` als erledigt oder
      vorhanden.
- [ ] Der SSR-Dienst nach dem Upgrade neu gestartet (xne startet Node nicht neu).

## Siehe auch

- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [exp:velocity deploy und der Neustart der Dienste](velocity-deploy.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
- [Zurücknehmen](zuruecknehmen.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
