# Den SSR-Dienst mit systemd und nginx betreiben

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Für einen Server ohne vcc und ohne vorgelagertes Velocity bringt die Erweiterung eine systemd-Unit-Vorlage und ein
nginx-Snippet mit. Die Unit betreibt den Dienst als eigenen Benutzer der Site auf 127.0.0.1 und startet ihn neu, wenn
er endet; nginx schickt die React-Seiten dorthin und behält PHP als Rückfall für alles andere.

## Die Unit installieren

```bash
cp extension/sevenx_themes_react/ssr/systemd/exp-react-ssr@.service /etc/systemd/system/
mkdir -p /etc/exp-react-ssr /var/log/exp-react-ssr
cp extension/sevenx_themes_react/ssr/systemd/example.env /etc/exp-react-ssr/<Site-Benutzer>.env   # dann anpassen
chown <Site-Benutzer> /var/log/exp-react-ssr
systemctl daemon-reload
systemctl enable --now exp-react-ssr@<Site-Benutzer>
curl -s http://127.0.0.1:7390/_ssr/health
```

Der Instanzname ist der Systembenutzer der Site: `exp-react-ssr@example.service` läuft als Benutzer `example`, mit
den Einstellungen aus `/etc/exp-react-ssr/example.env`.

## Die Umgebungsdatei

```ini
EXP_SSR_NODE=/usr/bin/node
EXP_SSR_ENTRY=/var/www/example/extension/sevenx_themes_react/ssr/dist/server.js
EXP_SSR_LISTEN=127.0.0.1:7390
EXP_SSR_SITE_URL=https://www.example.com
EXP_SSR_SITEACCESS=react
EXP_SSR_PATH_PREFIX=/react
EXP_SSR_LOG=/var/log/exp-react-ssr/example.log
#EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
#EXP_SSR_WEBHOOK_SECRET=
#EXP_SSR_API_KEY=
```

`EXP_SSR_NODE` (Vorgabe `node`) und `EXP_SSR_ENTRY` liest das `ExecStart` der Unit, jede andere Variable der Dienst.
Die Datei enthält Geheimnisse (Webhook-Geheimnis, öffentlicher Leseschlüssel): Halten Sie sie nur für root lesbar;
systemd liest sie, bevor es zum Benutzer der Site wechselt.

## Was die Unit schützt

`Restart=always` mit `RestartSec=2`, dazu `NoNewPrivileges`, `PrivateTmp`, `ProtectSystem=strict`,
`ProtectHome=read-only`, `ProtectKernelTunables`, `ProtectKernelModules`, `ProtectControlGroups`,
`RestrictAddressFamilies=AF_INET AF_INET6 AF_UNIX`, `RestrictNamespaces`, `LockPersonality` und `MemoryMax=512M`.
`ReadWritePaths=-/var/log/exp-react-ssr` macht den Protokollordner beschreibbar. Der Seitencache wird nach
`EXP_SSR_CACHE_DIR` geschrieben (Vorgabe `var/react-ssr-cache` der Installation); geben Sie diesen Ordner bei
`ProtectSystem=strict` ebenfalls frei:

```bash
systemctl edit exp-react-ssr@<Site-Benutzer>
# [Service]
# ReadWritePaths=/var/www/example/var/react-ssr-cache
```

## Die nginx-Location

```nginx
location ^~ /react/ {
    if ($request_method !~ ^(GET|HEAD)$) { return 418; }   # straight to PHP
    if ($http_x_exp_ssr = "off") { return 418; }
    proxy_pass http://127.0.0.1:7390;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_connect_timeout 1s;
    proxy_read_timeout 5s;
    proxy_intercept_errors on;
    error_page 418 500 501 502 503 504 = @php;
}
location @php { ... the site's normal PHP handling ... }
```

Eine abgelehnte Seite antwortet mit 501 und `X-Exp-SSR: pass`; `error_page` macht daraus die PHP-Seite. Läuft der
Dienst nicht, bekommt nginx eine abgelehnte Verbindung (502) und liefert PHP aus. Leiten Sie `/_ssr/purge` nie von
außen weiter; es ist nur für den Host selbst gedacht.

## Sites mit Apache

Die mitgelieferten Wege sind nginx (diese Seite und vcc unter Plesk) und das node-Modul von Velocity. Eine Site, die
Apache ausliefert, behält Apache für PHP und stellt für das React-Präfix nginx oder Velocity davor.

## Einen neuen Build ausliefern

```bash
systemctl restart exp-react-ssr@<Site-Benutzer>
journalctl -u exp-react-ssr@<Site-Benutzer> -n 20 --no-pager
```

## Siehe auch

- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
- [Den SSR-Dienst hinter Velocity betreiben](betrieb-mit-velocity.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
