# Alphabetnavigation (`alphabet_nav`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Reihe von Buchstaben, die zu den Einträgen eines Glossars oder Registers mit diesem Anfangsbuchstaben springen. Das Modul `customtags/alphabet_nav.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[alphabet_nav]
Label=Alphabet navigation
Description=A row of letters that jump to the entries of a glossary or index starting with that letter.
Family=layout
Since=6.0.15
Icon=alphabet
CustomAttributes[]
CustomAttributes[]=letters
AttributeType[letters]=text
AttributeDefault[letters]=ABCDEFGHIJKLMNOPQRSTUVWXYZ
AttributeMax[letters]=60
AttributeLabel[letters]=Letters
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/alphabet_nav.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="alphabet_nav" custom:letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="alphabet_nav" letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="alphabet_nav" letters="xxxxxxxxxxxx..."></custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'alphabet_nav' at /section/paragraph[1]/custom[1]: The attribute 'letters' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Alphabetnavigation**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `letters` | text | Textfeld (Buchstaben, höchstens 60 Zeichen) | nein |

- `letters`: Das gezeigte Alphabet, etwa ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜ.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/alphabet_nav-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<nav class="exp-tag exp-tag-alphabet-nav" data-exp-tag="alphabet_nav" aria-label="Alphabet" data-exp-letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ" hidden><ul class="exp-tag-alphabet-nav__list"></ul></nav>
```

**E-Mail**

```html
(leer)
```

**Druck und PDF**

```html
(leer)
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "alphabet_nav",
    "tag": "alphabet_nav",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "letters",
        "type": "text",
        "value": "ABCDEFGHIJKLMNOPQRSTUVWXYZ"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
