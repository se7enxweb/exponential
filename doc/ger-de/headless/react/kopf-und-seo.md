# Der Dokumentkopf: Titel, Canonical, Open Graph, JSON-LD

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Suchmaschinen, Link-Vorschauen und das Paritäts-Gate lesen alle den `<head>`. `react_media` schreibt den Kopf, den das
Pagelayout von media schreibt, aus denselben Daten: denselben Titel, dieselbe Beschreibung, dieselbe kanonische
Adresse, dieselben Open-Graph- und Twitter-Tags, JSON-LD, Icons und Stylesheets. Diese Seite zeigt, woher jeder Wert in
`ssr/src/server.ts` und `ssr/src/Document.tsx` kommt, und die Regeln für Modulseiten.

## Die Werte

| Tag | Inhaltsseite | Modulseite (Suche, Warenkorb, Anmeldung, Fehler ...) |
|---|---|---|
| `<title>` | Startseite: der Knotenname; jede andere Seite: `<Knotenname> - <siteName>` | `<Seitentitel> - <siteName>` |
| `meta description` | `metaDescription(Teaser-Intro, siteDescription)` | die Site-Beschreibung |
| `link rel="canonical"` | `<EXP_SSR_SITE_URL>/<alias>`: die Seite im Haupt-Siteaccess, ohne React-Präfix | `<EXP_SSR_SITE_URL>/`, die Startseite, wie media sie schreibt |
| `og:title`, `twitter:title` | der Knotenname | `siteName` |
| `og:url` | `<Site-URL><prefix>/<alias>` ohne abschließenden Schrägstrich | leer |
| `og:locale` | die Sprache mit Unterstrich (`en_US`) | leer |
| `og:description`, `twitter:description` | `siteDescription` | `siteDescription` |
| `og:site_name`, `og:type`, `twitter:card` | `siteName`, `website`, `summary` | dieselben |
| `<html lang>` | `language` aus `site.config.json` (`en-US`) | dieselbe |

Das leere `og:url` und `og:locale` der Modulseiten stammt aus media (`share_metadata()` von xrowmetadata hat dort
keinen Knoten); das Paritäts-Gate vergleicht sie, wie sie sind.

## metaDescription()

```ts
export function metaDescription(html: string | null, fallback: string): string {
  if (!html) return fallback;
  const text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ');
  if (text.trim() === '') return fallback;
  return text.length > 160 ? `${text.slice(0, 157).trim()}...` : text;
}
```

Die Eingabe ist das `teaser_intro` der Seite (von `pageExtras()` gelesen); der Ersatz ist `siteDescription` aus
`site.config.json` (`MetaDataArray[description]` aus `site.ini`, geschrieben von `exp:react:config`).

## JSON-LD

Ein `<script type="application/ld+json">` mit einem `@graph`:

```json
{"@context":"https://schema.org","@graph":[
  {"@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","name":"<siteName>","item":"<canonical>","position":1}]},
  {"@type":"WebPage","url":"<Site-URL>","license":"https://www.gnu.org/licenses/old-licenses/gpl-2.0.html"}]}
```

Eine Modulseite hat eine leere `BreadcrumbList` und eine `WebPage` ohne `url`; Sitemap und Tag-Cloud sind Ansichten
eines Knotens und behalten dessen Brotkrümelpfad. Das JSON schreibt `jsonForScript()`, das `<`, `>`, `&`, U+2028 und
U+2029 maskiert.

## Der Rest des Kopfes, in Reihenfolge

- Auf Sitzungsseiten eines angemeldeten Besuchers: `<meta name="csrf-param">` und `<meta name="csrf-token">` mit dem
  Formular-Token der Sitzung (aus `accountForms { profile { formToken formTokenField } }`), so wie ezformtoken sie
  schreibt.
- `meta charset`, `title`, `meta generator` („Exponential powered by 7x“), `viewport`, `theme-color`, `description`.
- Open Graph, Twitter, `link rel="license"`, Dublin-Core-Lizenz, JSON-LD.
- `canonical`, `home`, `index`, `search` (`<prefix>/content/search`).
- Icons aus `/extension/sevenx_themes_media/design/media/images/favicon`.
- Die Kopfskripte von media (der Farbmodus-Wächter) und die Stylesheets von media, gelesen aus dem eigenen Seitenkopf
  von media ([Kopfbereich von media](media-kopfbereich.md)).

## Statuscodes und Weiterleitungen

Der Kopf ist nur die Hälfte der SEO-Parität. Der Dienst sendet auch die Statuscodes von media: 404 für die
Fehlerseiten der Kernel-Fehler 20 und 3 ([Kernel-Fehler](kernelfehler-und-fehlerseiten.md)) und das 302, das
`redirect_to_site_root()` von media für Klassen ohne öffentliche Vollansicht sendet (`ng_person`), mit dem Body von
`eZHTTPTool::redirect()`.

## Den Kopf prüfen

Der Kopfvergleich des Paritäts-Gates vergleicht beide Köpfe als normalisierte Tokens: Elemente, bedeutsame Attribute
(`content`, `property`, `rel`, `href` ...) und Text, wobei signierte Bildadressen und gepackte Stylesheet-Namen
normalisiert werden. `exp:react:parity` gibt die Ähnlichkeit des Kopfes neben der des Body aus:

```bash
./console exp:react:parity --url=https://www.example.com/react/recipes --ssr=http://127.0.0.1:7390 --show=20
curl -s https://www.example.com/react/recipes | grep -E '<title>|rel="canonical"|og:url'
```

Bekannte, harmlose Unterschiede: React 19 setzt `viewport` an eine andere Stelle im Kopf. Vergleichen Sie deshalb
Tokens, nicht Zeilen.

## Siehe auch

- [Parität: der Kopfvergleich](paritaet-kopfvergleich.md)
- [Den Kopfbereich von media lesen](media-kopfbereich.md)
- [site.config.json und exp:react:config](site-konfiguration.md)
- [Rich Text, Links und Inhaltsverzeichnis-Anker](rich-text-und-links.md)
- [SEO und Routing (Kernel-Referenz)](../seo-und-routing.md)
