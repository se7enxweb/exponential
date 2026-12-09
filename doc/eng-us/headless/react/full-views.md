# Full views: FULL_VIEWS, LAYOUT_PAGES, REDIRECT_TO_ROOT

> Exponential React · developer and operations guide · [All pages](README.md)

When the SSR service has the node of an address, three lists in the source decide what happens next: the class has a
React full view, its page is its layout alone, or media redirects it. Every other class is declined to PHP. This page
explains the three lists, the order of the checks in `loadPage()`, and the shared parts a full view is built from.

## The three lists

| List | File | Classes today | Meaning |
|---|---|---|---|
| `FULL_VIEWS` | `ssr/src/content/full.tsx` | `ng_article`, `ng_blog_post`, `ng_news`, `ng_gallery`, `ng_category`, `ng_recipe`, `ng_contact_form` | a component draws the content inside the layout's `full_view` block |
| `LAYOUT_PAGES` | `ssr/src/data.ts` | `ng_frontpage`, `ng_landing_page`, `ng_topic` | the page is its layout; there is no full view of its own |
| `REDIRECT_TO_ROOT` | `ssr/src/data.ts` | `ng_person` | media's `full_ng_person.tpl` sends visitors to the site root; the service sends the same 302 |

The showcase tour is a landing page with a full view of its own (`content/tour.tsx`), recognized by the remote id of
its object.

## The order of the checks in loadPage()

```ts
if (!node) throw await whyNoContent(client, alias);          // error page or PHP (view.resolve)
const held = siteConfig.holdAliases?.[alias];
if (held !== undefined) throw new NotMine(`held back: ${held}`);
if (enabled && !enabled.includes(cls)) throw new NotMine(`switched off: ${cls || '?'}`);
if (alias !== '' && REDIRECT_TO_ROOT.has(cls)) throw new Redirect(siteRootUrl(config));
if (alias !== '' && !FULL_VIEWS[cls] && !LAYOUT_PAGES.has(cls)) throw new NotMine(`not ported: ${cls}`);
```

Then the class's own extra queries run (category children, gallery images, contact form fields), the layout is
awaited, and `layoutDeclineReason()` checks every block. The front page (alias `""`) is always a layout page.

## The shared parts

`full.tsx` exports the building blocks every full view uses, each mirroring a part of media's templates:

| Part | Writes |
|---|---|
| `FullHeader` | the header with the eyebrow (the main topic, or a sponsor's disclosure), the title and the authors |
| `FullImage` | `content/parts/full_image.tpl`: the image, lazy, with the content's name as alternative text |
| `FullBody` | `content/parts/full_body.tpl`: the intro, the rich text body (through the `Html` component) and the tags |
| `ShareButtons`, `SocialShare` | the share links with the page's absolute address (`shareUrl`) |
| `RecipeInfo` | the recipe facts (`full_recipe_info.tpl`) |
| `Pager` | the category pager with `(page)/N` addresses |

`FullData` (`ssr/src/types.ts`) carries what they read: `title`, `mainTopic`, `authors`, `date`, `image`,
`introHtml`, `bodyHtml`, `tags`, `shareUrl`, and the per-class parts `recipe`, `gallery`, `children`, `form`,
`sponsored`.

## Extra queries per class

Some classes need more than one query, either because of the API's complexity limit or because a field is optional:

| Class | Extra query | Why |
|---|---|---|
| `ng_category` | `CHILDREN_QUERY`: 12 children (`CATEGORY_PAGE_SIZE`), newest first, with `totalCount` | media lists them by publish date, whatever the category's own sorting |
| `ng_gallery` | `GALLERY_QUERY`: up to 50 image children by priority, alias `i1320` | the slider |
| `ng_contact_form` | `CONTACT_FORM_QUERY` with `formFields(all: true)` | the attribute ids the form posts ([Contact forms](contact-forms.md)) |
| every class | `pageExtras()`: `teaser_intro`, `sponsored_content_disclosure` | asked with a fallback, because not every class has them |

A failure in the contact form's query declines only that page (`contact form: ...`), never the others.

## Pages that are not page one

A category's later pages carry the `(page)/N` view parameter. The service declines any address with view
parameters (`view parameters`), except the search page, so `(page)/2` and later come from PHP media. The pager links React
writes are media's own addresses, so the visitor moves between the two renderers without noticing.

## See also

- [Porting a page type, step by step](porting-step-by-step.md)
- [From media's templates to React components](template-to-component-map.md)
- [Item views and ITEM_SELECTION](item-views.md)
- [Contact forms](contact-forms.md)
- [Block reference](block-reference.md)
