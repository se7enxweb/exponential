# Custom tags: the developer guide

This guide is for site and extension developers who define custom tags of rich text, change the kernel's tags for a
site, or build tags on the kernel's custom tag library (Exponential 6.0.15 and later). What the library is and what it
offers editors is on the [feature page](../features/6.0/custom-tag-library.md).

A tag in stored rich text, typed by hand and inserted with the online editor:
[the stored form](../reference/custom-tag-definition.md#12-the-stored-form-ezxml),
[typing a tag by hand](../reference/custom-tag-definition.md#13-typing-a-tag-by-hand) (with every input message) and
[the online editor](../reference/custom-tag-definition.md#14-inserting-a-tag-with-the-online-editor). The three tags
of 6.0.15 show all of it on [their pages](../customtags/README.md).

## A tag in two minutes

A custom tag is a name in `AvailableCustomTags[]` of `content.ini` and a section with the same name. A section with a
`Label` is a **library tag**: its attributes are typed, its values are validated and escaped, and it has a template
for every output. An extension adds one in its `settings/content.ini.append.php`:

```ini
[CustomTagSettings]
# add to the list; a bare AvailableCustomTags[] would remove every other tag
AvailableCustomTags[]=promo_box

[promo_box]
Label=Promo box
Description=A highlighted offer with a title and a tone.
Family=commerce
Since=1.0.0
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=tone
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeType[tone]=select
AttributeOptions[tone]=calm;loud
AttributeDefault[tone]=calm
Contains=block
SearchText[]
SearchText[]=title
```

and its template `design/<design>/templates/content/datatype/view/ezxmltags/promo_box.tpl`:

```smarty
<aside class="exp-tag exp-tag-promo exp-tag-promo--{$customtag.attr.tone}" data-exp-tag="promo_box">
  <p class="exp-tag-promo__title">{$customtag.attr.title}</p>
  {$content}
</aside>{$customtag.assets}
```

Clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini`; it clears the compiled tag cache too) and the tag is
in the online editor, with a required text field and a list.

The fastest way to write all of it is the content extension wizard (Setup, RAD, Content extension) with one line
per tag:

```
promo_box: title:text!, tone:select=calm|loud, family=commerce, label=Promo box, search=title, default=true
```

The line syntax: `id: attribute[:type][!][=a|b, =min..max or =default], ...` and the words and keys `inline`,
`interactive`, `trusted`, `label=`, `family=`, `contains=`, `alias=a|b`, `consent=`, `schema=`, `search=a|b`,
`outputs=email|print|feed|api` and `default=true`. The wizard and the console scaffold use the same generator
(`expCustomTagScaffold`), so both write the same settings and templates.

## The keys of a tag section

| Key | Meaning |
| --- | --- |
| `Label`, `Description` | What the editor shows. A section with a Label is a library tag; without one the tag works exactly as before 6.0.15. |
| `Family`, `Since`, `Icon` | The catalogue: the family (layout, media, data, commerce ...), the version that added the tag, an icon name. |
| `InDefaultSet=true` | In the curated default set a site offers with `LibraryTagSet=default`. |
| `CustomAttributes[]` | The attributes, as always. |
| `AttributeType[<a>]` | `text`, `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date` or `html`. Default `text`. |
| `AttributeRequired[<a>]=true` | The value is required (unless a default fills it). |
| `AttributeDefault[<a>]` | The default (also `CustomAttributesDefaults[<a>]`, the key the online editor already reads). |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | The range of a number, the length of a text, the earliest and latest date (YYYY-MM-DD). |
| `AttributeOptions[<a>]=a;b` | The values of a select. |
| `AttributeValidation[<a>]` | A regular expression a text or url value must match. |
| `AttributeSchemes[<a>]=https;mailto` | The URL schemes this attribute accepts (default: `SafeUrlSchemes[]`). |
| `AttributeLabel[<a>]` | The field label in the editor. |
| `Contains` | `any` (default), `block`, `inline`, `text` or `none`. |
| `AllowedChildren[]` | The only custom tags it may hold (by name). |
| `Aliases[]` | Old ids that render through this tag (see below). |
| `AttributeAliases[<old>]=<new>` | Old attribute names of stored content. |
| `Trusted=true` | The tag may write raw HTML (`html` attributes); storing it needs `customtag/trusted`. |
| `Interactive=true`, `JavaScript[]`, `StyleSheets[]` | A tag that needs a script; the files below `javascript/` and `stylesheets/` of a design. |
| `Consent=<kind>` | Third-party content behind the consent facade (`video` is built in). |
| `SchemaType`, `SchemaProperty[<property>]` | schema.org JSON-LD: a property from an attribute name, `@content` (the text), `@link` or `@frame` (the consent facade's addresses). |
| `SearchText[]` | Attributes whose values the search index gets. |
| `Outputs[]` | The outputs with a template of their own: `email`, `print`, `feed`, `api`. |

## The template: `$customtag`

A library tag's template gets `$content` (the rendered inside, as always) and `$customtag`:

| Variable | Content |
| --- | --- |
| `$customtag.attr.<a>` | The value, **escaped for HTML** and ready to print, also in an attribute. An invalid stored value shows as the default. A url is empty unless its scheme is allowed. |
| `$customtag.value.<a>` | The typed value: a number, a boolean, `hash( iso, timestamp )` for a date. Escape it yourself (`|wash`) when you print it. |
| `$customtag.errors` | What is wrong with the stored values, in words. |
| `$customtag.id` | A unique id on the page (`exp-tag-<tag>-<n>`), for `aria-labelledby`. |
| `$customtag.label`, `.family`, `.tag`, `.alias` | The definition; `alias` is true when the stored name was an alias. |
| `$customtag.context` | `web`, `email`, `print`, `feed` or `api`. |
| `$customtag.assets` | The style sheet and script links (web only, once per text). Print it at the end. |
| `$customtag.jsonld` | The schema.org JSON-LD block (web only). |
| `$customtag.consent` | The consent facade: `provider`, `provider_name`, `frame`, `link`, escaped; false when there is none. |

The variables a custom tag template always had (each stored attribute under its own name, such as `$title`, and
`$align`) are still set, unescaped as before, so a template written before 6.0.15 keeps working when its section
gets a Label. Move it to `$customtag.attr` to have the values escaped and validated.

Never print `$customtag.value` without `|wash`. Raw HTML reaches a template only through an `html` attribute of a
`Trusted=true` tag, and only users with `customtag/trusted` can store it.

## Outputs and the shared base templates

The output context picks the template:

1. `<context>/<tag>.tpl` when the tag lists the context in `Outputs[]` (for example `email/promo_box.tpl`);
2. else, for an interactive tag in a static context (e-mail, print), the shared `customtag/fallback.tpl`;
3. else `<tag>.tpl`.

The shared base templates live in `design/standard/templates/content/datatype/view/ezxmltags/customtag/`:

- `consent.tpl`: the consent facade of a third-party tag: a placeholder with a notice, a button the script shows, a
  link that works without JavaScript, the caption, the assets and the JSON-LD. A tag's own template is one line:
  `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`.
- `fallback.tpl`: the static form of an interactive tag: a link to the content (or its title) and the text.

A design that has a template with the same path replaces the standard one for every tag that uses it.

The context comes from `[CustomTagSettings] OutputContext` (per siteaccess: `email` in the newsletter siteaccess,
`feed` where feeds render rich text) or from code that renders for another reader:

```php
$html = expCustomTagContext::run( 'email', function () use ( $attribute ) {
    return $attribute->content()->attribute( 'output' )->attribute( 'output_text' );
} );
```

The PDF export renders with `print`; the REST and GraphQL HTML with `api`.

## Scripts and style sheets

An interactive tag names its script in `JavaScript[]` (`customtags/<tag>.js` below `javascript/` of a design). It is
linked as `<script type="module">` through the ezjscore packer only where the tag renders, once per text; e-mail,
print, feeds and the APIs never get it. Write it in plain JavaScript, no jQuery, and let it find its tags by
`data-exp-tag`:

```js
document.querySelectorAll( '[data-exp-tag="promo_box"]' ).forEach( function ( element ) {
    // enhance; the tag must still read well without this
} );
```

The shared style sheet `customtags.css` (`SharedStyleSheets[]`) holds the sample tags' styles. Style a tag with the
design's tokens: `--exp-tag-*` falls back to `--exp-color-*`, and dark mode follows `prefers-color-scheme` and
`html[data-theme="dark"]`. No `<style>` block and no `style=""` in tag templates.

## Third-party content: the consent facade

A tag with `Consent=video` renders a placeholder; the page loads nothing from the provider until the reader clicks
the button, and then only an `https` frame on a host of `ConsentFrameHosts[]` (default `www.youtube-nocookie.com`
and `player.vimeo.com`). YouTube addresses become the youtube-nocookie player, Vimeo the player with `dnt=1`.

A new kind is a class implementing `expCustomTagConsentHandler`:

```php
class myMapConsent implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        // from the tag's typed values: null when the address is not one of yours
        return array( 'kind' => 'map', 'provider' => 'osm', 'provider_name' => 'OpenStreetMap',
                      'frame' => 'https://www.openstreetmap.org/export/embed.html?...', 'link' => 'https://www.openstreetmap.org/...' );
    }
}
```

```ini
[CustomTagSettings]
ConsentHandlers[map]=myMapConsent
ConsentFrameHosts[]=www.openstreetmap.org
```

## English ids and aliases

New tags have English ids (`collapsible_section`); labels are translated. A tag that replaces an old one (a German id
of the cjw Jumper extension, a tag of an earlier project) lists the old id in `Aliases[]` and maps old attribute
names with `AttributeAliases[]`. Stored content keeps its old name: it renders through the new tag and is never
rewritten. If a site still defines the old id itself, its own tag wins and the alias is ignored.

## Changing a kernel tag for a site

- **Template**: put `ezxmltags/<tag>.tpl` (or `email/<tag>.tpl`) in a design of the site or an extension. The usual
  design fallback picks it first.
- **Settings**: override keys of the section in a siteaccess or extension `content.ini.append.php`, for example
  `AttributeOptions[variant]=info;warning` or `InDefaultSet=false`.
- **Switch tags on and off**: `LibraryTagSet`, `EnabledLibraryTags[]`, `DisabledLibraryTags[]` and
  `ClassAttributeLibraryTags[<class>/<attribute>]` per siteaccess; `LibraryRolePolicy=enabled` with role policies
  `customtag/use` (limited by tag) for editors. Setup > Custom tags writes the same settings from the admin
  ([Setup > Custom tags](../features/6.0/custom-tag-admin.md)).
- **Presets**: a variant of a tag is a preset, a section `[CustomTagPreset_<id>]` with `Tag=`, `Label=` and
  `AttributeValues[<attribute>]=<value>`; `expCustomTagPresets::forTag( $tag )` returns the usable ones. Extending a
  tag by another follows in a later release.

## Data for the APIs and the search index

- REST (`RichText.customTags`) and GraphQL (`RichText.customTags`) give every custom tag of a field as data: the
  stored name, the tag it stands for, `library`, `inline`, typed `attributes` (name, type, value as a string),
  `errors`, `text` and nested `children`, next to the HTML.
- PHP: `expCustomTagRegistry::instance()->structure( $xml )` (typed values) and `->searchText( $xml )`.
- The search index gets the `SearchText[]` attributes of each tag besides the text.

## The registry in PHP

```php
$registry = expCustomTagRegistry::instance();          // the compiled cache of content.ini
$definition = $registry->resolve( 'Ausklappbarer_Textabschnitt' ); // follows an alias
$definition->isLibrary();                               // true for a section with a Label
$definition->attribute( 'title' )->validate( $value );  // null, or what is wrong in words
$registry->offeredLibraryTags();                        // what editors get for new content
$registry->isOffered( 'callout', 'article/body', $user, expCustomTagRegistry::contextOf( $object ) );
```

`customtag/use` and `customtag/trusted` take the limitations Tag, Section and Subtree. Section and Subtree are those of
the content being edited (`contextOf()` gives its section and location paths); a policy limited by them grants
nothing where the content is not known.

The cache is compiled when a settings file changes and lives below `var/cache/customtags/`. It is cleared with the
INI cache and alone with `php bin/php/ezcache.php --clear-id=customtags`. A test can build a registry from an array
with `expCustomTagRegistry::fromBlocks()`.

## Attribute types and data providers of extensions

An extension adds an attribute type with a class implementing `expCustomTagAttributeType` and a line
`[CustomTagSettings] AttributeTypeHandlers[<type>]=<class>`; a tag then writes `AttributeType[<a>]=<type>`. The class
has five static methods, each given the `expCustomTagAttribute`: `validate()` (null or what is wrong, in words),
`normalize()` (the typed value for templates), `canonical()` (the form a new value is stored in), `printable()` (the
escaped value of `$customtag.attr`) and `editorType()` (the dialog field: `text`, `number`, `link`, `select`,
`checkbox` or `int`). The built-in types cannot be replaced.

`DataProvider=<class>` in a tag section names a class implementing `expCustomTagDataProvider`; its static
`provide( $definition, $values, $context )` returns plain data, given to the template as `$customtag.data`. It fetches
only what the current user may read and never returns markup; the result is cached with the rendered text, so it must
not depend on the request beyond the user's rights.

### A table of contents of the text's headings

The kernel's data provider `expCustomTagHeadings` gives a tag the headings of the text it stands in, on the server, so
a table of contents works in every output (web, e-mail, print and PDF, the HTML of the APIs) and without JavaScript:

```ini
[page_contents]
Label=Contents
CustomAttributes[]
CustomAttributes[]=depth
AttributeType[depth]=select
AttributeOptions[depth]=two;three;four
AttributeDefault[depth]=three
DataProvider=expCustomTagHeadings
Contains=none
```

```smarty
{if $customtag.data.count}<nav class="exp-tag exp-tag-page-contents" data-exp-tag="page_contents" aria-labelledby="{$customtag.id}"><p id="{$customtag.id}">{$customtag.label}</p>{$customtag.data.list}</nav>{/if}
```

- `$customtag.data.headings` lists `level`, `text`, `anchor` and `number` of each heading down to `depth` (a number of
  heading levels, or `two` = the top headings, `three`, `four`); `$customtag.data.list` is the nested `<ol>`, escaped;
  `$customtag.data.count` is 0 when the text has no headings, and the template then prints nothing.
- Each link goes to the anchor the output gives every heading (`id="eztoc<attribute id>_<number>"`, from
  `header.tpl`), so the links work with the page anchors filter on or off; there is no second rule for ids.
- Headings inside the tag itself are left out. Stored, the tag is
  `<paragraph><custom name="page_contents" custom:depth="three"></custom></paragraph>`.

## Safety rules

- **Escaped by default.** `$customtag.attr` is escaped for HTML; `$customtag.value` goes through `|wash`. Raw HTML only
  from `html` attributes of a `Trusted=true` tag, stored by a user with `customtag/trusted`.
- **Stored content is kept.** Saving a text keeps every library tag it already held unchanged, with unknown attributes,
  even a trusted tag saved by an editor without the permission, and even a tag no longer offered. The checks apply to
  new or changed tags only, so no save can lose content.
- **Canonical values.** New values are stored as `true`/`false`, plain decimals and `YYYY-MM-DD`; old forms are read.
- **URLs.** A `url` attribute accepts the schemes of `AttributeSchemes[]` or `SafeUrlSchemes[]` (compared without case:
  `HTTPS:` is `https:`) and relative addresses starting with `/`, `#`, `?` or a path; never `javascript:`, `data:`,
  `vbscript:`, a protocol-relative `//host` or control characters. The consent facade loads frames only from
  `ConsentFrameHosts[]`.
- **Aliases** match exactly, case included: `ausklappbarer_textabschnitt` is not `Ausklappbarer_Textabschnitt`.
- **Relations.** `node` and `image` attributes add embed relations to the object, so the relation list and the
  "used by" lists know about them.
- **XML.** Stored texts are read with `LIBXML_NONET`; a text with a DOCTYPE is not read for the save checks, and no
  entity is ever expanded (no XXE).
- **Editor.** The online editor's plugin escapes tag names, and a value reaches a style only when it matches a strict
  pattern (digits, letters, `.`, `%`, `#`, `-`, space, at most 40 characters).
- **Reserved names.** `align` and `class` belong to the element; a tag never declares them as typed attributes.

## Translating a tag

The label, description and attribute and option labels of a tag are translated in a catalogue of their own,
`share/translations-customtags/<locale>/translation.ts` (an extension: `translations-customtags/` beside its
`translations/`), context `content/customtags`. Collect the strings with `./console exp:customtag:strings
--output=var/tmp/customtags/<family>.json` and translate them with `./console exp:i18n:draft translate -s admin
--input=... --catalogue=share/translations-customtags`; the details are in the
[reference](../reference/custom-tag-definition.md#9-translations). In PHP: `$definition->translatedLabel()`,
`$attribute->translatedLabel()`, `$attribute->optionLabel( $value )`, `expCustomTagTranslations::tr( $source )`.

## Finding what content uses

`./console exp:customtag:scan --siteaccess=<site>` reads every current rich text and lists each custom tag: its
occurrences, the objects holding it, the attributes seen with up to three sample values and a guessed type, and its
status (`listed`, `library`, `alias`, `unknown`). `--unknown` lists only tags the site does not define and exits 1
when there are any, for CI; `--json` prints the report as JSON. In PHP: `expCustomTagScanner`.

## Testing a tag

- DB-less PHPUnit tests: build a registry with `fromBlocks()`, check `validate()` and `normalize()` of each
  attribute, and render the tag through `eZXHTMLXMLOutput` with `expCustomTagContext::run()` for each output (the
  kernel's own tests in `tests/tests/kernel/classes/customtags/` show how).
- Check the web template in light and dark mode, at 200% zoom, with the keyboard, and with JavaScript switched off.

## See also

- [Custom tag definition reference](../reference/custom-tag-definition.md)
- [The custom tags, one page each](../customtags/README.md)
- [The custom tag library](../features/6.0/custom-tag-library.md)
- [Upgrade notes: the custom tag library](../bc/6.0/custom-tag-library.md)
- [Templates for custom tags](../help/designers/templates/custom-tags-templates.md)
- [Tutorial: a custom tag by hand](../help/extension-development/part-3-extension-developer/tutorials/by-hand-custom-tag.md)
- [Custom tags on Exponential Platform: the Platform library and the kernel library](custom-tags-platform-library.md)
- [The custom tag gallery and roadmap](../features/6.0/custom-tag-gallery.md): every tag rendered live, and the planned tags

## Coming next

- A node picker with a preview for `node` and `image` attributes in the dialog, the admin4 editor's dialog, and custom
  tag support in the third editor (`exp_oe_tiptap`): the editor work of 6.0.15.
