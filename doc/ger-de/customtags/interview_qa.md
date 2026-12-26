# Interviewfrage (`interview_qa`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Frage eines Interviews und die Antwort darauf, mit den Namen beider Gesprächspartner. Eine Gruppe, benannt nach der Frage.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[interview_qa]
Label=Interview question
Description=One question of an interview and the answer to it, with the names of both speakers.
Family=layout
Since=6.0.15
Icon=interview
CustomAttributes[]
CustomAttributes[]=question
CustomAttributes[]=interviewer
CustomAttributes[]=interviewee
AttributeType[question]=text
AttributeRequired[question]=true
AttributeMax[question]=500
AttributeLabel[question]=Question
AttributeType[interviewer]=text
AttributeMax[interviewer]=80
AttributeLabel[interviewer]=Asked by
AttributeType[interviewee]=text
AttributeMax[interviewee]=80
AttributeLabel[interviewee]=Answered by
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=question
SearchText[]=interviewer
SearchText[]=interviewee
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="interview_qa" custom:question="What came first?" custom:interviewer="Editor" custom:interviewee="Guest"><paragraph>The idea, long before the name.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="interview_qa" question="What came first?" interviewer="Editor" interviewee="Guest"><paragraph>The idea, long before the name.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="interview_qa" question="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 510 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'interview_qa' at /section/paragraph[1]/custom[1]: The attribute 'question' must be at most 500 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Interviewfrage**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `question` | text | Textfeld (Frage, höchstens 500 Zeichen) | ja |
| `interviewer` | text | Textfeld (Gefragt von, höchstens 80 Zeichen) | nein |
| `interviewee` | text | Textfeld (Beantwortet von, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/interview_qa-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "interview_qa",
    "tag": "interview_qa",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "question",
        "type": "text",
        "value": "What came first?"
      },
      {
        "name": "interviewer",
        "type": "text",
        "value": "Editor"
      },
      {
        "name": "interviewee",
        "type": "text",
        "value": "Guest"
      }
    ],
    "errors": [],
    "text": "The idea, long before the name.",
    "children": []
  }
]
```
