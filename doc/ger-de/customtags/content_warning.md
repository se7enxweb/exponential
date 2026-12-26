# Inhaltswarnung (`content_warning`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Verbirgt belastende Inhalte hinter einer Warnung, die der Leser bewusst öffnet. Ein `details`-Element: Die Warnung wird zuerst gelesen, der Inhalt erst nach dem Öffnen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[content_warning]
Label=Content warning
Description=Hides distressing content behind a warning that the reader opens deliberately.
Family=layout
Since=6.0.15
Icon=warning-eye
CustomAttributes[]
CustomAttributes[]=topic
AttributeType[topic]=text
AttributeRequired[topic]=true
AttributeMax[topic]=120
AttributeLabel[topic]=What the content shows
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=topic
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="content_warning" custom:topic="What the content shows"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="content_warning" topic="What the content shows"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="content_warning" topic="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'content_warning' at /section/paragraph[1]/custom[1]: The attribute 'topic' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Inhaltswarnung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `topic` | text | Textfeld (Was der Inhalt zeigt, höchstens 120 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/content_warning-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<details class="exp-tag exp-tag-content-warning" data-exp-tag="content_warning"><summary class="exp-tag-content-warning__summary">Content warning: What the content shows <span class="exp-tag-content-warning__hint">Show</span></summary><div class="exp-tag-content-warning__body"><p>Text</p></div></details>
```

**E-Mail**

```html
<div><p><strong>Content warning: What the content shows</strong></p><p>Text</p></div>
```

**Druck und PDF**

```html
<details class="exp-tag exp-tag-content-warning" data-exp-tag="content_warning"><summary class="exp-tag-content-warning__summary">Content warning: What the content shows <span class="exp-tag-content-warning__hint">Show</span></summary><div class="exp-tag-content-warning__body"><p>Text</p></div></details>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "content_warning",
    "tag": "content_warning",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "topic",
        "type": "text",
        "value": "What the content shows"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
