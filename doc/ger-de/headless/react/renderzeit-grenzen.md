# Die Renderzeit-Grenze: wie lange ein Besucher höchstens wartet
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine React-Seite darf für einen Besucher nie um mehr als eine bekannte, kleine Zeit langsamer sein als ihr
PHP-Gegenstück. Diese Seite nennt jede Zeitgrenze zwischen Besucher und dargestellter Seite, von der eigenen
Renderzeit-Grenze des Dienstes bis zur Zeitgrenze des Frontends, und was geschieht, wenn eine erreicht wird.

## Die Grenzen, von innen nach außen

| Grenze | Standard | Wo | Wenn sie erreicht wird |
|---|---|---|---|
| `EXP_SSR_API_TIMEOUT_MS` | 4000 ms | jede GraphQL-Anfrage (`createClient({ timeoutMs })`, ein Versuch) | die Darstellung schlägt fehl; die Seite geht an PHP (`error`, 503) |
| `EXP_SSR_HEAD_TIMEOUT_MS` | 3000 ms | das Lesen des Kopfbereichs von media (`themeAssets()`) | der letzte gute Kopfbereich wird verwendet; ohne einen geht die Seite an PHP (`media head unavailable: ...`) |
| `EXP_SSR_RENDER_WAIT_MS` | 3500 ms | eine Anfrage für eine Seite ohne Kopie im Cache (`cached()`) | PHP beantwortet diesen Besucher (`render takes longer than 3500 ms`); die Darstellung läuft weiter und wird für den nächsten gespeichert |
| Zeitgrenze des Frontends | 5 s | vcc `node_timeout`, Velocity `timeout`, nginx `proxy_read_timeout 5s` | das Frontend liefert PHP |
| Verbindungsaufbau des Frontends | 2 s (vcc, Velocity), 1 s (nginx-Snippet) | Verbindung zum Dienst | das Frontend liefert PHP |

Die Renderzeit-Grenze ist `EXP_SSR_RENDER_WAIT_MS`. Ältere Anleitungen der Erweiterung beschreiben sie als
"gelesen, aber ohne Wirkung"; das aktuelle `server.ts` verwendet sie wie unten gezeigt.

## Wie die Grenze arbeitet

```ts
// no copy yet: wait for the render at most WAIT_MS, then PHP answers this visitor while the render goes on and is
// kept for the next one (no visitor waits for a slow API)
const p = render(alias);
const late = new Promise<Entry>((resolve) => {
  timer = setTimeout(() => resolve({ at: Date.now(), pass: `render takes longer than ${WAIT_MS} ms` }), WAIT_MS);
});
return { ...(await Promise.race([p, late])), state: 'MISS' };
```

Nur ein `MISS` wartet. Eine Kopie im Zustand `HIT` oder `STALE` wird sofort gesendet, gleich welchen Alters; die
Erneuerung läuft im Hintergrund. Im Normalbetrieb (warmer Cache) wird die Grenze daher nie erreicht, und nach einem
Neustart antworten die aus `EXP_SSR_CACHE_DIR` zurückgelesenen Kopien sofort.

Die Ablehnung wird nicht im Seitencache gespeichert, die fertige Darstellung schon. Die nächste Anfrage der Adresse
erhält React.

## Der Kopfbereich von media wird einmal für alle gelesen

`themeAssets()` behält den Kopfbereich von media fünf Minuten und liest ihn einmal für alle wartenden Seiten (ein
Abruf zur Zeit). Eine Seite, die sich als nicht React gehörend erweist (`NotMine`), geht an PHP, ohne überhaupt auf
den Kopfbereich zu warten.

## Die Grenzen stimmig halten

Die Zeitgrenze des Frontends muss größer sein als die Renderzeit-Grenze, sonst gibt das Frontend auf, bevor der
Dienst ablehnen kann:

```text
EXP_SSR_RENDER_WAIT_MS (3,5 s)  <  Zeitgrenze des Frontends (5 s)
EXP_SSR_HEAD_TIMEOUT_MS (3 s)   <  EXP_SSR_RENDER_WAIT_MS
```

Mit vcc erhöhen Sie die Zeitgrenze des Frontends mit `--timeout=S` und die Einstellungen des Dienstes mit `--env=`:

```bash
vcc node enable <site> --timeout=10 --env=EXP_SSR_API_TIMEOUT_MS=8000,EXP_SSR_RENDER_WAIT_MS=6000
```

Eine langsame Testinstallation (ein CI-Job direkt nach der Installation) setzt alle drei höher; der Paritäts-Workflow
der Erweiterung verwendet `60000` für `EXP_SSR_API_TIMEOUT_MS`, `EXP_SSR_RENDER_WAIT_MS` und `EXP_SSR_HEAD_TIMEOUT_MS`.

## Treffer der Grenze finden

```bash
grep '"pass":"render takes longer' /var/log/exp-react-ssr/example.log | tail
grep '"event":"render-failed"' /var/log/exp-react-ssr/example.log | tail
```

Viele Treffer nach einem Start bedeuten einen kalten Kernel oder eine kalte API; sie verschwinden, sobald das
Aufwärmen die Seiten dargestellt hat.

## Siehe auch

- [Der Seitencache](seitencache.md)
- [Das Aufwärmen](aufwaermen.md)
- [Den Kopfbereich von media lesen](media-kopfbereich.md)
- [Leistung optimieren](leistung-optimieren.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
