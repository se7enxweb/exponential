# Kernel-Fehler und die Fehlerseiten von media (kernelError)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Hat eine Adresse keinen Inhalt, zeigt das PHP-Design media eine der Fehlerseiten des Kernels mit ihrem Status. Seit
PR 482 nennen `view.resolve` (und `seo.resolve`) diesen Kernel-Fehler im Feld `kernelError`. So kann `react_media`
dieselbe Seite mit demselben Status zeichnen. Diese Seite listet die Fehler, welche React zeichnet, wie die Seite
entsteht und wie sie gecacht wird.

## Die Kernel-Fehler in der Antwort

| `kernelError` | `kind` | `status` | Was die Site zeigt |
|---|---|---|---|
| `1` | `forbidden` | 403 | Zugriff verweigert (Inhalt, den der Leser nicht lesen darf, PR 477) |
| `3` | `notFound` | 404 | nicht verfügbar: kein solcher Knoten |
| `20` | `notFound` | 404 | Modul nicht gefunden: nichts an der Adresse; die Seite nennt den ersten Teil der Adresse |
| `null` | beliebig | | Inhalte, Weiterleitungen, Module und die Nicht-gefunden-Antworten, die die Site nicht als einen dieser Fehler zeigt (ein versteckter Knoten, eine Klasse, die der Vertrag nicht zeigt) |

Das sind die Fehlernummern des Kernels selbst (die Kernel-Nummern von `eZError`); die PHP-Templates sind
`error/kernel/<n>.tpl` von media.

## Was React zeichnet

`kernelErrorPage(kind, kernelError, alias)` in `ssr/src/lib.ts` liefert die Seite oder `null`, um sie PHP zu
überlassen:

| Fehler | Titel | Meldung | Detailkasten |
|---|---|---|---|
| 20 | We couldn't find that page | The address doesn't match any page on this site. It may have a typo, or the link that brought you here may be out of date. | `Error: kernel 20 (module not found)`, `Address part: <erstes Segment>` |
| 3 | This page isn't available | It may have been unpublished, removed or moved. Try a search, or have a look at what else is on the site. | `Error: kernel 3 (not available)` |
| 1 | (PHP) | die Zugriff-verweigert-Seite von media enthält ein Anmeldeformular mit einer Passkey-Challenge aus der Sitzung des Besuchers | |

Die Texte sind die englischen Texte von media, unverändert. Beide gezeichneten Seiten haben `status: 404`, das
Suchformular und die Aktionen `home`, `sitemap` und `back`.

```ts
if (kernelError === 20) {
  const part = alias.split('/')[0] ?? '';
  return { status: 404, code: '404', title: "We couldn't find that page", ..., search: true,
           actions: ['home', 'sitemap', 'back'],
           details: [['Error', 'kernel 20 (module not found)'], ...(part !== '' ? [['Address part', part]] : [])] };
}
```

## Die Komponente

`ssr/src/module/ErrorPage.tsx` ist `error/parts/page.tpl` von media mit den Klassen, die media schreibt:
`site-error-page`, `site-error`, `site-error-code`, `site-error-title`, `site-error-message`, das Suchformular
`site-error-search` (sendet an `<prefix>/content/search`) und die Schaltflächen `site-error-buttons`:

| Aktion | Link |
|---|---|
| `home` | „Go to the home page“, die Wurzel des Siteaccess |
| `sitemap` | „Browse the site map“, `<prefix>/content/view/sitemap/<Wurzelknoten>` |
| `back` | „Go back“, `href="#"` mit `data-exp-history-back`, das Verhalten von `exp-page-actions.js` aus media |

Nach der Hydration geht der Cursor in das Suchfeld, wie es `exp-search-focus.js` von media tut, es sei denn, etwas
anderes hat bereits den Fokus (das Cookie-Banner beim ersten Besuch); dann wartet er, bis das Banner beantwortet ist.

## Der Ablauf

1. `loadPage()` fragt nach `node(urlAlias:)`; es gibt keinen.
2. `whyNoContent()` fragt `viewResolve(path:) { kind status kernelError }`.
3. `kernelErrorPage()` liefert eine Seite: `ErrorPage` wird geworfen, `produce()` stellt die Adresse erneut als
   Modulseite der Art `error` dar.
4. Die Antwort hat den Status des Fehlers und die Header, die media einer Fehlerseite gibt:

```text
HTTP/1.1 404 Not Found
X-Exp-Render: react-ssr
Cache-Control: no-cache, must-revalidate
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Pragma: no-cache
```

## Caching von Fehlerseiten

- Im Seitencache nur im Speicher: `persist()` schreibt nie eine Seite, deren Status nicht 200 ist, denn jede Adresse
  kann eine anfordern, und der Ordner soll nicht mit ihnen wachsen.
- Das Aufwärmen stellt Fehlerseiten nie neu dar; der nächste Besuch tut es.
- Browser und gemeinsame Caches behalten sie nie (`no-cache, must-revalidate`).

## Prüfen

```bash
curl -sI https://www.example.com/react/no-such-page | grep -iE '^(HTTP|x-exp-render)'
# HTTP/2 404
# x-exp-render: react-ssr
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
```

Ohne `EnabledSetList[]=view` zeigt der erste Befehl `x-exp-render: php-fallback`, mit der gleichen Seite von PHP media.

## Siehe auch

- [view.resolve im SSR-Dienst](ansicht-aufloesen-in-react.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Der Seitencache](seitencache.md)
- [Der Dokumentkopf](kopf-und-seo.md)
- [Ansicht auflösen (Kernel-Referenz)](../ansicht-aufloesen.md)
