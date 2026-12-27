# Interview question (`interview_qa`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One question of an interview and the answer to it, with the names of both speakers. A group named by the question.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[interview_qa]
Label=Interview question
Description=One question of an interview and the answer to it, with the names of both speakers.
Family=layout
Since=6.0.15
Icon=chat-dots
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

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="interview_qa" custom:question="What came first?" custom:interviewer="Editor" custom:interviewee="Guest"><paragraph>The idea, long before the name.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="interview_qa" question="What came first?" interviewer="Editor" interviewee="Guest"><paragraph>The idea, long before the name.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="interview_qa" question="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 510 characters -->
```

gives

> Custom tag 'interview_qa' at /section/paragraph[1]/custom[1]: The attribute 'question' must be at most 500 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Interview question**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `question` | text | text field (Question, at most 500 characters) | yes |
| `interviewer` | text | text field (Asked by, at most 80 characters) | no |
| `interviewee` | text | text field (Answered by, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/interview_qa-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-interview-qa" data-exp-tag="interview_qa" role="group" aria-labelledby="exp-tag-interview_qa-1"><p class="exp-tag-interview-qa__question" id="exp-tag-interview_qa-1"><span class="exp-tag-interview-qa__speaker">Editor:</span> What came first?</p><div class="exp-tag-interview-qa__answer"><p class="exp-tag-interview-qa__speaker">Guest:</p><p>The idea, long before the name.</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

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
