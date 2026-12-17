# Dieselben Operationen über REST (/api/content/v1)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst von `react_media` spricht GraphQL, weil eine einzige Abfrage einen Knoten, seine Menüs und seine
Fußzeilen-Links auf einmal sammeln kann. Jede Operation eines Funktionsbereichs, die er nutzt, ist aber auch eine
REST-Route der Inhalts-API unter `/api/content/v1`, mit derselben Eingabe, denselben Prüfungen und derselben Antwort.
Diese Seite ordnet die Anfragen des Dienstes REST zu: für die Fehlersuche mit `curl`, für die Überwachung und für
eigene Frontends, die REST bevorzugen.

## Die Regel

Der Kernel beschreibt jede Operation einmal (ein `expApiOperationProvider`); daraus werden eine REST-Route, ein
Wurzelfeld von GraphQL (die ID in Camel Case: `view.resolve` wird `viewResolve`), ein Teil des OpenAPI-Dokuments und
des SDL. Die Antworten sind auf beiden Wegen gleich ([Funktionsbereiche](../funktionsbereiche.md)).

## Die Zuordnung

| Was der Dienst braucht | GraphQL | REST |
|---|---|---|
| Warum eine Adresse keinen Inhalt hat | `viewResolve(path:) { kind status kernelError }` | `GET /api/content/v1/view/resolve?path=/no-such-page` |
| Routing wie die Site (Weiterleitungen, Aliase, Wildcards) | `seoResolve(path:)` | `GET /api/content/v1/seo/resolve?path=&query=` |
| Die Suchseite | `searchPage(path:)` | `GET /api/content/v1/search/page?path=/(text)/easter` |
| Vorschläge beim Tippen | `searchSuggest(q:)` | `GET /api/content/v1/search/suggest?q=fitn&limit=6` |
| Der Inhalt an einem Alias | `node(urlAlias:)` | `GET /api/content/v1/resolve?urlAlias=/recipes` |
| Ein Inhalt | `content(id:)` / `content(remoteId:)` | `GET /api/content/v1/content/{contentId}`, `.../content/remote/{remoteId}` |
| Ein Knoten und seine Kinder | `node(id:) { children }` | `GET /api/content/v1/locations/{locationId}`, `.../locations/{locationId}/children` |
| Die eingeschalteten Operationen | `operationsList` | `GET /api/content/v1/operations` |

Layouts (`layout(urlAlias:)`), die Kontoformulare (`accountForms`) und `Content.formFields` sind GraphQL-Felder von
Schema-Erweiterungen des Kernels, ohne REST-Route.

## Der Siteaccess

Jede Anfrage läuft in einem Siteaccess: dem, auf den Host oder Pfad passen, oder dem, den der Header `X-Siteaccess`
nennt. Senden Sie den Namen des React-Siteaccess, um dessen Aliase, Overrides und Einstellungen zu erhalten:

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/recipes'
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/recipe/(offset)/10'
```

Eine Antwort von `view.resolve` für Inhalt:

```json
{"path":"/recipes","kind":"content","status":200,"location":null,"siteaccess":"react",
 "node":{"id":130,"classIdentifier":"ng_category","urlAlias":"/recipes", "...": "..."},
 "viewMode":"full","override":{"block":"full_ng_category","...":"..."},"template":{"...":"..."},
 "viewParameters":{},"kernelError":null}
```

(IDs zur Veranschaulichung.)

## Einschalten

Die Inhalts-API folgt standardmäßig GraphQL:

```ini
# settings/rest.ini
[ContentApiSettings]
Enabled=graphql          # an, wo die GraphQL-API an ist; enabled oder disabled schalten sie für sich
```

Die Funktionsbereiche sind aus, bis sie genannt werden, je Siteaccess:

```ini
# settings/siteaccess/react/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view
EnabledSetList[]=search
```

`GET /api/content/v1/operations` listet, was eine Anfrage aufrufen darf; die Route gibt es, sobald ein Bereich an ist.

## Caching und bedingte Anfragen

Anonyme Antworten tragen `Cache-Control: public, max-age=60` (`[ContentApiSettings] AnonymousMaxAge`), ein `ETag`
(`If-None-Match` antwortet mit 304) und die Cache-Tags des Kernels. Der eigene Antwortcache des SSR-Dienstes richtet
sich nach der GraphQL-Anfrage; REST-Aufrufe, die Sie von Hand senden, stören ihn also nie.

## Fehler

Ein REST-Fehler ist ein Problem-Dokument (`application/problem+json`) mit `status`, `title` und einem Code wie
`invalid` (422, z. B. `view.resolve` ohne `path` oder `nodeId`), `bad_request` (400) oder `not_found` (404, auch für
einen ausgeschalteten Bereich). In GraphQL ist dasselbe Problem ein Eintrag in `errors`. Der SSR-Dienst behandelt
beides gleich: Jeder Fehler überlässt die Seite PHP.

## Siehe auch

- [Die Inhalts-API, die der SSR-Dienst nutzt](api-ueberblick.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Die Inhalts-REST-API und der Vertrag](../rest-und-openapi.md)
- [SEO und Routing](../seo-und-routing.md)
- [Ansicht auflösen](../ansicht-aufloesen.md)
