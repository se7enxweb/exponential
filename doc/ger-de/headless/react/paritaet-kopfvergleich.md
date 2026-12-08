# Parität: der Kopfvergleich

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Suchmaschinen, soziale Netzwerke und Browser lesen den `<head>`. Eine React-Seite muss deshalb denselben Titel,
dieselbe Beschreibung, kanonische Adresse, dieselben Open-Graph- und Twitter-Tags, strukturierten Daten und
Stylesheets tragen wie die Seite von media unter derselben Adresse. Der Kopfbereich wird mit denselben Tokens
verglichen wie der Body; diese Seite nennt seinen Inhalt, woher React jeden Wert nimmt, und die bekannten und
akzeptierten Unterschiede.

## Ausführen

`exp:react:parity` meldet für jede Seite die Ähnlichkeit des Kopfbereichs neben der des Body:

```bash
./console exp:react:parity --url=https://www.example.com/react/recipes/power-up-smoothie --show=20
# ... body 100.00% (... tokens)  head 100.00%  PASS
```

Die Bestehensregel des Befehls gilt für den Body; ein Gate verlangt zusätzlich einen gleichen Kopfbereich, abgesehen
von den unten akzeptierten Unterschieden. Um die abweichenden Kopf-Tokens zu sehen, vergleichen Sie die beiden
Kopfbereiche von Hand:

```bash
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/recipes > media.html
curl -s https://www.example.com/react/recipes > react.html
diff <(sed -n '/<head>/,/<\/head>/p' media.html) <(sed -n '/<head>/,/<\/head>/p' react.html)
```

## Was der React-Kopfbereich enthält und woher

`Document` in `ssr/src/Document.tsx` schreibt den Kopfbereich von media:

| Element | Wert |
|---|---|
| `<title>` | der Name des Knotens, dann ` - <site name>`; die Startseite: nur der Name |
| `meta name="description"` | `metaDescription()`: die Einleitung der Seite (`teaser_intro` aus `pageExtras()`), sonst `siteDescription` |
| `og:site_name`, `og:type` | der Site-Name, `website` |
| `og:title`, `og:url`, `og:locale` | der Name des Knotens, die eigene Adresse der Seite ohne abschließenden Schrägstrich, die Sprache mit `_` |
| `og:description`, `twitter:description` | die Site-Beschreibung, für jede Seite, wie der Kopfbereich von media sie schreibt |
| `twitter:card`, `twitter:title` | `summary`, der Name des Knotens |
| `link rel="canonical"` | die Seite im Haupt-Siteaccess ohne das Präfix dieses Siteaccess; eine Modulseite: die Startseite der Site |
| JSON-LD | die Brotkrumen (`breadcrumbJson()`) |
| `link rel="home"`, `index`, `search`, Icons | wie media sie schreibt |
| Stylesheets und Kopf-Skripte | von `theme.ts` aus dem Kopfbereich der Seite von media gelesen |
| `csrf-param`, `csrf-token` | nur auf Seiten, die für eine angemeldete Sitzung dargestellt werden, wie ezformtoken sie schreibt |

Modulseiten folgen dem Kopfbereich von media für eine Seite ohne Knoten (`share_metadata()` von xrowmetadata): der
Site-Name als `og:title`, ein leeres `og:url` und `og:locale`, kein Bild-Preload.

## Akzeptierte Unterschiede

| Unterschied | Warum |
|---|---|
| Position des Meta `viewport` | React 19 zieht manche Kopfelemente nach vorn; der Inhalt ist identisch |
| Attribute, die die Skripte von media zur Laufzeit ergänzen (`role="combobox"`, `aria-controls` am Suchfeld) | wenn die media-Seite gelesen wurde, nachdem ihr JavaScript lief; vergleichen Sie stattdessen das Server-HTML |

Alles andere ist ein Fehler: ein fehlendes `og:`-Tag, ein abschließender Schrägstrich in `og:url`, eine andere
Quelle für die Beschreibung.

## Einen Unterschied im Kopfbereich beheben

- Ein falscher Wert: Suchen Sie seine Quelle in der Tabelle und korrigieren Sie wenn möglich die Daten, nicht das
  Markup (zum Beispiel `metaDescription()` für die Beschreibung).
- Ein fehlendes Element: Ergänzen Sie es in `Document` an der Stelle von media und mit den Attributnamen von media.
- Ein Stylesheet-Unterschied: Der Kopfbereich wird alle fünf Minuten aus der Seite von media gelesen; liefern Sie nach
  einer Stylesheet-Änderung mit geleertem Packer aus, damit beide Seiten dieselben gepackten Dateien verlinken.

## Siehe auch

- [Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md)
- [Das Paritäts-Gate](paritaets-gate.md)
- [Der Kopfbereich: Titel, Canonical, Open Graph, JSON-LD](kopf-und-seo.md)
- [SEO und Routing (Kernel-API)](../seo-und-routing.md)
