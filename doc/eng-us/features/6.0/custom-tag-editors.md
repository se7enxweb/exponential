# The custom tag catalog in the editors

Since Exponential 6.0.15 the Online Editor inserts and edits custom tags through one catalog, the same in TinyMCE 3,
TinyMCE 8 and the Tiptap editor (exp_oe_tiptap), in every admin design (admin, admin4) and in light and dark mode:
a searchable list of the tags a field offers, sorted into families, with favorites, the tags used last and a live
preview, and a form with a widget for each attribute of the chosen tag. Added on 26 December 2026.

What custom tags are and how a tag is defined is in [The custom tag library](custom-tag-library.md) and the
[custom tag definition reference](../../reference/custom-tag-definition.md). Step by step for editors:
[How do I insert a custom tag?](../../help/manual/how-do-i-insert-a-custom-tag.md)

## What editors get

![The custom tag catalog: search, families, favorites and a live preview](../../images/customtags/editor-catalog-light-960x2.png)

- **Insert custom tag** (the toolbar button, the menu, the context menu) opens the catalog. Type to search the names,
  descriptions and families; the arrow keys move through the list, Enter chooses. The buttons above the list show one
  family, your **Favorites** (the star on each tag) or the tags you **Recently used**. Favorites and the recent list
  are kept in the browser.
- **Slash insert**: type `/` at the start of an empty paragraph and the catalog opens. In a paragraph with text the
  slash is just a slash.
- The **preview** on the right shows the highlighted tag as the site renders it, with its default values, and in the
  form it follows every change. It is rendered by the server with the site's own templates and shown in a sandboxed
  frame without scripts.
- Choosing a tag opens its **form**. A tag without attributes is inserted at once.
- **Editing** a tag (the edit button on it, the status bar path, a double click) reopens its form with the values it
  has; **Update** writes them back.
- Labels, descriptions, help texts and the labels of choices are translated (catalogue context `content/customtags`).

![The form of a tag: a widget for each attribute, with the live preview](../../images/customtags/editor-form-light-960x2.png)

### A widget for each attribute type

| Type (`AttributeType[]`) | Widget |
| --- | --- |
| `text` | a text field (with the maximum length) |
| `textarea`, `html` | a text area; `html` with a note that only trusted users can store it |
| `number` | a number field with the minimum and maximum |
| `url` | an address field; the allowed schemes (`AttributeSchemes[]`, else `SafeUrlSchemes[]`) are checked, a relative address is allowed |
| `color` | the design's color tokens (`ColorTokens[]`) as swatches |
| `node`, `image` | a search by name or node ID (`image`: only the image classes of `[RelationGroupSettings] ImagesClassList[]`), the results with thumbnail, class and path, and a card of the chosen content; only content the editor may read is found |
| `select` | a list of the options with their translated labels (`AttributeOptionLabel[]`); "(none)" when the attribute is not required |
| `boolean` | a check box |
| `date` | a date field with the minimum and maximum |

A tag that is not a library tag keeps the types of `ezoe_attributes.ini` (a number, a check box, a list) and plain
text otherwise. Required fields carry a star; a value that does not fit is reported below the field before the tag is
written, and the server checks it again when the content is stored.

### Nesting

Slash insert inside a custom tag offers only the tags that tag may contain: none for `Contains=none` or `text`, inline
tags for `Contains=inline`, and only the tags of `AllowedChildren[]` when the tag lists them. Inside an inline tag only
inline tags are offered.

## Settings

`ezoe.ini [EditorSettings]`:

| Key | Values | Default |
| --- | --- | --- |
| `CustomTagCatalog` | `enabled`: the catalog; `disabled`: the classic custom tag dialog | `enabled` |
| `CustomTagSlashInsert` | `enabled`: `/` in an empty paragraph opens the catalog; `disabled` | `enabled` |

Which tags a field offers is decided as before by the library's enabling rules (`LibraryTagSet`,
`ClassAttributeLibraryTags[]`, the `customtag/use` policy) and `IsHidden[]`. The catalog asks for the tags of the field
it is open in, so a list per class attribute applies.

The forms read the field labels (`AttributeLabel[]`) and the option labels (`AttributeOptionLabel[<attribute>/<value>]`)
of the tag definition; an option without a label is shown as its value in words (`left_side` becomes "Left side"). One
more optional key gives a field a help text:

```ini
[callout]
AttributeHelp[title]=Shown above the text.
```

`AttributeHelp[<attribute>]` is one English sentence below the field. Every text is translated in the context
`content/customtags`, from the custom tag catalogues (`share/translations-customtags/`) first.

## How it works

- `extension/ezoe/classes/expcustomtageditorcatalog.php` (`expCustomTagEditorCatalog`) builds the catalog of a field
  from `eZOEXMLInput::getCustomTagDefinitions()` and the registry (`expCustomTagRegistry`), renders previews through
  `eZXHTMLXMLOutput` in the web output, and finds nodes for the node and image widgets.
- `extension/ezoe/classes/expcustomtagserverfunctions.php` serves it through ezjscore (POST, form token), only to
  signed-in users who may edit content:

  | Call | Answer |
  | --- | --- |
  | `expcustomtag::catalog[::<class>::<attribute>]` | `{ tags, families, color_tokens }` |
  | `expcustomtag::preview[::<class>::<attribute>]`, POST `tag`, `values` (JSON object), `text` | `{ html, errors, stylesheets }` |
  | `expcustomtag::node::<node id>` | `[ node ]` |
  | `expcustomtag::nodes[::images]`, POST `query` | `[ node ]`, at most 12 |

  A node is `{ node_id, name, class_name, class_identifier, path, thumbnail }`.
- `extension/ezoe/design/standard/javascript/customtags/exp-customtag-catalog.js` is the dialog
  (`window.ExpCustomTagCatalog`), vanilla JavaScript on a native `<dialog>`: every name, label and value goes into the
  page as text or as an attribute, never as HTML. Its style sheet `stylesheets/customtags/exp-customtag-catalog.css`
  uses the admin4 tokens (`--a4-*`) and the CSS system colors elsewhere.
- The engines: TinyMCE 3 loads the plugin `exp_customtag_catalog` (it takes over the `mceCustom` command; sub and sup
  keep their own dialog), TinyMCE 8 the catalog in its `ezcustomtag` plugin, exp_oe_tiptap its `customtag-catalog`
  module. Each writes the markup it always wrote (`<div class="ezoeItemCustomTag …" type="custom" customattributes="…">`),
  so the stored XML is unchanged. When the catalog cannot be loaded, the classic dialog opens.

### Using the catalog in another editor

```js
var client = ExpCustomTagCatalog.create( {
    ezjscoreUrl: '/ezjscore/',             // ezurl of /ezjscore/
    formToken: '…',                         // ezformtoken's token
    classAttribute: 'article/body',         // the field, for ClassAttributeLibraryTags[]
    previewStylesheet: '/…/exp-customtag-preview.css'
} );
client.insert( { parent: null, inlineOnly: false, onSubmit: function ( tag, values ) { /* write the tag */ } } );
client.edit( { name: 'callout', values: { variant: 'tip' }, onSubmit: function ( tag, values ) { /* update it */ } } );
```

`ExpCustomTagCatalog.parseCustomAttributes()` and `serializeCustomAttributes()` read and write ezoe's
`customattributes` format.

## Tests

`tests/tests/extension/ezoe/expOECustomTagCatalogTest.php` (DB-less): the catalog of library and other tags, translated
labels and option labels, the stored XML of a preview with hostile values, validation, the scripts (no HTML from names
or values, the sandboxed preview), the plugins' escaping, the ezjscore registration and permission checks, the style
sheet and the templates. exp_oe_tiptap: `tests/js/ui/customtag-catalog.test.mjs`.

## Related pages

- [The custom tag library](custom-tag-library.md)
- [Custom tag definition reference](../../reference/custom-tag-definition.md)
- [ezoe in Exponential 6](extensions/ezoe.md)
- [How do I insert a custom tag?](../../help/manual/how-do-i-insert-a-custom-tag.md)
