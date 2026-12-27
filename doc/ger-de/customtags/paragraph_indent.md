# Absatzeinzüge (`paragraph_indent`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Buchartige Erstzeileneinzüge oder hängende Einzüge für die Absätze eines Abschnitts.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[paragraph_indent]
Label=Paragraph indents
Description=Book-style first-line indents or hanging indents for the paragraphs of a passage.
Family=layout
Since=6.0.15
Icon=text-indent-left
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=first_line
AttributeOptions[style]=first_line;hanging
AttributeLabel[style]=Indent
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="paragraph_indent" custom:style="first_line"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="paragraph_indent" style="first_line"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="paragraph_indent" style="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'paragraph_indent' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: first_line, hanging.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Absatzeinzüge**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `style` | select | Auswahlliste: first_line, hanging (Standard first_line) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/paragraph_indent-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "paragraph_indent",
    "tag": "paragraph_indent",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "first_line"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
