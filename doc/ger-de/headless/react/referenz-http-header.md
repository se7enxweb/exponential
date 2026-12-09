# Referenz: HTTP-Header

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jeder HTTP-Header, den der SSR-Dienst von `react_media` liest oder schreibt, und die Header, die die Fronts darum herum
ergänzen. Nützlich für die Konfiguration eines Webservers, für ein CDN und für die Fehlersuche mit `curl`.

## Anfrage-Header, die der Dienst liest

| Header | Wirkung |
|---|---|
| `X-Exp-SSR: off` | immer abgelehnt (Grund `off`), sodass die Front PHP media liefert; genutzt von den Paritätswerkzeugen und beim eigenen Lesen des media-Kopfbereichs |
| `Cookie` | `eZSESSID...=` oder `is_logged_in=` ist eine Sitzung: Antworten werden `private, no-store`, Sitzungsformulare gehen an PHP; `is_logged_in=true` ist ein angemeldeter Besucher; für Seiten, die für eine Sitzung gezeichnet werden, wird das Cookie an den Sitzungsendpunkt weitergegeben |
| `X-Request-Id` | wird als Anfrage-ID der Antwort und des Protokolls verwendet; sonst 16 zufällige Hexadezimalziffern |
| `X-Exponential-Event`, `X-Exponential-Delivery`, `X-Exponential-Signature`, `X-Exponential-Timestamp` | bei `POST /_ssr/webhook`: Ereignisart, Zustellungs-ID und HMAC-Signatur des Kernels |

Mitentscheidend sind die Methode (nur `GET`, `HEAD`), der Query-String und der Pfad (innerhalb des Präfixes, keine
View-Parameter außer auf der Suchseite); siehe [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md).

## Antwort-Header einer gerenderten Seite

| Header | Wert |
|---|---|
| `X-Exp-Render` | `react-ssr` |
| `X-Exp-SSR-Cache` | `HIT` (frische Kopie), `STALE` (ältere Kopie, eine Erneuerung läuft), `MISS` (für diese Anfrage gerendert), `BYPASS` (für eine Sitzung gezeichnet) |
| `X-Exponential-Cache-Tags` | die API-Cache-Tags von allem, was die Seite zeigte, durch Leerzeichen getrennt |
| `X-Request-Id` | die Anfrage-ID |
| `Cache-Control` | anonym `public, max-age=60`; mit Sitzung `private, no-store`; Fehlerseite `no-cache, must-revalidate`; Weiterleitungen `public, max-age=300` |
| `Expires`, `Pragma` | `Mon, 26 Jul 1997 05:00:00 GMT`, `no-cache` auf Fehlerseiten, wie media sie sendet |
| `Content-Language` | die Sprache des Siteaccess, `en-US` |
| `Content-Type` | `text/html; charset=utf-8` |
| `Location` | bei einem `302` (eine Klasse, die media zur Site-Wurzel weiterleitet) |
| `Set-Cookie` | die Cookies des Kernels, vom Sitzungsendpunkt weitergegeben, auf Seiten für eine Sitzung |

## Antwort-Header einer abgelehnten Seite

```text
HTTP/1.1 501 Not Implemented
Content-Type: text/plain; charset=utf-8
X-Exp-SSR: pass
X-Accel-Redirect: @exp_ssr_php
X-Exp-SSR-Reason: not ported: ng_video
X-Request-Id: 9f2c1a7b3d4e5f60
Cache-Control: no-store
```

Ein fehlgeschlagenes Rendering antwortet mit `503`, denselben Headern und dem Grund `error`. `X-Exp-SSR: pass` und
`X-Accel-Redirect` werden beide gesendet, damit jede Front die Ablehnung erkennt: nginx kann nur auf
`X-Accel-Redirect` verzweigen (zum benannten Ort `@exp_ssr_php`), das Velocity-Modul `node` auf beide.

## Header, die die Fronts ergänzen

| Header | Gesetzt von | Wo |
|---|---|---|
| `X-Exp-Render: php-fallback` | dem Ort `@exp_ssr_php` von vcc | auf der PHP-Antwort einer abgelehnten oder gescheiterten Seite |
| `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host` | vcc-Route, Velocity-Modul `node`, nginx-Snippet | an den Dienst |
| `X-Real-IP` | vcc-Route | an den Dienst |
| `X-Request-Id` | vcc (`$request_id` von nginx), Velocity (die eigene ID der Anfrage oder eine neue) | an den Dienst |

## Header der eigenen ausgehenden Aufrufe des Dienstes

| Header | Wann |
|---|---|
| `X-Siteaccess: <EXP_SSR_SITEACCESS>` | jede API-Anfrage (gesetzt von `@exponentialcms/client`) |
| `X-Exp-Self: <time>.<hmac>` | jeder serverseitige Aufruf, wenn die Schlüsseldatei des Request Shield existiert |
| `Authorization: Bearer expk_...` | API-Anfragen, wenn `EXP_SSR_API_KEY` gesetzt ist |
| `Cookie: <das des Besuchers>` | der Sitzungsendpunkt `<prefix>/graphql/query` für Seiten, die für eine Sitzung gezeichnet werden |
| `X-Exp-SSR: off`, `User-Agent: exp-react-ssr` | das Lesen des media-Kopfbereichs (höchstens alle fünf Minuten) |

Innerhalb des Dienstes tragen Antworten aus dem API-Antwortcache `X-Exp-SSR-API-Cache: HIT` oder `MISS`; dieser Header
erreicht nie einen Besucher.

## Im Browser

| Header | Gesendet von | Wo |
|---|---|---|
| `X-CSRF-Token` | dem Inline-Editor (angemeldete Benutzer) | jede Anfrage an `<prefix>/graphql/query` |
| `Cache-Control: public, max-age=31536000, immutable` | dem Dienst | das Bundle unterhalb von `<prefix>/_ssr/assets/` |

## Siehe auch

- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
- [Referenz: Dienst-Endpunkte](referenz-dienst-endpunkte.md)
- [Der Service Worker, Browser- und CDN-Caches](service-worker-und-browser-caches.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
