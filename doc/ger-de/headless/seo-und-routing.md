# SEO und Routing

**Worum es geht.** Der Bereich `seo` ([Funktionsbereiche](funktionsbereiche.md)) lässt ein Frontend jede Adresse genau
so auflösen, wie es die Site tut, und gibt ihm, was Suchmaschinen brauchen: die Adresse einer Seite in jeder Sprache
(`hreflang`) und die Seiten eines Teilbaums für eine Sitemap, über den API-Vertrag. Redakteure bekommen die Liste der
Weiterleitungen alter Adressen.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `seo.resolve` | `GET /api/content/v1/seo/resolve?path=&query=` | `seoResolve` | alle | `kind` content, redirect, module, forbidden oder notFound; `status`; `location` einer Weiterleitung; Knoten, Inhalt, Klasse und `canonical` eines Inhalts |
| `seo.alternates` | `GET /api/content/v1/seo/alternates/{nodeId}` | `seoAlternates` | wer den Knoten lesen darf | die Adresse in jeder Sprache, in die der Inhalt übersetzt ist |
| `seo.sitemap` | `GET /api/content/v1/seo/sitemap[?subtree=&classes=&limit=&offset=]` | `seoSitemap` | alle (was der Anfragende lesen darf) | sichtbare Hauptknoten, Adresse, Klasse, letzte Änderung, Tiefe; seitenweise |
| `seo.redirects` | `GET /api/content/v1/seo/redirects` | `seoRedirects` | `content/urltranslator`, nie öffentlich | die Weiterleitungen alter Adressen (`exp_url_redirect`) |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=seo
```

## Ein Frontend routen

Die Antwort folgt der Reihenfolge einer Web-Anfrage:

1. **Weiterleitungen alter Adressen** (`exp_url_redirect`, auch mit Query: `query=id=12` für `/index.php?id=12`):
   `kind: redirect` mit Status (301, 302, 303, 307, 308) und Ziel.
2. **URL-Aliase**: ein verschobener, weiterleitender oder anders geschriebener Alias ergibt `redirect` 301 auf die
   aktuelle Adresse; ein gefundener Alias ergibt `content`.
3. **Wildcards**: eine weiterleitende Wildcard ergibt `redirect` 301; eine durchreichende wird verfolgt.
4. **Systemadressen**: `content/view/full/101` ist `content`; die Adresse eines anderen Moduls (`user/login`) ist
   `module`.
5. Inhalte, die der Anfragende nicht lesen darf, sind `forbidden` 403, ohne Knoten, Inhalt und Klasse, wie die Site
   selbst antwortet (403 mit ihrer Anmeldeseite).
6. Alles andere, und Inhalte, deren Klasse der Vertrag nicht zeigt, ist `notFound` 404; ein Frontend erfährt so nie
   von verborgenen Inhalten.

`kernelError` nennt den Kernel-Fehler, den die Site für eine Antwort `forbidden` oder `notFound` zeigt: `1` Zugriff
verweigert, `3` kein solcher Knoten, `20` nichts unter der Adresse (Modul nicht gefunden); sonst `null`. Ein Frontend
zeichnet damit die eigene Fehlerseite der Site (doc/ger-de/headless/ansicht-aufloesen.md).

## hreflang und Sitemaps

- `alternates` gibt den Pfad des URL-Alias des Knotens in jeder Übersetzung, innerhalb des Siteaccess (ohne dessen
  `PathPrefix`). Welcher Host eine Sprache bedient, legt das Frontend fest.
- `sitemap` listet den Knoten des Teilbaums (Standard: der Wurzelknoten des Siteaccess) und seine sichtbaren
  Nachfahren, nur Hauptknoten, der Klassen, die der Vertrag dem Anfragenden zeigt (oder `classes=`), nach Pfad
  sortiert, mit `modified` für `<lastmod>`. Seitenweise mit `limit` (bis 1000) und `offset`; `total` zählt alle.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| `seo.resolve`, `seo.sitemap` | öffentlich; Inhalte nach `content/read` und den Klassen des Vertrags | ja |
| `seo.alternates` | öffentlich; 404, außer der Knoten ist lesbar und seine Klasse gezeigt | ja |
| `seo.redirects` | `content/urltranslator` | nie (intern) |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | `redirects` ohne `content/urltranslator` |
| 404 | `not_found` | `alternates`, `sitemap`: kein solcher Knoten für den Anfragenden; oder der Bereich ist aus |

`seo.resolve` selbst antwortet 200 mit `kind: notFound` und `status: 404`: die Antwort der Route ist Daten.

## Als Nächstes in diesem Bereich

Metadaten (Titel, Beschreibung, robots, canonical, Open Graph, JSON-LD) aus xrowmetadata kommen mit einem
xrowmetadata-Release. Weiterleitende URL-Platzhalter werden über den Bereich `urlaliases` geschrieben
([URL-Aliase und Platzhalter](url-aliase.md)); das Schreiben der Weiterleitungen von `exp_url_redirect` und Ereignisse
bei Alias-Änderungen folgen.

## Tests

`tests/tests/kernel/classes/api/expApiSeoOperationsTest.php`.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
