# Memo header (`memo_header`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The header of a memo: to, from, date and subject.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[memo_header]
Label=Memo header
Description=The header of a memo: to, from, date and subject.
Family=layout
Since=6.0.15
Icon=sticky
CustomAttributes[]
CustomAttributes[]=to
CustomAttributes[]=from
CustomAttributes[]=date
CustomAttributes[]=subject
AttributeType[to]=text
AttributeMax[to]=160
AttributeLabel[to]=To
AttributeType[from]=text
AttributeMax[from]=160
AttributeLabel[from]=From
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[subject]=text
AttributeRequired[subject]=true
AttributeMax[subject]=200
AttributeLabel[subject]=Subject
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=subject
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="memo_header" custom:subject="Subject"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="memo_header" subject="Subject"></custom>
```

An invalid value is refused; for example

```xml
<custom name="memo_header" date="tomorrow"></custom>
```

gives

> Custom tag 'memo_header' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Memo header**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `to` | text | text field (To, at most 160 characters) | no |
| `from` | text | text field (From, at most 160 characters) | no |
| `date` | date | text field (Date) | no |
| `subject` | text | text field (Subject, at most 200 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/memo_header-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**E-mail**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**Print and PDF**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "memo_header",
    "tag": "memo_header",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "to",
        "type": "text",
        "value": null
      },
      {
        "name": "from",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "subject",
        "type": "text",
        "value": "Subject"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
