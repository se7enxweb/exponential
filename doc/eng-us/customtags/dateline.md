# Dateline (`dateline`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The place and date at the start of a news story, such as "HAMBURG, 26 December –".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[dateline]
Label=Dateline
Description=The place and date at the start of a news story, such as "HAMBURG, 26 December –".
Family=layout
Since=6.0.15
Icon=calendar-event
CustomAttributes[]
CustomAttributes[]=place
CustomAttributes[]=date
AttributeType[place]=text
AttributeRequired[place]=true
AttributeDefault[place]=Hamburg
AttributeMax[place]=80
AttributeLabel[place]=Place
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=place
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="dateline" custom:place="Hamburg"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="dateline" place="Hamburg"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="dateline" date="tomorrow">x</custom>
```

gives

> Custom tag 'dateline' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Dateline**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `place` | text | text field (Place, at most 80 characters) | yes |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/dateline-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "dateline",
    "tag": "dateline",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "place",
        "type": "text",
        "value": "Hamburg"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
