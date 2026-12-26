# Schriftstil (`text_style`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein typografischer Stil für eine Wendung: Kapitälchen, Großbuchstaben, Kleinbuchstaben, Festbreite, Serifen oder Tabellenziffern.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_style]
Label=Text style
Description=A typographic style for a phrase: small capitals, upper case, lower case, fixed width, serif or tabular figures.
Family=layout
Since=6.0.15
Icon=typography
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=small_caps
AttributeOptions[style]=small_caps;uppercase;lowercase;monospace;serif;sans_serif;tabular_numbers
AttributeLabel[style]=Style
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="text_style" custom:style="small_caps">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="text_style" style="small_caps">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_style" style="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_style' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: small_caps, uppercase, lowercase, monospace, serif, sans_serif, tabular_numbers.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schriftstil**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `style` | select | Auswahlliste: small_caps, uppercase, lowercase, monospace, serif, sans_serif, tabular_numbers (Standard small_caps) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_style-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_style",
    "tag": "text_style",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "small_caps"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
