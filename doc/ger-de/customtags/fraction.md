# Bruch (`fraction`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Bruch mit kleinem Zähler über dem Nenner, etwa ¾.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[fraction]
Label=Fraction
Description=A fraction set with a small numerator over a denominator, such as ¾.
Family=layout
Since=6.0.15
Icon=fraction
CustomAttributes[]
CustomAttributes[]=numerator
CustomAttributes[]=denominator
AttributeType[numerator]=text
AttributeRequired[numerator]=true
AttributeDefault[numerator]=1
AttributeMax[numerator]=8
AttributeValidation[numerator]=^[0-9A-Za-z.]{1,8}$
AttributeLabel[numerator]=Numerator
AttributeType[denominator]=text
AttributeRequired[denominator]=true
AttributeDefault[denominator]=2
AttributeMax[denominator]=8
AttributeValidation[denominator]=^[0-9A-Za-z.]{1,8}$
AttributeLabel[denominator]=Denominator
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="fraction" custom:numerator="1" custom:denominator="2"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="fraction" numerator="1" denominator="2"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="fraction" numerator="xxxxxxxxxxxxxxxxxx">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'fraction' at /section/paragraph[1]/custom[1]: The attribute 'numerator' must be at most 8 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Bruch**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `numerator` | text | Textfeld (Zähler, höchstens 8 Zeichen) | ja |
| `denominator` | text | Textfeld (Nenner, höchstens 8 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/fraction-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "fraction",
    "tag": "fraction",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "numerator",
        "type": "text",
        "value": "1"
      },
      {
        "name": "denominator",
        "type": "text",
        "value": "2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
