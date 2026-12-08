# Referenz: Konsolenbefehle

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jeder Befehl, den Entwicklung und Betrieb rund um `react_media` verwenden: die beiden Befehle der Erweiterung, die
GraphQL-, Upgrade- und Velocity-Befehle des Kernels, die Betriebsarten des SSR-Dienstes und die npm-Skripte. Führen Sie
die `./console`-Befehle im Wurzelverzeichnis der Installation als Systembenutzer der Site aus. Befehle, die etwas
ändern, sind ohne `--apply` Probeläufe, sofern die Tabelle nichts anderes sagt.

## Die Befehle der Erweiterung

### exp:react:parity (`bin/php/reactparity.php`)

Vergleicht Seiten, wie PHP media sie rendert (`X-Exp-SSR: off`) und wie React sie rendert; Exit-Code 1, wenn eine
Seite unter `--min` liegt.

| Option | Bedeutung |
|---|---|
| `--url=<page>` | eine Seite des React-Siteaccess; für mehrere wiederholen (Pflicht) |
| `--ssr=<origin>` | die React-Seite direkt vom Dienst holen (`http://127.0.0.1:7390`) |
| `--min=<percent>` | die niedrigste Body-Ähnlichkeit, die besteht (Standard `100`) |
| `--json` | den Bericht als JSON ausgeben |
| `--show=<n>` | wie viele abweichende Tokens je Seite gelistet werden (Standard `10`) |
| `--screens=<dir>` | zusätzlich Bildschirmfotos vergleichen (1440 sowie 960 mit Skalierung 2, hell und dunkel); braucht Playwright in `ssr/` |

```bash
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --min=99 --json
```

### exp:react:config (`bin/php/reactconfig.php`)

Schreibt `ssr/site.config.json` aus den Einstellungen eines Siteaccess und behält `holdAliases`, `enabledTypes`,
`enabledModules`.

| Option | Bedeutung |
|---|---|
| `--siteaccess=<name>` | der Siteaccess, dessen Einstellungen gelesen werden (die globale Option der Konsole) |
| `--dry-run` | das JSON ausgeben, nichts schreiben |
| `--file=<path>` | wohin geschrieben wird (Standard: `ssr/site.config.json` der Erweiterung) |

## Die GraphQL-Befehle des Kernels

| Befehl | Verwendet für |
|---|---|
| `./console exp:graphql:enable --siteaccess=react --apply` | GraphQL für den React-Siteaccess einschalten (auch `--origin=`, `--key-for=`, `--mutations`, `--draft-editing`, `--layout-editor`) |
| `./console exp:graphql:public-key --siteaccess=react [--new] [--days=N] [--apply]` | ein öffentlicher Leseschlüssel für den Dienst; `--list`, `--revoke=<id> --apply` |
| `./console exp:graphql:keys --create --public ...` | dasselbe über den allgemeinen Schlüsselbefehl |
| `./console exp:graphql:webhooks --add=react_ssr --url=... --events=... --apply` | den Webhook des Dienstes registrieren (das Geheimnis wird einmal angezeigt) |
| `./console exp:graphql:webhooks --test=react_ssr --apply` | ein signierter Test-Ping; der Dienst antwortet `204` |
| `./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply` | ein neues Geheimnis; während der Übergangszeit gelten beide |
| `./console exp:graphql:webhooks --deliver --apply`, `--log --limit=50` | jetzt zustellen; das Zustellprotokoll lesen |
| `./console exp:graphql:query '<query>' --siteaccess=react` | eine Abfrage so ausführen wie der Dienst (`--as=<login>`, `--variables=`, `--format=table`, `--id=`) |

## Upgrades und Auslieferung

| Befehl | Verwendet für |
|---|---|
| `./console exp:upgrade:status` | was erledigt und was offen ist |
| `./console exp:upgrade --stages=scripts` | Probelauf der Stufe scripts: listet `6.0.15-sevenx-themes-react-ssr-bundle` |
| `./console exp:upgrade --apply` | führt alle Stufen aus (code, libraries, database, scripts, finish); legt das festgelegte SSR-Paket zurück |
| `xne plan`, `xne upgrade`, `xne rollback` | das gestufte, gesicherte Upgrade einer ganzen Installation; xne führt `exp:upgrade` aus |
| `./console exp:velocity deploy --allow-root-user` | die Auslieferung des Kernels: Autoloads, INI- und Template-Caches, FPM-Reload, Velocity-Neustart, Inhalts-Caches (`--dry-run`, `--kernel`, `--packer`, `--no-autoload`, `--no-fpm`, `--no-velocity`, `--rebuild-phar`) |
| `./console exp:velocity mod enable node` | das Velocity-Modul `node` (ab dem Velocity-Release, das es enthält) |
| `php bin/php/ezcache.php --clear-tag=ini --allow-root-user` | der INI-Cache nach einer Einstellungsänderung |

## Betriebsarten des SSR-Dienstes

| Befehl | Betrieb |
|---|---|
| `vcc node enable <site> --prefix=/react/ --siteaccess=react --entry=<...>/ssr/dist/server.js [--port=] [--node=] [--timeout=] [--env=]` | vcc auf Plesk |
| `vcc node status`, `vcc node restart <site>`, `vcc node disable <site>` | vcc (jeweils `--dry-run`, `--json`) |
| `systemctl enable --now exp-react-ssr@<site user>`, `systemctl restart exp-react-ssr@<site user>` | systemd-Unit der Erweiterung |
| `journalctl -u exp-react-ssr@<site user>` / `-u vcc-node@<site>` | das Protokoll im Journal |

## npm-Skripte (`ssr/package.json`)

| Skript | Führt aus |
|---|---|
| `npm run deps` | `npm install --no-audit --no-fund` |
| `npm run typecheck` | `tsc --noEmit -p tsconfig.json` |
| `npm run build` | das Browser-Bundle (`vite.client.config.ts`), dann den Server (`vite.server.config.ts`) |
| `npm test` | `npm run build && node --test test/*.test.mjs` |
| `npm start` | `node dist/server.js` |

## Siehe auch

- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
- [Aktualisieren mit der Konsole](../../anleitungen/aktualisieren-mit-der-konsole.md)
- [Testen: Unit, PHP und Parität](testen.md)
