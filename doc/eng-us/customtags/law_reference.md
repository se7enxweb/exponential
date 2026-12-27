# Law reference (`law_reference`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A reference to a statute or regulation, such as § 5 (2) TMG, optionally linked to its text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[law_reference]
Label=Law reference
Description=A reference to a statute or regulation, such as § 5 (2) TMG, optionally linked to its text.
Family=layout
Since=6.0.15
Icon=bank
CustomAttributes[]
CustomAttributes[]=url
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="law_reference">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="law_reference">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="law_reference" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Law reference**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `url` | text | text field (Address) | no |

The dialog shows these fields in this order; its screenshot (`images/law_reference-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**E-mail**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A <span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "law_reference",
    "tag": "law_reference",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "url",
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
