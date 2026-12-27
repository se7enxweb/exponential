# End mark (`end_mark`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A small symbol that marks the end of an article, as in magazines.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[end_mark]
Label=End mark
Description=A small symbol that marks the end of an article, as in magazines.
Family=layout
Since=6.0.15
Icon=stop-circle
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=square
AttributeOptions[symbol]=square;diamond;logo_dot
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="end_mark" custom:symbol="square"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="end_mark" symbol="square"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="end_mark" symbol="purple">x</custom>
```

gives

> Custom tag 'end_mark' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: square, diamond, logo_dot.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **End mark**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `symbol` | select | drop-down list: square, diamond, logo_dot (default square) | no |

The dialog shows these fields in this order; its screenshot (`images/end_mark-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "end_mark",
    "tag": "end_mark",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "square"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
