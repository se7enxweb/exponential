# Bezeichnung und Wert (`key_value`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzes Paar aus Bezeichnung und Wert im Text, etwa „Status: offen“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[key_value]
Label=Label and value
Description=A short pair of a label and its value inside the text, such as "Status: open".
Family=layout
Since=6.0.15
Icon=key-value
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Label
AttributeMax[label]=60
AttributeLabel[label]=Label
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=label
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="key_value" custom:label="Label">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="key_value" label="Label">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="key_value" label="xxxxxxxxxxxx...">x</custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'key_value' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Bezeichnung und Wert**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Beschriftung, höchstens 60 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/key_value-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "key_value",
    "tag": "key_value",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Label"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
