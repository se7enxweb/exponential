# Print page marker (`print_page_marker`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks where a page of the printed edition begins, so readers can cite page numbers.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[print_page_marker]
Label=Print page marker
Description=Marks where a page of the printed edition begins, so readers can cite page numbers.
Family=layout
Since=6.0.15
Icon=file-earmark
CustomAttributes[]
CustomAttributes[]=page
AttributeType[page]=text
AttributeRequired[page]=true
AttributeDefault[page]=1
AttributeMax[page]=12
AttributeValidation[page]=^[0-9A-Za-z]{1,12}$
AttributeLabel[page]=Page
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="print_page_marker" custom:page="1"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="print_page_marker" page="1"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="print_page_marker" page="xxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

gives

> Custom tag 'print_page_marker' at /section/paragraph[1]/custom[1]: The attribute 'page' must be at most 12 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Print page marker**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `page` | text | text field (Page, at most 12 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/print_page_marker-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "print_page_marker",
    "tag": "print_page_marker",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "page",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
