# User Story (`user_story`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Anforderung aus Sicht des Nutzers: wer will was, und warum.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[user_story]
Label=User story
Description=A requirement written from the user's view: who wants what, and why.
Family=layout
Since=6.0.15
Icon=user-story
CustomAttributes[]
CustomAttributes[]=role
CustomAttributes[]=goal
CustomAttributes[]=benefit
AttributeType[role]=text
AttributeRequired[role]=true
AttributeMax[role]=120
AttributeLabel[role]=As a
AttributeType[goal]=text
AttributeRequired[goal]=true
AttributeMax[goal]=200
AttributeLabel[goal]=I want
AttributeType[benefit]=text
AttributeMax[benefit]=200
AttributeLabel[benefit]=So that
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=role
SearchText[]=goal
SearchText[]=benefit
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="user_story" custom:role="As a" custom:goal="I want"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="user_story" role="As a" goal="I want"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="user_story" role="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'user_story' at /section/paragraph[1]/custom[1]: The attribute 'role' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **User Story**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `role` | text | Textfeld (Als, höchstens 120 Zeichen) | ja |
| `goal` | text | Textfeld (möchte ich, höchstens 200 Zeichen) | ja |
| `benefit` | text | Textfeld (damit, höchstens 200 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/user_story-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "user_story",
    "tag": "user_story",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "role",
        "type": "text",
        "value": "As a"
      },
      {
        "name": "goal",
        "type": "text",
        "value": "I want"
      },
      {
        "name": "benefit",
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
