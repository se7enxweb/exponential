# Custom tag definition reference

The exact format of a library custom tag in Exponential 6.0.15: the `content.ini` keys, the values each accepts,
the templates and their variables. Write kernel tags and site tags against this page. The introduction is the
[developer guide](../guides/custom-tags-developer.md); what the library is, the
[feature page](../features/6.0/custom-tag-library.md).

## 1. Where a tag lives

| Part | Kernel tag | Site or extension tag |
| --- | --- | --- |
| Definition | `settings/content.ini`: the id in `[CustomTagSettings] AvailableCustomTags[]`, and a section `[<id>]` | `extension/<ext>/settings/content.ini.append.php` (global settings, read by every siteaccess) |
| Web template | `design/standard/templates/content/datatype/view/ezxmltags/<id>.tpl` | `extension/<ext>/design/<design>/templates/content/datatype/view/ezxmltags/<id>.tpl` |
| Output template | `.../ezxmltags/<output>/<id>.tpl`, output `email`, `print`, `feed` or `api` | the same below the extension's design |
| PDF template | `design/standard/templates/content/datatype/pdf/ezxmltags/<id>.tpl` (else `customtag/fallback.tpl`) | the same |
| Script | `design/standard/javascript/customtags/<id>.js` | `extension/<ext>/design/<design>/javascript/customtags/<id>.js` |
| Style sheet | the shared `design/standard/stylesheets/customtags.css`; a family file `customtags/<family>.css` when a family needs its own rules | `.../stylesheets/customtags/<name>.css` |

Never write a bare `AvailableCustomTags[]` (an empty value) in an `.append.php`: it removes every tag declared
before it.

## 2. Identifiers

- **Tag id**: `^[a-z][a-z0-9_]{1,63}$`, English, words joined by `_`, a noun for what the tag is (`price_table`,
  `video_player`, `collapsible_section`). Unique across the kernel; a site prefixes its own (`acme_offer`).
- **Attribute name**: `^[a-z][a-z0-9_]{0,63}$`, English (`title`, `url`, `start`, `variant`). Use the common names
  where they fit: `title`, `text`, `url`, `node`, `image`, `variant`, `size`, `align`, `start`, `date`, `label`.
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
| `LibraryRolePolicy` | `enabled`: editors need `customtag/use` (limitation Tag) | `disabled` |
| `OutputContext` | `web`, `email`, `print`, `feed`, `api` | `web` |
| `SafeUrlSchemes[]` | URL schemes a `url` attribute accepts | `https`, `http`, `mailto`, `tel` |
| `ColorTokens[]` | the values of a `color` attribute | `accent`, `neutral`, `info`, `success`, `warning`, `danger` |
| `SharedStyleSheets[]` | style sheets linked with any library tag on the web | `customtags.css` |
| `AssetPackLevel` | ezjscore packer level of tag assets | `2` |
| `ConsentHandlers[<kind>]` | class implementing `expCustomTagConsentHandler` | `video=expCustomTagConsentVideo` |
| `ConsentFrameHosts[]` | the only hosts a consent facade loads a frame from | `www.youtube-nocookie.com`, `player.vimeo.com` |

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
| `Icon` | an icon name of the admin icon set | no | |
| `InDefaultSet` | `true` | no | In the curated default set. |
| `Aliases[]` | old ids | no | Ignored when the site defines a tag with that id itself. |
| `AttributeAliases[<stored>]` | `<attribute>` | no | Maps an attribute name of stored content to the new one. |

### 4.2 Attributes

`CustomAttributes[]` lists the attributes (start with an empty `CustomAttributes[]` line). An attribute named only in
`AttributeType[]` is added too.

| Key | Value |
| --- | --- |
| `AttributeType[<a>]` | `text` (default), `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date`, `html` |
| `AttributeRequired[<a>]` | `true` |
| `AttributeDefault[<a>]` | a value valid for the type (`CustomAttributesDefaults[<a>]` is read too) |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | number: the range; text/textarea: the length in characters; date: `YYYY-MM-DD` |
| `AttributeOptions[<a>]` | select: `value;value;value` (lower case words) |
| `AttributeValidation[<a>]` | text/url: a PCRE pattern without delimiters, matched against the whole value |
| `AttributeSchemes[<a>]` | url: `https;mailto` (default `SafeUrlSchemes[]`) |
| `AttributeLabel[<a>]` | English field label (§9) |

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
| `date` | `YYYY-MM-DD` within min/max | `hash( iso, timestamp )` | the ISO date |
| `html` | any HTML (only stored by `customtag/trusted` users, and only in a `Trusted=true` tag) | string | raw in a trusted tag, escaped otherwise |

An invalid stored value renders as the default (or empty) and is listed in `$customtag.errors`; storing content
with an invalid value is refused with a message naming the tag and the attribute.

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
| `Consent` | a kind of `ConsentHandlers[]`: `video` | The tag renders the consent facade; add `JavaScript[]=customtags/exp-consent-facade.js`. |

### 4.5 Outputs, schema.org and search

| Key | Value |
| --- | --- |
| `Outputs[]` | the outputs that have their own template: `email`, `print`, `feed`, `api` |
| `SchemaType` | a schema.org type, `^[A-Z][A-Za-z]+$`: `VideoObject`, `Product`, `Event`, `FAQPage` ... |
| `SchemaProperty[<property>]` | the source: an attribute name, `@content` (the tag's text), `@link` or `@frame` (the consent facade's addresses) |
| `SearchText[]` | attributes whose values the search index gets besides the text |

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
| `$customtag.label`, `$customtag.family` | from the definition |
| `$customtag.context` | `web`, `email`, `print`, `feed`, `api` |
| `$customtag.attr.<a>` | escaped, printable values (§4.2) |
| `$customtag.value.<a>` | typed values; print with `|wash` |
| `$customtag.errors` | list of problems with the stored values |
| `$customtag.id` | `exp-tag-<id>-<n>`, unique in the text |
| `$customtag.assets` | style sheet and script links, web only, once per text: print it last |
| `$customtag.jsonld` | the `<script type="application/ld+json">` block, web only |
| `$customtag.consent` | `provider`, `provider_name`, `frame`, `link` (escaped), or false |
| `$customtag.interactive` | true for an interactive tag |
| each stored attribute by name, `$align` | as before 6.0.15, unescaped: do not use in library templates |

## 7. The shared base templates

| Template | Use |
| --- | --- |
| `ezxmltags/customtag/consent.tpl` | The consent facade. A consent tag's web template is `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`. |
| `ezxmltags/customtag/fallback.tpl` | The static form of an interactive tag (a link to the content or its title, then the text). |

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

`Label`, `Description` and `AttributeLabel[]` are English source strings. Their translations go into the
catalogues (`share/translations/<locale>/translation.ts`) in the context `content/customtags`, with the English
text as the source. Write them so a machine draft and a glossary check can translate them: short, literal, no
idioms.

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
