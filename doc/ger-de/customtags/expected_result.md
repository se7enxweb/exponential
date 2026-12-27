# Erwartetes Ergebnis (`expected_result`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Was der Leser nach einem Schritt sehen sollte, damit er prüfen kann, ob alles stimmt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[expected_result]
Label=Expected result
Description=What the reader should see after a step, so they can check they got it right.
Family=layout
Since=6.0.15
Icon=check-circle
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="expected_result" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="expected_result" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="expected_result" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'expected_result' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Erwartetes Ergebnis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Ergebnis“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/expected_result-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "expected_result",
    "tag": "expected_result",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
