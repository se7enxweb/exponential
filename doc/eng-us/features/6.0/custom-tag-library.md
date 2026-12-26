# The custom tag library

Since Exponential 6.0.15 the kernel ships a custom tag library: custom tags of rich text (XML block) fields that are
defined in `content.ini` like every custom tag before them, with typed and validated attributes, nesting rules, a
template for every output (web, e-mail, print, feeds and the APIs), schema.org data, search text and, where a tag
needs it, a small JavaScript module and a privacy facade for third-party content. Added on 26 December 2026.

This page says what the library is and what it changes for editors, administrators and site developers. Defining,
overriding and extending tags is in the [developer guide](../../guides/custom-tags-developer.md); what an upgrade
changes is in the [upgrade notes](../../bc/6.0/custom-tag-library.md).

## Why it exists

Custom tags have been part of rich text for as long as the XML block field has existed: a fact box, a quote, a
strike-through. Each site wrote its own, as a list in `content.ini` and a template each. That works for a handful of
tags, but every site solved the same needs again (a collapsible section, a note, a video) and each tag was only as
good as its template: attributes were plain text, nothing checked a value before it reached the page, and an e-mail
or an API client received whatever the web template wrote.

The library keeps that model, the same settings file and the same stored XML, and adds what a tag needs to be
written once and used everywhere:

- **Typed attributes**: text, textarea, number, url, color token, node, image, select, boolean, date and (for trusted
  tags) html, each with required, default, minimum, maximum and a pattern.
- **Safe by default**: every value reaches the template escaped for HTML; a URL only with an allowed scheme
  (https, http, mailto, tel unless the site says otherwise); raw HTML only from a trusted tag, stored by a user whose
  role allows it.
- **Nesting rules**: a tag says what it may contain (any, block, inline, text or none, and a list of custom tags),
  and the editor reports a tag placed where it does not belong.
- **One template per output**: the web template, and where a tag needs it a static e-mail or print form, built on
  shared base templates so a tag's own template stays a few lines.
- **Data for machines**: schema.org JSON-LD next to the tag on the web, the attribute values the search index should
  know, and the tags as structured data in REST and GraphQL besides the HTML.
- **No script unless needed**: an interactive tag names a vanilla JavaScript module; it is linked through the
  ezjscore packer only on pages that show the tag, as a module, once per text. No jQuery.
- **Privacy first**: a tag that embeds third-party content (a YouTube or Vimeo video) shows a placeholder and a link,
  and loads the player only when the reader chooses to, from the provider's privacy-friendly address.

## What ships in 6.0.15

The system and three sample tags. More tags follow in families in later releases; each one is a section of
`content.ini` and a few short templates, so an update adds tags without changing anything else.

| Tag | What it is | Outputs |
| --- | --- | --- |
| `collapsible_section` | A section the reader opens and closes (`<details>`), with a title; open by default if set. Also renders content stored as `Ausklappbarer_Textabschnitt` (the cjw Jumper tag), with its `Name` attribute as the title. | web, e-mail (always open) |
| `callout` | A note set apart from the text: info, tip, warning, danger or success, with an optional title. | web |
| `video_player` | A YouTube or Vimeo video behind the consent facade, with a title, a start time and a caption; schema.org `VideoObject`. | web, e-mail and print as a link |

The existing kernel tags (`factbox`, `quote`, `strike`, `sub`, `sup`, the online editor's `underline` and
`pagebreak`) are not library tags and render exactly as before: the tests compare their output byte for byte with
the output of 6.0.14.

## For editors

The online editor offers the tags the site switched on, with a field per attribute that matches its type (a check box
for a boolean, a list for a select, a number field with its range). A value that does not fit is reported when the
content is stored, in words, and a stored value that no longer fits (after a definition changed) is shown as the
tag's default rather than breaking the page. A tag placed where its nesting rules do not allow it is reported the same
way.

## For administrators: which tags editors see

Every tag ships in the kernel; the site chooses which ones its editors are offered. The existing tags of
`AvailableCustomTags[]` are always offered as before. For library tags, `[CustomTagSettings]` in `content.ini` (per
siteaccess, as every setting) decides:

| Setting | Effect |
| --- | --- |
| `LibraryTagSet=default` | The curated default set: tags with `InDefaultSet=true`. `all` offers every library tag, `none` none. |
| `EnabledLibraryTags[]` | Adds tags to the set. |
| `DisabledLibraryTags[]` | Removes tags from it. |
| `ClassAttributeLibraryTags[<class>/<attribute>]=a;b` | Only these library tags in this field (for example only `callout` in `article/intro`). |
| `LibraryRolePolicy=enabled` | Editors also need the policy `customtag/use`, which can be limited to tags, sections and subtrees. |

A tag that is not offered still renders wherever content already uses it: switching a tag off never changes
published pages, and saving such content again keeps the tag. Trusted tags (raw HTML) additionally need the policy
`customtag/trusted` to be stored; an editor without it can still save content that already holds one.

`./console exp:customtag:scan --siteaccess=<site>` lists the custom tags the content uses: occurrences, objects,
attributes with sample values, and tags the site does not define.

## How a tag looks to editors and in stored content

An editor inserts a tag with the custom tag button of the online editor's toolbar: a dialog lists the tags offered
here and shows a field for each attribute (a drop-down list for a choice, a checkbox for yes or no, a number field
for a number). Double-clicking a tag opens the dialog again. Imports, the content APIs and scripts type it as XML:
`<custom name="callout" variant="warning" title="Before you start">…</custom>`. Stored, it is
`<custom name="callout" custom:variant="warning" custom:title="Before you start">`. Each tag's page shows all
three forms and its output: [the custom tags](../../customtags/README.md); the rules are in the
[definition reference](../../reference/custom-tag-definition.md#12-the-stored-form-ezxml).

The same settings are written from **Setup > Custom tags** (`customtag/catalog`, policy `customtag/manage`): browse
the tags by family, preview each one in the site's design in light and dark mode, switch it on or off per siteaccess,
class attribute or role, see which tags the content uses (`./console exp:customtag:scan`) and manage presets. See
[Setup > Custom tags](custom-tag-admin.md).

## Outputs

The same stored tag renders for different readers. The output context decides which template is used:

| Context | When | What a library tag gives |
| --- | --- | --- |
| `web` | Pages (the default) | The tag's template, its style sheets and scripts, schema.org JSON-LD. |
| `email` | Newsletters (`OutputContext=email` in the newsletter siteaccess) | `email/<tag>.tpl` if the tag has one, else its web template; an interactive tag a static fallback. No scripts, no style sheet links. |
| `print` | PDF exports | Static, like e-mail. |
| `feed` | RSS and JSON feeds (`OutputContext=feed`) | The web template without scripts and style sheet links. |
| `api` | REST and GraphQL HTML | The same; next to the HTML the APIs give `customTags`, the tags as data. |

## Performance

The kernel content.ini holds every library tag, and the goal is a library of tens of thousands. The tag definitions
are compiled once into a cache below `var/cache/customtags/` (cleared with the INI cache, or alone with
`php bin/php/ezcache.php --clear-id=customtags`): a small index (aliases, the offered set) and shards of about a
hundred tags each. A request reads the index and only the shards of the tags it renders or offers.

Measured with a synthetic `content.ini` of 45,000 library tag sections (24.7 MB) on PHP 8.5, no database involved:

| Step | Without OPcache | With OPcache |
| --- | --- | --- |
| First request after a settings change: parse content.ini, write the INI cache (30 MB) | 2.6 s, 924 MB peak | the same |
| Compile the tag cache (512 shards, 197 KB index, 175 KB per shard) | 3.2 s | the same |
| Each later request: load content.ini from the INI cache | 490 ms, 214 MB | 0.07 ms, 0 MB |
| Registry: index and the shard of one tag, an alias | 6 ms | 0.07 ms |
| Rich text schema | 0.6 ms | 0.03 ms |
| Prepare one tag for its template | 0.2 ms | 0.07 ms |
| Persistent worker (as Velocity), 5,000 requests over all tags | p50 57 ms (first reads) | p50 0.02 ms, p95 8.9 ms (first read of a shard) |

What this means: a library of that size needs OPcache (as every production site has), with
`opcache.memory_consumption` large enough for the INI cache (at least 256 MB for 45,000 tags), and a
`memory_limit` of 1 GB for the one request that parses the settings after a change (or a cache warm-up from the
console). With today's handful of tags nothing changes. The rich text schema reads the attributes of a custom tag
only when it is used once a site lists more than 1,000 tags, so its cost no longer grows with the library.

## Search, schema.org and accessibility

- **Search**: the text inside a tag is indexed as always; a tag's `SearchText[]` attributes (a title, a caption) are
  added to the field's index text.
- **schema.org**: `SchemaType` and `SchemaProperty[]` write a JSON-LD block next to the tag on the web (the sample
  video player writes a `VideoObject`).
- **Accessibility**: the sample templates use native elements (`<details>`, `<aside role="note">`, `<figure>`), keep
  the focus ring, respect `prefers-reduced-motion`, and the shared style sheet follows the design's tokens in light
  and dark mode.

## The RAD tools

The content extension wizard (Setup, RAD, Content extension) writes library tags: one line per tag such as
`callout: title:text!, variant:select=info|warning, family=layout`. It uses the same generator as the coming
`exp:customtag:create` console command, so both write the same settings and templates. The RAD catalogue lists every
extension point of the library (the tag definition, per-output templates, the shared base templates, aliases,
enabling, consent providers, schema.org mappings and scripts) and the survey (Setup, RAD survey) counts them.

## See also

- [The custom tag library in CI](custom-tag-library-ci.md): the sharded tests, the WCAG 2.2 AA check, the
  translation check and the 45,000-tag smoke test
- [Setup > Custom tags: catalog, live previews, switching, usage and presets](custom-tag-admin.md)
- [Custom tag definition reference](../../reference/custom-tag-definition.md)
- [The custom tags, one page each](../../customtags/README.md)
- [Custom tags: the developer guide](../../guides/custom-tags-developer.md)
- [Upgrade notes: the custom tag library](../../bc/6.0/custom-tag-library.md)
- [Templates for custom tags](../../help/designers/templates/custom-tags-templates.md)
- [Rich text for CMS developers](../../help/cms-developers/rich-text.md)
- [The custom tag gallery and roadmap](custom-tag-gallery.md): every tag rendered live, and the planned tags
