# Parität: der normalisierte DOM-Vergleich

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die erste Prüfung jedes Gates vergleicht die beiden Dokumente einer Adresse als Struktur, nicht als Bytes: Beide werden
auf eine Liste von Tokens reduziert, und der Anteil übereinstimmender Tokens ist die Ähnlichkeit. Der Konsolenbefehl
`exp:react:parity` der Erweiterung erledigt das; diese Seite erklärt, wie die Tokens entstehen und wie Sie den Bericht
lesen.

## Der Befehl

```bash
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes
./console exp:react:parity --url=https://www.example.com/react/recipes --ssr=http://127.0.0.1:7390 --min=99 --show=20
./console exp:react:parity --url=https://www.example.com/react/ --json > parity.json
```

| Option | Bedeutung |
|---|---|
| `--url` | eine Seite des React-Siteaccess (für mehrere wiederholen) |
| `--ssr` | der Ursprung eines SSR-Dienstes, um die React-Seite direkt von ihm zu holen |
| `--min` | die niedrigste Body-Ähnlichkeit, die besteht, in Prozent (Standard 100) |
| `--show` | wie viele abweichende Tokens pro Seite aufgeführt werden (Standard 10) |
| `--json` | der Bericht als JSON |
| `--screens` | zusätzlich Bildschirmfotos in diesen Ordner vergleichen ([Bildschirmfotos](paritaet-bildschirmfotos.md)) |

Die PHP-Seite wird mit `X-Exp-SSR: off` und dem User-Agent `exp-react-parity` abgerufen. Eine Seite besteht, wenn beide
Statuscodes gleich sind und die Body-Ähnlichkeit `--min` erreicht; der Exit-Code ist 1, wenn eine Seite durchfällt.

## Die Tokens

`expReactParityDom::tokens()` (`classes/expreactparitydom.php`) liest jedes Dokument mit `DOMDocument` ein und
durchläuft `<body>` (oder `<head>`):

- **Text**: jeder Textknoten, Leerraum zusammengefasst, als `#<text>`; leere werden übersprungen;
- **Elemente**: `<tag attr=value ...>` und `</tag>`, Attribute nach Namen sortiert;
- **Skripte, Styles, SVG**: je ein Token (`<script <src>>`), ihr Inhalt wird nie verglichen.

Nur maßgebliche Attribute zählen: `id`, `class`, `href`, `src`, `alt`, `title`, `rel`, `type`, `name`, `role`, `for`,
`aria-label`, `aria-controls`, `aria-hidden`, `width`, `height`, `datetime`, `target`, `hidden`, `action`, `method`,
`placeholder`, `content`, `property`, `lang`, `sizes`, `loading` und jedes `data-*`.

Herausnormalisiert wird, was sich unterscheiden darf, ohne die Seite zu ändern:

| Unterschied | Normalisierung |
|---|---|
| Reihenfolge der Attribute und Klassen | sortiert |
| der Ursprung einer Adresse | `https://host` wird aus `href`, `src`, `content` entfernt |
| eine signierte On-Demand-Alias-Adresse eines Bildes | `/content/image/<token>/` wird zu `/var/IMG/` |
| ein gespeicherter Variationspfad eines Bildes | `/var/.../storage/images/.../<file>` wird zu `/var/IMG/<file>` |
| die Dateinamen des Packers | `/var/<site>/cache/public/stylesheets/<hash>_<n>` wird zu `/var/PACKED/stylesheets` |
| `hidden="hidden"` und `hidden=""` | gleich |

## Die Ähnlichkeit

`expReactParityDom::compare()` zählt die übereinstimmenden Tokens der beiden Listen in ihrer Reihenfolge (längste
gemeinsame Teilfolge) und bezieht sie auf beide Listen: `similarity = 2 * matching / (a + b)`, in Prozent mit zwei
Nachkommastellen. Ein Element an falscher Stelle kostet seine Tokens, nicht die ganze Seite.

## Den Bericht lesen

```text
https://www.example.com/react/recipes  media 200 / react 200 (react-ssr)  body 100.00% (4211/4211 tokens)  head 100.00%  PASS
https://www.example.com/react/  media 200 / react 200 (react-ssr)  body 98.25% (...)  head 98.10%  FAIL
    only in media: <a class=main-topic href=/react/fitness>
FAIL: 1/2 pages at or above 99 %
```

`only in media:` führt Tokens der media-Seite auf, die die React-Seite gar nicht hat (bis zu `--show`); beginnen Sie
mit dem ersten. `(php-fallback)` in der Render-Spalte heißt, dass die React-Seite gar nicht React war.

## Dieselbe Methode im Browser

Das lebende DOM nach JavaScript lässt sich genauso vergleichen: Nehmen Sie von jeder Seite
`document.documentElement.outerHTML` aus dem Browser, entfernen Sie die Skripte und zerlegen Sie beide nach denselben
Regeln in Tokens. So vergleicht das Gate das DOM nach Klicks auf „Load more“ und ohne JavaScript.

## Typische Unterschiede und ihre Ursachen

| Token nur auf einer Seite | Übliche Ursache |
|---|---|
| Laufzeitklassen (`swiper-initialized`) auf der React-Seite | Zustand auf dem Server geschrieben; in einen Effekt verlegen |
| ein Unterschied bei `srcset`/`sizes` | die Alias-Auswahl des Eintragsbildes weicht vom Template von media ab |
| eine Anker-ID (`eztoc...`) | Nummerierung des Inhaltsverzeichnisses im Rich Text |
| ein Link mit anderer Adresse | ein Link ohne `aliasHref()` oder `siteHref()` gebaut |

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität: der Kopfvergleich](paritaet-kopfvergleich.md)
- [Parität: Seiten ohne JavaScript](paritaet-ohne-javascript.md)
- [Parität in der CI](paritaet-ci-workflow.md)
