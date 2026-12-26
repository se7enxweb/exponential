# Parameter (`parameter_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One parameter, option or setting with its type, default and meaning.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[parameter_item]
Label=Parameter
Description=One parameter, option or setting with its type, default and meaning.
Family=layout
Since=6.0.15
Icon=parameter
CustomAttributes[]
CustomAttributes[]=name
CustomAttributes[]=type
CustomAttributes[]=default
CustomAttributes[]=required
AttributeType[name]=text
AttributeRequired[name]=true
AttributeDefault[name]=name
AttributeMax[name]=80
AttributeLabel[name]=Name
AttributeType[type]=text
AttributeMax[type]=60
AttributeLabel[type]=Type
AttributeType[default]=text
AttributeMax[default]=80
AttributeLabel[default]=Default value
AttributeType[required]=boolean
AttributeDefault[required]=false
AttributeLabel[required]=Required
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=name
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="parameter_item" custom:name="name" custom:required="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="parameter_item" name="name" required="false"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="parameter_item" required="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'parameter_item' at /section/paragraph[1]/custom[1]: The attribute 'required' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Parameter**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `name` | text | text field (Name, at most 80 characters) | yes |
| `type` | text | text field (Type, at most 60 characters) | no |
| `default` | text | text field (Default value, at most 80 characters) | no |
| `required` | boolean | checkbox (Required) | no |

The dialog shows these fields in this order; its screenshot (`images/parameter_item-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-parameter-item" data-exp-tag="parameter_item"><p class="exp-tag-parameter-item__head"><code class="exp-tag-parameter-item__name">name</code></p><div class="exp-tag-parameter-item__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "parameter_item",
    "tag": "parameter_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "name",
        "type": "text",
        "value": "name"
      },
      {
        "name": "type",
        "type": "text",
        "value": null
      },
      {
        "name": "default",
        "type": "text",
        "value": null
      },
      {
        "name": "required",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
