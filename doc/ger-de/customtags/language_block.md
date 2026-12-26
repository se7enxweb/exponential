# Fremdsprachiger Abschnitt (`language_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt in einer anderen Sprache als die Seite, mit Schreibrichtung, damit er richtig vorgelesen wird. Erfüllt WCAG 3.1.2 für ganze Abschnitte.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[language_block]
Label=Language passage
Description=A passage in another language than the page, with its direction, so it is read out correctly.
Family=layout
Since=6.0.15
Icon=language-block
CustomAttributes[]
CustomAttributes[]=lang
CustomAttributes[]=dir
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=en
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
AttributeType[dir]=select
AttributeDefault[dir]=auto
AttributeOptions[dir]=auto;ltr;rtl
AttributeLabel[dir]=Text direction
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="language_block" custom:lang="en" custom:dir="auto"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="language_block" lang="en" dir="auto"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="language_block" dir="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'language_block' at /section/paragraph[1]/custom[1]: The attribute 'dir' must be one of: auto, ltr, rtl.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fremdsprachiger Abschnitt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | ja |
| `dir` | select | Auswahlliste: auto, ltr, rtl (Standard auto) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/language_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "language_block",
    "tag": "language_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "en"
      },
      {
        "name": "dir",
        "type": "select",
        "value": "auto"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
