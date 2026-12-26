# Briefanschrift (`letter_address`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Anschrift des Empfängers oben in einem Brief, eine Zeile je Bestandteil.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[letter_address]
Label=Letter address
Description=The address of the recipient at the top of a letter, one line per part.
Family=layout
Since=6.0.15
Icon=envelope
CustomAttributes[]
CustomAttributes[]=recipient
CustomAttributes[]=company
CustomAttributes[]=street
CustomAttributes[]=postal_code
CustomAttributes[]=city
CustomAttributes[]=country
AttributeType[recipient]=text
AttributeRequired[recipient]=true
AttributeMax[recipient]=120
AttributeLabel[recipient]=Recipient
AttributeType[company]=text
AttributeMax[company]=120
AttributeLabel[company]=Company
AttributeType[street]=text
AttributeMax[street]=160
AttributeLabel[street]=Street and number
AttributeType[postal_code]=text
AttributeMax[postal_code]=16
AttributeLabel[postal_code]=Postal code
AttributeType[city]=text
AttributeMax[city]=80
AttributeLabel[city]=City
AttributeType[country]=text
AttributeMax[country]=80
AttributeLabel[country]=Country
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=recipient
SearchText[]=company
SearchText[]=city
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="letter_address" custom:recipient="Purchasing department" custom:company="Example Company" custom:street="1 Example Street" custom:postal_code="12345" custom:city="Example City"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="letter_address" recipient="Purchasing department" company="Example Company" street="1 Example Street" postal_code="12345" city="Example City"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="letter_address" recipient="xxxxxxxxxxxx..."></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'letter_address' at /section/paragraph[1]/custom[1]: The attribute 'recipient' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Briefanschrift**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `recipient` | text | Textfeld (Empfänger, höchstens 120 Zeichen) | ja |
| `company` | text | Textfeld (Firma, höchstens 120 Zeichen) | nein |
| `street` | text | Textfeld (Straße und Hausnummer, höchstens 160 Zeichen) | nein |
| `postal_code` | text | Textfeld (Postleitzahl, höchstens 16 Zeichen) | nein |
| `city` | text | Textfeld (Stadt, höchstens 80 Zeichen) | nein |
| `country` | text | Textfeld (Land, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/letter_address-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "letter_address",
    "tag": "letter_address",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "recipient",
        "type": "text",
        "value": "Purchasing department"
      },
      {
        "name": "company",
        "type": "text",
        "value": "Example Company"
      },
      {
        "name": "street",
        "type": "text",
        "value": "1 Example Street"
      },
      {
        "name": "postal_code",
        "type": "text",
        "value": "12345"
      },
      {
        "name": "city",
        "type": "text",
        "value": "Example City"
      },
      {
        "name": "country",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
