# Der Service Worker, Browser- und CDN-Caches

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Zwischen einer Veröffentlichung und dem Bildschirm eines Besuchers können bis zu fünf Caches liegen: der
Antwortcache der API im Kernel, der API-Antwortcache des SSR-Dienstes, sein Seitencache, ein CDN oder Front-Cache und
der Browser mit dem Service Worker von media. Diese Seite behandelt die letzten beiden: die HTTP-Header des Dienstes,
das Leeren eines CDN nach Tags und das Zusammenspiel des Service Workers von media mit React-Seiten.

## Was der Dienst sendet

| Antwort | `Cache-Control` | Weitere Header |
|---|---|---|
| React-Seite, anonymer Besucher | `public, max-age=60` | `X-Exponential-Cache-Tags`, `Content-Language` |
| React-Seite, Besucher mit Sitzungscookie (`eZSESSID...` oder `is_logged_in`) | `private, no-store` | |
| Für eine Sitzung gezeichnete Seite (Anmeldung, Profil, Warenkorb ...) | `private, no-store` | `X-Exp-SSR-Cache: BYPASS`, das `Set-Cookie` des Kernels |
| Fehlerseite (404 und ähnliche) | `no-cache, must-revalidate` | `Expires: Mon, 26 Jul 1997 05:00:00 GMT`, `Pragma: no-cache`, wie media sie sendet |
| Weiterleitung (302, etwa eine Autorenseite) | `public, max-age=300`, mit Sitzung `private, no-store` | `Location` |
| Browser-Bundle unterhalb von `<prefix>/_ssr/assets/` | `public, max-age=31536000, immutable` | die Dateinamen tragen einen Inhalts-Hash |
| Abgelehnte Seite, Health, Purge, Webhook | `no-store` | |

## Ein CDN oder Front-Cache

- Verwenden Sie die vollständige URL und die Sitzungscookies als Schlüssel, oder umgehen Sie den Cache für Anfragen mit
  `eZSESSID*` oder `is_logged_in`; der Dienst kennzeichnet diese Antworten bereits als `private`.
- Leeren nach `X-Exponential-Cache-Tags`: Jede React-Seite listet die API-Cache-Tags von allem, was sie zeigte.
  Dieselben Tags kommen in den Webhooks des Kernels (`purgeTags`), sodass ein Empfänger das CDN leeren und
  `POST /_ssr/purge` des Dienstes aufrufen kann.
- Lassen Sie einen Front-Cache die Antworten des Präfixes nie unter demselben Schlüssel halten wie die PHP-Antworten
  derselben URL: Die nginx-Route von vcc setzt für den Node-Ort genau deshalb `proxy_cache off` (eine Anfrage mit
  `X-Exp-SSR: off` muss PHP bekommen).

## Der Service Worker von media

Das PHP-Design media registriert für anonyme Besucher einen Service Worker (`pagelayout/script_bottom.tpl` gibt
`exp-service-worker.js` aus, das nach dem Laden der Seite `/index.js` registriert, auf älteren Installationen `/sw.js`,
und bei einem Sitzungscookie fernbleibt).

React-Seiten verlinken die Stylesheets von media und sein erstes Kopf-Skript (den Farbmodus-Schutz), nicht die Skripte
am Ende der media-Seite; sie registrieren den Worker also nicht. Ein Worker wird aber je Origin und Scope registriert:
Ein Besucher, der irgendeine PHP-Seite der Site gesehen hat (eine von React abgelehnte Seite, eine Formularantwort),
kann ihn haben, und er kann dann auch Navigationen zu React-Seiten beantworten.

Anzeichen, dass der Worker antwortet:

- eine Seite wirkt nach einer Auslieferung für ein, zwei Neuladevorgänge alt, nur in einem Browser;
- die Netzwerkansicht des Browsers zeigt für das Dokument keinen Header `X-Exp-Render` (die Antwort kam vom Worker).

So schließen Sie ihn aus:

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp'     # curl never involves a worker
```

Im Browser: DevTools, Application, Service workers, dann „Bypass for network“ oder „Unregister“. Der
Bildschirmfoto-Vergleich von `exp:react:parity --screens` läuft mit blockierten Service Workern
(`serviceWorkers: 'block'` in `ssr/scripts/screens.mjs`) und vergleicht daher immer, was der Server sendet.

## Welcher Cache hat geantwortet?

| Beobachtung | Cache | Nächster Schritt |
|---|---|---|
| `X-Exp-SSR-Cache: HIT` mit altem Inhalt | Seitencache, Leeren fehlt | ist der Webhook registriert, `webhook: true` im Health? |
| lange `STALE` | Seitencache, Renderings scheitern | `render-failed`-Zeilen im Protokoll |
| kein `X-Exp-Render` in den DevTools | Service Worker oder Browser-Cache | Worker umgehen, hart neu laden |
| `X-Exp-Render: php-fallback` | keiner: PHP hat geantwortet | [Warum antwortete PHP?](warum-php-antwortete.md) |
| alter Inhalt in `curl` und in der API | Kernel-Cache | Kernel-Caches leeren, dann den Dienst leeren |

## Siehe auch

- [Veraltete Seiten](veraltete-seiten.md)
- [Der Seitencache des SSR-Dienstes](seitencache.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Cache-Tags und Invalidierung](../caching-und-invalidierung.md)
