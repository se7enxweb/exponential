# Problem und Lösung (`problem_solution`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Eintrag zur Fehlerbehebung: das Problem, seine Ursache und die Lösung.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[problem_solution]
Label=Problem and solution
Description=A troubleshooting entry: the problem, its cause and the fix.
Family=layout
Since=6.0.15
Icon=troubleshoot
CustomAttributes[]
CustomAttributes[]=problem
CustomAttributes[]=cause
AttributeType[problem]=text
AttributeRequired[problem]=true
AttributeMax[problem]=200
AttributeLabel[problem]=Problem
AttributeType[cause]=text
AttributeMax[cause]=300
AttributeLabel[cause]=Cause
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=problem
SearchText[]=cause
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="problem_solution" custom:problem="Problem"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="problem_solution" problem="Problem"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="problem_solution" problem="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'problem_solution' at /section/paragraph[1]/custom[1]: The attribute 'problem' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Problem und Lösung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `problem` | text | Textfeld (Problem, höchstens 200 Zeichen) | ja |
| `cause` | text | Textfeld (Ursache, höchstens 300 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/problem_solution-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "problem_solution",
    "tag": "problem_solution",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "problem",
        "type": "text",
        "value": "Problem"
      },
      {
        "name": "cause",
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
