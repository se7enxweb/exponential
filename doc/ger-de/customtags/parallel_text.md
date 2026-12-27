# Paralleltext (`parallel_text`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Original und seine Übersetzung nebeneinander, Abschnitt für Abschnitt. Legen Sie je Sprache ein Tag „Fremdsprachiger Abschnitt“ hinein; auf breiten Bildschirmen stehen sie nebeneinander. Er nimmt die Tags [`language_block`](language_block.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[parallel_text]
Label=Parallel text
Description=An original and its translation side by side, passage by passage.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=language_block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="parallel_text" custom:label="Original and translation"><paragraph><custom name="language_block" custom:lang="de"><paragraph>Guten Tag.</paragraph></custom></paragraph><paragraph><custom name="language_block" custom:lang="en"><paragraph>Good day.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="parallel_text" label="Original and translation"><paragraph><custom name="language_block" lang="de"><paragraph>Guten Tag.</paragraph></custom></paragraph><paragraph><custom name="language_block" lang="en"><paragraph>Good day.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="parallel_text" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'parallel_text' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Paralleltext**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/parallel_text-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "parallel_text",
    "tag": "parallel_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Original and translation"
      }
    ],
    "errors": [],
    "text": "Guten Tag. Good day.",
    "children": [
      {
        "name": "language_block",
        "tag": "language_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "lang",
            "type": "text",
            "value": "de"
          },
          {
            "name": "dir",
            "type": "select",
            "value": "auto"
          }
        ],
        "errors": [],
        "text": "Guten Tag.",
        "children": []
      },
      {
        "name": "language_block",
        "tag": "language_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "lang",
            "type": "text",
            "value": "en"
          },
          {
            "name": "dir",
            "type": "select",
            "value": "auto"
          }
        ],
        "errors": [],
        "text": "Good day.",
        "children": []
      }
    ]
  }
]
```
