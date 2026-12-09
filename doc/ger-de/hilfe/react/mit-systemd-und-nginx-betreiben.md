---
title: Den SSR-Dienst mit systemd und nginx betreiben
audience: admin, hosting
category: hosting
order: 63
summary: Den SSR-Dienst auf jedem Linux-Server mit der mitgelieferten systemd-Unit-Vorlage exp-react-ssr@.service und einer Umgebungsdatei betreiben und das Präfix mit nginx weiterleiten, PHP als Fallback - die Befehle und der nginx-Block.
keywords: systemd, exp-react-ssr@.service, Unit-Vorlage, /etc/exp-react-ssr, example.env, EXP_SSR_NODE, EXP_SSR_ENTRY, nginx, location, proxy_pass, error_page, @php, proxy_intercept_errors, MemoryMax
type: help
---
# Den SSR-Dienst mit systemd und nginx betreiben

## Der Dienst

```bash
cp extension/sevenx_themes_react/ssr/systemd/exp-react-ssr@.service /etc/systemd/system/
mkdir -p /etc/exp-react-ssr /var/log/exp-react-ssr
cp extension/sevenx_themes_react/ssr/systemd/example.env /etc/exp-react-ssr/<Site-Benutzer>.env   # dann bearbeiten
chown <Site-Benutzer> /var/log/exp-react-ssr
systemctl daemon-reload
systemctl enable --now exp-react-ssr@<Site-Benutzer>
curl -s http://127.0.0.1:7390/_ssr/health
```

Der Instanzname ist der Systembenutzer der Site: Die Unit betreibt den Dienst unter diesem Benutzer. Setzen Sie in der
Umgebungsdatei mindestens `EXP_SSR_SITE_URL`, sowie `EXP_SSR_SITEACCESS` und `EXP_SSR_PATH_PREFIX` für Ihren
Siteaccess ([Einstellungen des SSR-Dienstes](einstellungen-des-ssr-dienstes.md)). `EXP_SSR_NODE` nennt die
Node.js-Programmdatei, `EXP_SSR_ENTRY` das gebaute `server.js`. Die Unit begrenzt den Speicher des Dienstes
(`MemoryMax=512M`).

## nginx davor

Senden Sie die `GET`- und `HEAD`-Anfragen des Präfixes an Node und behalten Sie PHP als Fallback:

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

Läuft der Dienst nicht, erhält nginx eine abgewiesene Verbindung (502) und liefert PHP: Die Website zeigt nie einen
Fehler wegen Node.

## Befehle für den Alltag

```bash
systemctl restart exp-react-ssr@<Site-Benutzer>    # nach einem neuen Build
journalctl -u exp-react-ssr@<Site-Benutzer> -n 50
```

## Verwandte Seiten

- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md)
- [Der PHP-Fallback](der-php-fallback.md)
