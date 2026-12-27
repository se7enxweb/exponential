# Abbreviation (`abbreviation`)

An inline custom tag of the family layout, in the default set since 6.0.15. An abbreviation or acronym with its full form. The full form is in the `title` of an `abbr`; write it out at the first use in the text too.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[abbreviation]
Label=Abbreviation
Description=An abbreviation or acronym with its full form.
Family=layout
Since=6.0.15
Icon=type
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
AttributeDefault[title]=Full form
AttributeMax[title]=200
AttributeLabel[title]=Full form
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="abbreviation" custom:title="Full form">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="abbreviation" title="Full form">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="abbreviation" title="xxxxxxxxxxxx...">x</custom>  <!-- 210 characters -->
```

gives

> Custom tag 'abbreviation' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Abbreviation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Full form, at most 200 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/abbreviation-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**E-mail**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**Print and PDF**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "abbreviation",
    "tag": "abbreviation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Full form"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
