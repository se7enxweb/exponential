# Inhaltsverzeichnis (`table_of_contents`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Liste der Überschriften des Textes, auf dem Server erstellt, mit Links zu jeder. Die Liste entsteht auf dem Server aus den Überschriften des Textes, in dem das Tag steht (Datenlieferant `expCustomTagHeadings`), bis `depth`, und verlinkt auf den Anker, den die Ausgabe jeder Überschrift gibt. Sie braucht kein JavaScript und ist in jeder Ausgabe gleich. Überschriften im Tag selbst werden ausgelassen. Ein Text ohne Überschriften zeigt stattdessen den eigenen Inhalt des Tags; ohne Inhalt gibt das Tag nichts aus. Eine `nav`-Landmarke namens „Inhalt“; die Liste ist eine geordnete Liste von Links.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[table_of_contents]
Label=Table of contents
Description=A list of the headings of the text, made on the server, with links to each.
Family=layout
Since=6.0.15
Icon=list-nested
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=depth
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
AttributeType[depth]=select
AttributeDefault[depth]=three
AttributeOptions[depth]=two;three;four
AttributeLabel[depth]=Deepest heading level
Contains=block
DataProvider=expCustomTagHeadings
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="table_of_contents" custom:depth="three"></custom></paragraph><section><header>Install</header><paragraph>Get the package.</paragraph><section><header>Requirements</header><paragraph>PHP and a database.</paragraph></section></section><section><header>Configure</header><paragraph>Choose the settings.</paragraph></section>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph><custom name="table_of_contents" depth="three"></custom></paragraph><section><header>Install</header><paragraph>Get the package.</paragraph><section><header>Requirements</header><paragraph>PHP and a database.</paragraph></section></section><section><header>Configure</header><paragraph>Choose the settings.</paragraph></section>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="table_of_contents" depth="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'table_of_contents' at /section/paragraph[1]/custom[1]: The attribute 'depth' must be one of: two, three, four.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Inhaltsverzeichnis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | nein |
| `depth` | select | Auswahlliste: two, three, four (Standard three) | nein |

- `title`: Standard: „Inhalt“.
- `depth`: `two` nennt die obersten Überschriften, `three` zusätzlich die Ebene darunter, `four` eine weitere.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/table_of_contents-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**E-Mail**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**Druck und PDF**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "table_of_contents",
    "tag": "table_of_contents",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      },
      {
        "name": "depth",
        "type": "select",
        "value": "three"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
