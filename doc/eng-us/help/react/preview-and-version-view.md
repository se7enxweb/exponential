---
title: Preview and version view on a React site
audience: editor
category: publishing
order: 33
summary: Previewing drafts and viewing older versions on a React site - both open from the administration (admin4l) and show the page as the media design draws it, on the same content, before anything is published.
keywords: preview, version view, versionview, draft, admin4l, administration, before publishing, older version, compare versions
type: help
---
# Preview and version view on a React site

**Preview** in the edit form and the **version view** of an older or draft version work on a React site exactly as on
any Exponential site: you open them from the administration, and the page is drawn on the server by the PHP media
design that React matches.

Why PHP? A draft is not public. React pages show only what an anonymous visitor may see, and they are cached and
shared; a draft must never end up in such a cache. The kernel draws previews and version views for your session
only.

Because the React design copies media's markup and stylesheets, the preview looks like the published React page will.

## Steps

1. Edit the item in the administration.
2. Click **Preview** to see the draft as the site will show it.
3. Click **Send for publishing** when it is right.

To look at an older version: open the item, the **Versions** tab, and view the version you want.

## After publishing

The published page is rendered again by React, usually within a minute: see
[When your changes appear](when-your-changes-appear.md).

## Related pages

- [Publishing, versions and the trash](../publishing-and-versions.md)
