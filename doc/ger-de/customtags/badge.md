# Plakette (`badge`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine kleine Marke wie „Neu“, „Beta“ oder eine Anzahl.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[badge]
Label=Badge
Description=A small label such as "New", "Beta" or a count.
Family=layout
Since=6.0.15
Icon=badge
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=color
CustomAttributes[]=variant
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
AttributeType[variant]=select
AttributeDefault[variant]=soft
AttributeOptions[variant]=soft;solid;outline
AttributeLabel[variant]=Style
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="badge" custom:color="neutral" custom:variant="soft">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="badge" color="neutral" variant="soft">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="badge" variant="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'badge' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: soft, solid, outline.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Plakette**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `color` | color | Auswahlliste (Farbe) | nein |
| `variant` | select | Auswahlliste: soft, solid, outline (Standard soft) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/badge-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "badge",
    "tag": "badge",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      },
      {
        "name": "variant",
        "type": "select",
        "value": "soft"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
