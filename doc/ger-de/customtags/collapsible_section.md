# Ausklappbarer Abschnitt (`collapsible_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Ein Abschnitt mit einer sichtbaren Zusammenfassung, den der Leser öffnet und schließt: ein natives `<details>`-Element, daher funktioniert er ohne JavaScript, mit der Tastatur und mit Screenreadern. In E-Mails wird er geöffnet gezeigt, als Überschrift mit ihrem Text.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md).

## Definition

```ini
[collapsible_section]
Label=Collapsible section
Description=A section with a visible summary that the reader opens and closes.
Family=layout
Since=6.0.15
Icon=chevron-down
InDefaultSet=true
Aliases[]
Aliases[]=Ausklappbarer_Textabschnitt
AttributeAliases[]
AttributeAliases[Name]=title
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=open
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Summary
AttributeType[open]=boolean
AttributeDefault[open]=false
AttributeLabel[open]=Open at first
Contains=block
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="collapsible_section" custom:open="true" custom:title="Opening hours"><paragraph>Mon to Fri, 9 to 17.</paragraph></custom></paragraph>
```

Mit einem Hinweiskasten darin (verschachtelt):

```xml
<paragraph><custom name="collapsible_section" custom:title="Details"><paragraph><custom name="callout" custom:variant="tip"><paragraph>Use the search.</paragraph></custom></paragraph></custom></paragraph>
```

Die deutsche Kennung der Jumper-Erweiterung ist ein Alias: Gespeicherte Inhalte behalten sie und werden über diesen Tag dargestellt, `Name` als `title` gelesen:

```xml
<paragraph><custom name="Ausklappbarer_Textabschnitt" custom:Name="Öffnungszeiten"><paragraph>Mo bis Fr, 9 bis 17 Uhr.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="collapsible_section" title="Opening hours" open="true"><paragraph>Mon to Fri, 9 to 17.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="collapsible_section" open="maybe"><paragraph>x</paragraph></custom>
```

ergibt

> Custom tag 'collapsible_section' at /section/paragraph[1]/custom[1]: The attribute 'title' is required.
>
> Custom tag 'collapsible_section' at /section/paragraph[1]/custom[1]: The attribute 'open' must be true or false.

Auf Deutsch:

> Custom Tag 'collapsible_section' an /section/paragraph[1]/custom[1]: Das Attribut „title“ ist erforderlich.
>
> Custom Tag 'collapsible_section' an /section/paragraph[1]/custom[1]: Das Attribut „open“ muss true oder false sein.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Collapsible section**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld | ja |
| `open` | boolean | Kontrollkästchen (Open at first) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/collapsible_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<details class="exp-tag exp-tag-collapsible" data-exp-tag="collapsible_section" open><summary class="exp-tag-collapsible__summary">Opening hours</summary><div class="exp-tag-collapsible__body"><p>Mon to Fri, 9 to 17.</p></div></details>
```

**E-Mail**

```html
<div class="exp-tag-collapsible"><p><strong>Opening hours</strong></p><p>Mon to Fri, 9 to 17.</p></div>
```

**Druck und PDF**

```html
<details class="exp-tag exp-tag-collapsible" data-exp-tag="collapsible_section" open><summary class="exp-tag-collapsible__summary">Opening hours</summary><div class="exp-tag-collapsible__body"><p>Mon to Fri, 9 to 17.</p></div></details>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "collapsible_section",
    "tag": "collapsible_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Opening hours"
      },
      {
        "name": "open",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Mon to Fri, 9 to 17.",
    "children": []
  }
]
```
