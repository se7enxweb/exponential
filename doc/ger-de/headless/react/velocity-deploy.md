# exp:velocity deploy und der Neustart der Dienste

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Site mit `react_media` hat zwei Arten von Serverprozessen: die PHP-Seite (PHP-FPM oder Velocity), die das
Design media rendert, jedes Formular beantwortet und die API bereitstellt, und den Node.js-SSR-Dienst, der die
React-Seiten rendert. Jede hat ihre eigene Auslieferung. Diese Seite sagt Ihnen, welche eine Änderung braucht und in
welcher Reihenfolge.

## Welche Änderung was braucht

| Sie haben geändert | Auslieferung |
|---|---|
| PHP-Klassen, Operatoren, INI-Dateien, Templates der PHP-Seite, Übersetzungen | `./console exp:velocity deploy` |
| Eine Kernel-Klasse hinzugefügt oder umbenannt | `./console exp:velocity deploy --kernel` |
| Ein Stylesheet oder Skript von media (das gepackte CSS, das auch die React-Seiten einbinden) | `./console exp:velocity deploy --packer` |
| Die SSR-Quellen (`ssr/src`), ein neues `ssr/dist` | den SSR-Dienst neu starten, dann leeren |
| `ssr/site.config.json` | nichts: der Dienst liest sie neu, sobald sie sich ändert (für zwischengespeicherte Seiten leeren) |
| Die Antworten der API (eine Kernel-Änderung an GraphQL oder einem Funktionsbereich) | die PHP-Auslieferung, dann den SSR-Dienst leeren |

## Die PHP-Seite: exp:velocity deploy

Ein Befehl führt jeden Schritt aus, den eine PHP-Änderung braucht, in der Reihenfolge, die funktioniert, und meldet
für jeden PASS, FAIL oder SKIP:

```bash
./console exp:velocity deploy --dry-run --allow-root-user   # was er täte, sonst nichts
./console exp:velocity deploy --allow-root-user             # der übliche Fall
./console exp:velocity deploy --kernel --allow-root-user    # eine Kernel-Klasse kam hinzu oder wurde umbenannt
```

Die Schritte: Autoloads der Erweiterungen (mit `--kernel` auch die des Kernels), die INI-Caches, die Caches
template, template-override, translation und design_base, das Engine-Archiv, wenn Velocity aus einem läuft, PHP-FPM
(warten, bis OPcache neu geprüft hat, oder den in `[DeploySettings] PhpFpmService` genannten Dienst neu laden), ein
Neustart von Velocity, dann die Caches der gerenderten Ausgabe (content, exphttpcache, template-block; mit
`--packer` auch ezjscore-packer) und der Antwortcache von Velocity. Mit `--no-autoload`, `--no-fpm` und
`--no-velocity` lassen Sie Schritte aus. Die Caches der gerenderten Ausgabe werden erst geleert, wenn der neue Code
läuft; so wird keine Seite vom alten Code gerendert und erneut zwischengespeichert.

Verwenden Sie `--no-velocity` auf einem Knoten, auf dem Velocity nicht der Server der Site ist oder auf dem die
eigenen Werkzeuge der Site es neu starten.

## Die SSR-Seite

`exp:velocity deploy` rührt den Node.js-Dienst nicht an. Nach einem neuen Build oder einem neuen Paket:

```bash
vcc node restart <site>                          # vcc: wartet, bis /_ssr/health mit 200 antwortet
systemctl restart exp-react-ssr@<Site-Benutzer>  # die mitgelieferte systemd-Unit
curl -s http://127.0.0.1:7390/_ssr/health
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

Ein Neustart behält den Seitencache: Jedes erfolgreiche Rendern liegt auf der Platte in `EXP_SSR_CACHE_DIR`
(Vorgabe `var/react-ssr-cache`) und wird beim Start eingelesen; die Besucher bekommen also weiter Seiten, während das
Leeren sie neu rendern lässt.

## Reihenfolge, wenn sich beide Seiten ändern

1. Zuerst die PHP-Seite: `exp:velocity deploy` (die API, die der Dienst liest, und der PHP-Rückfall laufen dann mit
   dem neuen Code).
2. Dann die SSR-Seite: das neue `ssr/dist` auf jeden Knoten kopieren, den Dienst auf jedem neu starten.
3. Den SSR-Dienst leeren (`/_ssr/purge`) oder den Webhook des Kernels das bei der nächsten Veröffentlichung tun
   lassen.
4. Einige Seiten prüfen: `curl -sI https://www.example.com/react/ | grep -i '^x-exp'`.

Umgekehrt würde der neue React-Code einen Moment lang API-Antworten des alten Kernels lesen; meist harmlos, aber die
obige Reihenfolge zeigt nie einen gemischten Zustand.

## Das node-Modul von Velocity

Ist Velocity der einzige Webserver der Site, schickt sein Modul `node` das React-Präfix an den Dienst. Ein Neustart
von Velocity (Teil von `exp:velocity deploy`) lädt dessen Konfiguration neu; der SSR-Dienst läuft weiter. Siehe
[Hinter Velocity betreiben](betrieb-mit-velocity.md).

## Siehe auch

- [Checkliste für die Auslieferung](auslieferungs-checkliste.md)
- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
- [Velocity-Engines: eine PHP-Änderung ausliefern](../../bc/6.0/velocity-engines.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
