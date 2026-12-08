---
title: Zeitgrenzen beim Rendern
audience: admin, hosting
category: hosting
order: 67
summary: Die Zeitgrenzen, die eine React-Site schnell halten - 3,5 Sekunden für eine Seite ohne gecachte Kopie, 4 Sekunden für eine API-Antwort, 3 Sekunden zum Lesen des Heads von media, die eigene Zeitgrenze der Vorderseite - was jede bewirkt und wann Sie sie ändern.
keywords: Renderzeit, Zeitüberschreitung, Timeout, Obergrenze, EXP_SSR_RENDER_WAIT_MS, EXP_SSR_API_TIMEOUT_MS, EXP_SSR_HEAD_TIMEOUT_MS, render takes longer than 3500 ms, proxy_read_timeout, langsame API, langsame Seite, erster Besuch
type: help
---
# Zeitgrenzen beim Rendern

Ein Besucher wartet nie lange auf React. Mehrere Grenzen sorgen dafür.

| Grenze | Standard | Wenn sie erreicht ist |
|---|---|---|
| Eine Seite ohne gecachte Kopie (`EXP_SSR_RENDER_WAIT_MS`) | 3500 ms | PHP antwortet diesem Besucher (`render takes longer than 3500 ms`); das Rendern läuft weiter, und sein Ergebnis bedient die nächsten Besucher |
| Eine API-Antwort (`EXP_SSR_API_TIMEOUT_MS`) | 4000 ms | das Rendern schlägt fehl; PHP antwortet |
| Das Lesen des Heads von media (`EXP_SSR_HEAD_TIMEOUT_MS`) | 3000 ms | der letzte gute Head wird verwendet, sonst antwortet PHP |
| Das Warten der Vorderseite auf Node | Ihre Einstellung: zum Beispiel `proxy_read_timeout 5s` in nginx, `timeout` im Velocity-Modul node | die Vorderseite liefert PHP |

Eine Seite mit gecachter Kopie wird nie aufgehalten: Die Kopie geht sofort hinaus, auch wenn sie alt ist, und ein
Rendervorgang erneuert sie im Hintergrund.

## Wenn die Grenze oft erreicht wird

Das Protokoll zeigt `"pass":"render takes longer than 3500 ms"`. Meist ist es der erste Besuch nach einem Neustart
oder Leeren, und es verschwindet, sobald das Warm-up gelaufen ist. Bleibt es:

- prüfen Sie die Geschwindigkeit der API (die Seitenzeit des Kernels, die Datenbank);
- verwenden Sie den API-Antwortcache, am besten gemeinsam in Valkey ([der API-Antwortcache](der-api-antwortcache-und-valkey.md));
- erhöhen Sie die Grenze nur zusammen mit der Zeitgrenze der Vorderseite, die länger bleiben muss als die des Dienstes.

## Verwandte Seiten

- [Der PHP-Fallback](der-php-fallback.md)
- [Einstellungen des SSR-Dienstes](einstellungen-des-ssr-dienstes.md)
