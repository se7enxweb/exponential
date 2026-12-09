# view.resolve (viewResolve) im SSR-Dienst

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der Funktionsbereich `view` des Kernels beantwortet, was das Design der Site mit einer Adresse tut: Inhalt, eine
Weiterleitung, ein Modul, verboten oder nicht gefunden, mit Knoten, Template-Override und Kernel-Fehler. Diese Seite
erklärt, wie der SSR-Dienst von `react_media` die Operation heute nutzt, wonach er fragt und wie Sie mehr davon in
eigenen Komponenten nutzen.

## Die Operation

| | |
|---|---|
| Operation | `view.resolve` (Bereich `view`, Version 1) |
| REST | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` |
| GraphQL | `viewResolve(path:, nodeId:, viewMode:, query:)` |
| Richtlinie | öffentlich: jeder darf sie aufrufen |
| Cache-Tag | `exp-routing` an jeder Antwort |
| Schalter | `rest.ini [ApiOperationSettings] EnabledSetList[]=view` im Siteaccess |

Die vollständige Antwort (`ViewResolution`) hat `path`, `kind` (`content`, `redirect`, `module`, `forbidden`,
`notFound`), `status`, `location`, `siteaccess`, `node`, `viewMode`, `override`, `template`, `viewParameters` und
`kernelError`. Die Referenz des Kernels beschreibt jedes Feld: [Ansicht auflösen](../ansicht-aufloesen.md).

## Wonach der Dienst fragt

Der SSR-Dienst fragt nur, wenn die Seitenabfrage an der Adresse keinen Knoten gefunden hat:

```ts
const VIEW_RESOLVE = 'query ReactMediaResolve($path: String!) { viewResolve(path: $path) { kind status kernelError } }';
```

`whyNoContent()` in `ssr/src/data.ts` entscheidet dann:

| Antwort | Was geschieht |
|---|---|
| `kind: notFound`, `kernelError: 20` | React zeichnet die 404-Seite von media „We couldn't find that page“ mit Status 404 |
| `kind: notFound`, `kernelError: 3` | React zeichnet die 404-Seite von media „This page isn't available“ mit Status 404 |
| alles andere (`redirect`, `module`, `forbidden`, `kernelError: 1`, `null`) | abgelehnt: `no content at the address (<kind>)`, PHP antwortet |
| der Aufruf scheitert (Bereich aus, älterer Kernel ohne `kernelError`) | abgelehnt: `no content at the address (view.resolve unavailable)`, PHP antwortet |

Der Bereich ist also optional: Ohne ihn beantwortet PHP media jede Adresse ohne Inhalt, genau wie bisher. Mit ihm
zeichnet auch React die häufige 404-Seite einer vertippten Adresse. Einzelheiten zu den Fehlerseiten:
[Kernel-Fehler und die Fehlerseiten von media](kernelfehler-und-fehlerseiten.md).

## Welcher Siteaccess antwortet

Der Client sendet bei jeder Anfrage `X-Siteaccess: <EXP_SSR_SITEACCESS>`. Die Antwort entsteht also mit den
URL-Aliasen, der `override.ini`, der Designliste und `ShowHiddenNodes` des React-Siteaccess. Weil `react_media`
direkt nach sich `media` listet, nennen `override` und `template` die Dateien von media: dieselben Templates, die
PHP media darstellen würde.

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/recipes'
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ viewResolve(path: \"/no-such-page\") { kind status kernelError } }"}'
```

## Mehr von der Antwort nutzen

Die Antwort nennt den Override-Block, den `content/view` wählt (`override.block`, z. B. `full_frontpage`), und die
Template-Datei. Eine Design-Kopie kann diesen Block direkt einer Komponente zuordnen und folgt so der `override.ini`,
ohne sie zu lesen:

```ts
const r = await client.execute(`query($p: String!) { viewResolve(path: $p) { kind override { block matchFile } viewParameters } }`, { p: '/recipes' });
const component = BY_OVERRIDE[r.data.viewResolve.override?.block ?? ''];   // Ihre eigene Zuordnung, z. B. { full_ng_category: Category }
```

`react_media` 0.0.1.5 ordnet nach Klasse zu (`FULL_VIEWS`, nach Klassenbezeichner), was für die Override-Regeln von
media gleichwertig ist, und nutzt `viewResolve` für die Fehlerseiten. Die Zuordnung nach Override-Block ist der
naheliegende nächste Schritt, wenn Ihr Design Overrides hat, die auf mehr als die Klasse passen (Sektion, Knoten,
Elternknoten).

## Verbotene Inhalte

Seit PR 477 antworten `view.resolve` und `seo.resolve` für Inhalte, die der Leser nicht lesen darf, mit `forbidden`
(403, `kernelError: 1`). Der SSR-Dienst überlässt diese Seiten PHP: Die Zugriff-verweigert-Seite von media enthält ein
Anmeldeformular mit einer Passkey-Challenge aus der Sitzung des Besuchers, und die kann nur der Kernel ausstellen.

## Caching

Die Antwort trägt `exp-routing`. Der API-Antwortcache behält sie wie jede anonyme Antwort, und ein Leeren mit diesem
Tag (oder `ez-all`) verwirft sie. Fehlerseiten bleiben im Seitencache nur im Speicher und werden nie auf die Platte
geschrieben ([Der Seitencache](seitencache.md)).

## Siehe auch

- [Kernel-Fehler und die Fehlerseiten von media](kernelfehler-und-fehlerseiten.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Dieselben Operationen über REST](rest-inhalts-api.md)
- [Ansicht auflösen (Kernel-Referenz)](../ansicht-aufloesen.md)
- [SEO und Routing](../seo-und-routing.md)
