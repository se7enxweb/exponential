---
title: anchors und anchor_id
audience: designer, developer
category: templates
order: 136
summary: Die Template-Operatoren anchors und anchor_id der Seitenanker: ids und #-Links für die Überschriften eines Fragments, eine id aus einem Text, eindeutig in der Anfrage, ihre Parameter und Optionen, die ids, die sie reservieren, die Verwendung in gecachten Templates und wann der Seitenfilter sie überflüssig macht.
keywords: anchors, anchor_id, Seitenanker, Überschriften-id, Abschnitts-id, Slug, #-Link, Fragment, Inhaltsverzeichnis, expPageAnchorsOperator, PageAnchorSettings, ContainerIdPrefix, page anchors, heading id
type: help
---
# anchors und anchor_id

Diese Seite ist für Designer, die Seitenanker in einem Template brauchen: `anchors` gibt den Überschriften eines
HTML-Stücks ids und `#`-Links, `anchor_id` bildet eine id aus einem Text. Beide sind Kernel-Operatoren von Exponential
6.0.15 (`kernel/common/exppageanchorsoperator.php`, Klasse `expPageAnchorsOperator`).

Die meisten Websites brauchen sie nicht: Mit `site.ini [PageAnchorSettings] PageAnchors=enabled` erledigt der
Seitenfilter dasselbe für die ganze Seite, Templates und Rich Text gleichermaßen
([Seitenanker](../../../anleitungen/seitenanker.md)). Die Operatoren sind für einen Siteaccess, der den Filter aus
lässt, und für eine id, die der Filter nicht ableiten kann (ein Listeneintrag ohne Überschrift, ein Block, der eine
stabile id braucht).

## Inhalt

1. [anchors](#anchors)
2. [anchor_id](#anchor_id)
3. [Ids in einer Anfrage](#ids-in-einer-anfrage)
4. [In gecachten Templates](#in-gecachten-templates)
5. [Beispiele](#beispiele)

## anchors

```tpl
{$html|anchors}
{$html|anchors( hash( <option>, <value>, ... ) )}
```

| | |
|---|---|
| Eingabe | eine Zeichenkette HTML (die Ausgabe eines Rich-Text-Feldes, ein Block); alles andere kommt unverändert zurück |
| Parameter | `options`: ein Hash, optional |
| Rückgabe | das HTML mit ids an seinen Überschriften, Abschnitten und Karten und einem `#`-Link hinter jeder Überschrift |
| Einstellungen | `[PageAnchorSettings]` des Siteaccess, dann die Optionen des Hashs |
| Ausgewertet | wenn das Template läuft, auch in kompilierten Templates |

Die Optionen:

| Option | Standard | Bedeutung |
|---|---|---|
| `levels` | `HeadingLevels` (`1..4`) | Überschriftenebenen: `array( 2, 3 )` |
| `containers` | `ContainerSelectors` | Selektoren von Abschnitten und Karten |
| `exclude` | `ExcludeSelectors` | nichts darin wird angefasst |
| `link_text` | `LinkText` (`#`) | der Text des Links |
| `link_label` | `LinkLabel` | die Beschriftung für Screenreader |
| `toc` | `false()` | `true()`: eine Liste "On this page" am Anfang des Fragments |
| `toc_levels` | `TocLevels` (`2`, `3`) | die Ebenen, die die Liste zeigt |
| `toc_minimum` | `TocMinimum` (`4`) | die Zahl der Überschriften, die die Liste braucht |
| `toc_title` | `TocTitle` | der Titel der Liste |

Der Operator arbeitet nur auf dem Fragment: Er fügt der Seite weder Stylesheet noch Skript hinzu. Ein Siteaccess mit
ausgeschaltetem Filter lädt sie selbst (`design/standard/stylesheets/exp_anchors.css` und
`design/standard/javascript/exp_anchors.js`).

## anchor_id

```tpl
{$text|anchor_id}
{$text|anchor_id( <prefix> )}
```

| | |
|---|---|
| Eingabe | ein Text (der Name eines Knotens, ein URL-Alias, ein Titel) |
| Parameter | `prefix`: eine Zeichenkette, optional; als Slug gebildet und mit einem Bindestrich verbunden |
| Rückgabe | der Slug des Textes, eindeutig in der Anfrage: `hallo-welt`, dann `hallo-welt-2` |

Der Slug ist derselbe, den der Filter bildet: kleine ASCII-Buchstaben, Ziffern und Bindestriche, Umlaute als `ae`,
`oe`, `ue`, `ß` als `ss`, andere Buchstaben umschrieben, `&` als `and`, höchstens 64 Zeichen an einem Bindestrich
gekürzt, `section` für einen Text nur aus Zeichen. `{'Über uns'|anchor_id( 'team' )}` ergibt `team-ueber-uns`.

## Ids in einer Anfrage

`anchor_id` merkt sich jede id, die es während der Anfrage ausgibt, und `anchors` vermerkt die ids seines Fragments:
Ein späterer Aufruf gibt keine davon zurück. Wenn danach der Seitenfilter läuft, sieht er jede id der Seite und
wiederholt ebenfalls keine. Unter Velocity wird die Liste für jede Anfrage zurückgesetzt.

## In gecachten Templates

Eine id, die in einem View-Cache oder einem `{cache-block}` geschrieben wird, ist im Cache festgelegt: Die nächste
Anfrage spielt sie ab, ohne den Operator aufzurufen. Innerhalb eines gecachten Stücks ist das in Ordnung; über Stücke
hinweg können zwei davon in verschiedenen Anfragen dieselbe id erzeugt haben. Geben Sie `anchor_id` einen Text, der
auf der Seite schon eindeutig ist, etwa den URL-Alias oder die Knoten-id, oder ein Präfix je Liste.

## Beispiele

Eine Blog-Liste, deren Zeilen sich verlinken lassen (`/blog#post-hallo-welt`):

```tpl
{foreach $posts as $post}
  <article class="line-blog_post" id="{$post.url_alias|anchor_id( 'post' )}">
    <h2><a href={$post.url_alias|ezurl}>{$post.name|wash}</a></h2>
  </article>
{/foreach}
```

Dasselbe ohne Template-Änderung: `ContainerIdPrefix[.line-blog_post]=post` und der Filter eingeschaltet.

Der Text eines Artikels mit ids und einer Liste seiner Abschnitte, auf einem Siteaccess mit ausgeschaltetem Filter:

```tpl
{$node.data_map.body.content.output.output_text|anchors( hash( 'levels', array( 2, 3 ), 'toc', true() ) )}
```

Ein Link auf einen Abschnitt einer anderen Seite:

```tpl
<a href={concat( $node.url_alias, '#erste-schritte' )|ezurl}>Erste Schritte</a>
```

## Verwandte Seiten

- [Seitenanker](../../../anleitungen/seitenanker.md): der Filter und alle Einstellungen
- [Direkte Links zu Überschriften und Abschnitten](../../../funktionen/6.0/page-anchors.md)
- [Operatorreferenz](operatorreferenz.md)
- Erzeugte Referenz: [anchors](../../../beispiele/template-operatoren/anchors.md),
  [anchor_id](../../../beispiele/template-operatoren/anchor_id.md)
