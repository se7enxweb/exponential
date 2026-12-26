# Inline quotation (`inline_quote`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short quotation inside a sentence, with the quotation marks of the language.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[inline_quote]
Label=Inline quotation
Description=A short quotation inside a sentence, with the quotation marks of the language.
Family=layout
Since=6.0.15
Icon=quote-inline
CustomAttributes[]
CustomAttributes[]=cite
CustomAttributes[]=lang
AttributeType[cite]=url
AttributeLabel[cite]=Source address
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="inline_quote">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="inline_quote">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="inline_quote" cite="javascript:alert(1)">x</custom>
```

gives

> Custom tag 'inline_quote' at /section/paragraph[1]/custom[1]: The attribute 'cite' is not an allowed address.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Inline quotation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `cite` | url | link field (Source address) | no |
| `lang` | text | text field (Language code, at most 35 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/inline_quote-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**E-mail**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**Print and PDF**

```html
<p>A 
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote">Text</q>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "inline_quote",
    "tag": "inline_quote",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "cite",
        "type": "url",
        "value": null
      },
      {
        "name": "lang",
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
