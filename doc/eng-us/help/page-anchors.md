---
title: Linking to a section of a page
audience: editor, designer, user
category: publishing
order: 62
summary: On a site with page anchors every heading and section has an address of its own (page#section): what visitors see, how to copy the link of a section, how to link to a section from rich text and from another page, and how to keep a link from breaking when a heading changes.
keywords: page anchors, anchor, section link, link to a heading, jump link, fragment, hash, #, deep link, on this page, table of contents, id, rich text link, PageAnchors
type: help
---
# Linking to a section of a page

On a site that has **page anchors** switched on, every heading and every section of a page has an address of its own:
the page's address, a `#`, and the name of the section.

```
https://example.com/about#history
```

Opening that address shows the page with the section "History" right below the site's header, and the section lights
up briefly so the eye finds it. This page shows how to use that as an editor. Whether your site has it is a setting of
the site ([Page anchors](../guides/page-anchors.md) for the people who set it up).

## What visitors see

- Move the pointer over a heading, or reach it with the Tab key: a small **`#`** appears after it. On phones and
  tablets the `#` is always there, a little faded.
- Clicking the `#` scrolls the heading to the top (just below the header) and puts the section's address in the
  address bar, ready to copy or bookmark.
- A link to a section from elsewhere opens the page at that section; the section flashes once. Visitors who asked
  their system for less motion get a jump without the animation and a plain outline instead of the flash.
- Long pages may show a short list of their sections ("On this page") before the first one, if the site uses it.
- On paper the `#` signs and the list are left out.

## Copy the link of a section

1. Open the page on the site (not in the administration).
2. Point at the heading and click its `#`, or right-click the `#` and choose "Copy link".
3. The address bar now shows the address with `#...` at the end. Copy it.

The part after `#` is the section's **id**. It is made from the heading's text: lower-case letters, digits and dashes,
umlauts written out (`Über uns` becomes `ueber-uns`), `&` as `and`. A second heading with the same text on the same
page gets `-2` at the end.

## Link to a section from rich text

In the rich text editor, create a link as usual and give it one of these addresses:

| Link to | Address |
|---|---|
| a section of the same page | `#history` |
| a section of another page of the site | the page's link with `#history` after it, for example `/about#history` |
| a section of another site | the full address, `https://example.com/about#history` |

Take the part after `#` from the copied link (above), so it is exactly right. A link to a section that does not exist
simply opens the page at the top.

## Keep a link from breaking

An id made from a heading's text **changes when the heading's text changes**. If you rename "History" to "Our
history", a link to `#history` opens the top of the page instead.

- For links that must last (in a newsletter, on a printed flyer, from another site), ask the site builder to give
  that section a fixed id in its template, or use the anchor tool of the editor to place a named anchor next to the
  heading. Ids that a template or an editor set are never changed by the site.
- After renaming a heading that is linked from other pages, update those links.
- Do not give two elements on one page the same id yourself; the site keeps yours as they are.

## When a link does not land where it should

| What you see | What to do |
|---|---|
| the page opens at the top | the id is wrong or the heading was renamed: copy the link again |
| the heading is hidden under the header | tell the site builder, with the address and the width of your window |
| no `#` appears next to headings | page anchors are not switched on for this site, or the page is a print or outline version |

## Related pages

- [Page anchors](../guides/page-anchors.md): switching it on and every setting
- [Printing a page and its outline](printing-and-outlines.md)
- [Creating and editing content](editing-content.md)
