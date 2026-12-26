# Plattformhinweis (`platform_label`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt, auf welchem System ein Abschnitt gilt, etwa Linux, Windows oder macOS.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[platform_label]
Label=Platform label
Description=Says on which system a passage applies, such as Linux, Windows or macOS.
Family=layout
Since=6.0.15
Icon=platform
CustomAttributes[]
CustomAttributes[]=platform
AttributeType[platform]=text
AttributeRequired[platform]=true
AttributeDefault[platform]=Linux
AttributeMax[platform]=60
AttributeLabel[platform]=Platform
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=platform
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="platform_label" custom:platform="Linux"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="platform_label" platform="Linux"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="platform_label" platform="xxxxxxxxxxxx...">x</custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'platform_label' at /section/paragraph[1]/custom[1]: The attribute 'platform' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Plattformhinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `platform` | text | Textfeld (Plattform, höchstens 60 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/platform_label-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "platform_label",
    "tag": "platform_label",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "platform",
        "type": "text",
        "value": "Linux"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
