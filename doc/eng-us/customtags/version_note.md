# Version note (`version_note`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks in which version something was added, changed, deprecated or removed.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[version_note]
Label=Version note
Description=Marks in which version something was added, changed, deprecated or removed.
Family=layout
Since=6.0.15
Icon=version
CustomAttributes[]
CustomAttributes[]=version
CustomAttributes[]=change
AttributeType[version]=text
AttributeRequired[version]=true
AttributeDefault[version]=6.0.15
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
AttributeType[change]=select
AttributeDefault[change]=added
AttributeOptions[change]=added;changed;deprecated;removed
AttributeLabel[change]=Change
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="version_note" custom:version="6.0.15" custom:change="added"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="version_note" version="6.0.15" change="added"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="version_note" change="purple">x</custom>
```

gives

> Custom tag 'version_note' at /section/paragraph[1]/custom[1]: The attribute 'change' must be one of: added, changed, deprecated, removed.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Version note**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `version` | text | text field (Version, at most 32 characters) | yes |
| `change` | select | drop-down list: added, changed, deprecated, removed (default added) | no |

The dialog shows these fields in this order; its screenshot (`images/version_note-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "version_note",
    "tag": "version_note",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "version",
        "type": "text",
        "value": "6.0.15"
      },
      {
        "name": "change",
        "type": "select",
        "value": "added"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
