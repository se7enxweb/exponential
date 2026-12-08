# Hydrationsabweichungen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Hydrationsabweichung bedeutet, dass sich das HTML, das der SSR-Dienst gesendet hat, und der Baum, den React im
Browser aufbaut, unterscheiden. React 19 repariert die Seite dann im Browser; das kostet Zeit und kann Inhalte flackern
lassen. `react_media` ist so gebaut, dass beide Seiten aus denselben Daten rendern; diese Seite erklärt diesen Aufbau,
wie eine Abweichung gemeldet wird und wie Sie eine finden und beheben.

## So funktioniert die Hydration hier

1. `server.ts` rendert das ganze Dokument: `renderToString(createElement(Document, { doc, page }))`.
2. `Document.tsx` schreibt dieselben Objekte `doc` und `page` in
   `<script type="application/json" id="exp-react-data">`, maskiert durch `jsonForScript()`.
3. `client.tsx` liest dieses JSON und hydriert das ganze Dokument:

```tsx
hydrateRoot(document, <Document doc={doc} page={page} />, {
  onRecoverableError(error) {
    console.warn('react_media: hydration', error);
  },
});
```

4. Für angemeldete Benutzer (Cookie `is_logged_in=true`) wird auf Inhaltsseiten danach der Editor-Chunk importiert.

Der Browser rendert aus genau den Daten, die der Server verwendet hat; eine Abweichung kann also nur von Code kommen,
der an beiden Orten unterschiedlich rendert.

## Wie sich eine Abweichung zeigt

In der Browserkonsole einer Seite, die mit `X-Exp-Render: react-ssr` beantwortet wurde:

```text
react_media: hydration <the error React reports, naming the element>
```

Das Paritäts-Gate zählt diese Warnungen, und eine Seite mit einer davon besteht nicht (siehe
[Parität: Hydrations- und Konsolenprüfung](paritaet-hydration-pruefung.md)). Das Gate prüft außerdem, ob überhaupt
hydriert wurde: eine React-Eigenschaft (`__react...`) an der Hauptmenü-Schaltfläche `.mainnav-toggle`.

## Übliche Ursachen

| Ursache | Das Muster, dem der Code folgt |
|---|---|
| `window`, `document.cookie` oder `localStorage` beim Rendern gelesen | in `useEffect` lesen; das Cookie-Banner (`CookieControl.tsx`) startet geschlossen und öffnet sich nach dem Einhängen |
| die Uhrzeit oder eine Zufallszahl im Markup | Datumsangaben kommen formatiert mit den Daten (`formatDate()` in `lib.ts`), nie `new Date()` beim Rendern |
| gebietsschemaabhängige Formatierung (`toLocaleString`) | feste Formate, so geschrieben wie media sie schreibt |
| ein Slider, der das Fenster misst | Sushi-Bar und Galerie schreiben auf dem Server das schlichte Swiper-Markup von media; Laufzeitklassen kommen nach der Hydration |
| ungültige Verschachtelung (ein `div` in einem `p`) | der Browser verschiebt es, bevor React es sieht; behalten Sie das gültige Markup von media |
| Browser-Erweiterungen, die das DOM ändern | außerhalb Ihres Codes; testen Sie in einem sauberen Browserprofil |

Faustregel: Das erste Rendering im Browser muss eine reine Funktion von `doc` und `page` sein. Alles andere gehört in
einen Effekt.

## Rich Text

Rich Text kommt als HTML-Zeichenkette und wird mit `dangerouslySetInnerHTML` eingefügt. React vergleicht das innere
HTML eines solchen Elements nicht, aber die Zeichenkette muss auf beiden Seiten gleich sein; das ist sie, weil sie aus
demselben JSON stammt. Schreiben Sie sie im Browser vor der Hydration nicht um.

## Eine Abweichung finden

1. Speichern Sie das HTML des Servers: `curl -s http://127.0.0.1:7390/react/some/page > server.html`.
2. Öffnen Sie die Seite mit offener Konsole und notieren Sie das in der Warnung genannte Element.
3. Suchen Sie dieses Element in `server.html` und vergleichen Sie es mit dem Element im DOM-Inspektor.
4. Ändern Sie die Komponente so, dass ihr erstes Rendering nicht vom Browser abhängt.
5. `npm run typecheck && npm test && npm run build`, den Dienst neu starten, die Seite leeren.

Ein Headless-Browser findet sie in großer Zahl: Laden Sie jede Seite in Chromium, sammeln Sie `console`-Warnungen und
`pageerror`-Ereignisse, und lassen Sie jede Meldung mit `hydrat` scheitern.

## Siehe auch

- [Server-Rendering und Hydration](rendern-und-hydration.md)
- [Parität: Hydrations- und Konsolenprüfung](paritaet-hydration-pruefung.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
- [Testen: Unit, PHP und Parität](testen.md)
