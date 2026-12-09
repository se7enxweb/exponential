# Den SSR-Dienst mit vcc betreiben

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Auf einem Plesk-Server, den **vcc** verwaltet, startet ein Befehl den SSR-Dienst einer Site und leitet ein
URL-Präfix über das nginx von Plesk dorthin, wobei das normale PHP der Site antwortet, wann immer Node nicht kann
oder nicht will. vcc schreibt die systemd-Unit, wählt einen freien Port und ein passendes Node.js, wartet, bis der
Dienst gesund ist, und hält ihn danach gesund.

## Einschalten

```sh
vcc node enable www.example.com --prefix=/react/ --siteaccess=react \
    --entry=/var/www/vhosts/example.com/doc/www.example.com/extension/sevenx_themes_react/ssr/dist/server.js
vcc node status              # jeder Dienst: Port, Zustand, Node-Version, geroutet oder nicht, wo PHP antwortet
vcc node restart <site>      # neu gestartet, gewartet, bis GET /_ssr/health mit 200 antwortet
vcc node disable <site>      # Route entfernt (Datei Byte für Byte wie vorher), Unit gestoppt
```

Optionen von `enable`:

| Option | Bedeutung |
|---|---|
| `--prefix` | das URL-Präfix, das an Node geht (`/react/`), oder `/` für die ganze Site; ohne Angabe bleibt das letzte |
| `--entry` | das gebaute `ssr/dist/server.js`; ohne Angabe bleibt das letzte |
| `--port=N` | der Port, sonst der bisherige, sonst der erste freie aus 7390-7479 |
| `--siteaccess=NAME` | wird zu `EXP_SSR_SITEACCESS` |
| `--node=<binary>` | ein Node.js Ihrer Wahl; sonst die Builds von Plesk, zuerst 24, dann 22, mindestens 22 |
| `--timeout=S` | wie lange nginx auf die Antwort von Node wartet (Vorgabe `node_timeout`, 5 s) |
| `--env=EXP_SSR_NAME=wert,...` | die eigenen Einstellungen des Dienstes, z. B. `EXP_SSR_API_TIMEOUT_MS=15000`, `EXP_SSR_WEBHOOK_SECRET=...` |
| `--dry-run`, `--json` | bei jedem Unterbefehl |

`enable` wartet bis zu 20 s, bis `GET /_ssr/health` mit 200 antwortet; geschieht das nicht, wird alles wieder wie
vorher, und keine Route wird geschrieben.

## Der Dienst, den vcc schreibt

`vcc-node@<site>.service`, mit einem Drop-in, das den Systembenutzer und die Gruppe der Site (nie root), das
Arbeitsverzeichnis und `<node> <entry>` setzt, mit `EXP_SSR_LISTEN=127.0.0.1:<port>`,
`EXP_SSR_SITE_URL=https://<site>`, `EXP_SSR_SITEACCESS`, `EXP_SSR_PATH_PREFIX` und `NODE_ENV=production`. Die
Protokolle gehen ins Journal:

```bash
journalctl -u vcc-node@www.example.com -n 50 --no-pager
```

## Die Route

vcc fügt einen Block `# BEGIN node-ssr` ... `# END node-ssr` in die `vhost_nginx.conf` der Site ein:

- `location ^~ /react/`: GET und HEAD gehen an `http://127.0.0.1:<port>` mit `Host`, `X-Real-IP`,
  `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host`, `X-Request-Id` und den eigenen Headern des Besuchers.
  Die Antworten von Node werden nie in einem vorgelagerten Cache gehalten (`proxy_cache off`).
- PHP beantwortet dieselbe Anfrage (`@exp_ssr_php`, gekennzeichnet mit `X-Exp-Render: php-fallback`), wenn die
  Methode nicht GET oder HEAD ist, die Anfrage `X-Exp-SSR: off` trägt, Node ablehnt, sich nicht innerhalb von 2 s
  verbindet oder nicht innerhalb des Timeouts antwortet, Node mit 5xx antwortet oder mit
  `X-Accel-Redirect: @exp_ssr_php` ablehnt.
- Vorhandene statische Dateien liefert nginx aus; nur `<prefix>_ssr/` (das Browser-Bundle) geht an Node.

Mit `--prefix=/` geht jeder Seitenpfad an Node, außer den Pfaden von Plesk, den Code- und Dateiordnern der
Installation, jedem Pfad, dessen erstes oder zweites Segment `api` oder `graphql` ist, Punktdateien, PHP-Skripten
und statischen Dateien. Die öffentliche React-Demo react.demo.exponential.earth läuft so.

## Zustand und Selbstheilung

`vcc check` (alle 30 s) fragt jeden Dienst `GET /_ssr/health`; mit `--heal` wird ein Dienst, der nicht mit 200
antwortet, neu gestartet, und ein Routenblock, der vom Soll abweicht, neu geschrieben. Besucher warten nie darauf:
Solange Node nicht läuft, übergibt nginx jede Anfrage sofort an PHP.

## Einstellungen des Dienstes

Geben Sie die eigenen Einstellungen des Dienstes über `--env=` an (sie bleiben vom letzten enable erhalten): das
Webhook-Geheimnis, die Valkey-Adresse für den API-Antwortcache, einen öffentlichen Leseschlüssel, längere Timeouts.
vcc lässt `--env` nie überschreiben, was es selbst setzt (Lauschadresse, Site-URL, Siteaccess, Präfix).

```sh
vcc node enable www.example.com --env=EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0,EXP_SSR_WEBHOOK_SECRET=<geheimnis>
```

## Siehe auch

- [Den SSR-Dienst hinter Velocity betreiben](betrieb-mit-velocity.md)
- [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md)
- [Der Ablehnungsvertrag und der PHP-Rückfall](ablehnen-und-rueckfall.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
