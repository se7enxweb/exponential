# Das Aufwärmen
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Warum Besucher selten `X-Exp-SSR-Cache: MISS` sehen: Der Dienst stellt Seiten dar, bevor jemand nach ihnen fragt.
Diese Seite erklärt, was das Aufwärmen durchläuft, wie oft, wie es seine Last begrenzt und wie Sie es für eine
Testinstanz abschalten.

## Was es tut

`warmUp()` in `ssr/src/server.ts`:

1. stellt die Startseite des Siteaccess dar, wenn sie eine Darstellung braucht;
2. sammelt jede Adresse innerhalb des Präfixes, auf die die Startseite verlinkt (Menüs, Listen, Fuß), dazu jede
   Adresse, die der Seitencache schon kennt;
3. stellt die dar, die es brauchen, mit **zwei Arbeitern** gleichzeitig, und ergänzt die Adressen, auf die jede neue
   Seite verlinkt, bis zu den 2000 Einträgen des Seitencaches;
4. schreibt am Ende eine Zeile:

```json
{"time":"2026-12-08T10:00:00.000Z","event":"warm","pages":184,"rendered":12,"cached":184,"ms":9312}
```

Eine Seite braucht eine Darstellung, wenn sie keine Kopie hat, von einer Leerung markiert wurde (`at` ist 0) oder
älter als ein Aufwärmzeitraum ist.

## Wann es läuft

| Anlass | Was |
|---|---|
| Start (`listening`) | direkt nach dem Zurücklesen der Kopien: nur Seiten ohne frische Kopie werden dargestellt |
| alle `EXP_SSR_REWARM_SECONDS` (1800) | die bekannten Adressen erneut |
| alle `EXP_SSR_FRONT_SECONDS` (60) | nur die Startseite, was auch sonst geschieht |
| nach einer Leerung | die markierten Seiten, zwei gleichzeitig; eine Leerung während eines Durchgangs löst 5 s später einen weiteren aus |

Es läuft immer nur ein Durchgang zur Zeit (`warming`).

## Was es nie durchläuft

Adressen von Modulen und Systemansichten, die der Dienst meist PHP überlässt und die umsonst API-Anfragen kosten
würden:

```ts
const NOT_CRAWLED = /^(content|tags|user|shop|notification|ezinfo|layout|search|explayouts_ui_api|graphql|api)(\/|$)/;
```

Ebenso übersprungen: Adressen mit View-Parametern, die Suchseite, die eigenen `_ssr`-Pfade des Dienstes und alles,
was wie eine Datei aussieht (`.pdf`, `.jpg` ...). Fehlerseiten werden nicht warm gehalten.

## Kosten

Jede Darstellung kostet die API zwei bis vier Abfragen; mit dem API-Antwortcache sind die meisten davon (Menüs,
Site-Informationen, Fußlinks, das gemeinsame Kopf- und Fußlayout) Treffer. Bei einer Site mit einigen hundert Seiten
ist ein voller Durchgang einige hundert Abfragen alle 30 Minuten, verteilt auf zwei Arbeiter.

## Abschalten

```bash
EXP_SSR_WARM=off node ssr/dist/server.js
```

`EXP_SSR_WARM=off` schaltet den Startdurchgang, die regelmäßigen Durchgänge und den Zeitgeber der Startseite ab; der
Dienst stellt nur die Seiten dar, nach denen gefragt wird. Nutzen Sie das für eine Testinstanz neben einer
Live-Instanz, für Paritätsläufe, die die API nicht belasten sollen, und für die lokale Entwicklung.

## Feineinstellung

- Eine Site, die sich selten ändert, mit registriertem Webhook des Kernels: Behalten Sie die Standardwerte; Leerungen
  stellen neu dar, was sich geändert hat.
- Eine große Site: Erhöhen Sie `EXP_SSR_REWARM_SECONDS`, um die Last im Hintergrund zu senken; der Seitencache
  liefert veraltete Kopien weiter sofort.
- Eine Startseite mit zeitabhängigen Blöcken: Senken Sie `EXP_SSR_FRONT_SECONDS`.

## Siehe auch

- [Der Seitencache](seitencache.md)
- [Der API-Antwortcache](api-antwortcache.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Referenz: Protokollereignisse](referenz-protokollereignisse.md)
