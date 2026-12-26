# Audience label (`audience_label`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Says who a passage is for, such as "For administrators".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[audience_label]
Label=Audience label
Description=Says who a passage is for, such as "For administrators".
Family=layout
Since=6.0.15
Icon=audience
CustomAttributes[]
CustomAttributes[]=audience
AttributeType[audience]=text
AttributeRequired[audience]=true
AttributeDefault[audience]=Editors
AttributeMax[audience]=60
AttributeLabel[audience]=Audience
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=audience
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="audience_label" custom:audience="Editors"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="audience_label" audience="Editors"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="audience_label" audience="xxxxxxxxxxxx...">x</custom>  <!-- 70 characters -->
```

gives

> Custom tag 'audience_label' at /section/paragraph[1]/custom[1]: The attribute 'audience' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Audience label**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `audience` | text | text field (Audience, at most 60 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/audience_label-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">For Editors</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "audience_label",
    "tag": "audience_label",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "audience",
        "type": "text",
        "value": "Editors"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
