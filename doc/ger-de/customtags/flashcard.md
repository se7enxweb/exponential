# Lernkarte (`flashcard`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Karte mit einer Frage vorne und der Antwort hinten, zum Lernen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[flashcard]
Label=Flashcard
Description=A card with a question on the front and the answer on the back, for learning.
Family=layout
Since=6.0.15
Icon=card-heading
CustomAttributes[]
CustomAttributes[]=front
AttributeType[front]=text
AttributeRequired[front]=true
AttributeMax[front]=200
AttributeLabel[front]=Front side
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=front
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="flashcard" custom:front="Front side"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="flashcard" front="Front side"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="flashcard" front="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'flashcard' at /section/paragraph[1]/custom[1]: The attribute 'front' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Lernkarte**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `front` | text | Textfeld (Vorderseite, höchstens 200 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/flashcard-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<details class="exp-tag exp-tag-flashcard" data-exp-tag="flashcard"><summary class="exp-tag-flashcard__front">Front side</summary><div class="exp-tag-flashcard__back"><p>Text</p></div></details>
```

**E-Mail**

```html
<div><p><strong>Front side</strong></p><p>Text</p></div>
```

**Druck und PDF**

```html
<details class="exp-tag exp-tag-flashcard" data-exp-tag="flashcard"><summary class="exp-tag-flashcard__front">Front side</summary><div class="exp-tag-flashcard__back"><p>Text</p></div></details>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "flashcard",
    "tag": "flashcard",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "front",
        "type": "text",
        "value": "Front side"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
