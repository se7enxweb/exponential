---
title: Einstellungen des SSR-Dienstes
audience: admin, hosting
category: hosting
order: 64
summary: Jede Umgebungsvariable des SSR-Dienstes mit ihrem Standardwert - Adresse, Site, Siteaccess, Präfix, API, Zeitgrenzen, Protokoll, Schlüssel, Seitencache, Warm-up, API-Antwortcache, Valkey und Webhook - und wo Sie sie für vcc und systemd setzen.
keywords: Umgebungsvariablen, EXP_SSR_LISTEN, EXP_SSR_ALLOW_PUBLIC, EXP_SSR_SITE_URL, EXP_SSR_API_URL, EXP_SSR_SITEACCESS, EXP_SSR_PATH_PREFIX, EXP_SSR_API_TIMEOUT_MS, EXP_SSR_HEAD_TIMEOUT_MS, EXP_SSR_RENDER_WAIT_MS, EXP_SSR_LOG, EXP_SSR_API_KEY, EXP_SSR_SITE_CONFIG, EXP_SSR_SELF_KEY_FILE, EXP_SSR_CACHE_TTL, EXP_SSR_CACHE_DIR, EXP_SSR_REWARM_SECONDS, EXP_SSR_FRONT_SECONDS, EXP_SSR_WARM, EXP_SSR_API_CACHE, EXP_SSR_VALKEY_URL, EXP_SSR_VALKEY_PREFIX, EXP_SSR_API_CACHE_TTL, EXP_SSR_WEBHOOK_SECRET
type: help
---
# Einstellungen des SSR-Dienstes

Der Dienst liest seine Einstellungen beim Start aus der Umgebung: Ändern Sie eine, starten Sie den Dienst neu. Mit
systemd stehen sie in `/etc/exp-react-ssr/<Site-Benutzer>.env`; mit vcc in der Dienstumgebung, die vcc für die Site
führt.

## Der Dienst

| Variable | Standard | Bedeutung |
|---|---|---|
| `EXP_SSR_LISTEN` | `127.0.0.1:7390` | Adresse und Port; eine Adresse außerhalb von Loopback wird abgelehnt, außer mit `EXP_SSR_ALLOW_PUBLIC=1` |
| `EXP_SSR_ALLOW_PUBLIC` | nicht gesetzt | `1` erlaubt eine Adresse im privaten Netz (mehrere Webknoten); halten Sie sie nach außen geschlossen |
| `EXP_SSR_SITE_URL` | erforderlich | der Origin der Site, zum Beispiel `https://www.example.com`, ohne Pfad |
| `EXP_SSR_API_URL` | die Site-URL | wo die GraphQL-API erreichbar ist |
| `EXP_SSR_SITEACCESS` | `react` | der Siteaccess, in dem die Seiten gerendert werden |
| `EXP_SSR_PATH_PREFIX` | keins | das Präfix des Siteaccess; `react`, `/react` und `/react/` bedeuten alle `/react` |
| `EXP_SSR_LOG` | stdout | eine Protokolldatei, eine JSON-Zeile pro Anfrage |
| `EXP_SSR_API_KEY` | keiner | ein öffentlicher Leseschlüssel ([der öffentliche Leseschlüssel](der-oeffentliche-leseschluessel.md)) |
| `EXP_SSR_SITE_CONFIG` | `ssr/site.config.json` | eine andere Datei mit Site-Einstellungen |
| `EXP_SSR_SELF_KEY_FILE` | `var/request-shield/cache/self.key` | der Schlüssel des Request Shields zum Signieren der eigenen Anfragen des Dienstes |

## Zeitgrenzen

| Variable | Standard | Bedeutung |
|---|---|---|
| `EXP_SSR_API_TIMEOUT_MS` | `4000` | die längste Zeit, die eine API-Antwort dauern darf |
| `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` | die längste Zeit, die das Lesen des Heads von media dauern darf |
| `EXP_SSR_RENDER_WAIT_MS` | `3500` | wie lange ein Besucher auf eine Seite ohne gecachte Kopie wartet; danach antwortet PHP |

## Seitencache und Warm-up

| Variable | Standard | Bedeutung |
|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | Sekunden, die eine gerenderte Seite frisch ist |
| `EXP_SSR_CACHE_DIR` | `var/react-ssr-cache` | wo gerenderte Seiten aufbewahrt und beim Start wiederhergestellt werden |
| `EXP_SSR_REWARM_SECONDS` | `1800` | wie oft das Warm-up die bekannten Seiten neu rendert |
| `EXP_SSR_FRONT_SECONDS` | `60` | wie oft die Startseite neu gerendert wird |
| `EXP_SSR_WARM` | an | `off`: kein Warm-up (eine Testinstanz) |

## API-Antwortcache und Leeren

| Variable | Standard | Bedeutung |
|---|---|---|
| `EXP_SSR_API_CACHE` | `on` | `off` sendet jede Abfrage an die API |
| `EXP_SSR_VALKEY_URL` | keine (im Prozess) | `redis://`, `rediss://`, `valkey://`, `valkeys://` oder `unix:///pfad?db=N` |
| `EXP_SSR_VALKEY_PREFIX` | `expssr:<Siteaccess>:` | das Schlüsselpräfix; eines pro Site |
| `EXP_SSR_API_CACHE_TTL` | `3600` mit Webhook-Geheimnis, sonst `60` | Sekunden, die eine Antwort aufbewahrt wird, sofern nicht geleert |
| `EXP_SSR_WEBHOOK_SECRET` | keins | schaltet `POST /_ssr/webhook` ein ([Leeren mit dem Webhook](leeren-mit-dem-webhook.md)) |

## Nur systemd

`EXP_SSR_NODE` (die Node.js-Programmdatei, Standard `node`) und `EXP_SSR_ENTRY` (das gebaute `ssr/dist/server.js`).

## Verwandte Seiten

- [Die Datei site.config.json](die-datei-site-config-json.md): die Einstellungen, die der Dienst zur Laufzeit liest
