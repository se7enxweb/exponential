# Direkte Links zu Überschriften und Abschnitten: Seitenanker

Lesen Sie diese Seite, wenn Besucher, Redakteure oder andere Websites direkt auf einen Teil einer Seite verlinken
sollen: `https://example.com/ueber-uns#geschichte`. Sie erklärt, was Exponential 6.0.15 dafür mitbringt, wie ein
Siteaccess es einschaltet, jede Einstellung, wie eine Website es im hellen und dunklen Modus gestaltet, wie Templates
und Rich Text es nutzen und was bleibt, wie es war.

Verwandt: [Direct links to headings and sections](../../../eng-us/features/6.0/page-anchors.md) (englische Fassung),
[Seitenanker](../../anleitungen/seitenanker.md) (die Anleitung: Einschalten, Versätze, alle Einstellungen mit
Beispielen), [Seitenanker testen und Fehler suchen](../../anleitungen/seitenanker-testen-und-fehlersuche.md),
[Seitenanker auf einem älteren Kernel](../../anleitungen/seitenanker-auf-aelterem-kernel.md),
[Seitenanker gestalten](../../hilfe/designer/theme-design/seitenanker-gestalten.md),
[anchors und anchor_id](../../hilfe/designer/vorlagen/anchors.md) (Template-Operatoren),
[Aktualisierung auf 6.0.15: Seitenanker](../../bc/6.0/page-anchors.md),
[Auf einen Abschnitt einer Seite verlinken](../../hilfe/seitenanker.md) (für Redakteure),
[cache_until: Seiten, die pünktlich ablaufen](cache-until.md) (eine weitere Funktion zur Ausgabezeit).

## Kurz gesagt

- Jede Überschrift `h1` bis `h4` einer Seite bekommt eine **id**, den Slug ihres Textes (aus `Coming from another
  stack` wird `coming-from-another-stack`), und dahinter einen kleinen **`#`-Link**: sichtbar, wenn die Überschrift
  mit der Maus berührt oder fokussiert wird, auf Touch-Geräten immer, mit der Beschriftung "Link to this section" für
  Screenreader (übersetzbar). Es ist nur ein Link.
- Jeder **Abschnitt und jede Karte** (`section`, `article`, `.card` oder jeder Selektor, den die Website nennt)
  bekommt eine id, wenn er keine hat, den Slug seiner ersten Überschrift, und deren `#` verlinkt auf den Abschnitt.
  Eine Blog-Zeile oder ein Eintrag einer Projektliste kann ein Präfix bekommen: `#post-hallo-welt`.
- Auf Wunsch (`Toc=enabled`, standardmäßig aus) bekommt eine Seite mit **vier oder mehr** Überschriften `h2`/`h3` im
  Inhalt eine Liste **"On this page"** (Auf dieser Seite) direkt vor der ersten davon. Auf Smartphones ist sie eine geschlossene Liste hinter einer Schaltfläche.
- **Ids, die ein Template schon geschrieben hat, ändern sich nie**, und eine neue id nimmt nie eine, die irgendwo auf
  der Seite steht: ein zweites "Preise" wird `preise-2`, ein drittes `preise-3`.
- Es arbeitet auf der **ganzen Seite zur Ausgabezeit**: Templates, Blöcke von Exponential Layouts und Rich Text
  gleichermaßen. Kein Template muss sich ändern. Ein Seitenfilter macht es, nachdem das Pagelayout gerendert ist
  (`response/preoutput`); auch Inhaltsansichten aus dem Cache bekommen es.
- Ein angeklickter Link hält **unterhalb einer festen oder mitlaufenden Kopfzeile**, scrollt weich, außer der
  Besucher wünscht reduzierte Bewegung, und der Abschnitt, auf dem er landet, **leuchtet** einmal auf. Die `#`-Links
  und die Liste sind im **Druck** ausgeblendet.
- **Standardmäßig aus.** Ein Siteaccess schaltet es mit einer Einstellung ein:
  `site.ini [PageAnchorSettings] PageAnchors=enabled`.

## Inhalt

1. [Einschalten](#einschalten)
2. [Was die Seite bekommt](#was-die-seite-bekommt)
3. [Einstellungen](#einstellungen)
4. [Gestaltung](#gestaltung)
5. [Templates und Rich Text](#templates-und-rich-text)
6. [Beispiele](#beispiele)
7. [Wie es funktioniert](#wie-es-funktioniert)
8. [OPML-Gliederungen](#opml-gliederungen)
9. [Was bleibt, wie es war](#was-bleibt-wie-es-war)
10. [Kontrolle einer Website](#kontrolle-einer-website)

## Einschalten

In der `site.ini.append.php` des Siteaccess (oder in `settings/site.ini.append.php` einer Design-Erweiterung für
jeden Siteaccess, der sie nutzt):

```ini
[PageAnchorSettings]
PageAnchors=enabled
```

Danach den INI-Cache leeren (`php bin/php/ezcache.php --clear-tag=ini`). Die nächste Seite hat die Anker. Unter
Velocity neu starten wie bei jeder Einstellungsänderung. Für die Administrationsoberfläche ausgeschaltet lassen: Die
Admin-Designs haben ihre eigenen Überschriften und brauchen es nicht.

Der Filter fügt außerdem das Stylesheet und das Skript der Funktion in den Kopf der Seite ein
(`design/standard/stylesheets/exp_anchors.css`, `design/standard/javascript/exp_anchors.js`). Eine Website, die sie
selbst lädt, setzt `InjectAssets=disabled`.

## Was die Seite bekommt

Eine Überschrift ohne id:

```html
<h2>Erste Schritte</h2>
```

wird zu

```html
<h2 id="erste-schritte">Erste Schritte <a class="exp-anchor" href="#erste-schritte" aria-label="Link to this section">#</a></h2>
```

Eine Überschrift mit id behält sie, und ihr Link nutzt sie. Ein Abschnitt mit id ist das Ziel des Links seiner
ersten Überschrift, wie auf der Startseite von exponential.earth:

```html
<section class="stack" id="coming-from-another-stack" aria-labelledby="sc-title">
  <h2 id="sc-title">Coming from another stack <a class="exp-anchor" href="#coming-from-another-stack" aria-label="Link to this section">#</a></h2>
```

Ein Abschnitt oder eine Karte ohne id bekommt den Slug der ersten Überschrift:

```html
<div id="schnelle-lieferung" class="card"><h3>Schnelle Lieferung <a class="exp-anchor" href="#schnelle-lieferung" ...>#</a></h3>
```

Die Liste "On this page" ist ein `<nav class="exp-toc">` mit einer Schaltfläche `.exp-toc-toggle` (nur auf
Smartphones sichtbar) und einer verschachtelten Liste `<ol class="exp-toc-list">`; `h3` stehen unter dem `h2`
davor.

Bewusst ausgelassen:

- Überschriften in `nav`, `.no-anchors`, `[data-anchors=off]` und in der Liste selbst (`ExcludeSelectors`);
- eine Überschrift mit `class="no-anchor"` oder `data-anchor="off"`;
- eine Überschrift ohne Text (nur ein Bild);
- alles in `script`, `style`, `textarea`, `template`, `pre`, `code`, `svg`, `math`, `noscript`, `iframe` und in
  Kommentaren: Code-Boxen behalten ihr Markup und ihre ids;
- eine Überschrift, die schon einen `#`-Link der Klasse `exp-anchor` oder `home-anchor` hat
  (`ExistingLinkClasses`), behält ihn; die Liste nutzt sein Ziel;
- eine Überschrift in einem Link oder einer Schaltfläche (eine Karte, die ein großer Link ist) bekommt ihre id, aber
  kein `#`: ein Link in einem Link ist kein gültiges HTML;
- alles, was keine HTML-Seite ist: Feeds, JSON, OPML-Gliederungen, Downloads.

Slugs: kleine ASCII-Buchstaben, Ziffern und Bindestriche, höchstens 64 Zeichen, an einem Bindestrich gekürzt. Umlaute
werden zu `ae`, `oe`, `ue`, `ß` zu `ss`, andere Buchstaben werden umschrieben (`Café` -> `cafe`), `&` wird zu
`and`. Eine Überschrift nur aus Zeichen wird `section`.

## Einstellungen

Alle in `site.ini [PageAnchorSettings]`, je Siteaccess. Listen nehmen einen Wert pro Zeile oder mehrere, durch `;`
getrennt.

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `PageAnchors` | `disabled` | `enabled`: der Siteaccess filtert jede HTML-Seite, die er sendet |
| `HeadingLevels[]` | `1..4` | Ebenen mit ids und `#`-Links: einzelne Ebenen (`2`) oder ein Bereich (`2..3`) |
| `ContainerSelectors[]` | `section`, `article`, `.card` | Abschnitte und Karten: ihre erste Überschrift verlinkt auf sie |
| `ContainerIdPrefix[<Selektor>]` | keins | Präfix für die ids einer Art von Abschnitt: `ContainerIdPrefix[.line-blog_post]=post` |
| `ExcludeSelectors[]` | `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]` | nichts darin wird angefasst |
| `ExcludeLayouts[]` | `print`, `outline` | Layouts ohne Anker (`/layout/set/print/...`) |
| `ExistingLinkClasses[]` | `exp-anchor`, `home-anchor` | `#`-Links, die ein Template selbst schreibt |
| `ContentSelector` | `main` | der eigene Inhalt der Seite: die Liste zählt seine Überschriften; leer: keine automatische Liste |
| `Toc` | `disabled` | die Liste "On this page", nur auf Wunsch: `enabled` schaltet sie ein |
| `TocLevels[]` | `2`, `3` | die Ebenen, die die Liste zeigt |
| `TocMinimum` | `4` | so viele Überschriften braucht eine Seite für die Liste |
| `OffsetSelectors[]` | keine | was oben das Fenster verdeckt (Kopfzeile, Unternavigation, Hinweisleiste, `#ezwt`): gemessen, wenn fest oder mitlaufend; keine: jede feste oder mitlaufende Leiste oben |
| `OffsetFallback` | keiner | der Abstand (px, rem, em), wenn keine davon zu sehen ist, etwa eine Kopfzeile, die erst beim Scrollen fest wird |
| `OffsetGap` | `8` | Pixel zwischen dieser Leiste und dem Ziel |
| `LinkText` | `#` | der Text des Links |
| `LinkLabel` | `Link to this section` | seine Beschriftung für Screenreader (übersetzt, Kontext `kernel/pageanchors`) |
| `TocTitle` | `On this page` | der Titel der Liste (übersetzt) |
| `InjectAssets` | `enabled` | Stylesheet und Skript unten in den Kopf der Seite einfügen |
| `Stylesheet` | `/design/standard/stylesheets/exp_anchors.css` | Pfad ab der Web-Wurzel oder eine URL |
| `Script` | `/design/standard/javascript/exp_anchors.js` | Pfad ab der Web-Wurzel oder eine URL |

Selektoren sind einfach: `tag`, `.klasse`, `#id`, `[attr]`, `[attr=wert]` und Kombinationen davon (`div.card`,
`article.line[data-kind=post]`). Nachfahren-Selektoren (`main .card`) werden nicht unterstützt; ein Selektor anderer
Form wird ignoriert.

Ein Siteaccess, dessen Inhalt in `<div id="content">` statt `<main>` steht:

```ini
[PageAnchorSettings]
PageAnchors=enabled
ContentSelector=#content
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
ContainerSelectors[]=.content-view-line
ContainerIdPrefix[.class-blog_post]=post
ExcludeSelectors[]=footer
```

## Gestaltung

Das Stylesheet des Kernels regelt das Verhalten (versteckt bis zum Berühren, das Aufleuchten, die Liste auf
Smartphones, der Druck) und liest das Aussehen aus Custom Properties. Eine Website setzt sie im Stylesheet ihrer
Design-Erweiterung, für hell und dunkel:

| Property | Standard | Zweck |
|---|---|---|
| `--exp-anchor-color` | `currentColor` | der `#`-Link, der Fokusrahmen, die Grundfarbe des Aufleuchtens |
| `--exp-anchor-highlight` | 18 % der Linkfarbe | das Aufleuchten des Abschnitts, auf dem ein Link landet |
| `--exp-anchor-offset` | gemessen | die Höhe der festen Kopfzeile plus Abstand |
| `--exp-toc-bg`, `--exp-toc-border`, `--exp-toc-color`, `--exp-toc-radius` | transparent, eine helle Linie, geerbt, 8px | die Liste |

```css
/* extension/meinesite/design/meinesite/stylesheets/site.css */
:root {
  --exp-anchor-color: var(--brand-accent);
  --exp-anchor-highlight: rgba(37, 99, 235, 0.16);
  --exp-anchor-offset: 88px;              /* die Kopfzeile ist 72px hoch */
  --exp-toc-bg: var(--surface-2);
  --exp-toc-border: var(--line);
}
@media (max-width: 767px) { :root { --exp-anchor-offset: 64px; } }
html[data-theme="dark"] { --exp-anchor-highlight: rgba(147, 197, 253, 0.18); }
```

Mit JavaScript misst das Skript, was oben das Fenster verdeckt (`OffsetSelectors`, je Siteaccess), direkt vor jedem
Sprung, bei Größenänderungen und wenn es seine Größe ändert, folgt Links auf Anker derselben Seite selbst, gibt einem
Abschnitt am Ende einer kurzen Seite Platz bis nach oben und rückt das Ziel nach, wenn Bilder oder Schriften darüber
das Layout verschieben. Ohne JavaScript gilt `--exp-anchor-offset`: je Breakpoint auf die Höhe der Kopfzeile plus
Abstand setzen. Ein `scroll-margin-top` des Designs an einzelnen Elementen kommt hinzu; ein Design mit solchen setzt
`[id] { scroll-margin-top: 0 !important; }` in sein Anker-Stylesheet.

Weitere Klassen zum Gestalten: `.exp-anchor`, `.exp-toc`, `.exp-toc-title`, `.exp-toc-toggle`, `.exp-toc-heading`,
`.exp-toc-list`, `.exp-toc-item`, `.exp-toc-level-2`, `.exp-toc-level-3`. `html.exp-anchors-js` setzt das Skript,
bevor die Seite gezeichnet wird. Alles bleibt in Stylesheets: kein `style=""` in Templates.

Reduzierte Bewegung: kein weiches Scrollen und kein Aufleuchten. Touch-Geräte (`hover: none`): das `#` ist immer
sichtbar, etwas blasser. Druck: `#`-Links und Liste sind ausgeblendet.

## Templates und Rich Text

Nichts muss sich ändern: Der Filter sieht die fertige Seite. Die Überschriften von Rich Text (XML-Text und jeder
andere Text-Datentyp) bekommen ihre ids beim Senden der Seite, nicht beim Veröffentlichen; ändert sich der Text einer
Überschrift, ändert sich ihre id. Ein Link, der halten soll, nutzt eine id, die das Template oder der Redakteur
setzt.

Markierungen, die ein Template schreiben kann (HTML-Kommentare; ohne die Funktion sieht die Seite gleich aus):

| Markierung | Wirkung |
|---|---|
| `<!--exp-anchors:toc-->` | die Liste "On this page" kommt hierhin (statt der Markierung), auch außerhalb des Inhalts |
| `<!--exp-anchors:no-toc-->` | keine Liste auf dieser Seite (eine Startseite mit eigener Gliederung) |
| `<!--exp-anchors:off-->` | die Seite wird gesendet, wie sie ist |

Attribute: `class="no-anchor"` oder `data-anchor="off"` an einer Überschrift, `class="no-anchors"` oder
`data-anchors="off"` an jedem Element (nichts darin wird angefasst).

Die Template-Operatoren, für einen Siteaccess ohne Filter oder für eine id, die der Filter nicht ableiten kann:

```
{* ids und #-Links für die Überschriften eines Fragments, eindeutig in der Anfrage *}
{$node.data_map.body.content.output.output_text|anchors}
{$text|anchors( hash( 'levels', array( 2, 3 ) ) )}

{* eine id aus einem Text, eindeutig in der Anfrage: post-hallo-welt, dann post-hallo-welt-2 *}
<article class="line-blog_post" id="{$node.name|anchor_id( 'post' )}">
```

`anchors` nimmt die Einstellungen des Siteaccess, dann die Optionen seines Hashs: `levels`, `containers`, `exclude`,
`link_text`, `link_label`, `toc` (`true()` setzt eine Liste an den Anfang des Fragments), `toc_levels`,
`toc_minimum`. Ids aus `anchor_id` in einem gecachten Template (View-Cache, `{cache-block}`) stehen fest im Cache;
geben Sie ihm einen Text, der auf der Seite schon eindeutig ist, etwa den URL-Alias des Knotens.

## Beispiele

Ein Link auf einen Abschnitt von einer anderen Seite aus:

```
<a href={concat( $node.url_alias, '#erste-schritte' )|ezurl}>Erste Schritte</a>
```

Eine Liste von Blog-Beiträgen, deren Zeilen verlinkbar sind (`/blog#post-hallo-welt`):
`ContainerIdPrefix[.line-blog_post]=post` setzen und das Zeilen-Template lassen, wie es ist, oder die id im Template
mit `anchor_id` schreiben.

Die Liste in einer Seitenleiste statt vor dem ersten Abschnitt:

```
<aside class="sidebar"><!--exp-anchors:toc--></aside>
```

Eine Startseite mit eigenen Ankern (die Startseite von exponential.earth schreibt `home-anchor`-Links selbst): Sie
bleiben, die übrigen Überschriften bekommen ihre, und `<!--exp-anchors:no-toc-->` hält die Liste fern.

## Wie es funktioniert

`expPageAnchors` (kernel/classes/exppageanchors.php) hängt sich an `response/preoutput`, wenn der Siteaccess es
eingeschaltet hat; unter Velocity wird der Listener der vorigen Anfrage bei jeder Anfrage ersetzt. Der Filter arbeitet
auf der Seite als Text: Ein kleiner Tag-Scanner findet Überschriften, Abschnitte und ausgeschlossene Teile und fügt
ids, Links und die Liste ein. Die Seite wird nie in ein Dokument geparst und neu geschrieben; jedes Byte, das er nicht
hinzufügt, bleibt, wie die Templates es geschrieben haben. Eine Seite von 250 KB braucht etwa 50 ms, eine typische
Seite 15 bis 30 ms.

Der rollenbewusste HTTP-Cache speichert die Seite nach dem Filter (bei `response/output`); eine Seite aus dem Cache
hat die Anker also auch, und sie kosten bei einem Treffer nichts.

## OPML-Gliederungen

Die OPML-Gliederung einer Seite (`page_outline`, das Layout opml) verlinkt den Knoten jedes Abschnitts mit seinem
Anker auf der Seite: `<outline text="Erste Schritte" type="link" url="https://example.com/anleitung#erste-schritte"/>`.
Der Anker ist der, den der `#`-Link des Abschnitts nennt (Seitenanker oder ein eigenes `.home-anchor` eines
Templates), sonst die id der Überschrift; eine Überschrift, die selbst ein Link ist, behält ihren Link. Mit
`PageAnchors=enabled` berechnet die Gliederung dieselben ids wie die Seite; eine Überschrift ohne id hat keinen Link.

## Was bleibt, wie es war

- Ein Siteaccess ohne `PageAnchors=enabled`: nichts ändert sich, Byte für Byte.
- Ids, `name`-Attribute und `#`-Links, die ein Template oder ein Redakteur geschrieben hat.
- Code-Boxen, Skripte, Styles, Formulare (`textarea`) und eingebettetes SVG.
- Feeds, JSON, OPML und jede Antwort, die nicht `text/html` ist.

## Kontrolle einer Website

Für jeden Seitentyp der Website (Startseite, Ordner, Artikel, Blog-Beitrag, Produkt, Suche, eine Benutzerseite): ids
sind auf der Seite eindeutig, jedes `href="#..."` hat ein Ziel, die Liste erscheint auf langen Seiten und öffnet sich
auf Smartphones, die Seite springt beim Laden nicht, die Browser-Konsole ist sauber, hell und dunkel sehen richtig
aus, bei 1440px und 390px Breite, und die Druckvorschau hat kein `#`.

Wo ein Anker landet, wird je Domain geprüft (jeder Hostname einer Installation mit eigenem Siteaccess und Design),
in Chromium: jeder Link auf derselben Seite echter Seiten (Startseite, lange Seiten, Seiten mit Ankern am Ende,
Blog-Beiträge) bei 1440, 1024, 768, 390 und 320 Pixeln und bei 200 % Zoom, mit und ohne JavaScript, vom Seitenanfang
aus. Ein Anker besteht, wenn die Oberkante des Ziels 0 bis 16 Pixel unter dem liegt, was oben das Fenster verdeckt,
oder, wenn die Seite nicht weiter scrollen kann, das Ziel ganz sichtbar und hervorgehoben ist. Eine Domain besteht,
wenn alle ihre Anker bestehen. WebKit und Firefox sind nicht Teil der Prüfung (nur Chromium). Die Methode, das Messen der Versätze ohne JavaScript
und die üblichen Probleme: [Seitenanker testen und Fehler suchen](../../anleitungen/seitenanker-testen-und-fehlersuche.md).
