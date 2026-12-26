---
title: Custom tags templates
audience: designer, developer
category: templates
order: 640
summary: Custom tags in rich text (factbox, quote, strike, sub, sup and your own): declaring them in content.ini, inline or block, custom attributes, the template named after the tag, and keeping their markup accessible and CSP-safe.
keywords: custom tags, custom tag, CustomTagSettings, AvailableCustomTags, IsInline, CustomAttributes, factbox, quote, rich text custom, ezxmltags custom template
type: help
---
# Custom tags templates

This page is for designers who give editors extra building blocks inside rich text: a fact box, a quote, a call-out, a
formula. A **custom tag** is a named tag in the XML; it is rendered by a template named after it.

## Contents

1. [Declaring a custom tag](#declaring-a-custom-tag)
2. [Its template](#its-template)
3. [Custom attributes](#custom-attributes)
4. [Rules](#rules)
5. [Library tags: typed attributes and $customtag](#library-tags-typed-attributes-and-customtag)

## Declaring a custom tag

`settings/content.ini [CustomTagSettings]` lists the tags; the kernel ships `factbox`, `quote`, `strike`, `sub`, `sup`
(`strike`, `sub` and `sup` with `IsInline[...]=true`), and since 6.0.15 the library tags `collapsible_section`,
`callout` and `video_player`. Give your own tags a prefix (`exp_note` below) so they never collide with a kernel tag. A theme adds its own in its `content.ini.append.php`:

```ini
[CustomTagSettings]
AvailableCustomTags[]=exp_note
IsInline[exp_note]=false

[exp_note]
CustomAttributes[]
CustomAttributes[]=kind
```

Declare custom tags in settings that **every** siteaccess reads (the extension's global settings), not only the public
siteaccess: otherwise the administration's editor drops tags it does not know when content is saved. The starter theme
keeps its custom tags global for exactly this reason (its README).

## Its template

The output handler uses the tag's name as the template name (`initHandlerCustom` in
`kernel/classes/datatypes/ezxmltext/handlers/output/ezxhtmlxmloutput.php`; only plain names are allowed):

```tpl
{* design/mytheme/templates/content/datatype/view/ezxmltags/exp_note.tpl *}
<aside class="exp-note exp-note-{first_set( $kind, 'note' )|wash}">
    {$content}
</aside>
```

Provide the template in a design every siteaccess reaches (for example your extension's `design/standard`), so the
administration's preview can draw it too; the starter theme ships plain renderings of its tags in `design/standard/`.

## Custom attributes

Each name in `CustomAttributes[]` becomes a variable of the template (`$kind` above). Wash attribute values; they are
editor input. Give every attribute a sensible default with `first_set`.

## Rules

- Inline tags (`IsInline`) produce inline markup only (`<span>`, `<sub>`, `<s>`).
- No `style=""` built from attributes: map an attribute to a class instead.
- Semantic elements: `<aside>` for a fact box, `<blockquote>` for a quote, `<s>` for strike.

## Library tags: typed attributes and $customtag

Since Exponential 6.0.15 a tag section with a `Label` is a library tag. Its attributes have types
(`AttributeType[kind]=select`, `AttributeOptions[kind]=note;warning`), and its template gets `$customtag`: the values
already escaped in `$customtag.attr`, the typed values in `$customtag.value`, a unique `$customtag.id`, and
`$customtag.assets` with the tag's style sheet and script links. An `email/<tag>.tpl` next to the web template is used
in newsletters, and the shared base templates in `ezxmltags/customtag/` (the consent facade, the static fallback)
keep a tag's own template short:

```tpl
{* ezxmltags/exp_note.tpl of a library tag *}
<aside class="exp-tag exp-note exp-note--{$customtag.attr.kind}" data-exp-tag="exp_note">{$content}</aside>{$customtag.assets}
```

A tag without a `Label` works exactly as before. All keys, outputs and the consent facade:
[Custom tags: the developer guide](../../../guides/custom-tags-developer.md).

## Related pages

- [The custom tag library](../../../features/6.0/custom-tag-library.md)

- [Rich text templates](rich-text-templates.md)
- [Designs and siteaccesses](../theme-design/designs-and-siteaccesses.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
