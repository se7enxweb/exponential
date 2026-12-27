# Document status (`document_status`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The review state of a document: draft, in review, approved or obsolete.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[document_status]
Label=Document status
Description=The review state of a document: draft, in review, approved or obsolete.
Family=layout
Since=6.0.15
Icon=file-earmark-check
CustomAttributes[]
CustomAttributes[]=status
CustomAttributes[]=date
CustomAttributes[]=owner
AttributeType[status]=select
AttributeDefault[status]=draft
AttributeOptions[status]=draft;in_review;approved;obsolete
AttributeLabel[status]=Status
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[owner]=text
AttributeMax[owner]=120
AttributeLabel[owner]=Responsible
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="document_status" custom:status="draft"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="document_status" status="draft"></custom>
```

An invalid value is refused; for example

```xml
<custom name="document_status" status="purple"></custom>
```

gives

> Custom tag 'document_status' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: draft, in_review, approved, obsolete.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Document status**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `status` | select | drop-down list: draft, in_review, approved, obsolete (default draft) | no |
| `date` | date | text field (Date) | no |
| `owner` | text | text field (Responsible, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/document_status-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "document_status",
    "tag": "document_status",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "status",
        "type": "select",
        "value": "draft"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "owner",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
