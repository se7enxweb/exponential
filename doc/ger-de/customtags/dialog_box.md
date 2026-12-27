# Dialogfenster (`dialog_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Inhalt, der sich über eine Schaltfläche in einem Dialogfenster öffnet, etwa Bedingungen oder eine längere Erklärung. Ein modales `dialog` (Fokus wandert hinein, Escape schließt, der Fokus kehrt zur Schaltfläche zurück). Ohne JavaScript steht der Inhalt an Ort und Stelle. Das Modul `customtags/dialog_box.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[dialog_box]
Label=Dialog box
Description=Content that opens in a dialog window from a button, such as terms or a longer explanation.
Family=layout
Since=6.0.15
Icon=window
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=button_label
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Dialog heading
AttributeType[button_label]=text
AttributeMax[button_label]=60
AttributeLabel[button_label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/dialog_box.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="dialog_box" custom:title="Dialog heading"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="dialog_box" title="Dialog heading"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="dialog_box" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'dialog_box' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Dialogfenster**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Dialogüberschrift, höchstens 120 Zeichen) | ja |
| `button_label` | text | Textfeld (Schaltflächentext, höchstens 60 Zeichen) | nein |

- `button_label`: Standard: die Dialogüberschrift.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/dialog_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-dialog-box" data-exp-tag="dialog_box" aria-labelledby="exp-tag-dialog_box-1" role="region" data-exp-close="Close"><button type="button" class="exp-tag-dialog-box__open" hidden>Dialog heading</button><div class="exp-tag-dialog-box__panel"><h3 class="exp-tag-dialog-box__title" id="exp-tag-dialog_box-1">Dialog heading</h3><div class="exp-tag-dialog-box__body"><p>Text</p></div></div></div>
```

**E-Mail**

```html
<div><p><strong>Dialog heading</strong></p><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-dialog-box" data-exp-tag="dialog_box" aria-labelledby="exp-tag-dialog_box-1" role="region" data-exp-close="Close"><button type="button" class="exp-tag-dialog-box__open" hidden>Dialog heading</button><div class="exp-tag-dialog-box__panel"><h3 class="exp-tag-dialog-box__title" id="exp-tag-dialog_box-1">Dialog heading</h3><div class="exp-tag-dialog-box__body"><p>Text</p></div></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "dialog_box",
    "tag": "dialog_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Dialog heading"
      },
      {
        "name": "button_label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
