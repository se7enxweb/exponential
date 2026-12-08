# Die Suchseite in React

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`content/search` ist die einzige Modulseite, deren Adresse View-Parameter trägt
(`/content/search/(text)/easter/(offset)/10`). `react_media` stellt sie aus der Operation `search.page` des Kernels
dar (GraphQL `searchPage`), die die Seite so beantwortet, wie das Template von media sie sieht: dieselbe Suchmaschine,
Sortierung, Seitengröße, derselbe Teilbaum, dieselbe Filterleiste, aktive Filter, „Meinten Sie“ und Seitenzahlen, aus
demselben Kernel-Code. Diese Seite behandelt die React-Seite; die Operation selbst beschreibt
[search.page (searchPage)](suchseite-operation.md).

## Einschalten

- Der Siteaccess führt den Bereich auf: `rest.ini [ApiOperationSettings] EnabledSetList[]=search`;
- `site.config.json` führt die Seite auf: `"enabledModules": [..., "content/search"]`.

## Von der Adresse zur Seite

1. `parseRequestPath()` zerlegt die Adresse; `takesViewParameters('content/search')` ist wahr, View-Parameter sind
   hier also erlaubt (überall sonst lehnen sie die Seite ab).
2. `searchViewPath()` schreibt sie in ihrer Reihenfolge zurück, so wie der Kernel sie an `content/search` übergibt:
   `/(text)/easter/(offset)/10`. Ein `/` innerhalb eines Werts wird zu `~2F`, wie `expViewParameters::escape()` es
   schreibt.
3. Ein Query-String wird hier ignoriert, wie media ihn ignoriert (ein alter Link `?SearchText=` öffnet die leere
   Suchseite).
4. `loadSearch()` in `module/search.ts` fragt `searchPage(path:)` und danach die Felder, die media für jeden Treffer
   zeigt.
5. `module/Search.tsx` und `module/Navigator.tsx` stellen `content/search.tpl`, `content/views/search.tpl` und den
   Navigator von media im Google-Stil dar.

## Die Felder einer Klasse lernen

Welche Felder eine Klasse hat, ist nicht öffentlich (das Schema gilt für angemeldete Anfragen). Der Dienst lernt es,
wenn eine Klasse zum ersten Mal unter den Treffern erscheint: eine Abfrage nach `__typename`, dann eine kleine Abfrage
pro Feld, das er zeigen könnte (`teaser_intro`, `full_intro`, `body`, `teaser_image`, `image`, `publish_date`). Ein
Feld, das die API mit `Cannot query field` zurückweist, fehlt. Die Antwort wird für die Lebensdauer des Prozesses
behalten; ein gescheiterter Versuch wird beim nächsten Mal wiederholt.

Der Kurztext eines Treffers folgt `content/views/search.tpl`: das erste nicht leere Feld aus `teaser_intro`,
`full_intro`, `body`, ohne Tags, von `shorten()` auf 210 Zeichen gekürzt.

## Wann PHP die Suchseite darstellt

`SearchDeclined` überlässt die Seite mit ihrem Grund an PHP:

| Grund | Wann |
|---|---|
| `no search.page` | der Bereich ist nicht eingeschaltet, oder der Kernel hat die Operation nicht |
| `a hit of a class the content API does not serve` | ein Treffer mit `exposed: false` |
| `fields of <class> unknown` | die Felder einer Klasse ließen sich nicht lernen |
| `a hit could not be read` | die Felder eines Treffers ließen sich nicht abrufen |
| `vimeo or dailymotion video` | media würde ein Vorschaubild von diesem Dienst holen |

Ein Besucher mit Sitzung bekommt ebenfalls PHP, weil die Treffer den Leserechten des Besuchers folgen.

## Ein eigener Cache

Suchseiten gibt es einmal pro Suche, deshalb haben sie in `server.ts` einen eigenen Cache: nur im Speicher,
200 Suchen (`SEARCH_MAX`), frisch für `EXP_SSR_CACHE_TTL`, bei jedem Leeren geleert, nie auf die Platte geschrieben,
nie vorgewärmt, nie im Hintergrund neu gerendert. Nach der Frischezeit wartet der nächste Besucher auf ein neues
Rendern, so wie die Suchseite von media auch nie zwischengespeichert wird.

## Sie vergleichen

Vergleichen Sie die leere Seite, eine Suche mit Treffern, eine weitere Seite (`(offset)/10`), eine gefilterte Suche
(`(class)/...`), ein falsch geschriebenes Wort („Meinten Sie“) und eine Suche ohne Treffer. Senden Sie das Suchformular
im Kopf auf beiden Seiten ab: Beide landen auf derselben Adresse.

## Siehe auch

- [search.page (searchPage)](suchseite-operation.md)
- [Modulseiten und Knotenansichten](modulseiten.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Suche (Kernel-API)](../suche.md)
