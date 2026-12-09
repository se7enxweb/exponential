---
title: Zustandsprüfung und Protokolle des SSR-Dienstes
audience: admin, hosting
category: hosting
order: 65
summary: Den Zustand des SSR-Dienstes lesen - GET /_ssr/health und seine Felder, die JSON-Protokollzeile jeder Anfrage mit ihrer Anfrage-ID, Warm-up- und Webhook-Ereignisse, Renderfehler - und die Protokolle des Installers.
keywords: Zustand, health, /_ssr/health, status, rendered, passed, errors, cached, apiCache, hits, misses, bypassed, webhook, Protokoll, Log, EXP_SSR_LOG, JSON-Zeilen, Anfrage-ID, X-Request-Id, warm, journalctl
type: help
---
# Zustandsprüfung und Protokolle des SSR-Dienstes

## Die Zustandsprüfung

```bash
curl -s http://127.0.0.1:7390/_ssr/health | python3 -m json.tool
```

| Feld | Bedeutung |
|---|---|
| `status` | `ok`, wenn der Dienst läuft |
| `siteaccess`, `prefix` | was er rendert |
| `client` | `true`, wenn das Browser-Bundle gebaut ist (Seiten werden hydratisiert) |
| `cached` | Seiten im Seitencache |
| `apiCache` | der API-Antwortcache: `store` (Speicher oder Valkey), `ttl`, `entries`, `hits`, `misses`, `bypassed`, `stored`, `storeErrors`; `null`, wenn ausgeschaltet |
| `webhook` | `true`, wenn ein Webhook-Geheimnis gesetzt ist |
| `started`, `rendered`, `passed`, `errors` | seit dem Start: gerenderte Seiten, an PHP übergebene Seiten, fehlgeschlagene Rendervorgänge |

vcc und die systemd-Unit verwenden diese Adresse für ihre eigenen Prüfungen.

## Das Protokoll

Eine JSON-Zeile pro Anfrage, nach stdout (das Journal) oder in die Datei aus `EXP_SSR_LOG`:

```json
{"time":"2026-12-08T10:00:00.000Z","rid":"9f2c...","path":"/react/recipes","status":200,"ms":84,"cache":"MISS"}
{"time":"...","rid":"...","path":"/react/user/login","status":501,"pass":"module switched off"}
```

- `rid` ist die Anfrage-ID, dieselbe wie im Header `X-Request-Id`: So verfolgen Sie eine Anfrage durch Vorderseite
  und Kernel.
- `pass` nennt, warum eine Seite an PHP ging; `error` nennt einen fehlgeschlagenen Rendervorgang (Status 503).
- Zeilen `{"event":"warm", ...}` berichten vom Warm-up: Seiten, gerendert, gecacht, Zeit.
- Zeilen `{"event":"webhook", ...}` berichten von jeder Leer-Zustellung des Kernels.

## Die Protokolle des Installers

- `var/log/sevenx_themes_react-install.log`: was der Installer des Seitenpakets für React getan hat.
- `var/log/sevenx_themes_react-ssr-build.log`: der npm-Build bei der Installation.

## Verwandte Seiten

- [Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
- [Fehlersuche](fehlersuche.md)
