# Vorlesen (`read_aloud`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Schaltfläche, die einen Abschnitt mit der Sprachausgabe des Browsers vorliest. Das Modul `customtags/read_aloud.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[read_aloud]
Label=Read aloud
Description=A button that reads a passage aloud with the speech synthesis of the browser.
Family=layout
Since=6.0.15
Icon=speaker-play
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
JavaScript[]
JavaScript[]=customtags/read_aloud.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="read_aloud"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="read_aloud"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="read_aloud" lang="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 45 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'read_aloud' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Vorlesen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | nein |

- `lang`: Die Sprache des Abschnitts, wenn sie von der Seite abweicht.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/read_aloud-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "read_aloud",
    "tag": "read_aloud",
    "library": true,
    "inline": false,
    "attributes": [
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
