# Heading group (`heading_group`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A heading kept together with its tagline or alternative title.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[heading_group]
Label=Heading group
Description=A heading kept together with its tagline or alternative title.
Family=layout
Since=6.0.15
Icon=type-h1
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=tagline
CustomAttributes[]=level
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[tagline]=text
AttributeRequired[tagline]=true
AttributeDefault[tagline]=Tagline
AttributeMax[tagline]=200
AttributeLabel[tagline]=Tagline
AttributeType[level]=select
AttributeDefault[level]=h2
AttributeOptions[level]=h2;h3;h4
AttributeLabel[level]=Heading level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=tagline
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="heading_group" custom:title="Title" custom:tagline="Tagline" custom:level="h2"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="heading_group" title="Title" tagline="Tagline" level="h2"></custom>
```

An invalid value is refused; for example

```xml
<custom name="heading_group" level="purple"></custom>
```

gives

> Custom tag 'heading_group' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: h2, h3, h4.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Heading group**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |
| `tagline` | text | text field (Tagline, at most 200 characters) | yes |
| `level` | select | drop-down list: h2, h3, h4 (default h2) | no |

The dialog shows these fields in this order; its screenshot (`images/heading_group-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**E-mail**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**Print and PDF**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "heading_group",
    "tag": "heading_group",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "tagline",
        "type": "text",
        "value": "Tagline"
      },
      {
        "name": "level",
        "type": "select",
        "value": "h2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
