# Time estimate (`time_estimate`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. How long a task or guide takes, such as "15 min".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[time_estimate]
Label=Time estimate
Description=How long a task or guide takes, such as "15 min".
Family=layout
Since=6.0.15
Icon=clock
CustomAttributes[]
CustomAttributes[]=minutes
AttributeType[minutes]=number
AttributeRequired[minutes]=true
AttributeDefault[minutes]=15
AttributeMin[minutes]=1
AttributeMax[minutes]=1440
AttributeLabel[minutes]=Minutes
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="time_estimate" custom:minutes="15"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="time_estimate" minutes="15"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="time_estimate" minutes="ten">x</custom>
```

gives

> Custom tag 'time_estimate' at /section/paragraph[1]/custom[1]: The attribute 'minutes' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Time estimate**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `minutes` | number | number field (Minutes, 1-1440) | yes |

The dialog shows these fields in this order; its screenshot (`images/time_estimate-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "time_estimate",
    "tag": "time_estimate",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "minutes",
        "type": "number",
        "value": "15"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
