# Aussprache (`pronunciation`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Wie ein Wort ausgesprochen wird, in IPA oder vereinfachter Umschrift, hinter dem Wort.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[pronunciation]
Label=Pronunciation
Description=How a word is pronounced, in IPA or a simple respelling, after the word.
Family=layout
Since=6.0.15
Icon=pronounce
CustomAttributes[]
CustomAttributes[]=ipa
AttributeType[ipa]=text
AttributeRequired[ipa]=true
AttributeDefault[ipa]=a
AttributeMax[ipa]=120
AttributeLabel[ipa]=Pronunciation
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="pronunciation" custom:ipa="a">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="pronunciation" ipa="a">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="pronunciation" ipa="xxxxxxxxxxxx...">x</custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'pronunciation' at /section/paragraph[1]/custom[1]: The attribute 'ipa' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Aussprache**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `ipa` | text | Textfeld (Aussprache, höchstens 120 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/pronunciation-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "pronunciation",
    "tag": "pronunciation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "ipa",
        "type": "text",
        "value": "a"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
