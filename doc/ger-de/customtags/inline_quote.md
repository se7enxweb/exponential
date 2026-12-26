# Zitat im Text (`inline_quote`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzes Zitat im Satz, mit den Anführungszeichen der Sprache.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[inline_quote]
Label=Inline quotation
Description=A short quotation inside a sentence, with the quotation marks of the language.
Family=layout
Since=6.0.15
Icon=quote-inline
CustomAttributes[]
CustomAttributes[]=cite
CustomAttributes[]=lang
AttributeType[cite]=url
AttributeLabel[cite]=Source address
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="inline_quote">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="inline_quote">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="inline_quote" cite="javascript:alert(1)">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'inline_quote' at /section/paragraph[1]/custom[1]: The attribute 'cite' is not an allowed address.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zitat im Text**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `cite` | url | Linkfeld (Adresse der Quelle) | nein |
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/inline_quote-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**E-Mail**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "inline_quote",
    "tag": "inline_quote",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "cite",
        "type": "url",
        "value": null
      },
      {
        "name": "lang",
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
