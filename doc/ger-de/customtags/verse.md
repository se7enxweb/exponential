# Vers (`verse`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Gedicht oder Liedtext mit erhaltenen Zeilenumbrüchen und Einzügen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[verse]
Label=Verse
Description=A poem or song lyrics with their line breaks and indents kept.
Family=layout
Since=6.0.15
Icon=text-left
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=author
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=author
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="verse" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="verse" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="verse" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'verse' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Vers**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |
| `author` | text | Textfeld (Autor, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/verse-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "verse",
    "tag": "verse",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "author",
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
