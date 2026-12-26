# Farbiger Text (`text_color`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Text in einer der Designfarben, für eine zur Website passende Betonung. Farbe darf nicht das einzige Bedeutungsmittel sein (WCAG 1.4.1); setzen Sie sie zusammen mit Worten ein.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_color]
Label=Colored text
Description=Text in one of the design colors, for emphasis that matches the site.
Family=layout
Since=6.0.15
Icon=text-color
CustomAttributes[]
CustomAttributes[]=color
AttributeType[color]=color
AttributeDefault[color]=accent
AttributeLabel[color]=Color
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="text_color" custom:color="accent">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="text_color" color="accent">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_color" color="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_color' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Farbiger Text**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `color` | color | Auswahlliste (Farbe) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_color-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_color",
    "tag": "text_color",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
