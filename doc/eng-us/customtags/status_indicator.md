# Status indicator (`status_indicator`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A colored dot with a word for a state, such as online, busy or offline. The state is the text; the dot only repeats it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[status_indicator]
Label=Status indicator
Description=A colored dot with a word for a state, such as online, busy or offline.
Family=layout
Since=6.0.15
Icon=circle-half
CustomAttributes[]
CustomAttributes[]=state
AttributeType[state]=select
AttributeDefault[state]=unknown
AttributeOptions[state]=unknown;online;away;busy;offline
AttributeLabel[state]=State
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="status_indicator" custom:state="unknown">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="status_indicator" state="unknown">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="status_indicator" state="purple">x</custom>
```

gives

> Custom tag 'status_indicator' at /section/paragraph[1]/custom[1]: The attribute 'state' must be one of: unknown, online, away, busy, offline.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Status indicator**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `state` | select | drop-down list: unknown, online, away, busy, offline (default unknown) | no |

The dialog shows these fields in this order; its screenshot (`images/status_indicator-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "status_indicator",
    "tag": "status_indicator",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "state",
        "type": "select",
        "value": "unknown"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
