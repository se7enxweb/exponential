# Liedtext mit Akkorden (`chord_lyrics`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Liedtext mit Akkordnamen über den Wörtern, in ihren Spalten erhalten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[chord_lyrics]
Label=Lyrics with chords
Description=Song lyrics with chord names above the words, kept in their columns.
Family=layout
Since=6.0.15
Icon=music-note
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="chord_lyrics" custom:title="Title">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="chord_lyrics" title="Title">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="chord_lyrics" title="xxxxxxxxxxxx...">x</custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'chord_lyrics' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Liedtext mit Akkorden**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/chord_lyrics-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "chord_lyrics",
    "tag": "chord_lyrics",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
