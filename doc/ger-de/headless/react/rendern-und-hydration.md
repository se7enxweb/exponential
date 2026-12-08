# Serverseitiges Rendern und Hydration
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Wie der SSR-Dienst aus API-Antworten ein vollständiges HTML-Dokument macht, wie der Browser dieses Dokument
übernimmt und welche Regeln beide gleich halten. Lesen Sie diese Seite, bevor Sie eine Komponente schreiben.

## Auf dem Server: eine Zeichenkette je Seite

`renderPage()` in `ssr/src/server.ts` baut ein `DocumentData` (Titel, Beschreibung, kanonische Adresse, Stylesheets
und Kopfskripte von media, die Adresse des Browser-Pakets) und stellt das ganze Dokument dar:

```ts
const html = `<!DOCTYPE html>${renderToString(createElement(Document, { doc, page }))}`;
```

`renderToString` erzeugt das fertige HTML in einem Durchgang; es gibt kein Streaming. Diese Zeichenkette hält der
Seitencache, und jeder Besucher dieser Adresse erhält sie, bis sie neu entsteht.

`Document` (`ssr/src/Document.tsx`) schreibt in der Reihenfolge von media:

- den Kopfbereich von media: Titel, Beschreibung, Open-Graph- und Twitter-Tags, kanonische Adresse,
  JSON-LD-Breadcrumb, die Stylesheets, die media einbindet (das Paket des ezjscore-Packers), und das erste Kopfskript
  von media (den Schutz für den Farbmodus);
- das Pagelayout (Kopf, Menüs, Fuß, Cookie-Steuerung) und die Zonen und Blöcke des Layouts mit dem Markup von media;
- die Hydration-Daten und das Browser-Paket am Ende des Body:

```tsx
<script type="application/json" id="exp-react-data" dangerouslySetInnerHTML={{ __html: jsonForScript({ doc, page }) }} />
{doc.clientScript && <script type="module" src={doc.clientScript}></script>}
```

`jsonForScript()` maskiert `<`, `>`, `&`, U+2028 und U+2029, damit kein Wert das Script-Element schließen kann.

## Im Browser: das ganze Dokument hydrieren

`ssr/src/client.tsx` ist der Einstieg im Browser:

```tsx
const el = document.getElementById('exp-react-data');
if (el?.textContent) {
  const { doc, page } = JSON.parse(el.textContent) as { doc: DocumentData; page: PageData };
  hydrateRoot(document, <Document doc={doc} page={page} />, {
    onRecoverableError(error) {
      console.warn('react_media: hydration', error);
    },
  });
}
```

Der Browser stellt aus genau den Daten dar, die der Server benutzt hat, daher stimmen die Bäume überein. Jede
behobene Abweichung erscheint in der Konsole als `react_media: hydration ...`; das Paritäts-Gate wertet eine solche
Zeile als Fehler.

Nach der Hydration arbeiten die interaktiven Teile über React: das Hauptmenü, der Farbmodus, das Suchfeld, das
Benutzermenü, die Slider von Sushi-Bar und Galerie, die Cookie-Steuerung und der Link "Mehr laden" seitenweiser
Listen.

## Der Editor-Chunk

Für einen angemeldeten Benutzer (das Kernel-Cookie `is_logged_in=true`) auf einer Inhaltsseite lädt `client.tsx` den
Inline-Editor mit einem dynamischen `import('./edit/index.js')`. Besucher laden ihn nie.

## Ohne JavaScript

Das HTML des Servers ist eine vollständige Seite: Inhalte, Menüs als Links, Formulare, die an den Kernel senden.
Nichts braucht das Paket, um lesbar oder navigierbar zu sein; das Paritäts-Gate prüft das mit abgeschaltetem
JavaScript.

## Die Regeln, die Server und Browser gleich halten

| Tun Sie | Statt |
|---|---|
| nur aus `doc` und `page` darstellen | beim Darstellen `window`, `document.cookie` oder `localStorage` zu lesen |
| Datumsangaben formatiert aus den Daten nehmen (`formatDate()`) | `new Date()` oder `toLocaleString()` beim Darstellen |
| das einfache Markup von media schreiben und Browserzustand in `useEffect` ergänzen | das Fenster beim ersten Darstellen zu messen |
| die gültige Verschachtelung von media beibehalten | ein `div` in einem `p`, das der Browser umhängt |
| Rich Text genau so einsetzen, wie die API ihn lieferte | HTML im Browser vor der Hydration nachzubearbeiten |

## Das Paket

`vite.client.config.ts` baut `src/client.tsx` nach `ssr/dist/client/assets/` mit einem Vite-Manifest; der Dienst
findet den Einstieg in `dist/client/.vite/manifest.json` und liefert ihn unterhalb von `<prefix>/_ssr/assets/` mit
`Cache-Control: public, max-age=31536000, immutable`. Fehlt das Manifest, zeigt `GET /_ssr/health`
`"client": false`: Seiten werden weiter dargestellt, aber nicht hydriert.

## Siehe auch

- [Hydration-Abweichungen](hydration-abweichungen.md)
- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Parität: Hydration und Konsole](paritaet-hydration-pruefung.md)
- [Der Kopfbereich des Dokuments](kopf-und-seo.md)
