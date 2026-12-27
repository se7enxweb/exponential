# Aufklappbares Detail (`stretch_text`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kurze Wendung, die sich auf Wunsch des Lesers an Ort und Stelle zu einer längeren Erklärung erweitert. Das Modul `customtags/stretch_text.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[stretch_text]
Label=Expandable detail
Description=A short phrase that expands into a longer explanation in place when the reader asks for it.
Family=layout
Since=6.0.15
Icon=arrows-expand
CustomAttributes[]
CustomAttributes[]=summary
AttributeType[summary]=text
AttributeRequired[summary]=true
AttributeDefault[summary]=More
AttributeMax[summary]=160
AttributeLabel[summary]=Short form
Contains=inline
JavaScript[]
JavaScript[]=customtags/stretch_text.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="stretch_text" custom:summary="More">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="stretch_text" summary="More">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="stretch_text" summary="xxxxxxxxxxxx...">x</custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'stretch_text' at /section/paragraph[1]/custom[1]: The attribute 'summary' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Aufklappbares Detail**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `summary` | text | Textfeld (Kurzform, höchstens 160 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/stretch_text-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-stretch-text" data-exp-tag="stretch_text"><span class="exp-tag-stretch-text__summary">More</span> <span class="exp-tag-stretch-text__detail">(Text)</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
More (Text)
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-stretch-text" data-exp-tag="stretch_text"><span class="exp-tag-stretch-text__summary">More</span> <span class="exp-tag-stretch-text__detail">(Text)</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "stretch_text",
    "tag": "stretch_text",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "summary",
        "type": "text",
        "value": "More"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
