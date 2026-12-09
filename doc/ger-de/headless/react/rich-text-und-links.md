# Rich Text, Links und Inhaltsverzeichnis-Anker

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Rich Text kommt aus der API als HTML, das der eigene Renderer des Kernels erzeugt. Bevor `react_media` es in eine
Seite schreibt, machen zwei kleine Umformungen es identisch mit dem, was das PHP-Design media schreibt: Links bleiben
im React-Siteaccess, und die Anker des Inhaltsverzeichnisses sind so nummeriert wie in media. Links in Layout-Blöcken
folgen den Regeln des Link-Parameters von media. Diese Seite erklärt die Hilfsfunktionen in `ssr/src/lib.ts` und die
Sicherheitsregeln.

## Woher Rich Text kommt

Die Seitenabfrage fragt das `html` jedes Rich-Text-Feldes ab, zum Beispiel `full_intro { html } body { html }` und
`teaser_intro { html }` für Eintragsansichten. `html()` in `ssr/src/data.ts` schickt jedes davon durch beide
Hilfsfunktionen:

```ts
function html(v: unknown, config: ServiceConfig): string | null {
  const h = str(v);
  return h === null ? null : localizeHtml(tocAnchors(h), config.siteUrl, config.prefix, getSiteConfig().siteaccesses ?? []);
}
```

Das Kontaktformular liest stattdessen `xml` und entfernt die Tags (`stripTags()`), weil media diese Felder als
`$attribute.data_text|strip_tags` ausgibt.

## localizeHtml(): Links innerhalb des Siteaccess

Die API schreibt Links für die Hauptadresse der Site. `localizeHtml(html, origin, prefix, siteaccesses)` schreibt jedes
`href` und `src` um, das in die Site zeigt:

| Adresse im HTML | Geschrieben als |
|---|---|
| `https://www.example.com/fitness` oder `/fitness` | `/react/fitness` |
| `/` | `/react` |
| `/var/...`, `/extension/...`, `/design/...`, `/share/...` | unverändert (Dateien) |
| `/react/...` (schon im Präfix) | unverändert |
| `/<anderer Siteaccess>/...` (ein Name aus `siteaccesses` in `site.config.json`) | unverändert |
| `//cdn.example.org/...`, `https://other.example.org/...` | unverändert |

Die Liste `siteaccesses` schreibt `exp:react:config` aus `[SiteAccessSettings] AvailableSiteAccessList`. Ein Link, den
ein Redakteur auf einen anderen Siteaccess gesetzt hat, zeigt also weiter dorthin.

## tocAnchors(): die Ankernummern von media

Der Rich-Text-Renderer des Kernels benennt Überschriften-Anker `eztoc<n>`. Wird in derselben Anfrage eine zweite Kopie
dargestellt, kann die Nummerierung weiterlaufen (`eztoc1508_0_1` statt `eztoc0_1`). `tocAnchors()` schreibt sie so,
wie eine frische Darstellung es tut:

```ts
export function tocAnchors(h: string): string {
  return h.replace(/(\b(?:name|id)="|href="#)eztoc\d+_(?=\d)/g, '$1eztoc');
}
```

Die Funktion berührt nur `name=`, `id=` und `href="#..."`. Seit PR 481 nummeriert der Kernel seine
Überschriften-Anker bei jeder Darstellung ab 1; die Hilfsfunktion hält die Seiten mit jedem Kernel richtig.

## Das HTML einfügen

Das HTML wird mit `dangerouslySetInnerHTML` eingefügt (die Komponente `Html` in `ssr/src/content/full.tsx`). Das ist
nur für diese Quelle sicher: Es ist die Ausgabe des eigenen Renderers des Kernels. Geben Sie nie Besuchereingaben oder
HTML einer anderen Herkunft durch dieselbe Komponente. React vergleicht das innere HTML eines solchen Elements bei der
Hydration nicht, aber die Zeichenkette ist auf beiden Seiten gleich, weil sie aus demselben JSON (`exp-react-data`)
stammt.

## Links von Layout-Blöcken: linkHref()

Button-Blöcke und Titelblöcke mit `use_link` tragen einen Link-Parameter. `blockLink()` liest ihn, `linkHref()`
schreibt die Adresse so, wie `expLayoutsLinkParameter::href()` gefolgt von `|ezurl` in media:

| Link | Ergebnis |
|---|---|
| Typ `email` | `mailto:<Adresse>` |
| Typ `phone` | `tel:<Nummer>` |
| `exp-remote-location://<Remote-ID>`, `ezlocation://<Knoten-ID>` | der URL-Alias des Knotens im Präfix, oder `''`, wenn er nichts nennt |
| eine URL mit Schema oder `//` | wie angegeben |
| ein Pfad | im Präfix (`siteHref()`) |
| ein Suffix (`#teil`, `?x=1`) | angehängt |
| `javascript:`, `vbscript:`, `data:` | `''`: gar kein Link |

```ts
return /^\s*(?:javascript|vbscript|data):/i.test(href) ? '' : href;
```

`resolveBlockLinks()` schlägt alle referenzierten Knoten einer Seite in einer Abfrage nach und legt das Ergebnis im
Block-Parameter `link:href` ab.

## Daten und anderer Text

`formatDate()` macht aus `2018-08-22T01:49:00-07:00` den Wert `{ iso: '2018-08-22', text: '22 Aug 2018' }` in der
Zeitzone der Site (dem angegebenen Versatz), nie mit `toLocaleString()`. Server und Browser schreiben so denselben Text.

## Tests

`ssr/test/lib.test.mjs` deckt `localizeHtml`, `tocAnchors`, `linkHref` und die Hilfen für Block-Links ab; führen Sie
`npm test` in `ssr/` aus (es baut zuerst und testet `dist/lib.js`).

## Siehe auch

- [Die Seitenabfrage](graphql-seitenabfrage.md)
- [Der Dokumentkopf](kopf-und-seo.md)
- [Hydration-Abweichungen](hydration-abweichungen.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
- [Exponential Layouts über die API](layouts-api.md)
