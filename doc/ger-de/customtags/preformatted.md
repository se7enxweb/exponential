# Vorformatierter Text (`preformatted`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Text, dessen Leerzeichen und Zeilenumbrüche genau erhalten bleiben, etwa Textgrafik oder ausgerichtete Spalten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[preformatted]
Label=Preformatted text
Description=Text whose spaces and line breaks are kept exactly, such as text art or aligned columns.
Family=layout
Since=6.0.15
Icon=preformatted
CustomAttributes[]
CustomAttributes[]=description
AttributeType[description]=text
AttributeMax[description]=300
AttributeLabel[description]=Text alternative
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="preformatted">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="preformatted">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="preformatted" description="xxxxxxxxxxxx...">x</custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'preformatted' at /section/paragraph[1]/custom[1]: The attribute 'description' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Vorformatierter Text**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `description` | text | Textfeld (Textalternative, höchstens 300 Zeichen) | nein |

- `description`: Nötig, wenn der Text ein Bild ergibt.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/preformatted-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**E-Mail**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**Druck und PDF**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "preformatted",
    "tag": "preformatted",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "description",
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
