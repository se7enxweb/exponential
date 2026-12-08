---
title: Images on React pages
audience: editor, website-creator
category: media
order: 35
summary: Images on a React site use the media design's image aliases, sizes and lazy loading; what editors should fill in (alternative text, the right image field), and why an image may be a pixel taller than on PHP.
keywords: images, image aliases, srcset, sizes, lazy loading, alt text, alternative text, teaser image, image field, width, height, i1320, i480, i400, i320, i160, gallery
type: help
---
# Images on React pages

React pages show your images with the **same image aliases** as the media design: the same sizes, the same crops,
and responsive variants (`srcset`) for small and large screens. Images below the first screen load lazily.

## What to fill in

- **Alternative text**: item images use the content's name as their alternative text, as media does. Give items
  meaningful names.
- **The right image field**: lists and teasers use the same image field media uses for that view. If an image looks
  wrong in a list, check the item's teaser image first.
- **Gallery images** come from the gallery's children, in their order in the administration.

## Sizes on demand

Image aliases are made on demand the first time a size is asked for. A page with many new images may take a moment
the first time, on React and on PHP alike. See [Image aliases](../image-aliases.md).

## Small differences

The API may report an alias's height one pixel different from media's stored value (for example 320 instead of 319).
It does not change what you see.

## Related pages

- [Images, media and uploads](../media-and-uploads.md)
