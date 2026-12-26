---
title: How do I insert a custom tag such as a fact box or a quote?
audience: editor
category: manual
order: 490
summary: Select the text or put the cursor where it belongs, click Custom tag, choose the tag (fact box, quote, strike, sub, sup or the site's own) and fill in its fields; the site's templates decide how each tag looks.
keywords: custom tag, custom tag catalog, slash insert, favorites, factbox, fact box, quote, strike, subscript, superscript, insert custom tag, edit custom tag, remove custom tag, online editor, CustomTagSettings
type: help
---
# How do I insert a custom tag such as a fact box or a quote?

Custom tags are building blocks a site adds to rich text beyond headings, lists and tables. A new installation offers
**factbox** and **quote** (blocks of their own) and **strike**, **sub** and **sup** (inside a line); your site may
have more, and may have hidden some. The site's design decides how each one looks. The button names below are those of
the TinyMCE 8 editor.

## Who can do this

Editors who may edit the item.

## Steps

1. Edit the item. In a rich text field, select the text the tag should wrap, or put the cursor where it should go.
2. Click **Custom tag** in the toolbar.
   The dialog **Insert custom tag** opens.
3. Choose the tag under **Tag**.
   The fields of that tag appear (for example a title or an alignment), and an example image where the site has one.
   A field matches its value: a check box for yes or no, a list to choose from, a number with its range.
4. Fill in the fields and click **OK**.
   The tag appears in the text.
5. To change it later, click inside it and choose **Edit custom tag**; **Remove custom tag** takes it out again.
6. Click **Send for publishing**, and check the result on the site with **Preview**.

## With the custom tag catalog (6.0.15)

Where the site has the catalog switched on (the default in 6.0.15), **Custom tag** opens a catalog instead of the
list, in every editor (TinyMCE 3, TinyMCE 8 and the Tiptap editor):

![The custom tag catalog](../../images/customtags/editor-catalog-light-960x2.png)

1. Type a few letters of the tag's name or what it is for, or choose a family, **Favorites** or **Recently used**
   above the list. The preview on the right shows the highlighted tag as it will look.
2. Click the tag, or press Enter. The star on a tag adds it to your favorites.
3. Fill in the form: each field fits its value (a list, a date, a color, a check box). For a link to content, type part
   of its name or its node ID under the field and choose it from the results; a card shows what you chose.
4. Click **Insert**. To change the tag later, click inside it and choose **Edit custom tag**: the form opens with its
   values; click **Update**.

Shortcut: type `/` at the start of an empty line to open the catalog without the mouse. Inside a custom tag the catalog
offers only the tags that may go there.

![The form of a tag with its live preview](../../images/customtags/editor-form-light-960x2.png)

## What can go wrong

- **The catalog says no custom tag may be placed here.** The tag the cursor is in allows no other tags inside it.
  Move the cursor out of it.
- **The dialog says no custom tags are configured.** Your site offers none. Ask an administrator.
- **The tag you need is not in the list.** It is hidden on this site, or does not exist. Custom tags are set up by
  whoever builds the site.
- **The tag looks plain on the site.** The tag has no template in the site's design yet. Ask whoever looks after the
  design.
- **Saving reports a custom tag.** A value does not fit the field (a number out of range, an address that is not
  allowed, a required title missing), or the tag sits where it may not (inside another tag that does not allow it).
  The message names the tag and the field. Correct it and save again.
- **A video shows a box with a button instead of the player.** That is on purpose: the player loads from YouTube or
  Vimeo only when the reader chooses to. The link below the box opens the video on the provider's site.
- **A tag wraps more or less than you meant.** Inline tags such as **sub** wrap the selected words only; block tags
  such as **factbox** stand as a block of their own. Remove the tag, select again and insert it anew.

## Related pages

- [The custom tag library](../../features/6.0/custom-tag-library.md)
- [The custom tag catalog in the editors](../../features/6.0/custom-tag-editors.md)
- [Rich text tags](../book-learning/rich-text-tags.md#custom-tags)
- [Rich text](../cms-developers/rich-text.md), for site builders who add tags
- [Custom tags templates](../designers/templates/custom-tags-templates.md)
- [User manual](README.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
