# Referenz: Ablehnungsgründe (X-Exp-SSR-Reason)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Überlässt der SSR-Dienst eine Seite PHP media, antwortet er mit `501` (oder `503` bei einem Fehler), `X-Exp-SSR: pass`,
`X-Accel-Redirect: @exp_ssr_php` und dem Grund in `X-Exp-SSR-Reason`. Derselbe Text steht in der Protokollzeile
(`"pass"`). Diese Seite listet jeden Grund von `sevenx_themes_react` 0.0.1.5, gruppiert nach der Stelle, an der er
entschieden wird, mit Quelle und dem nächsten Schritt. Die Gründe sind Zeichenketten des Codes und bleiben englisch.

Einen Grund ansehen: `curl -sI http://127.0.0.1:7390/<prefix>/<path> | grep -i x-exp-ssr-reason` auf dem Knoten.

## Die Anfrage selbst (`server.ts`)

| Grund | Wann | Was zu tun ist |
|---|---|---|
| `method` | nicht `GET` oder `HEAD` | nichts: Formulare und API-Aufrufe gehören PHP |
| `off` | die Anfrage trägt `X-Exp-SSR: off` | nichts: eine Anfrage nach der PHP-Seite |
| `query` | ein Query-String, außer auf der Suchseite | nichts; auch Tracking-Parameter gehen an PHP |
| `outside prefix` | der Pfad liegt nicht unterhalb von `EXP_SSR_PATH_PREFIX` | das Präfix und die Route der Front prüfen |
| `view parameters` | `(offset)/12` und ähnliche, außer auf der Suchseite | nichts: seitenweise Adressen gehören PHP |
| `module switched off` | eine Modulseite oder Knotenansicht, die nicht in `enabledModules` steht | nach bestandener Parität einschalten |
| `session form` | ein Besucher mit Sitzung fragt eine Modulseite, die nicht je Sitzung gezeichnet wird | nichts: PHP schreibt das Formular-Token der Sitzung |
| `media head unavailable: <message>` | der Kopfbereich von media ließ sich nicht rechtzeitig lesen, und kein früherer ist gespeichert; Meldungen sind u. a. `media page head answered <status>` und `media page head has no stylesheet` | prüfen, ob PHP für das Präfix antwortet; `EXP_SSR_HEAD_TIMEOUT_MS` erhöhen |
| `render takes longer than <n> ms` | eine Seite ohne jede Kopie wurde nicht innerhalb von `EXP_SSR_RENDER_WAIT_MS` gerendert | bei einem Kaltstart nichts; die API oder die Wartezeit abstimmen |
| `error` (Status 503) | das Rendering ist gescheitert (API-Zeitüberschreitung, API-Fehler) | die Protokollzeile `render-failed` enthält die Meldung |

## Für eine Sitzung gezeichnete Seiten (`server.ts renderSession()`)

| Grund | Wann |
|---|---|
| `signed in` | `user/login` oder `user/register` für einen angemeldeten Besucher |
| `not signed in` | `user/edit` oder `shop/wishlist` für einen nicht angemeldeten Besucher |
| `no session yet` | `user/register` ohne Sitzungscookie des Kernels (zuerst kommt die Cookie-Prüfung von PHP) |
| `no sign-in form`, `no profile`, `no registration form`, `no account` | der Sitzungsendpunkt lieferte diesen Teil nicht |
| `session end point <status>` | der Sitzungsendpunkt antwortete nicht mit 200 (404: GraphQL aus; 405: Request Shield) |
| `no accountForms` | die Antwort enthielt kein `accountForms` oder Fehler (ein älterer Kernel) |
| `session basket: no answer`, `session basket: a shipping line (its link is not in the API)`, `session wish list: no answer` | Warenkorb oder Merkliste lassen sich nicht wie in media zeichnen |

## Inhalt und Layout (`data.ts`, `lib.ts`)

| Grund | Wann | Was zu tun ist |
|---|---|---|
| `switched off: <class>` | die Klasse steht nicht in `enabledTypes` | nach der Parität einschalten |
| `held back: <reason>` | der Alias steht in `holdAliases` | nach der Korrektur entfernen |
| `not ported: <class>` | keine Vollansicht und keine Layout-Seite | die Klasse portieren |
| `no content at the address (<kind>)` | kein Knoten; `view.resolve` nennt eine Art, die React PHP überlässt (`redirect`, `module`, `forbidden`, `notFound` ohne Fehlerseite) | nichts |
| `no content at the address (unresolved)` | `view.resolve` nannte keine Art | die API prüfen |
| `no content at the address (view.resolve unavailable)` | der Aufruf scheiterte, meist weil der Bereich `view` aus ist | `EnabledSetList[]=view` |
| `no content at the node` | eine Knotenansicht (Sitemap, Tag-Wolke) eines Knotens, den die API nicht liefert | nichts |
| `the API has no tagCloud`, `no tags under the node` | die Tag-Wolke lässt sich nicht zeichnen | den Kernel aktualisieren; nichts |
| `no layout for the page` | die API fand kein Layout | nichts |
| `block not ported: <definition>` oder `<definition>/<view type>` | ein Block, den React nicht zeichnet, in beliebiger Tiefe | den Block portieren |
| `full view not ported` | ein `full_view`-Block auf einer Seite, deren Klasse keine Vollansicht hat | die Vollansicht portieren |
| `empty dynamic collection` | eine dynamische Sammlung ohne Einträge und ohne Gesamtzahl | den Kernel aktualisieren (`LayoutBlock.totalCount`) |
| `paged collection without total` | eine seitenweise dynamische Sammlung ohne Gesamtzahl | den Kernel aktualisieren |
| `contact form: <message>`, `contact form: no fields` | `Content.formFields` scheiterte oder war leer | den Kernel aktualisieren; die Felder des Formulars prüfen |

## Die Suchseite (`module/search.ts`)

| Grund | Wann |
|---|---|
| `no search.page` | die API lieferte kein `searchPage` (der Bereich `search` ist aus) |
| `a hit of a class the content API does not serve` | ein Treffer mit `exposed: false` |
| `fields of <class> unknown` | die Felder, die media von der Klasse eines Treffers zeigt, ließen sich nicht ermitteln |
| `a hit could not be read` | die Felder eines Treffers ließen sich nicht lesen |
| `vimeo or dailymotion video` | ein Treffer ist ein Video, das media mit einem Vorschaubild dieses Anbieters zeichnet |

## Siehe auch

- [Warum antwortete PHP?](warum-php-antwortete.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Die Schalter](schalter.md)
- [Der Ablehnungsvertrag und der PHP-Rückfall](ablehnen-und-rueckfall.md)
