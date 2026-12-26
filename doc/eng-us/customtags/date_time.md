# Date (`date_time`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A date in the text, machine-readable for calendars and search engines. Write the date as you want it shown inside the tag, or leave the tag empty to show the date in the site's format.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[date_time]
Label=Date
Description=A date in the text, machine-readable for calendars and search engines.
Family=layout
Since=6.0.15
Icon=calendar
CustomAttributes[]
CustomAttributes[]=date
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="date_time" custom:date="2026-01-01">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="date_time" date="2026-01-01">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="date_time" date="tomorrow">x</custom>
```

gives

> Custom tag 'date_time' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Date**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `date` | date | text field (Date) | yes |

The dialog shows these fields in this order; its screenshot (`images/date_time-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**E-mail**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**Print and PDF**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "date_time",
    "tag": "date_time",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
