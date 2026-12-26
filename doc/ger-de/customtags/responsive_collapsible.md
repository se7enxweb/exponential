# Auf kleinen Bildschirmen einklappbar (`responsive_collapsible`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt, der auf großen Bildschirmen offen und auf kleinen hinter seiner Zusammenfassung eingeklappt ist. Ein `details`-Element; ohne JavaScript bleibt es offen. Das Modul `customtags/responsive_collapsible.js` verbessert ihn nur; ohne es ist er lesbar. Alte IDs, die er darstellt: `Ausklappbarer_Abschnitt_mobil`.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[responsive_collapsible]
Label=Collapsible on small screens
Description=A section that is open on large screens and collapsed behind its summary on small ones.
Family=layout
Since=6.0.15
Icon=collapse-mobile
Aliases[]
Aliases[]=Ausklappbarer_Abschnitt_mobil
AttributeAliases[]
AttributeAliases[Name]=title
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=breakpoint
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Summary
AttributeType[breakpoint]=select
AttributeDefault[breakpoint]=small
AttributeOptions[breakpoint]=small;medium
AttributeLabel[breakpoint]=Collapse below
Contains=block
JavaScript[]
JavaScript[]=customtags/responsive_collapsible.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="responsive_collapsible" custom:title="Summary" custom:breakpoint="small"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="responsive_collapsible" title="Summary" breakpoint="small"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="responsive_collapsible" breakpoint="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'responsive_collapsible' at /section/paragraph[1]/custom[1]: The attribute 'breakpoint' must be one of: small, medium.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Auf kleinen Bildschirmen einklappbar**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Zusammenfassung, höchstens 200 Zeichen) | ja |
| `breakpoint` | select | Auswahlliste: small, medium (Standard small) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/responsive_collapsible-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<details class="exp-tag exp-tag-responsive-collapsible exp-tag-responsive-collapsible--breakpoint-small" data-exp-tag="responsive_collapsible" open><summary class="exp-tag-responsive-collapsible__summary">Summary</summary><div class="exp-tag-responsive-collapsible__body"><p>Text</p></div></details>
```

**E-Mail**

```html
<div><p><strong>Summary</strong></p><p>Text</p></div>
```

**Druck und PDF**

```html
<details class="exp-tag exp-tag-responsive-collapsible exp-tag-responsive-collapsible--breakpoint-small" data-exp-tag="responsive_collapsible" open><summary class="exp-tag-responsive-collapsible__summary">Summary</summary><div class="exp-tag-responsive-collapsible__body"><p>Text</p></div></details>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "responsive_collapsible",
    "tag": "responsive_collapsible",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Summary"
      },
      {
        "name": "breakpoint",
        "type": "select",
        "value": "small"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
