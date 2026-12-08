# Der Seitencache des SSR-Dienstes
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Was der Dienst von einer dargestellten Seite behält, wie lange eine Kopie als frisch gilt, was ein Besucher bekommt,
wenn sie alt ist oder fehlt, und wie der Cache einen Neustart übersteht. Alles hier steht in `ssr/src/server.ts`.

## Die drei Zustände

Jede dargestellte Antwort trägt `X-Exp-SSR-Cache`:

| Zustand | Bedeutung | Der Besucher wartet auf |
|---|---|---|
| `HIT` | eine Kopie, jünger als `EXP_SSR_CACHE_TTL` (60 s) | nichts |
| `STALE` | eine ältere Kopie, gleich welchen Alters; eine Darstellung im Hintergrund erneuert sie | nichts |
| `MISS` | keine Kopie: jetzt dargestellt | die Darstellung, höchstens `EXP_SSR_RENDER_WAIT_MS` (3500 ms) |
| `BYPASS` | eine Seite für eine Sitzung (Anmeldung, Profil ...), nie gespeichert | die Darstellung |

Die letzte gute Kopie wird in jedem Alter ausgeliefert: stale-while-revalidate und stale-if-error ohne Obergrenze.
Ein Besucher wartet nie auf die API, wenn eine Kopie da ist.

## Eine Darstellung je Adresse

`render(alias)` führt eine Liste laufender Darstellungen (`inflight`). Gleichzeitige Anfragen derselben Adresse teilen
sich eine Darstellung; die API sieht einen Satz Abfragen, nicht einen je Besucher.

## Was ein Eintrag enthält

```ts
interface Entry {
  at: number;          // wann er entstand (0: von einer Leerung als veraltet markiert)
  html?: string;       // das Dokument
  tags?: string[];     // die Cache-Tags von allem, was die Seite zeigte
  language?: string;   // Content-Language
  pass?: string;       // die Entscheidung, die Seite PHP zu überlassen, mit Grund
  redirect?: string;   // die Location einer Seite, die media weiterleitet
  status?: number;     // der Status einer Fehlerseite (404)
}
```

Auch Entscheidungen werden gespeichert: eine abgelehnte Seite und die Weiterleitung einer Autorenseite liegen wie
eine dargestellte Seite im Cache.

## Größe und Dauerhaftigkeit

- Höchstens 2000 Einträge (`MAX_ENTRIES`); darüber hinaus fällt der älteste weg.
- Jede gute Darstellung wird als JSON-Datei nach `EXP_SSR_CACHE_DIR` geschrieben (Standard `var/react-ssr-cache` der
  Installation; der Dateiname ist der SHA-1 von `<siteaccess>|<alias>`) und beim Start zurückgelesen
  (`restoreCache()`). Ein neu gestarteter Dienst antwortet so sofort aus seinen letzten Kopien. Die Startzeile im
  Protokoll nennt die Zahl unter `restored`.
- Fehlerseiten (Status ungleich 200) bleiben nur im Speicher: Jede Adresse kann eine anfordern, und der Ordner soll
  nicht mit ihnen wachsen.

## Suchseiten

Die Suchseite hat einen eigenen Cache: nur im Speicher, höchstens 200 Suchen (`SEARCH_MAX`), frisch für
`EXP_SSR_CACHE_TTL`, nie auf die Platte geschrieben, nie aufgewärmt, bei jeder Leerung geleert. Eine abgelaufene Suche
entsteht neu, während der Besucher wartet, so wie auch die Suchseite von media nie gespeichert wird.

## Antworten an den Browser

| Antwort | `Cache-Control` |
|---|---|
| Seite, anonymer Besucher | `public, max-age=60` |
| Seite, Besucher mit Sitzungscookie (`eZSESSID...`, `is_logged_in`) | `private, no-store` |
| Weiterleitung (302), anonym | `public, max-age=300` |
| Fehlerseite (404) | `no-cache, must-revalidate` mit `Expires` in der Vergangenheit und `Pragma: no-cache`, wie media sie sendet |
| Ablehnung, Health, Leerung | `no-store` |

Angemeldete Besucher erhalten dieselbe gespeicherte öffentliche Seite (der Dienst liest die API anonym), als privat
markiert.

## Messen

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-ssr-cache'
curl -s http://127.0.0.1:7390/_ssr/health        # "cached": Zahl der Seiten im Speicher
```

## Einstellungen

| Variable | Standard | Wirkung |
|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | Sekunden, die eine Kopie frisch ist |
| `EXP_SSR_CACHE_DIR` | `<Installation>/var/react-ssr-cache` | wohin Kopien geschrieben und woraus sie gelesen werden |
| `EXP_SSR_CACHE_STALE` | `600` | wird gelesen; Kopien werden in diesem Build in jedem Alter veraltet ausgeliefert |

Lassen Sie `EXP_SSR_CACHE_DIR` bei einem lokalen Testdienst auf einen Arbeitsordner zeigen, damit er nicht die Kopien
der Installation zurückliest.

## Siehe auch

- [Die Renderzeit-Grenze](renderzeit-grenzen.md)
- [Das Aufwärmen](aufwaermen.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Veraltete Seiten](veraltete-seiten.md)
- [Cache-Tags und Invalidierung](../caching-und-invalidierung.md)
