# Gesetzesverweis (`law_reference`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Verweis auf ein Gesetz oder eine Verordnung, etwa § 5 Abs. 2 TMG, wahlweise mit Link zum Text.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[law_reference]
Label=Law reference
Description=A reference to a statute or regulation, such as § 5 (2) TMG, optionally linked to its text.
Family=layout
Since=6.0.15
Icon=bank
CustomAttributes[]
CustomAttributes[]=url
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="law_reference">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="law_reference">Text</custom> B</paragraph>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="law_reference" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Gesetzesverweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `url` | text | Textfeld (Adresse) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/law_reference-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**E-Mail**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "law_reference",
    "tag": "law_reference",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "url",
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
