---
title: Newsletter editions composed of blocks
audience: businesses, editor, admin, sales-marketing
category: business-solutions
order: 52
summary: How cjw_newsletter 5.2.0 lets an editor compose an edition from the blocks of a mail layout in the layout editor of Exponential Layouts - what is needed, the blocks a mail can show, what is sent and previewed, the mail check, languages, copies, detaching a layout, the skin settings, and why mail layouts never show up on pages.
keywords: layout edition, compose with blocks, mail layout, blocks, layout editor, Exponential Layouts, explayouts, explayouts_ui_api, skin, mail check, detach layout, preview, test mail, Gmail clipping, 102 KB, dark mode, ContentWidth, newsletter articles, conditional blocks, mail layout not applied to pages
type: help
---
# Newsletter editions composed of blocks

Would you like a newsletter with a large picture, two columns of articles and a button, without a designer changing
the skin's template? Since **cjw_newsletter 5.2.0** an editor composes an edition from blocks in the layout editor of
Exponential Layouts. This page is for editors who build editions and for the administrator who sets it up.

## Contents

1. [What you need](#what-you-need)
2. [Classic edition or composed of blocks](#classic-edition-or-composed-of-blocks)
3. [Compose with blocks](#compose-with-blocks)
4. [The blocks a mail can show](#the-blocks-a-mail-can-show)
5. [The skin draws the frame](#the-skin-draws-the-frame)
6. [What is sent](#what-is-sent)
7. [Preview and test mail](#preview-and-test-mail)
8. [The mail check](#the-mail-check)
9. [Languages and copies](#languages-and-copies)
10. [Detach layout](#detach-layout)
11. [Skin settings](#skin-settings)
12. [Mail layouts and the site's pages](#mail-layouts-and-the-sites-pages)
13. [Layout edition checklist](#layout-edition-checklist)

## What you need

- **cjw_newsletter 5.2.0** or later, with its database update from 5.1.0 (the package's
  [upgrade-5.2.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.2.0/doc/upgrade-5.2.md)).
- **explayouts and explayouts_ui_api with mail layouts**, the releases that add the layout group `mail`.

Without them nothing on this page is offered, and every edition is rendered by its skin as before.

## Classic edition or composed of blocks

The window of an edition shows a line **Layout**:

- **Rendered by the skin**: a classic edition. The skin's template draws it, exactly as before.
- **Composed of blocks**: the edition has its own mail layout. The line also shows the state of the layout:
  **published**, **unpublished changes** or **never published**.

## Compose with blocks

1. Open the edition and choose **Compose with blocks**.
2. The site makes one mail layout for this edition and opens the layout editor on it.
3. Add blocks, fill them, and choose **Publish**. **Cancel**, **Publish** and **Discard** all return you to the
   edition.

An edition has at most one layout. Choosing the button again opens the same layout; afterwards the edition offers
**Edit layout**, **Mail check** and, until it is sent, **Detach layout**.

Who may do this? An editor needs `newsletter/editorial`, the right to edit the edition, and the policies the layout
editor asks for, as for any layout ([The layouts editor](../../layouts-editor.md)).

## The blocks a mail can show

A mail program is not a browser: no JavaScript, few styles, tables for layout, and an old engine in Outlook for
Windows. So the editor offers only blocks that have a **mail rendering** of their own:

| Kind | Blocks |
|---|---|
| Text | Title, text, rich text, HTML snippet, quote |
| Pictures and links | Image, button or link, card |
| Structure | Spacer, divider, two columns |
| Content | List, single content item |
| Newsletter | Edition articles (pool picks included), articles for your interests, conditional blocks |

- **Edition articles** shows the edition's articles in their order, as a list or as cards.
- **Articles for your interests** is filled per subscriber when the mail is sent.
- **Conditional blocks** holds blocks that only some subscribers get, with the same conditions as the "newsletter
  condition" tag.

Carousels, sliders, tabs, maps and videos need a browser and are not offered. Show a video or a map as an image with
a link instead. Every block also writes the plain text part of the mail.

## The skin draws the frame

The list's skin still draws the frame of the mail: the header, the footer, and the unsubscribe and settings links.
The blocks go inside it. All four skins that come with the package can frame blocks. A skin of your own can only when
it has the two layout templates; the send form of a composed edition offers only such skins.

## What is sent

- A send uses the **published** state of the layout.
- A layout that was **never published** cannot be sent; the send form says so.
- **Unpublished changes** are not sent; the send form notes that the published state goes out.
- A send keeps its output. Changing the layout afterwards changes neither the mails still going out nor the archive.

## Preview and test mail

The HTML and Text preview of the edition and the test mail show the mail as it is sent: the blocks inside the skin's
frame, and the text part. You can choose the skin as for a classic edition. Use a test mail to your test group before
every real send ([Writing and sending editions](writing-and-sending-editions.md#testing-before-anyone-else-sees-it)).

## The mail check

**Mail check** renders the mail in the list's skin and main language and lists what may not work in every mail
program, each warning with its block:

- an image without alternative text;
- an image given by its address, so its size is unknown and the mail program scales it;
- a block that has no mail rendering any more; it is left out of the mail;
- free HTML (HTML snippet, rich text) from which scripts, frames, forms or similar parts were removed, or that uses
  styles or classes;
- a mail larger than 102 KB, which Gmail cuts off (`[LayoutEditionSettings] ClippingLimit`);
- block text on a list with several languages (see below).

The warnings also appear in the send form. **They never stop a send.** The check reads the HTML; it does not open the
mail in real mail programs. Testing in real programs stays a manual step.

## Languages and copies

- **Content shown by a block** (the edition's articles, a content item, the items of a list) follows each
  subscriber's language, as in a classic edition.
- **Text typed into a block** (title, text, button, quote, card) is the same in every language of the list. On a list
  with several languages, the mail check says so. Layouts per language are not part of this release.
- A recurring send copies a template edition. When the template is composed of blocks, each copy gets **its own copy**
  of the template's published layout. Changing one never changes the other.

## Detach layout

Changed your mind? Until the first send, **Detach layout** makes the edition a classic edition again. The layout stays
as an unused mail layout; an administrator can remove it in the layout list. After a send, the edition keeps its
layout.

## Skin settings

The blocks write their styles from the skin's settings, `cjw_newsletter.ini [Skin_<name>]`:

| Key | Default | Meaning |
|---|---|---|
| `ContentWidth` | `600` | Width of the mail in pixels (320 to 900); images and columns follow it |
| `FontFamily` | `Arial, Helvetica, sans-serif` | The font |
| `TextColor` | `#222222` | Text color |
| `LinkColor` | the accent color | Link color |
| `BackgroundColor` | `#ffffff` | The content area |
| `DarkMode` | `disabled` | `enabled`: the mail declares light and dark color schemes |

On small screens the two columns stack below each other in mail programs that support it. Mail programs with a dark
mode may recolor a mail on their own; check images with transparent backgrounds there.

## Mail layouts and the site's pages

Layouts now have three groups: **site** (pages), **admin** (the administration) and **mail**. A mail layout is never
drawn for a page:

- A layout rule that names a mail layout has no effect. The rule lists mark it "Mail layout: not applied to pages".
- The site's layout lists never show mail layouts, and site layouts never offer blocks made only for mail.

## Layout edition checklist

- [ ] cjw_newsletter 5.2.0 with its database update; explayouts and explayouts_ui_api with mail layouts.
- [ ] Editors hold `newsletter/editorial` and the layout editor's policies.
- [ ] The list's skin can frame blocks, and its skin settings match your brand.
- [ ] The layout is published, and the edition shows **published**.
- [ ] The mail check has no warning you have not read.
- [ ] A test mail looks right in the mail programs your readers use.

## Related pages

- [Newsletters for businesses](README.md)
- [Writing and sending editions](writing-and-sending-editions.md)
- [Copy check and AI assist for editions](ai-assist-for-editions.md)
- [The layouts editor](../../layouts-editor.md)
- [explayouts_ui_api](../../../features/6.0/extensions/explayouts_ui_api.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
