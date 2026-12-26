# Platform label (`platform_label`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Says on which system a passage applies, such as Linux, Windows or macOS.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[platform_label]
Label=Platform label
Description=Says on which system a passage applies, such as Linux, Windows or macOS.
Family=layout
Since=6.0.15
Icon=platform
CustomAttributes[]
CustomAttributes[]=platform
AttributeType[platform]=text
AttributeRequired[platform]=true
AttributeDefault[platform]=Linux
AttributeMax[platform]=60
AttributeLabel[platform]=Platform
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=platform
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="platform_label" custom:platform="Linux"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="platform_label" platform="Linux"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="platform_label" platform="xxxxxxxxxxxx...">x</custom>  <!-- 70 characters -->
```

gives

> Custom tag 'platform_label' at /section/paragraph[1]/custom[1]: The attribute 'platform' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Platform label**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `platform` | text | text field (Platform, at most 60 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/platform_label-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">Only on Linux</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "platform_label",
    "tag": "platform_label",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "platform",
        "type": "text",
        "value": "Linux"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
