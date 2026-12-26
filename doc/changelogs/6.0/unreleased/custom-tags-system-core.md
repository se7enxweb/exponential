## 2026-12-26: the custom tag library: typed custom tags with a template per output

### Added

- Added: the custom tag library of rich text. A custom tag whose `content.ini` section has a `Label` is a library tag:
  typed and validated attributes (text, textarea, number, url, color token, node, image, select, boolean, date, and
  html for trusted tags) with required, default, minimum, maximum and a pattern; nesting rules (`Contains`,
  `AllowedChildren[]`); English ids with `Aliases[]` and `AttributeAliases[]` for old ids, so stored content is never
  rewritten; a template per output (web, e-mail, print, feed, api) on shared base templates; schema.org JSON-LD and
  search index text; vanilla JavaScript modules linked through the ezjscore packer only where a tag renders; and a
  consent facade for third-party content (YouTube through youtube-nocookie, Vimeo with `dnt=1`). See
  [The custom tag library](../eng-us/features/6.0/custom-tag-library.md).
- Added: three sample tags, `collapsible_section` (which also renders the cjw Jumper tag `Ausklappbarer_Textabschnitt`
  where a site does not define it), `callout` and `video_player`, with the shared style sheet `customtags.css` in
  light and dark mode.
- Added: the tag registry `expCustomTagRegistry` with a compiled cache below `var/cache/customtags/` (cache item
  `customtags`): an index and shards of about a hundred tags, so a request reads only the tags it renders or offers.
  Measured with 45,000 tag sections: with OPcache 0.07 ms for the settings and 0.07 ms for a tag lookup per request.
- Added: which library tags editors are offered: a curated default set, `all` or `none`, more or fewer per
  siteaccess, a list per class attribute, and the policies `customtag/use` and `customtag/trusted` (module
  `customtag`, limitations Tag, Section and Subtree). Stored tags always render.
- Added: attribute types of extensions (`AttributeTypeHandlers[]`, interface `expCustomTagAttributeType`), data
  providers of tags (`DataProvider`, interface `expCustomTagDataProvider`, `$customtag.data`) and translated labels of
  select options (`AttributeOptionLabel[]`).
- Added: `exp:customtag:scan` lists the custom tags stored content uses, with their attributes, sample values and
  whether the site defines them; `--unknown` for CI.
- Added: the translation catalogue of library custom tags, `share/translations-customtags/<locale>/translation.ts` (and
  `translations-customtags/` of extensions), read by `expCustomTagTranslations` only where tags are offered or rendered,
  with a compiled cache; `exp:customtag:strings` writes the strings of the library tags as the input of
  `exp:i18n:draft`. The three new tags are translated into every administration language.
- Added: a documentation page for each new tag (stored ezxml, hand-typed input, the online editor's dialog, the output
  of every context); `exp:customtag:create` writes one for every new tag.
- Added: `RichText.customTags` in GraphQL and in the REST content API: every custom tag of a field as data with
  typed attributes, next to the HTML; the OpenAPI documents carry the schemas `RichTextCustomTag` and
  `RichTextCustomTagAttribute`.
- Added: the [custom tag definition reference](../eng-us/reference/custom-tag-definition.md), the developer guide [Custom tags](../eng-us/guides/custom-tags-developer.md) and the upgrade notes
  [The custom tag library](../eng-us/bc/6.0/custom-tag-library.md), in English and German.
- Added: `./console exp:customtag:export` writes the manifest of the custom tag library (JSON, byte-stable, translated
  labels with `--labels`, `--check` compares) and `share/customtags/manifest.json` carries the manifest of the kernel's
  own tags; `./console exp:customtag:parity` compares the library with the Exponential Platform custom tag library
  (`se7enxweb/exponential-platform-custom-tags-bundle`). Guide: [Custom tags on Exponential Platform](../eng-us/guides/custom-tags-platform-library.md),
  in English and German.

### Updated

- Updated: the existing custom tags (`factbox`, `quote`, `strike`, `sub`, `sup`, the online editor's `underline` and
  `pagebreak`) render byte for byte as before; the tests compare them with the output of 6.0.14.
- Updated: the rich text schema takes the attribute list of more than 1,000 custom tags from a compiled cache file;
  `Schema['custom']['customAttributes']` stays the full array it always was.
- Updated: the XML input checks library tags when content is stored: values that do not fit their types, required
  values, nesting rules, tags not offered and the permission for trusted tags are reported in words, with the
  position of the tag. Only new or changed tags are checked: saving a text again keeps every library tag it already
  held, with all its attributes, whoever saves it. New values are stored in a canonical form (`true`/`false`, plain
  decimals, `YYYY-MM-DD`), old forms are still read; `node` and `image` attributes add object relations.
- Updated: the online editor's custom tag plugin escapes tag names and lets only strictly formed values reach a
  style; its dialog reads the typed attributes of library tags.
