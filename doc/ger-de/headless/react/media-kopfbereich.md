# Den Kopfbereich von media lesen (Stylesheets und Kopfskripte)
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine React-Seite bindet genau die Stylesheets ein, die die PHP-Seite von media einbindet. Diese Seite erklärt, wie
der SSR-Dienst sie findet, wie oft, was geschieht, wenn das Lesen scheitert, und was das für das Ausliefern geänderter
Stylesheets bedeutet. Der Code ist `ssr/src/theme.ts`.

## Warum der Dienst den Kopfbereich von media liest

Die Stylesheets von media packt der ezjscore-Packer in Dateien, deren Namen einen Hash tragen
(`/var/site/cache/public/stylesheets/<hash>_<n>.css`). Die Namen ändern sich, wann immer sich die gepackten Dateien
ändern. Statt sie zu berechnen, fragt der Dienst die PHP-Seite seines eigenen Siteaccess und übernimmt, was media
einbindet.

## Die Anfrage

```ts
const headers: Record<string, string> = { 'X-Exp-SSR': 'off', 'User-Agent': 'exp-react-ssr' };
const sig = sign ? sign(`${siteUrl}${prefix}/`, 'GET') : null;
if (sig) headers['X-Exp-Self'] = sig;
const res = await fetchImpl(`${siteUrl}${prefix}/`, { headers, signal: AbortSignal.timeout(timeoutMs) });
```

- `X-Exp-SSR: off` lässt das Frontend PHP media für die Startseite des Siteaccess liefern.
- `X-Exp-Self` (die Eigenanfrage-Signatur des Request Shield) bringt die Anfrage an den Besucherprüfungen des Shield
  vorbei.
- `EXP_SSR_HEAD_TIMEOUT_MS` (3000 ms) ist die längste Zeit, die das Lesen dauern darf, weil die Seite eines
  Besuchers darauf warten kann.

## Was übernommen wird

`extractThemeAssets()` liest den Teil vor `<body`:

| Übernommen | Regel |
|---|---|
| Stylesheets | jedes `<link rel="stylesheet">`, das nicht `media="print"` ist, in Reihenfolge, ohne den Origin der Site |
| Kopfskripte | nur das erste `<script src=...>`: der Schutz für den Farbmodus von media, der vor dem ersten Zeichnen läuft |

Ein Kopfbereich ganz ohne Stylesheet ist ein Fehler (`media page head has no stylesheet`).

## Zwischenspeicher und Fehler

| Lage | Ergebnis |
|---|---|
| ein Kopfbereich, vor weniger als fünf Minuten gelesen | wird so verwendet (`TTL_MS`) |
| mehrere Seiten brauchen den Kopfbereich gleichzeitig | ein Lesevorgang; alle warten darauf |
| das Lesen scheitert, ein früherer Kopfbereich ist vorhanden | der letzte gute Kopfbereich wird verwendet, bis ein Lesen wieder gelingt |
| das Lesen scheitert, noch kein Kopfbereich | `ThemeUnavailable`: die Seite geht sofort an PHP, Grund `media head unavailable: <message>`, nicht gespeichert |

Eine Seite, die sich als nicht React gehörend erweist (eine Ablehnung), wartet nie auf den Kopfbereich.

## Folgen für das Ausliefern

- Nach einer Stylesheet-Änderung in media (oder dem Leeren des Packer-Caches) übernehmen React-Seiten das neue Paket
  innerhalb von fünf Minuten; leeren Sie die Seiten, wenn sie sich sofort ändern müssen.
- Ein Packer-Paket, das auf der PHP-Seite 404 antwortet, tut das auf React-Seiten ebenso: Beide binden dieselbe
  Datei ein.
- Eine Startseite des Siteaccess, die nicht mit 2xx antwortet (Wartung, ein Fehler), überlässt neue React-Seiten PHP,
  bis sie wieder da ist; gespeicherte Seiten werden weiter ausgeliefert.

## Prüfen

```bash
# was media einbindet
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -o '<link[^>]*stylesheet[^>]*>'
# was React einbindet
curl -s https://www.example.com/react/ | grep -o '<link[^>]*stylesheet[^>]*>'
```

Beide Listen müssen gleich sein; der Kopfvergleich des Paritäts-Gate prüft das auf jeder Seite.

## Die Protokollzeile eines gescheiterten Lesens

```json
{"time":"...","rid":"...","path":"/react/recipes","status":501,"pass":"media head unavailable: media page head answered 503"}
```

## Siehe auch

- [Der Kopfbereich des Dokuments](kopf-und-seo.md)
- [Die Renderzeit-Grenze](renderzeit-grenzen.md)
- [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md)
- [Parität: der Kopfvergleich](paritaet-kopfvergleich.md)
