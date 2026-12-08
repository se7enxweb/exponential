# Interaktive Teile nach der Hydration

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Seiten von media bekommen ihr Verhalten von jQuery- und Plugin-Skripten am Ende der Seite. `react_media` lädt
diese Skripte nicht: Dasselbe Verhalten ist in React geschrieben, beginnt nach der Hydration und muss nach denselben
Klicks dasselbe DOM hinterlassen wie die Skripte von media. Ohne JavaScript zeigen beide Designs dieselbe vollständige
Seite.

## Wie die Hydration beginnt

Das Dokument endet mit den Daten, aus denen es gerendert wurde, und dem Browser-Bundle:

```html
<script type="application/json" id="exp-react-data">{"doc":{...},"page":{...}}</script>
<script type="module" src="/react/_ssr/assets/client-<hash>.js"></script>
```

`ssr/src/client.tsx` liest `exp-react-data` und ruft `hydrateRoot(document, <Document doc page />)` auf, mit
`onRecoverableError`, das `react_media: hydration <error>` protokolliert. Das JSON schreibt `jsonForScript()`, das
`<`, `>`, `&`, U+2028 und U+2029 maskiert.

## Die Teile

| Teil | Komponente | Skript von media | Verhalten |
|---|---|---|---|
| Hauptmenü | `Header` (`mainnav-toggle`) | das Kopf-Skript | öffnet und schließt das Menü (`mainnav-active`), schließt bei einem Klick außerhalb |
| Suchfeld | `SearchBox` (`searchbox-toggle`) | das Kopf-Skript | öffnet die Suche (`searchbox-active`), `aria-expanded`, Fokus; Vorschläge über `search_suggest.js` von media |
| Farbmodus | `ColorMode` (`exp-theme-toggle`) | `exp-color-mode.js` | schaltet hell, dunkel, dunkler, System; speichert `exp-media-theme` in localStorage und im Cookie `exp_media_theme`; setzt `data-exp-theme` und `data-exp-theme-choice` |
| Benutzermenü | `Header` | das Kopf-Skript | öffnet das Menü des angemeldeten Benutzers |
| Cookie-Banner | `CookieControl` | `exp-cookie-consent.js` | dasselbe Cookie `ng-cc-consent`, dieselben Werte; startet geschlossen, öffnet sich nach dem Einhängen |
| Sushi-Leiste | `SushiBar` | Swiper (`index-noncritical.js`) | Folien pro Ansicht 1,2, ab 767 px 2,2, ab 1199 px 3 |
| Galerie | `GallerySwiper` | Swiper | Folienklassen, wie Swiper sie vergibt |
| Load more | `explayouts/LoadMore.tsx` | `ajax-load-more.js` | hängt die nächste Seite einer seitenweisen Sammlung an |
| Kontaktformular | `content/ContactForm.tsx` | das Embed-Formularskript | Validierung und Absenden per `fetch()` ([Kontaktformulare](kontaktformulare.md)) |

Der Farbmodus-Wächter im Kopfbereich ist das erste Kopf-Skript von media selbst, behalten, damit die Seite nie im
falschen Farbschema aufblitzt. `stepColorMode()` tut nichts, wenn das Skript von media den Button bereits übernommen
hat (`data-wired`).

## Die Regel für das erste Rendern

Der Server rendert ohne Browser; das erste Rendern im Browser muss dasselbe Markup ergeben. Deshalb:

- `window`, `document.cookie` und `localStorage` nur in `useEffect` oder in Event-Handlern lesen;
- ein Slider rendert zuerst das schlichte Server-Markup von media (`swiper`, `swiper-slide`); Zustandsklassen wie
  `swiper-slide-active` und `swiper-initialized` kommen nach der Hydration, so wie Swiper sie bei media hinzufügt;
- kein `Date.now()` und kein `Math.random()` beim Rendern.

Das Server-HTML von media trägt ebenfalls keine Laufzeitklassen; fügt man sie auf dem Server hinzu, zeigt sich das als
DOM-Unterschied und als andere Seite ohne JavaScript.

## Load more

Eine seitenweise Sammlung schreibt den Wrapper `ajax-collection` von media und den Link „Load more“. Ein Klick fragt
denselben öffentlichen Endpunkt, den das Skript von media fragt, `/ezjscore/call/expajaxloadmore::loadMore`, mit der
Block-ID, der Seite und dem Knoten der Seite (`loadMoreUrl()` in `lib.ts`), und hängt das Markup von media an
(`loadMoreFragment()`, `appendPage()`). Der Link verschwindet nach der letzten Seite (`loadMoreNext()`), und eine
Sammlung mit nur einer Seite blendet ihre Navigation sofort aus, wie das Skript von media.

Zum Vergleich klicken Sie jeden sichtbaren Link „Load more“ einmal pro Runde, zwei Runden lang, auf beiden Designs, und
vergleichen nach jeder Runde die Anzahl der Einträge jeder Sammlung und das DOM.

## Einen Teil prüfen

- Öffnen und schließen Sie bei 375 px das Menü, die Suche und den Farbmodus auf beiden Designs; das entstehende DOM und
  die Bildschirmfotos müssen übereinstimmen ([Hydration- und Konsolenprüfung](paritaet-hydration-pruefung.md)).
- Keine Konsolenfehler, keine Hydration-Warnungen.
- Ohne JavaScript ist die Seite weiterhin vollständig, und jeder Link funktioniert
  ([Seiten ohne JavaScript](paritaet-ohne-javascript.md)).

## Siehe auch

- [Parität: Hydration- und Konsolenprüfung](paritaet-hydration-pruefung.md)
- [Block-Referenz](block-referenz.md)
- [Einen Block von Exponential Layouts portieren](block-portieren.md)
- [Inline-Bearbeitung für angemeldete Redakteure](inline-bearbeitung.md)
