# Emoji-Zeichen (`emoji`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Emoji oder Symbol mit einer Textalternative, die Screenreader statt des Zeichens vorlesen. Eine Bildrolle mit der Textalternative als Namen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[emoji]
Label=Emoji
Description=An emoji or symbol with a text alternative that screen readers announce instead of the character.
Family=layout
Since=6.0.15
Icon=emoji-smile
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Text alternative
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>Ready for launch <custom name="emoji" custom:label="rocket">🚀</custom>.</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>Ready for launch <custom name="emoji" label="rocket">🚀</custom>.</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="emoji" label="xxxxxxxxxxxx...">x</custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'emoji' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Emoji-Zeichen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Textalternative, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/emoji-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**E-Mail**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**Druck und PDF**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "emoji",
    "tag": "emoji",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "rocket"
      }
    ],
    "errors": [],
    "text": "🚀",
    "children": []
  }
]
```
