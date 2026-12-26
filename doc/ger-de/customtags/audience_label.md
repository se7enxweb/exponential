# Zielgruppenhinweis (`audience_label`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt, für wen ein Abschnitt gedacht ist, etwa „Für Administratoren“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[audience_label]
Label=Audience label
Description=Says who a passage is for, such as "For administrators".
Family=layout
Since=6.0.15
Icon=audience
CustomAttributes[]
CustomAttributes[]=audience
AttributeType[audience]=text
AttributeRequired[audience]=true
AttributeDefault[audience]=Editors
AttributeMax[audience]=60
AttributeLabel[audience]=Audience
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=audience
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="audience_label" custom:audience="Editors"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="audience_label" audience="Editors"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="audience_label" audience="xxxxxxxxxxxx...">x</custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'audience_label' at /section/paragraph[1]/custom[1]: The attribute 'audience' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zielgruppenhinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `audience` | text | Textfeld (Zielgruppe, höchstens 60 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/audience_label-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "audience_label",
    "tag": "audience_label",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "audience",
        "type": "text",
        "value": "Editors"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
