# Text change (`text_change`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks text as inserted or deleted, with the date and reason of the change. Uses `ins` and `del`, so the change is not shown by color alone.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_change]
Label=Text change
Description=Marks text as inserted or deleted, with the date and reason of the change.
Family=layout
Since=6.0.15
Icon=track-changes
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=date
CustomAttributes[]=reason
AttributeType[kind]=select
AttributeDefault[kind]=inserted
AttributeOptions[kind]=inserted;deleted
AttributeLabel[kind]=Kind
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[reason]=text
AttributeMax[reason]=200
AttributeLabel[reason]=Reason
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="text_change" custom:kind="inserted">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="text_change" kind="inserted">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="text_change" kind="purple">x</custom>
```

gives

> Custom tag 'text_change' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: inserted, deleted.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Text change**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: inserted, deleted (default inserted) | no |
| `date` | date | text field (Date) | no |
| `reason` | text | text field (Reason, at most 200 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/text_change-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**E-mail**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**Print and PDF**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_change",
    "tag": "text_change",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "inserted"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "reason",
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
