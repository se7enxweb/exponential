# Custom tag definition reference

The exact format of a library custom tag in Exponential 6.0.15: the `content.ini` keys, the values each accepts,
the templates and their variables. Write kernel tags and site tags against this page. The introduction is the
[developer guide](../guides/custom-tags-developer.md); what the library is, the
[feature page](../features/6.0/custom-tag-library.md). The tags of the kernel library, family by family:
[commerce](custom-tags/commerce/README.md),
[media](custom-tags/media/index.md).

How a tag looks in stored rich text, how it is typed by hand and how it is inserted with the online editor:
[§12](#12-the-stored-form-ezxml), [§13](#13-typing-a-tag-by-hand) and [§14](#14-inserting-a-tag-with-the-online-editor).
Every tag page follows [§15](#15-documenting-a-tag); the three tags of 6.0.15 are documented that way in
[the custom tags](../customtags/README.md).

## 1. Where a tag lives

| Part | Kernel tag | Site or extension tag |
| --- | --- | --- |
| Definition | `settings/content.ini`: the id in `[CustomTagSettings] AvailableCustomTags[]`, and a section `[<id>]` | `extension/<ext>/settings/content.ini.append.php` (global settings, read by every siteaccess) |
| Web template | `design/standard/templates/content/datatype/view/ezxmltags/<id>.tpl` | `extension/<ext>/design/<design>/templates/content/datatype/view/ezxmltags/<id>.tpl` |
| Output template | `.../ezxmltags/<output>/<id>.tpl`, output `email`, `print`, `feed` or `api` | the same below the extension's design |
| PDF template | `design/standard/templates/content/datatype/pdf/ezxmltags/<id>.tpl` (else `customtag/fallback.tpl`) | the same |
| Script | `design/standard/javascript/customtags/<id>.js` | `extension/<ext>/design/<design>/javascript/customtags/<id>.js` |
| Style sheet | the shared `design/standard/stylesheets/customtags.css`; a family file `customtags/<family>.css` when a family needs its own rules | `.../stylesheets/customtags/<name>.css` |
| Translations | `share/translations-customtags/<locale>/translation.ts` (§9) | `extension/<ext>/translations-customtags/<locale>/translation.ts` |

Never write a bare `AvailableCustomTags[]` (an empty value) in an `.append.php`: it removes every tag declared
before it.

## 2. Identifiers

- **Tag id**: `^[a-z][a-z0-9_]{1,63}$`, English, words joined by `_`, a noun for what the tag is (`price_table`,
  `video_player`, `collapsible_section`). Unique across the kernel; a site prefixes its own (`acme_offer`).
- **Attribute name**: `^[a-z][a-z0-9_]{0,63}$`, English (`title`, `url`, `start`, `variant`). Use the common names
  where they fit: `title`, `text`, `url`, `node`, `image`, `variant`, `size`, `start`, `date`, `label`.
- **Reserved names**: `align` and `class` are attributes of the `<custom>` element itself (stored without the
  `custom:` prefix) and are never typed attributes of a tag; the compiler skips them. A tag that needs a placement
  uses `position` or `variant`. Converting rich text to other formats (the Platform's DocBook rich text among them)
  keeps or rewrites `align` by its own rules, so a typed attribute of that name would not survive a conversion.
- **Old ids**: a tag that takes over an existing tag lists the old id in `Aliases[]` (any spelling, for example the
  German `Ausklappbarer_Textabschnitt`); stored content keeps it and renders through the new tag.

## 3. The keys of `[CustomTagSettings]` (per siteaccess)

| Key | Values | Default |
| --- | --- | --- |
| `AvailableCustomTags[]` | tag ids | the kernel list |
| `IsInline[<id>]` | `true` for a tag inside a paragraph | block |
| `LibraryTagSet` | `default` (tags with `InDefaultSet=true`), `all`, `none` | `default` |
| `EnabledLibraryTags[]` | tag ids added to the set | |
| `DisabledLibraryTags[]` | tag ids removed from the set | |
| `ClassAttributeLibraryTags[<class>/<attribute>]` | `id;id`: only these library tags in that field | |
| `LibraryRolePolicy` | `enabled`: editors need `customtag/use` (limitations Tag, Section, Subtree) | `disabled` |
| `OutputContext` | `web`, `email`, `print`, `feed`, `api` | `web` |
| `SafeUrlSchemes[]` | URL schemes a `url` attribute accepts | `https`, `http`, `mailto`, `tel` |
| `ColorTokens[]` | the values of a `color` attribute | `accent`, `neutral`, `info`, `success`, `warning`, `danger` |
| `SharedStyleSheets[]` | style sheets linked with any library tag on the web | `customtags.css` |
| `AssetPackLevel` | ezjscore packer level of tag assets | `2` |
| `ConsentHandlers[<kind>]` | class implementing `expCustomTagConsentHandler` | `video=expCustomTagConsentVideo`, `embed=expCustomTagConsentEmbed`, `frame=expCustomTagConsentFrame`, `map=expCustomTagConsentMap`, `route=expCustomTagConsentRoute`, `street_view=expCustomTagConsentStreetView`, `weather=expCustomTagConsentWeather` |
| `ConsentFrameHosts[]` | the only hosts a consent facade loads a frame from | `www.youtube-nocookie.com`, `player.vimeo.com`, and the hosts of the media family's providers (listed on each tag's page) |
| `AttributeTypeHandlers[<type>]` | class implementing `expCustomTagAttributeType`: an attribute type added by an extension (§4.2) | |

## 4. The keys of a tag section `[<id>]`

A section **with** `Label` is a library tag. Without `Label` the tag is compiled exactly as before 6.0.15 and none
of the keys below apply.

### 4.1 Catalogue

| Key | Value | Required | Notes |
| --- | --- | --- | --- |
| `Label` | English name, sentence case, at most 60 characters | yes | The source string of the translated label (§9). |
| `Description` | one English sentence, at most 200 characters, ends with a period | yes for kernel tags | Shown in the editor's catalogue and the docs. |
| `Family` | lower case word: `layout`, `text`, `media`, `data`, `content`, `commerce`, `marketing`, `navigation`, `social`, `form` ... | yes for kernel tags | Default `general`. |
| `Since` | the version that added the tag: `6.0.15` | yes for kernel tags | |
| `Icon` | the name of a file in `share/icons/bootstrap-icons/svg/` without `.svg` (Bootstrap Icons); the editor's catalog shows it, and the neutral `tag` for a name the set does not have | no | `tag` |
| `InDefaultSet` | `true` | no | In the curated default set. |
| `Aliases[]` | old ids | no | Ignored when the site defines a tag with that id itself. |
| `AttributeAliases[<stored>]` | `<attribute>` | no | Maps an attribute name of stored content to the new one. |

### 4.2 Attributes

`CustomAttributes[]` lists the attributes (start with an empty `CustomAttributes[]` line). An attribute named only in
`AttributeType[]` is added too.

| Key | Value |
| --- | --- |
| `AttributeType[<a>]` | `text` (default), `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date`, `html`, or a type of `AttributeTypeHandlers[]` |
| `AttributeRequired[<a>]` | `true` |
| `AttributeDefault[<a>]` | a value valid for the type (`CustomAttributesDefaults[<a>]` is read too) |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | number: the range; text/textarea: the length in characters; date: `YYYY-MM-DD` |
| `AttributeOptions[<a>]` | select: `value;value;value` (lower case words) |
| `AttributeValidation[<a>]` | text/url: a PCRE pattern without delimiters, matched against the whole value |
| `AttributeSchemes[<a>]` | url: `https;mailto` (default `SafeUrlSchemes[]`) |
| `AttributeLabel[<a>]` | English field label (§9) |
| `AttributeOptionLabel[<a>/<value>]` | select: the English label of one option, shown translated in the editor's drop-down list (§9); the value when missing |
| `AttributeExample[<a>]` | the value a preview shows until one is entered (a chart's data, an address of the right service); without it the default or a sample of the type. For a date also a distance from today such as `+30 days`. An empty example leaves an optional attribute out. Never stored |

**Attribute types of extensions.** `[CustomTagSettings] AttributeTypeHandlers[<type>]=<class>` adds a type; the class
implements `expCustomTagAttributeType` (`validate()`, `normalize()`, `canonical()`, `printable()` and `editorType()`,
each given the attribute with its required, default, min, max, options, pattern and schemes). A type name is lower
case letters, digits and `_`; the eleven built-in types cannot be replaced, and an unknown type is `text`.

What each type accepts and gives the template:

| Type | Valid stored value | `$customtag.value.<a>` | `$customtag.attr.<a>` |
| --- | --- | --- | --- |
| `text`, `textarea` | any text within min/max length and pattern | string | HTML-escaped |
| `number` | a decimal number within min/max | int or float | the number |
| `url` | an allowed scheme, or a relative address; never `javascript:`, `data:`, `//host`, control characters | string | escaped, empty when not allowed |
| `color` | one of `ColorTokens[]` | string | a CSS class-safe token |
| `node`, `image` | a node id (positive integer) | int | the id |
| `select` | one of the options (exact) | string | escaped |
| `boolean` | `true`, `false`, `1`, `0`, `yes`, `no`, `on`, `off` | bool | `1` or empty |
| `date` | `YYYY-MM-DD` within min/max | `hash( iso, timestamp )`; the timestamp is the start of the day in the site's time zone, so `l10n` prints the day entered | the ISO date |
| `html` | any HTML (only stored by `customtag/trusted` users, and only in a `Trusted=true` tag) | string | raw in a trusted tag, escaped otherwise |

An invalid stored value renders as the default (or empty) and is listed in `$customtag.errors`; storing a new or
changed tag with an invalid value is refused with a message naming the tag, its position and the attribute (§13).
A tag that the stored text already holds, unchanged, is kept as it is (§12).

**Canonical values.** A new or changed value is stored in its canonical form: `boolean` as `true` or `false`,
`number` as a plain decimal (`30`, `2.5`), `date` as `YYYY-MM-DD`, `node` and `image` as the plain id. Stored texts
keep the form they have; every older form (`yes`, `on`, `1`, `030`) is still read.

### 4.3 Structure

| Key | Value | Default |
| --- | --- | --- |
| `Contains` | `any`, `block` (paragraphs, lists, tables, block tags), `inline` (text and inline tags), `text` (text only), `none` (empty) | `any` |
| `AllowedChildren[]` | the only custom tag ids allowed inside | all |
| `IsInline[<id>]` in `[CustomTagSettings]` | `true` for an inline tag | block |

### 4.4 Behavior and assets

| Key | Value | Notes |
| --- | --- | --- |
| `Trusted` | `true` | Needed for `html` attributes; storing needs `customtag/trusted`. Use only where there is no other way. |
| `Interactive` | `true` | Needs JavaScript. E-mail and print use the `email/`/`print/` template or the shared fallback. |
| `JavaScript[]` | `customtags/<id>.js` (below `javascript/` of a design) | Vanilla, no jQuery, `<script type="module">`, once per text, web only. |
| `StyleSheets[]` | `customtags/<name>.css` (below `stylesheets/`) | In addition to `SharedStyleSheets[]`, web only. |
| `Consent` | a kind of `ConsentHandlers[]`: `video`, `embed` (attributes `provider` and `url`, a provider of `expCustomTagMediaProviders`), `frame` (`url`, any page on an allowed host), `map`, `route`, `street_view`, `weather` (`latitude`, `longitude` and the kind's own attributes) | The tag renders the consent facade; add `JavaScript[]=customtags/exp-consent-facade.js`. |
| `DataProvider` | a class implementing `expCustomTagDataProvider` | Its `provide( $definition, $values, $context )` gives `$customtag.data`: data beyond the tag's attributes (the name of a node, a price). It fetches only what the current user may read and returns plain data, never markup; the result is cached with the rendered text. |

### 4.5 Outputs, schema.org and search

| Key | Value |
| --- | --- |
| `Outputs[]` | the outputs that have their own template: `email`, `print`, `feed`, `api` |
| `SchemaType` | a schema.org type, `^[A-Z][A-Za-z]+$`: `VideoObject`, `Product`, `Event`, `FAQPage` ... |
| `SchemaProperty[<property>]` | the source: an attribute name, `@content` (the tag's text), `@link` or `@frame` (the consent facade's addresses) |
| `SearchText[]` | attributes whose values the search index gets besides the text |

### 4.6 Editor forms

Read by the [custom tag catalog of the editors](../features/6.0/custom-tag-editors.md) only:

| Key | Value |
| --- | --- |
| `AttributeHelp[<a>]` | one English sentence shown below the attribute's field (translated, context `content/customtags`) |

The catalog shows a select option without `AttributeOptionLabel[]` as its value in words (`left_side`: "Left side"). Its
widget for each type is listed on the [catalog page](../features/6.0/custom-tag-editors.md#a-widget-for-each-attribute-type).

## 5. Choosing the template

For a library tag in output context `c`:

1. `ezxmltags/<c>/<id>.tpl` when `c` is in `Outputs[]`;
2. else `ezxmltags/customtag/fallback.tpl` when the tag is `Interactive=true` and `c` is `email` or `print`;
3. else `ezxmltags/<id>.tpl`.

The PDF export (context `print`) uses `pdf/ezxmltags/<id>.tpl`, and `pdf/ezxmltags/customtag/fallback.tpl` for a
library tag without one.

## 6. Template variables

| Variable | Content |
| --- | --- |
| `$content` | the rendered inside of the tag |
| `$customtag.name` | the stored name (escaped) |
| `$customtag.tag` | the tag id |
| `$customtag.alias` | true when the stored name is an alias |
| `$customtag.label`, `$customtag.family` | from the definition; the label translated (§9) |
| `$customtag.context` | `web`, `email`, `print`, `feed`, `api` |
| `$customtag.attr.<a>` | escaped, printable values (§4.2) |
| `$customtag.value.<a>` | typed values; print with `|wash` |
| `$customtag.errors` | list of problems with the stored values |
| `$customtag.id` | `exp-tag-<id>-<n>`, unique in the text |
| `$customtag.assets` | style sheet and script links, web only, once per text: print it last |
| `$customtag.jsonld` | the `<script type="application/ld+json">` block, web only |
| `$customtag.consent` | `provider`, `provider_name`, `frame`, `link` (escaped), or false |
| `$customtag.interactive` | true for an interactive tag |
| `$customtag.consent_unavailable` | the translated text shown when a consent tag's content cannot be shown |
| `$customtag.data` | the data of the tag's `DataProvider` (an empty hash without one); print with `|wash` |
| each stored attribute by name, `$align` | as before 6.0.15, unescaped: do not use in library templates |

## 7. The shared base templates

| Template | Use |
| --- | --- |
| `ezxmltags/customtag/consent.tpl` | The consent facade. A consent tag's web template is `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`. |
| `ezxmltags/customtag/fallback.tpl` | The static form of an interactive tag (a link to the content or its title, then the text). |
| `ezxmltags/customtag/media_email_link.tpl` | The e-mail form of a consent or player tag of the media family: its preview image (attribute `poster`) and title as links. |
| `ezxmltags/customtag/media_email_images.tpl`, `media_email_files.tpl` | The e-mail form of image collections (the first image and the count) and of players (each file as a link). |
| `ezxmltags/customtag/media_license.tpl`, `media_file_row.tpl`, `media_labels.tpl` | A license with its link; a file with type and size; the button labels the media scripts read. |

Media from the media library are read with the fetch functions of the `customtag` module, never with
`fetch( 'content', ... )`: they return only what the current reader may see, and false or an empty list without a
database connection (the render test has none).

| Fetch | Parameters | Result |
| --- | --- | --- |
| `fetch( 'customtag', 'media_image', hash( 'node_id', $id, 'alias', 'large' ) )` | an image node; alias `reference`, `small`, `tiny`, `medium`, `large` or `original` | `url`, `width`, `height`, `full_url`, `alt`, `name`, `node_url`, or false |
| `fetch( 'customtag', 'media_images', hash( 'parent_node_id', $id, 'alias', 'medium', 'limit', 24 ) )` | the folder; at most 100 | a list of the above, in the folder's sort order |
| `fetch( 'customtag', 'media_file', hash( 'node_id', $id ) )` | a file, video or audio node | `url` (the download), `name`, `filename`, `mime`, `size`, `node_url`, `poster`, or false |
| `fetch( 'customtag', 'media_files', hash( 'parent_node_id', $id, 'kind', 'audio', 'limit', 50 ) )` | kind `audio`, `video`, `image`, `pdf` or empty for all | a list of the above |

## 8. Template rules for every tag

- The root element carries `class="exp-tag exp-tag-<id-with-dashes>"` and `data-exp-tag="<id>"`; modifiers as
  `exp-tag-<name>--<value>` from `select` or `color` values only.
- Native, accessible elements (`<details>`, `<aside role="note">`, `<figure>`, `<table>` with headers); a heading or
  title tied with `aria-labelledby="{$customtag.id}"` where a landmark needs a name; WCAG 2.2 AA.
- Print only `$customtag.attr`; `$customtag.value` only through `|wash`. No `<style>`, no `style=""`, no inline
  event handlers, no `<script>` except through `JavaScript[]`.
- End the web template with `{$customtag.assets}` (and `{$customtag.jsonld}` when the tag has `SchemaType`).
- E-mail templates: tables or simple blocks, no script, no reliance on CSS classes for meaning.
- Styles use the design tokens (`--exp-tag-*` falling back to `--exp-color-*`), work in light and dark mode, and
  respect `prefers-reduced-motion`.
- Scripts find their tags by `data-exp-tag`, enhance only, and the tag reads well without them.

## 9. Translations

`Label`, `Description`, `AttributeLabel[]` and `AttributeOptionLabel[]` are English source strings in the context
`content/customtags`. Write them so a machine draft and a glossary check can translate them: short, literal, no idioms.
The same text in many tags (`Title`, `Heading`) is one message, translated once.

An option without `AttributeOptionLabel[]` is shown as its value in words (`not_print`: `Not print`), and that text is
looked up in the same context. `exp:customtag:strings` collects it like a label. A name that reads badly in words
(`rss_com`: `Rss com`) is better given an `AttributeOptionLabel[]`.

**One text, two meanings.** `To` ends a date range in one tag and names the reader of a memo in another. A language
that needs two words for it adds a second message with a `<comment>` that names the place: `<tag>` for a tag's label,
`<tag>/<attribute>` for an attribute's and `<tag>/<attribute>/<option>` for an option's. It wins there; the message
without a comment is used everywhere else.

```xml
<message>
    <source>To</source>
    <comment>memo_header/to</comment>
    <translation>An</translation>
</message>
```

**Their catalogue is separate.** The translations live in `share/translations-customtags/<locale>/translation.ts`, one
file per administration language (the same locale codes as `share/translations/`), never in the administration's
catalogue `share/translations/<locale>/translation.ts`: a library of tens of thousands of tags would make that catalogue
ten times larger, and `ezlupdate` would mark the strings obsolete because no template holds them. An extension ships
its own tags' translations in `extension/<ext>/translations-customtags/<locale>/translation.ts` (read when the extension
is in `site.ini [RegionalSettings] TranslationExtensions[]`). `expCustomTagTranslations` reads the catalogue of the
current locale only where a tag is offered or rendered, compiles it into a PHP array below
`var/cache/customtags/translations/` (rebuilt when a catalogue file changes), and falls back to the regular catalogues,
so a translation a site keeps there still works.

**The texts of the templates are in the same catalogue.** A text a tag's template writes itself uses the context
`design/standard/content/datatype/customtag`:

```smarty
{'Choose a plan'|i18n( 'design/standard/content/datatype/customtag' )}
{'%1 left in stock'|i18n( 'design/standard/content/datatype/customtag', , array( $customtag.attr.count ) )}
```

The `i18n` operator and `ezpI18n::tr()` look such a text up in this order, in every output (web, e-mail, print, API):

1. the tag catalogue of the current locale: the kernel's, then the extensions', whose text wins. A locale without a
   tag catalogue follows the translation fallbacks (`i18n.ini [TranslationSettings]`), as the administration does;
2. the regular catalogues (`share/translations/`, an extension's `translations/`);
3. the English text of the template.

Only literal texts are collected: write the text and the context in single quotes, not in variables. The texts never
belong in `share/translations/`: a test fails when one is there, because each would make every language of the
administration incomplete. A text needs English (`eng-US`, `untranslated`) and German (`ger-DE`) in the tag catalogue
before it is merged; the other languages may follow, and show the English text until then.

The names of options without an `AttributeOptionLabel[]` are translated in 101 languages; in the other 54, among them
Upper Sorbian, Yoruba, Zulu and Tibetan, they stay in English apart from service and format names, and a translation by
someone who speaks the language is welcome as a pull request (the worklists of `export` below are the start).

**Adding the translations of new tags.** `exp:customtag:strings` collects every string of the library tags from
`content.ini` and every text of their templates, each with its context; `exp:i18n:draft` translates them into every catalogue and checks each translation with the rules of
the shipped catalogues:

```bash
./console exp:customtag:strings --family=media --output=var/tmp/customtags/media.json
./console exp:i18n:draft translate -s admin --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags
./console exp:i18n:draft status --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags --check
```

- The input file (`var/tmp/customtags/<family>.json`) is generated from `content.ini` and the templates for each
  run and never committed; they are the source of truth.
- The catalogues (`share/translations-customtags/*/translation.ts`) are committed with the tags in the same pull
  request, English and German at least: `status --check --locale=eng-US,ger-DE` must exit 0 before it is pushed.
- Without a machine engine, `export --out=var/tmp/customtags/drafts` writes worklists for translators, and `import`
  reads them back after the same checks.

Compiled templates hold their translated texts: after a change of a catalogue, clear the template cache too
(`php bin/php/ezcache.php --clear-tag=template --allow-root-user`).

## 10. A complete example

```ini
[CustomTagSettings]
AvailableCustomTags[]=price_table

[price_table]
Label=Price table
Description=A table of plans with their prices and a call to action.
Family=commerce
Since=6.0.15
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=currency
CustomAttributes[]=highlight
CustomAttributes[]=url
AttributeType[title]=text
AttributeMax[title]=120
AttributeType[currency]=select
AttributeOptions[currency]=eur;usd;gbp;chf
AttributeDefault[currency]=eur
AttributeType[highlight]=number
AttributeMin[highlight]=1
AttributeMax[highlight]=6
AttributeType[url]=url
Contains=block
SchemaType=Offer
SchemaProperty[]
SchemaProperty[name]=title
SchemaProperty[url]=url
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

`ezxmltags/price_table.tpl`:

```smarty
<section class="exp-tag exp-tag-price-table" data-exp-tag="price_table"{if $customtag.attr.title} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title}<h3 id="{$customtag.id}" class="exp-tag-price-table__title">{$customtag.attr.title}</h3>{/if}
{$content}
{if $customtag.attr.url}<p><a class="exp-tag-price-table__action" href="{$customtag.attr.url}">{'Choose a plan'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
```

## 11. Checks a tag must pass

- The section compiles (`expCustomTagRegistry::fromBlocks()` gives `isLibrary() === true`) and every attribute's
  default passes its own `validate()`.
- The tag renders with its defaults and with hostile values (`<script>`, `"`, `javascript:`) in web and in every
  output of `Outputs[]` (and e-mail when it is interactive) through `eZXHTMLXMLOutput`, with no unescaped value.
- The kernel's generated render test covers every library tag of `settings/content.ini`:
  `tests/tests/kernel/classes/customtags/expCustomTagLibraryRenderTest.php`.
- The input checks of §13 hold: a missing required value, a value of the wrong type and an unknown attribute are
  refused for a new tag, and a stored tag is kept unchanged.
- Its family's gallery page passes axe-core's WCAG 2.2 AA rules in light and dark mode, its `Label`, `Description`
  and `AttributeLabel[]` are translated in every required locale, and the library still passes the 45,000-tag smoke
  test. CI runs all of it in its own workflow, for the changed families on a pull request and for the whole library
  every night: see [The custom tag library in CI](../features/6.0/custom-tag-library-ci.md).

## 12. The stored form (ezxml)

Rich text (the `ezxmltext` datatype) stores a custom tag as a `<custom>` element. Its name is in `name`; its
attributes are in the namespace `http://ez.no/namespaces/ezpublish3/custom/` with the prefix `custom:`. `align` and
`class` are attributes of the element itself, without the prefix. The root element declares the namespace:

```xml
<?xml version="1.0" encoding="utf-8"?>
<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">
  <paragraph><custom name="callout" custom:variant="warning" custom:title="Before you start"><paragraph>Back up the database first.</paragraph></custom></paragraph>
</section>
```

- **Block tag** (no `IsInline`): the element stands in a paragraph of its own and holds paragraphs, lists, tables
  and other block tags.
- **Inline tag** (`IsInline[<id>]=true`): the element stands inside a paragraph, around text:
  `<paragraph>H<custom name="sub">2</custom>O</paragraph>`.
- **Nested tags**: a block tag holds another custom tag inside its own paragraph:

  ```xml
  <paragraph><custom name="collapsible_section" custom:title="Details"><paragraph><custom name="callout" custom:variant="tip"><paragraph>Use the search.</paragraph></custom></paragraph></custom></paragraph>
  ```

- **Aliases**: a stored old id stays as it is; it renders through its library tag, with its old attribute names
  (`AttributeAliases[]`). `<custom name="Ausklappbarer_Textabschnitt" custom:Name="Öffnungszeiten">` renders as
  `collapsible_section` with the title "Öffnungszeiten". The API gives `name` (stored) and `tag` (canonical).
  An alias matches exactly, case included; a site that defines the old id itself keeps its own tag.
- **Stored content is never rewritten.** Reading a text changes nothing. Saving it again keeps every library tag it
  already held unchanged, with every attribute, even one the definition no longer lists, even a trusted tag saved by
  an editor without `customtag/trusted`, even a tag no longer offered. Only new or changed tags are checked.

## 13. Typing a tag by hand

The simplified XML input takes rich text as typed XML: in imports and packages, the REST and GraphQL content
APIs, `exp:content` scripts and `eZContentObjectAttribute::fromString()`. Write the attributes **without** the
`custom:` prefix; the input parser checks them against the definition and stores them with the prefix:

```xml
<custom name="callout" variant="warning" title="Before you start"><paragraph>Back up the database first.</paragraph></custom>
```

is stored as

```xml
<paragraph><custom name="callout" custom:title="Before you start" custom:variant="warning"><paragraph>Back up the database first.</paragraph></custom></paragraph>
```

Values are XML text: write `&` as `&amp;`, `<` as `&lt;` and `"` as `&quot;` (`title="Fish &amp; &lt;chips&gt;"`).
The templates escape every value again when they print it. A DOCTYPE or an entity in the input is never expanded.

What a new or changed tag is refused for, with the message (the position is the element's path in the text):

| Input | Message |
| --- | --- |
| `<custom name="callout" variant="purple">` | `Custom tag 'callout' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: info, tip, warning, danger, success.` |
| `<custom name="video_player" url="https://youtu.be/dQw4w9WgXcQ">` | `Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'title' is required.` |
| `url="javascript:alert(1)"` | `... The attribute 'url' is not an allowed address.` |
| `start="ten"` | `... The attribute 'start' must be a number.` |
| `open="maybe"` | `... The attribute 'open' must be true or false.` |
| a title of 130 characters (`AttributeMax=120`) | `... The attribute 'title' must be at most 120 characters long.` |
| `colour="red"` (not an attribute of the tag) | `Attribute 'custom:colour' is not allowed in <custom> element.` |
| a custom tag inside a tag whose `AllowedChildren[]` does not list it | `Custom tag 'callout' at /section/paragraph[1]/custom[1] may not contain 'custom:video_player'.` |
| a `Trusted=true` tag without `customtag/trusted` | `Custom tag 'raw_box' at /section/paragraph[1]/custom[1] may only be used with the permission for trusted custom tags.` |
| a library tag not offered to the editor (siteaccess, class attribute, role) | `Custom tag 'callout' at /section/paragraph[1]/custom[1] is not offered here.` |
| a tag the site does not define | `Custom tag 'no_such_tag' is not allowed.` |

Tags that are not library tags (no `Label`) are taken exactly as before 6.0.15, with the same messages.

## 14. Inserting a tag with the online editor

In the online editor (ezoe on TinyMCE 3 or TinyMCE 8, and exp_oe_tiptap), with the
[custom tag catalog](../features/6.0/custom-tag-editors.md) (`ezoe.ini [EditorSettings] CustomTagCatalog=enabled`, the
default):

1. Place the cursor where the tag goes; for an inline tag, select the text it wraps.
2. Choose the **custom tag** button of the toolbar (or type `/` at the start of an empty paragraph). The catalog lists
   the tags offered here (siteaccess, class attribute, role, section and subtree), by family, with favorites, the tags
   used last and a live preview; search, then choose one.
3. The form shows one widget per attribute, from its type:

   | Attribute type | Widget |
   | --- | --- |
   | `text` | text field with the maximum length |
   | `textarea`, `html` | text area |
   | `number` | number field with the minimum and maximum |
   | `url` | address field, checked against the allowed schemes |
   | `select` | drop-down list of the options, labeled by `AttributeOptionLabel[]` (else the value in words) |
   | `color` | swatches of `ColorTokens[]` |
   | `boolean` | checkbox |
   | `date` | date field with the minimum and maximum |
   | `node`, `image` | search by name or node id, results with thumbnail, class and path, and a card of the chosen node |

   A required attribute is marked and must be filled before **Insert**; the default is filled in, `AttributeHelp[]`
   shows below the field, and the preview follows every change.
4. Choose **Insert**. The editor sends the tag as `<div type="custom" class="ezoeItemCustomTag callout"
   customattributes="variant|warningattribute_separationtitle|Before you start">`; saving stores it in the form of
   §12, after the checks of §13.

To change a tag, double-click it (or place the cursor in it and choose the button again): the form opens with its
values; choose **Update**. A stored alias opens as its library tag, with the old attribute names mapped to the new
fields; attributes the tag does not declare are kept. A tag that is no longer offered for new content still opens where
it already is. Inside a custom tag, slash insert offers only the tags its `Contains=` and `AllowedChildren[]` allow.

With `CustomTagCatalog=disabled`, and whenever the catalog cannot be loaded, the classic dialog opens: a list of the
tags, one field per attribute (text, number, link, drop-down list, checkbox, an id field for `node` and `image`) and
**OK**.

## 15. Documenting a tag

Every tag page has these sections, in this order; `expCustomTagScaffold::docPage()` (used by the console scaffold and
the RAD wizard) writes them for a new tag as `doc/customtags/<id>.md`:

1. **What it is**: the label, the family, inline or block, and one paragraph.
2. **Definition**: the `content.ini` section.
3. **Stored form (ezxml)**: a stored example with every attribute, and a nested or inline example where it applies.
4. **Typing it by hand**: the simplified XML input, and the message of an invalid value.
5. **Inserting it with the online editor**: the steps, the dialog fields of its attributes, and a screenshot of the
   dialog (`images/<id>-dialog.png`, 1440 px wide, light mode).
6. **Outputs**: the HTML of web, e-mail and print, and the API structure (`customTags`).

## 16. Exponential Platform

Exponential Platform has a separate custom tag library with its own definitions
(`se7enxweb/exponential-platform-custom-tags-bundle`). `./console exp:customtag:export` writes the definitions of this
reference as a manifest (`share/customtags/manifest.json` for the kernel's own tags), from which the Platform side
drafts its entries, and `./console exp:customtag:parity` compares the two libraries. Keys, type mapping and the
release order: [Custom tags on Exponential Platform](../guides/custom-tags-platform-library.md).

## 17. The kernel's tag families

Each family of the kernel library has a page of its own with every tag, its attributes and an example:

- [Data and content](custom-tags/data/README.md) (`Family=data`): charts and tables from typed data or from an external
  source (`[CustomTagDataSettings]`, `fetch( 'customtag', 'data' )`), figures and progress, structured content with
  schema.org, dates and times, and lists of the site's own content.
