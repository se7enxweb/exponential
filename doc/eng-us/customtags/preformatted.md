# Preformatted text (`preformatted`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Text whose spaces and line breaks are kept exactly, such as text art or aligned columns.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[preformatted]
Label=Preformatted text
Description=Text whose spaces and line breaks are kept exactly, such as text art or aligned columns.
Family=layout
Since=6.0.15
Icon=preformatted
CustomAttributes[]
CustomAttributes[]=description
AttributeType[description]=text
AttributeMax[description]=300
AttributeLabel[description]=Text alternative
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="preformatted">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="preformatted">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="preformatted" description="xxxxxxxxxxxx...">x</custom>  <!-- 310 characters -->
```

gives

> Custom tag 'preformatted' at /section/paragraph[1]/custom[1]: The attribute 'description' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Preformatted text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `description` | text | text field (Text alternative, at most 300 characters) | no |

- `description`: Needed when the text forms a picture.

The dialog shows these fields in this order; its screenshot (`images/preformatted-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**E-mail**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**Print and PDF**

```html
<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">Text</pre>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "preformatted",
    "tag": "preformatted",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "description",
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
