# Trademark (`trademark`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A product or company name with its trademark sign.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[trademark]
Label=Trademark
Description=A product or company name with its trademark sign.
Family=layout
Since=6.0.15
Icon=trademark
CustomAttributes[]
CustomAttributes[]=sign
AttributeType[sign]=select
AttributeDefault[sign]=tm
AttributeOptions[sign]=tm;registered;service;none
AttributeLabel[sign]=Sign
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="trademark" custom:sign="tm">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="trademark" sign="tm">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="trademark" sign="purple">x</custom>
```

gives

> Custom tag 'trademark' at /section/paragraph[1]/custom[1]: The attribute 'sign' must be one of: tm, registered, service, none.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Trademark**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `sign` | select | drop-down list: tm, registered, service, none (default tm) | no |

The dialog shows these fields in this order; its screenshot (`images/trademark-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "trademark",
    "tag": "trademark",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "sign",
        "type": "select",
        "value": "tm"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
