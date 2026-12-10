# Seitenanker: ein Link zu jedem Abschnitt einer Seite

Diese Anleitung ist für Site-Gestalter und Betreiber, die Seitenanker für eine Website einschalten: Jede Überschrift
und jeder Abschnitt einer Seite bekommt eine id und einen kleinen `#`-Link, sodass Besucher, Redakteure und andere
Websites direkt auf einen Teil einer Seite verlinken können (`https://example.com/ueber-uns#geschichte`), und ein
angeklickter Link hält direkt unter der Kopfzeile der Website. Sie zeigt das Einschalten je Siteaccess, jede
Einstellung mit Standardwert und Beispiel, die Versätze für eine Kopfzeile, die den oberen Rand des Fensters
verdeckt, die Hervorhebung, Druck und OPML, stabile ids, Barrierefreiheit und Leistung.

Sie brauchen Exponential 6.0.15 oder neuer (ein älterer Kernel kann die
[Rückportierung](seitenanker-auf-aelterem-kernel.md) nutzen) und Zugriff auf die Einstellungen des Siteaccess.
Zeitbedarf: 10 Minuten zum Einschalten, 30 Minuten, um die Versätze an ein Design anzupassen.

[Anleitungen](README.md) · Funktion: [Direkte Links zu Überschriften und Abschnitten](../funktionen/6.0/page-anchors.md)
· Verwandt: [Seitenanker testen und Fehler suchen](seitenanker-testen-und-fehlersuche.md),
[Seitenanker auf einem älteren Kernel](seitenanker-auf-aelterem-kernel.md),
[Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md),
[anchors und anchor_id](../hilfe/designer/vorlagen/anchors.md),
[Aktualisierung auf 6.0.15: Seitenanker](../bc/6.0/page-anchors.md),
[Auf einen Abschnitt einer Seite verlinken](../hilfe/seitenanker.md) (für Redakteure)

## Kurz gesagt

- **Standardmäßig aus.** Ein Siteaccess schaltet es mit `site.ini [PageAnchorSettings] PageAnchors=enabled` ein. Für
  einen Siteaccess, der das nicht tut, ändert sich nichts.
- Überschriften `h1` bis `h4` bekommen eine id (den Slug ihres Textes) und einen `#`-Link; Abschnitte und Karten
  bekommen eine id, auf die ihre erste Überschrift verlinkt. **Ids, die ein Template oder ein Redakteur geschrieben
  hat, ändern sich nie**, und eine neue id wiederholt nie eine vorhandene.
- Ein Seitenfilter auf `response/preoutput` erledigt das für die ganze Seite zur Ausgabezeit: Templates, Blöcke von
  Exponential Layouts und Rich Text gleichermaßen. Kein Template muss sich ändern.
- **Jedes Design braucht seine Versätze**: `OffsetSelectors` nennt, was auf diesem Siteaccess den oberen Rand des
  Fensters verdeckt (das Skript misst es), und das Stylesheet des Designs setzt `--exp-anchor-offset` je Breakpoint
  für Besucher ohne JavaScript.
- Die automatische **Liste "On this page"** ist verfügbar, aber optional. Schalten Sie sie mit `Toc=disabled` aus,
  wenn sie nicht zum Seitenfluss eines Designs passt.
- Nach dem Einschalten: den INI-Cache leeren, Velocity auf jedem Knoten neu starten und die Seiten-Caches leeren,
  damit keine Seite ohne Anker aus ihnen ausgeliefert wird.

## Inhalt

1. [Bevor Sie beginnen](#bevor-sie-beginnen)
2. [Für einen Siteaccess einschalten](#für-einen-siteaccess-einschalten)
3. [Alle Einstellungen](#alle-einstellungen)
4. [Was den oberen Rand des Fensters verdeckt](#was-den-oberen-rand-des-fensters-verdeckt)
5. [Die Hervorhebung des Ziels](#die-hervorhebung-des-ziels)
6. [Die Liste "On this page" (optional)](#die-liste-on-this-page-optional)
7. [Druck, OPML und der Gliederungsbrowser](#druck-opml-und-der-gliederungsbrowser)
8. [Stabile ids](#stabile-ids)
9. [Barrierefreiheit](#barrierefreiheit)
10. [Leistung und Caches](#leistung-und-caches)
11. [Testen und Fehlersuche](#testen-und-fehlersuche)
12. [Ältere Kernel](#ältere-kernel)

## Bevor Sie beginnen

Sehen Sie sich das Design jedes Siteaccess an, den Sie einschalten wollen, in einem breiten und einem schmalen
Fenster:

- **Was den oberen Rand des Fensters verdeckt**, wenn die Seite gescrollt ist: eine feste oder mitlaufende Kopfzeile,
  eine Unternavigation, eine Hinweisleiste, die Website-Werkzeugleiste für Redakteure (`#ezwt`). Notieren Sie für
  jede einen CSS-Selektor (`.site-header`, `#main-nav`, `.notice-bar`). Eine Kopfzeile, die Teil der Seite ist und
  wegscrollt, braucht keinen Versatz.
- **Wo der eigene Inhalt der Seite steht**: in den meisten Designs `<main>`, in älteren `<div id="content">`. Die
  Liste "On this page" zählt nur die Überschriften darin.
- **Was im Design ein Abschnitt ist**: `section`, `article`, `.card` sind die Standardwerte; eine Blog-Zeile oder eine
  Produktkachel hat vielleicht eine eigene Klasse.
- **Ids, die die Templates schon schreiben** (eine Startseite mit eigenen `#`-Links zum Beispiel): Sie bleiben, wie
  sie sind.

Jede Domain einer Installation (jeder Hostname mit eigenem Siteaccess und Design) ist hier eine eigene Website: Ihre
Kopfzeile ist anders, also sind es auch ihre Versätze.

## Für einen Siteaccess einschalten

In den Einstellungen des Siteaccess, `settings/siteaccess/<siteaccess>/site.ini.append.php`:

```ini
<?php /* #?ini charset="utf-8"?

[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
OffsetSelectors[]=#ezwt
*/ ?>
```

Eine Design-Erweiterung kann die Einstellung für jeden Siteaccess tragen, der sie nutzt
(`extension/<design>/settings/site.ini.append.php`), aber lassen Sie sie für die Siteaccesses der Administration
aus: Die Admin-Designs brauchen sie nicht.

Dann sorgen Sie dafür, dass jedes laufende PHP die Einstellung sieht:

```bash
php bin/php/ezcache.php --clear-tag=ini          # der INI-Cache
./console exp:velocity restart                    # auf jedem Knoten, wenn Velocity die Website ausliefert
php bin/php/ezcache.php --clear-id=content,template-block,exphttpcache
./console exp:velocity cache clear --apply        # Velocitys Antwort-Cache
```

Die erste Anfrage danach hat die Anker. Sehen Sie in den Quelltext der Seite: Überschriften tragen `id="..."` und ein
`<a class="exp-anchor" href="#...">`, und der Kopf der Seite enthält `exp_anchors.css` und `exp_anchors.js`.

Die Ereignis-Einrichtung des Kernels hängt den Filter an `response/preoutput`, nach den Listenern aus
`site.ini [Event]` und nach dem rollenbewussten HTTP-Cache; unter Velocity wird er für jede Anfrage neu angehängt,
sodass ein Siteaccess, der ihn aus hat, ihn nie von der vorigen Anfrage erbt. Antworten, die keine HTML-Seiten sind
(Feeds, JSON, OPML, Downloads), gehen unverändert durch, ebenso eine Seite mit der Markierung
`<!--exp-anchors:off-->`. Ein Seitenobjekt, das ein früherer Ausgabefilter weitergibt (ein bereinigtes Dokument),
wird zuerst in Text umgewandelt.

## Alle Einstellungen

Alle Einstellungen stehen in `site.ini [PageAnchorSettings]` und werden je Siteaccess gelesen. Listen nehmen einen
Wert je Zeile oder mehrere, getrennt durch `;`. Selektoren sind einfach: `tag`, `.class`, `#id`, `[attr]`,
`[attr=value]` und Kombinationen davon (`div.card`); Nachfahren-Selektoren (`main .card`) werden nicht unterstützt und
ignoriert.

| Einstellung | Standard | Beispiel | Bedeutung |
|---|---|---|---|
| `PageAnchors` | `disabled` | `enabled` | jede HTML-Seite filtern, die der Siteaccess sendet |
| `HeadingLevels[]` | `1..4` | `2..3` | Überschriftenebenen, die ids und `#`-Links bekommen: einzelne Ebenen oder ein Bereich |
| `ContainerSelectors[]` | `section`, `article`, `.card` | `.content-view-line` | Abschnitte und Karten: Sie bekommen eine id, ihre erste Überschrift verlinkt auf sie |
| `ContainerIdPrefix[<selector>]` | keiner | `ContainerIdPrefix[.line-blog_post]=post` | ein Präfix für die ids einer Art von Container (`#post-hallo-welt`) |
| `ExcludeSelectors[]` | `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]` | `footer` | nichts in diesen Elementen wird angefasst |
| `ExcludeLayouts[]` | `print`, `outline` | `pdf` | Layouts, aus denen der Filter sich heraushält (`/layout/set/<layout>/...`) |
| `ExistingLinkClasses[]` | `exp-anchor`, `home-anchor` | `heading-link` | `#`-Links, die ein Template selbst schreibt: Die Überschrift behält ihren Link |
| `ContentSelector` | `main` | `#content` | der eigene Inhalt der Seite; die Liste zählt seine Überschriften; leer: keine automatische Liste |
| `Toc` | `disabled` | `enabled` | die Liste "On this page" (nur auf Wunsch) |
| `TocLevels[]` | `2`, `3` | `2` | die Ebenen, die die Liste zeigt |
| `TocMinimum` | `4` | `6` | wie viele Überschriften aus `TocLevels` eine Seite für die Liste braucht |
| `LinkText` | `#` | `¶` | der Text des Links hinter einer Überschrift |
| `LinkLabel` | `Link to this section` | | die Beschriftung des Links für Screenreader (übersetzt, Kontext `kernel/pageanchors`) |
| `TocTitle` | `On this page` | `Contents` | der Titel der Liste (übersetzt) |
| `InjectAssets` | `enabled` | `disabled` | das Stylesheet und das Skript in den Kopf der Seite einfügen |
| `Stylesheet` | `/design/standard/stylesheets/exp_anchors.css` | `/extension/mysite/design/mysite/stylesheets/anchors.css` | Pfad ab dem Web-Root oder eine URL |
| `Script` | `/design/standard/javascript/exp_anchors.js` | | Pfad ab dem Web-Root oder eine URL |
| `OffsetSelectors[]` | keine | `.site-header`, `#ezwt` | was den oberen Rand des Fensters verdeckt, gemessen, wenn fest oder mitlaufend |
| `OffsetFallback` | keiner | `72px` | der Versatz, wenn keines davon zu sehen ist (px, rem oder em) |
| `OffsetGap` | `8` | `12` | Pixel zwischen der verdeckenden Leiste und dem Ziel |

Ein Siteaccess, dessen Inhalt in `<div id="content">` steht, mit verlinkbaren Blog-Zeilen und ohne Liste:

```ini
[PageAnchorSettings]
PageAnchors=enabled
ContentSelector=#content
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
ContainerSelectors[]=.line-blog_post
ContainerIdPrefix[.line-blog_post]=post
ExcludeSelectors[]=footer
Toc=disabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
OffsetSelectors[]=#ezwt
OffsetGap=8
```

Eine leere Zeile `Name[]` zuerst ersetzt die ausgelieferte Liste; ohne sie werden die Werte angehängt. Die erzeugte
Referenz des Blocks ist [site.ini [PageAnchorSettings]](../beispiele/ini-einstellungen/site/PageAnchorSettings.md).

## Was den oberen Rand des Fensters verdeckt

Ein angeklickter Link muss so halten, dass die Oberkante des Ziels direkt unter dem steht, was den oberen Rand des
Fensters verdeckt. Zwei Mechanismen sorgen dafür, einer für Besucher mit JavaScript und einer ohne.

### Mit JavaScript: OffsetSelectors

Das Skript misst die Elemente aus `OffsetSelectors`, die `position: fixed` oder `position: sticky` haben (bei einer
mitlaufenden: ihr CSS-`top` plus ihre Höhe), und schreibt das Ergebnis plus `OffsetGap` in die Custom Property
`--exp-anchor-measured` an `<html>`. Das Stylesheet verwendet sie:

```css
html { scroll-padding-top: var(--exp-anchor-measured, var(--exp-anchor-offset, 1rem)); }
```

Es misst erneut direkt vor jedem Sprung, bei Größenänderung des Fensters, wenn eine der Leisten ihre Größe ändert
(`ResizeObserver`: ein Menü, das sich auf Smartphones zusammenklappt) oder ihre Klasse oder ihren Stil ändert
(`MutationObserver`: eine Kopfzeile, die nach dem Scrollen fest wird), und noch einmal, wenn das Scrollen eines
Sprungs zur Ruhe gekommen ist (eine Kopfzeile, die beim Scrollen schrumpft). Ohne `OffsetSelectors` sucht es nach
einer festen oder mitlaufenden Leiste über die ganze Breite (`header`, `nav`, `.navbar`, `[role=banner]` und
ähnliche); die Leisten zu nennen ist zuverlässiger.

`OffsetFallback` ist der Versatz, solange keine der genannten Leisten zu sehen ist, etwa bei einer Kopfzeile, die erst
nach dem Scrollen fest wird. Ohne ihn gilt nur der Abstand.

Zwei Domains einer Installation, jede mit eigener Kopfzeile:

```ini
# settings/siteaccess/shop/site.ini.append.php
[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.shop-header
OffsetSelectors[]=.shop-notice
OffsetSelectors[]=#ezwt

# settings/siteaccess/blog/site.ini.append.php
[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=#masthead
OffsetFallback=64px
Stylesheet=/extension/blogdesign/design/blog/stylesheets/anchors.css
```

### Ohne JavaScript: --exp-anchor-offset

Ohne JavaScript wird nichts gemessen, und es gilt `--exp-anchor-offset` des Designs. Setzen Sie ihn je Breakpoint im
Stylesheet des Designs, auf die Höhe dessen, was bei dieser Breite oben verdeckt, plus einen Abstand:

```css
:root { --exp-anchor-offset: 96px; }
@media (max-width: 1023px) { :root { --exp-anchor-offset: 80px; } }
@media (max-width: 767px)  { :root { --exp-anchor-offset: 64px; } }
```

So finden Sie die Werte: Öffnen Sie die Website mit ausgeschaltetem JavaScript, scrollen Sie nach unten und lesen Sie
die Unterkante der Kopfzeile alle paar Pixel Fensterbreite ab (dann pixelgenau dort, wo sie sich ändert). Fassen Sie
die Breiten zusammen, deren Höhen um höchstens 7 Pixel abweichen, und schreiben Sie je Gruppe eine Regel mit
`min-width` oder `max-width` und der größten Unterkante der Gruppe plus 8.
[Testen und Fehlersuche](seitenanker-testen-und-fehlersuche.md#die-versätze-ohne-javascript-messen) beschreibt es
Schritt für Schritt.

Ein Siteaccess, dessen Kopfzeile sich von den anderen unterscheidet, lässt `Stylesheet` auf eine eigene Datei mit
seinen Versätzen zeigen oder setzt sie im Stylesheet seines eigenen Designs.

### scroll-margin-top addiert sich

Ein Design, das `scroll-margin-top` an Überschriften oder Abschnitten setzt (viele Themes tun das für ihre eigenen
Anker-Links), addiert diesen Rand zum Versatz, sodass jeder Sprung zu tief hält. Setzen Sie ihn in dem Stylesheet
zurück, das die Anker-Einstellungen trägt:

```css
[id] { scroll-margin-top: 0 !important; }
```

### Kurze Seiten und spät geladene Inhalte

Ein Abschnitt am Ende einer kurzen Seite kann den oberen Rand des Fensters nicht erreichen: Das Skript fügt am Ende
der Seite einen leeren Platzhalter ein (`.exp-anchor-spacer`, im Druck ausgeblendet), damit er es kann. Bilder,
eingebettete Inhalte und Webfonts, die nach dem Sprung laden, verschieben, was unter ihnen steht; das Skript rückt das
Ziel wieder an seinen Platz, solange der Besucher nicht gescrollt, geklickt oder getippt hat.

## Die Hervorhebung des Ziels

Der Abschnitt, auf dem ein Link landet, bekommt für 4 Sekunden die Klasse `exp-anchor-target` und leuchtet einmal in
`--exp-anchor-highlight` auf (standardmäßig ein heller Ton der Linkfarbe); `:target` leuchtet genauso bei einer Seite,
die mit einem `#` in der Adresse geöffnet wird. Besucher, die reduzierte Bewegung wünschen, bekommen statt des
Aufleuchtens einen festen Rahmen und statt des weichen Scrollens einen sofortigen Sprung. Die Farben setzt das
Stylesheet des Designs: [Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md).

## Die Liste "On this page" (optional)

Mit `Toc=enabled` (nur auf Wunsch; der ausgelieferte Standard ist `disabled`) bekommt eine Seite mit `TocMinimum` oder mehr Überschriften aus
`TocLevels` in ihrem Inhaltselement eine Liste ihrer Abschnitte direkt vor dem ersten. Auf Smartphones ist sie hinter
einer Schaltfläche geschlossen.

Die Liste ist optional. Sie verändert den Seitenfluss (sie ist ein neuer Block über dem ersten Abschnitt), und in einem
Design, dessen erster Abschnitt ein Hero oder ein Band über die ganze Breite ist, wirkt sie womöglich fehl am Platz.
Die ersten Websites, die Seitenanker eingeschaltet haben, laufen vorerst mit `Toc=disabled`, weil die Liste den
Seitenfluss einer von ihnen gestört hat. So steuern Sie sie:

| Wunsch | Vorgehen |
|---|---|
| keine Liste auf irgendeiner Seite des Siteaccess | `Toc=disabled` |
| keine Liste auf einer Seite oder Seitenart | `<!--exp-anchors:no-toc-->` in ihr Template schreiben |
| die Liste an einer anderen Stelle (einer Seitenleiste) | `<!--exp-anchors:toc-->` dorthin schreiben |
| eine Liste nur auf langen Seiten | `TocMinimum` erhöhen |
| nur die Hauptabschnitte | `TocLevels[]=2` |

Die `#`-Links und die ids sind von keinem davon betroffen.

## Druck, OPML und der Gliederungsbrowser

- **Druck**: Die Layouts `print` und `outline` stehen standardmäßig in `ExcludeLayouts`, sodass `/layout/set/print/...`
  und der Gliederungsbrowser keine `#`-Links und keine Liste bekommen. Auf einer normalen Seite, die aus dem Browser
  gedruckt wird, blendet das Stylesheet die `#`-Links, die Liste und den Platzhalter aus.
- **OPML**: Die Gliederung einer Seite (`page_outline`, `/layout/set/opml/...`) verlinkt den Knoten jedes Abschnitts
  auf den Abschnitt der Seite (`url="https://example.com/anleitung#erste-schritte"`): auf den Anker, den der `#`-Link
  des Abschnitts nennt, sonst auf die id der Überschrift. Eine Überschrift, die selbst ein Link ist, behält ihren
  eigenen Link. Mit `PageAnchors=enabled` berechnet die Gliederung dieselben ids wie die Seite, sodass die Links
  übereinstimmen.

Siehe [Eine Seite drucken und ihre Gliederung](../hilfe/drucken-und-gliederungen.md) und
[Layout-Sets](layout-sets.md).

## Stabile ids

- Ids, die ein Template oder ein Redakteur geschrieben hat, ändern sich nie und werden nie einem anderen Element
  gegeben.
- Eine neue id ist der Slug des Überschriftentextes: kleine ASCII-Buchstaben, Ziffern und Bindestriche; `ä`, `ö`, `ü`
  werden zu `ae`, `oe`, `ue`, `ß` zu `ss`, andere Buchstaben werden umschrieben (`Café` wird `cafe`), `&` wird `and`.
  Höchstens 64 Zeichen, an einem Bindestrich gekürzt. Eine Überschrift nur aus Zeichen wird `section`.
- Eine zweite Überschrift mit demselben Text bekommt `-2`, eine dritte `-3`.
- **Eine aus einem Text gebildete id ändert sich, wenn sich der Text ändert.** Ein Link, der halten muss (in einem
  Newsletter, auf einem gedruckten Flyer, von einer anderen Website), verwendet eine id, die das Template setzt, oder
  eine, die ein Redakteur der Überschrift gibt. In einem Template bildet `anchor_id` eine aus einem stabilen Wert:
  `{$node.url_alias|anchor_id( 'post' )}` ([anchors und anchor_id](../hilfe/designer/vorlagen/anchors.md)).
  `ContainerIdPrefix` hält die ids von Listeneinträgen von den ids der Überschriften getrennt.

## Barrierefreiheit

- Der `#`-Link hat ein `aria-label` (`LinkLabel`, übersetzt im Kontext `kernel/pageanchors`), einen sichtbaren
  Fokusrahmen (`:focus-visible`) und erscheint bei Mauszeiger und Fokus; auf Touch-Geräten (`hover: none`) ist er
  immer sichtbar.
- Die Liste "On this page" ist ein `nav` mit `aria-label`; auf Smartphones trägt ihre Schaltfläche `aria-expanded`.
- Besucher, die reduzierte Bewegung wünschen, bekommen kein weiches Scrollen und kein Aufleuchten.
- Überschriften bleiben Überschriften: Der Filter fügt eine id und einen Link hinter dem Text hinzu, sonst nichts,
  sodass die Überschriften-Gliederung, in der Screenreader navigieren, dieselbe bleibt.

[Barrierefreiheit: Grundlagen für Themes](../hilfe/designer/theme-design/barrierefreiheit-grundlagen-fuer-themes.md)
behandelt den Rest eines Designs.

## Leistung und Caches

Der Filter arbeitet auf der Seite als Text: Ein kleiner Tag-Scanner findet Überschriften und Abschnitte und fügt ids,
Links und die Liste ein. Die Seite wird nie in ein Dokument geparst und wieder ausgeschrieben, sodass jedes Byte, das
der Filter nicht hinzufügt, so bleibt, wie die Templates es geschrieben haben. Eine typische Seite braucht 15 bis
30 ms, eine Seite von 250 KB etwa 50 ms.

Der rollenbewusste HTTP-Cache speichert die Seite nach dem Filter, sodass eine Seite aus ihm ihre Anker hat und nichts
weiter kostet. Die Kehrseite: Seiten, die vor dem Einschalten gecacht wurden, haben keine Anker, bis sie geleert
werden. Nach dem Einschalten oder dem Ändern einer Einstellung leeren Sie den INI-Cache, starten Velocity auf jedem
Knoten neu und leeren den Inhaltsansichten-Cache, den HTTP-Cache, Velocitys Antwort-Cache und jeden vorgelagerten
Cache oder jedes CDN ([Caches](caches.md)).

## Testen und Fehlersuche

Prüfen Sie jede Domain bei mehreren Breiten, mit und ohne JavaScript, bevor sie live geht. Die Methode, die Regel für
das Bestehen und die üblichen Probleme (ein Sprung, der unter der Kopfzeile landet, eine Liste, die niemand will,
Anker, die nicht erscheinen) stehen auf einer eigenen Seite:
[Seitenanker testen und Fehler suchen](seitenanker-testen-und-fehlersuche.md).

## Ältere Kernel

Eine Website auf einem Kernel ohne `expPageAnchors` kann die Funktion bis zur Aktualisierung in ihrer
Design-Erweiterung mitbringen; die Kopie tritt von selbst zurück, sobald der Kernel sie hat:
[Seitenanker auf einem älteren Kernel](seitenanker-auf-aelterem-kernel.md).

## Verwandte Seiten

- [Direkte Links zu Überschriften und Abschnitten](../funktionen/6.0/page-anchors.md): die Seite der Funktion, mit
  dem Markup, das die Seite bekommt
- [Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md): Klassen und Custom Properties
- [anchors und anchor_id](../hilfe/designer/vorlagen/anchors.md): die Template-Operatoren
- [Aktualisierung auf 6.0.15: Seitenanker](../bc/6.0/page-anchors.md)
- [Auf einen Abschnitt einer Seite verlinken](../hilfe/seitenanker.md): für Redakteure
