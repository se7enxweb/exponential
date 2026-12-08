---
title: Eine Seite zeigt php-fallback
audience: admin, website-creator
category: support
order: 91
summary: Eine einzelne Seite einer React-Site liefert PHP aus (X-Exp-Render php-fallback) - wie Sie den Grund mit einem Befehl finden, und was für jeden Grund zu tun ist.
keywords: php-fallback, eine Seite, abgelehnt, X-Exp-SSR-Reason, Grund, switched off, not ported, held back, block not ported, view parameters, query, session form, render takes longer
type: help
---
# Eine Seite zeigt php-fallback

**Symptom:** `X-Exp-Render: php-fallback` auf einer Seite, `react-ssr` auf anderen.

Das ist kein Fehler: Der Besucher hat dieselbe Seite aus PHP erhalten. Finden Sie den Grund auf dem Server heraus:

```bash
curl -sI http://127.0.0.1:7390/react/<Adresse> | grep -i '^x-exp-ssr'
```

| `X-Exp-SSR-Reason` | Was zu tun ist |
|---|---|
| `switched off: <Klasse>` | die Klasse einschalten, wenn sie bereit ist ([Seitentypen](seitentypen-ein-und-ausschalten.md)), dann leeren |
| `module switched off` | die Modulseite einschalten ([Modulseiten](modulseiten-ein-und-ausschalten.md)) |
| `held back: <Grund>` | die Adresse steht in `holdAliases`; freigeben, wenn der Grund behoben ist ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)) |
| `not ported: <Klasse>` | nichts: React hat keine Komponente für diese Klasse |
| `block not ported: <Block>` | nichts: ein Block des Layouts wird nicht von React gezeichnet ([Blöcke](bloecke-die-react-rendert.md)) |
| `view parameters`, `query` | nichts: Folgeseiten einer Liste und Query-Zeichenketten bleiben bei PHP |
| `session form` | nichts: Sie haben ein Session-Cookie; öffnen Sie die Seite in einem privaten Fenster, um die React-Seite zu sehen |
| `render takes longer than 3500 ms` | nichts beim ersten Besuch; bleibt es, siehe [Zeitgrenzen beim Rendern](zeitgrenzen-beim-rendern.md) |
| `error` (Status 503) | das Protokoll des Dienstes für die Anfrage-ID lesen ([Zustandsprüfung und Protokolle](zustandspruefung-und-protokolle.md)) |

Antwortet der Dienst gar nicht (Verbindung abgewiesen)? Siehe [Der Node.js-Dienst läuft nicht](der-node-dienst-laeuft-nicht.md).

## Nach einer Korrektur

Leeren Sie die Seite, damit die gecachte Entscheidung verworfen wird:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## Verwandte Seiten

- [Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
