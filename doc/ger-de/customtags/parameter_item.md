# Parameterangabe (`parameter_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Parameter, eine Option oder Einstellung mit Typ, Standardwert und Bedeutung.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[parameter_item]
Label=Parameter
Description=One parameter, option or setting with its type, default and meaning.
Family=layout
Since=6.0.15
Icon=parameter
CustomAttributes[]
CustomAttributes[]=name
CustomAttributes[]=type
CustomAttributes[]=default
CustomAttributes[]=required
AttributeType[name]=text
AttributeRequired[name]=true
AttributeDefault[name]=name
AttributeMax[name]=80
AttributeLabel[name]=Name
AttributeType[type]=text
AttributeMax[type]=60
AttributeLabel[type]=Type
AttributeType[default]=text
AttributeMax[default]=80
AttributeLabel[default]=Default value
AttributeType[required]=boolean
AttributeDefault[required]=false
AttributeLabel[required]=Required
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=name
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="parameter_item" custom:name="name" custom:required="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="parameter_item" name="name" required="false"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="parameter_item" required="maybe"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'parameter_item' at /section/paragraph[1]/custom[1]: The attribute 'required' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Parameterangabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `name` | text | Textfeld (Name, höchstens 80 Zeichen) | ja |
| `type` | text | Textfeld (Typ, höchstens 60 Zeichen) | nein |
| `default` | text | Textfeld (Standardwert, höchstens 80 Zeichen) | nein |
| `required` | boolean | Kontrollkästchen (Pflicht) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/parameter_item-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "parameter_item",
    "tag": "parameter_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "name",
        "type": "text",
        "value": "name"
      },
      {
        "name": "type",
        "type": "text",
        "value": null
      },
      {
        "name": "default",
        "type": "text",
        "value": null
      },
      {
        "name": "required",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
