# Anmerkung (`annotation`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine markierte Textstelle mit einem kurzen Kommentar dazu.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[annotation]
Label=Annotation
Description=A marked passage with a short comment attached to it.
Family=layout
Since=6.0.15
Icon=chat-left-text
CustomAttributes[]
CustomAttributes[]=note
AttributeType[note]=text
AttributeRequired[note]=true
AttributeDefault[note]=Note
AttributeMax[note]=300
AttributeLabel[note]=Comment
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=note
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="annotation" custom:note="Note">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="annotation" note="Note">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="annotation" note="xxxxxxxxxxxx...">x</custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'annotation' at /section/paragraph[1]/custom[1]: The attribute 'note' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Anmerkung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `note` | text | Textfeld (Kommentar, höchstens 300 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/annotation-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "annotation",
    "tag": "annotation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "note",
        "type": "text",
        "value": "Note"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
