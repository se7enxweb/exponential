---
title: anchors and anchor_id
audience: designer, developer
category: templates
order: 136
summary: The template operators anchors and anchor_id of page anchors: ids and # links for the headings of a fragment, an id from a text that is unique in the request, their parameters and options, the ids they reserve, use in cached templates, and when the page filter makes them unnecessary.
keywords: anchors, anchor_id, page anchors, heading id, section id, slug, # link, fragment, table of contents, expPageAnchorsOperator, PageAnchorSettings, ContainerIdPrefix
type: help
---
# anchors and anchor_id

This page is for designers who need page anchors in a template: `anchors` gives the headings of a piece of HTML ids
and `#` links, `anchor_id` makes an id from a text. Both are kernel operators of Exponential 6.0.15
(`kernel/common/exppageanchorsoperator.php`, class `expPageAnchorsOperator`).

Most sites do not need them: with `site.ini [PageAnchorSettings] PageAnchors=enabled` the page filter does the same
for the whole page, templates and rich text alike ([Page anchors](../../../guides/page-anchors.md)). The operators are
for a siteaccess that keeps the filter off, and for an id the filter cannot derive (a list item without a heading, a
block that needs a stable id).

## Contents

1. [anchors](#anchors)
2. [anchor_id](#anchor_id)
3. [Ids in one request](#ids-in-one-request)
4. [In cached templates](#in-cached-templates)
5. [Examples](#examples)

## anchors

```tpl
{$html|anchors}
{$html|anchors( hash( <option>, <value>, ... ) )}
```

| | |
|---|---|
| Input | a string of HTML (the output of a rich text field, a block); anything else is returned unchanged |
| Parameter | `options`: a hash, optional |
| Returns | the HTML with ids on its headings, sections and cards, and a `#` link after each heading |
| Settings | the siteaccess's `[PageAnchorSettings]`, then the options of the hash |
| Evaluated | when the template runs, also in compiled templates |

The options:

| Option | Default | Meaning |
|---|---|---|
| `levels` | `HeadingLevels` (`1..4`) | heading levels: `array( 2, 3 )` |
| `containers` | `ContainerSelectors` | selectors of sections and cards |
| `exclude` | `ExcludeSelectors` | nothing inside these is touched |
| `link_text` | `LinkText` (`#`) | the text of the link |
| `link_label` | `LinkLabel` | the label for screen readers |
| `toc` | `false()` | `true()`: an "On this page" list at the start of the fragment |
| `toc_levels` | `TocLevels` (`2`, `3`) | the levels the list shows |
| `toc_minimum` | `TocMinimum` (`4`) | the number of headings the list needs |
| `toc_title` | `TocTitle` | the title of the list |

The operator works on the fragment alone: it does not add the stylesheet and the script to the page. A siteaccess
with the filter off loads them itself (`design/standard/stylesheets/exp_anchors.css` and
`design/standard/javascript/exp_anchors.js`).

## anchor_id

```tpl
{$text|anchor_id}
{$text|anchor_id( <prefix> )}
```

| | |
|---|---|
| Input | a text (a node's name, a URL alias, a title) |
| Parameter | `prefix`: a string, optional; slugged and joined with a dash |
| Returns | the slug of the text, unique in the request: `hello-world`, then `hello-world-2` |

The slug is the one the filter uses: lower-case ASCII letters, digits and dashes, umlauts as `ae`, `oe`, `ue`, `ß` as
`ss`, other letters transliterated, `&` as `and`, at most 64 characters cut at a dash, `section` for a text of signs
only. `{'Über uns'|anchor_id( 'team' )}` gives `team-ueber-uns`.

## Ids in one request

`anchor_id` remembers every id it hands out during the request, and `anchors` records the ids of its fragment: a later
call never returns one of them. When the page filter runs afterwards, it sees every id on the page and never repeats
one either. Under Velocity the list is reset for each request.

## In cached templates

An id written inside a view cache or a `{cache-block}` is fixed in the cache: the next request replays it without
calling the operator. Within one cached piece that is fine; across pieces, two of them may have produced the same id
in different requests. Give `anchor_id` a text that is already unique on the page, such as the node's URL alias or
node id, or a prefix per list.

## Examples

A blog list whose lines can be linked (`/blog#post-hello-world`):

```tpl
{foreach $posts as $post}
  <article class="line-blog_post" id="{$post.url_alias|anchor_id( 'post' )}">
    <h2><a href={$post.url_alias|ezurl}>{$post.name|wash}</a></h2>
  </article>
{/foreach}
```

The same without a template change: `ContainerIdPrefix[.line-blog_post]=post` and the filter on.

The body of an article with ids and a list of its sections, on a siteaccess with the filter off:

```tpl
{$node.data_map.body.content.output.output_text|anchors( hash( 'levels', array( 2, 3 ), 'toc', true() ) )}
```

A link to a section of another page:

```tpl
<a href={concat( $node.url_alias, '#getting-started' )|ezurl}>Getting started</a>
```

## Related pages

- [Page anchors](../../../guides/page-anchors.md): the filter and every setting
- [Direct links to headings and sections](../../../features/6.0/page-anchors.md)
- [Operator reference](operator-reference.md)
- Generated reference: [anchors](../../../examples/template-operators/anchors.md),
  [anchor_id](../../../examples/template-operators/anchor_id.md)
