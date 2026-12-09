---
title: Editing a React site
audience: editor
category: editing
order: 30
summary: For editors - the administration stays as it is, content, layouts and settings are edited there, preview and version view work as before, and what is new: editing a page's title and intro on the site itself.
keywords: editor, editing, administration, admin4l, React site, react_media, layouts, publish, preview, version view, nothing changes, editing in place
type: help
---
# Editing a React site

Good news first: **for editors nothing changes.** A React site is edited in the same administration as any
Exponential site.

## Where you work

| Task | Where |
|---|---|
| Write, edit and publish content | the administration (admin4l design) or the Editor |
| Arrange blocks on landing pages | [the layouts editor](../layouts-editor.md) |
| Upload images and files | the media library, as always |
| Translate | the administration's translation tools |
| Change a page's title or intro quickly | on the site itself, with [editing in place](editing-in-place.md) |

The React site reads the same content, so whatever you publish appears on it.

## Previews

**Preview** and the version view in the administration show your draft as the site would show it: see
[Preview and version view](preview-and-version-view.md).

## How quickly changes appear

Within about a minute on a site with the publish webhook, otherwise within a few minutes. See
[When your changes appear](when-your-changes-appear.md).

## What to tell the administrator

- A page looks different on React than on the media design: send the address. The administrator can compare the
  two with `exp:react:parity` and hold the page back on PHP until it is fixed.
- A menu entry you added does not show: the menus of the React site are read from the site's settings and written
  with `exp:react:config`; see [Menus and footer](menus-and-footer.md).

## Related pages

- [Logging into the Editor](../logging-into-the-editor.md)
- [Creating and editing content](../editing-content.md)
- [FAQ for editors](editor-faq.md)
