# Proposal

Redmine: to be created. Until then this change has no ticket number; the link will be
`https://pm.team.in-mv.com/issues/<n>` once the ticket exists.
Meant for upstream (se7enxweb). The newsletter part lands in the package `se7enxweb/cjw_newsletter`, the layout
part in `se7enxweb/explayouts` and `se7enxweb/explayouts-ui-api`; this change is the plan.

**Larger and later than its siblings.** Of the newsletter changes planned together (`add-newsletter-queue-delivery`,
`add-newsletter-graphql`, `add-newsletter-ai-assist`, `add-newsletter-layout-editions`) this is the largest one and
the last in order. It touches three packages and needs a mail renderer of its own. It is split into milestones
(M1–M4); each milestone ends in a usable state.

No dependency on the other newsletter changes. It works with what `add-newsletter-segments` and
`add-newsletter-welcome-series` add (a layout edition is an edition like any other), and with the A/B subject test of
cjw_newsletter.

## Why

A newsletter edition today is a content object with a title, a description and newsletter articles below it, and
the list's skin decides how it looks: one template per skin and output format draws the whole mail. An editor
cannot arrange an edition: put a large picture above two columns of articles, add a button, a quote, a divider.
Exponential Layouts already gives editors exactly that, for web pages, with a block editor they know.

The blocks cannot simply be reused in a mail. A mail program is not a browser: no JavaScript, no external style
sheets, `<style>` is ignored or cut by several programs, layout only by tables, CSS of 2005 in Outlook for
Windows, images need a fixed width, dark mode recolours the mail on its own, and Gmail clips a mail above about
100 KB. A web block template (grids, flex, classes, carousels, video) does not survive this. The mail needs its own
rendering of every block it offers, and a text part as well.

## What Changes

- **Layout editions**: an edition can be composed from layout blocks instead of from the skin's fixed template.
  The editor opens the layout editor from the edition and arranges blocks there; a classic edition stays as it is.
- **Mail layouts are their own group**: a layout made for an edition is a mail layout. It is never chosen for a web
  page, it lists only mail layout types and offers only blocks that have a mail rendering; the web layout lists and
  the web block list never show mail layouts or newsletter-only blocks.
- **A mail rendering per block**: every block offered for mail has a mail-safe HTML rendering (tables, inline
  styles, fixed image widths, no script, no form, no embedded media) and a plain-text rendering. Blocks without one
  are not offered; a block that loses its mail rendering later (the configuration changed) is named in the
  edition's check and left out of the mail, never rendered with its web template.
- **Newsletter blocks**: blocks that only make sense in a mail: the edition's articles (including articles taken
  from an article pool), the "articles for your interests" block, and a conditional container that shows its blocks
  only to subscribers who match a condition, in the same condition language the rich text tag uses.
- **The skin wraps the blocks**: the list's skin (or the send's) still draws the frame (header, footer, unsubscribe
  links, colours), and the blocks are put inside it. Skins say whether they can wrap a layout edition; the four
  bundled skins can.
- **Styling without a CSS parser**: the mail renderings write their styles inline from the skin's settings (colours,
  font, width), as the bundled skins and the rich text conversion already do. No style sheet is inlined at send time.
- **Preview in both renderings and a mail check**: the edition shows the web preview of the blocks and the mail as
  it will be sent (HTML and text), and a check that lists what will not work in a mail (missing alternative text,
  images without width, free HTML with `<style>` or scripts, a mail larger than the clipping limit, text-only blocks
  on a list with several languages).
- **Everything else stays**: placeholders, conditional parts, the interests block, tracking of links and opens, the
  A/B subject test, image embedding, the languages of a list, approval, recurring sends and welcome series all work
  with a layout edition, because the output of a layout edition is made at the same place and stored the same way
  as a classic one.
- A template edition that has a layout gives each copy (recurring sends, "new articles") its own copy of the layout.

## Capabilities

### New Capabilities
- `newsletter/layout-editions`: composing an edition from blocks, the mail and text rendering of the blocks, the
  newsletter blocks, the skin frame, preview, the mail check, sending and copying.
- `layouts/mail-layouts`: the mail group of layouts in the layout system: types, blocks offered, never resolved for
  a page, and how a block declares its mail rendering.

### Modified Capabilities
- none in this repository's specs.

## Impact

- Package `se7enxweb/cjw_newsletter`: a table linking an edition to its layout (schema upgrade like 4.3), the mail
  and text templates of the offered blocks and of the newsletter blocks, the layout templates of the four skins,
  the output command, the edition's admin (standard and admin4), the template edition copy, a mail check.
- Package `se7enxweb/explayouts`: the layout group `mail` beside `site` and `admin` (types, blocks, resolver).
- Package `se7enxweb/explayouts-ui-api`: the editor lists mail layouts, mail layout types and mail blocks when asked
  for the group `mail`, and opens a mail layout from the edition.
- This repository: the `composer.json` constraints once the releases exist; the change is archived then.

## Out of scope

- A mail editor of its own, drag-and-drop inside the mail preview, or a visual skin editor: the layout editor is the
  editor, the skin stays a template.
- Translating the text of a block: layout block parameters have no language; content shown by a block follows the
  send's language (design D7).
- Rendering arbitrary web blocks in mail (carousel, slider, tabs, accordion, map, video, gallery effects): they are
  not offered; a video or map can be shown as an image with a link.
- AI help for writing blocks or subject lines: `add-newsletter-ai-assist`.
- Sending through the queue: `add-newsletter-queue-delivery`.
- Testing the mail in real mail programs as part of the build: the check is static; screenshot services are not
  bundled (design, Risks).
