# From media's templates to React components

> Exponential React · developer and operations guide · [All pages](README.md)

`react_media` keeps one React component per `media` template, with media's class names and markup. This page is the
lookup table: for a template of `extension/sevenx_themes_media/design/media/`, which file of
`extension/sevenx_themes_react/ssr/src/` draws the same thing, and what to keep in mind when you change either side.

## The page frame

| media | react_media |
|---|---|
| `templates/pagelayout.tpl`, `pagelayout/head/*` | `Document.tsx` (the whole document, the head read from media by `theme.ts`) |
| `pagelayout/header.tpl`, `pagelayout/header/main_menu.tpl`, `search_box.tpl`, `color_mode.tpl`, `user_menu.tpl`, `language_selector.tpl` | `pagelayout/Header.tsx` |
| `pagelayout/footer.tpl` | `pagelayout/Footer.tsx` |
| `pagelayout/cookie_control.tpl` | `pagelayout/CookieControl.tsx` |
| `pagelayout/breadcrumbs.tpl` | `Breadcrumb` in `explayouts/Layout.tsx` |

## Layouts and blocks

| media | react_media |
|---|---|
| `explayouts/layout.tpl`, `explayouts/zone.tpl` | `Layout`, `Layout4`, `Zone` in `explayouts/Layout.tsx` |
| `explayouts/block/block.tpl` | `Block` (wrapper classes from `blockClassName()` in `lib.ts`) |
| `block/title.tpl`, `button.tpl`, `rich_text.tpl`, `column.tpl`, `two_columns.tpl`, `tpl_block.tpl` | `Title`, `Button`, inline HTML, `Children`, `TwoColumns`, `TplBlock` |
| `block/list.tpl`, `list/list.tpl`, `list/grid.tpl`, `list/grid_featured.tpl`, `list/mini.tpl` | `List`, `ListItems`, `Grid`, `GridFeatured` |
| paged collections and media's `ajax-load-more.js` | `Paged` and `explayouts/LoadMore.tsx` |
| `block/gallery/sushi_bar.tpl` | `SushiBar` |

## Full views

Media's full views are overrides in `override/templates/node/view/full/`.

| media | react_media (`content/full.tsx`, `FULL_VIEWS`) |
|---|---|
| `full_ng_article.tpl`, `full_ng_blog_post.tpl`, `full_ng_news.tpl` | `Article` (shared by the three classes) |
| `full_ng_recipe.tpl` with `content/parts/full_recipe_info.tpl` | `Recipe`, `RecipeInfo` |
| `full_ng_gallery.tpl` | `Gallery`, `GallerySwiper` |
| `full_ng_category.tpl` | `Category`, `Pager` |
| `full_ng_contact_form.tpl`, `content/views/payload/ng_contact_form.tpl`, `content/datatype/collect/*.tpl` | `content/ContactForm.tsx` |
| `showcase_s1_tour.tpl` | `content/tour.tsx` |
| `full_ng_frontpage.tpl`, `full_ng_landing_page.tpl`, `full_ng_topic.tpl` | the layout alone (`LAYOUT_PAGES` in `data.ts`) |
| `full_ng_person.tpl` (redirects to the site root) | `REDIRECT_TO_ROOT` in `data.ts` |

## Item views

| media | react_media (`content/views.tsx`, `ItemView`) |
|---|---|
| `content/views/overlay/<class>.tpl` | `Overlay` |
| `content/views/standard/<class>.tpl` | `Standard` (`standard_with_intro` with the intro) |
| `content/views/listitem/<class>.tpl` | `ListItem` |
| `content/views/line/<class>.tpl` | `Line` |
| `content/views/mini/<class>.tpl` | `Mini` |

## Module pages and node views

| media | react_media |
|---|---|
| `user/forgotpassword.tpl` | `module/ForgotPassword.tsx` |
| `user/login.tpl` | `module/Login.tsx` (drawn for one session) |
| `user/edit.tpl` | `module/Profile.tsx` (drawn for one session) |
| `user/register.tpl` | `module/Register.tsx` (drawn for one session) |
| the basket and the wish list of the shop | `module/Basket.tsx`, `module/Wishlist.tsx` |
| `content/search.tpl`, `content/views/search.tpl` | `module/Search.tsx`, `module/Navigator.tsx`, data in `module/search.ts` |
| `node/view/sitemap.tpl`, `node/view/tagcloud.tpl` | `module/Sitemap.tsx`, `module/TagCloud.tsx` |
| `templates/error/kernel/*.tpl` | `module/ErrorPage.tsx` (`kernelErrorPage()` in `lib.ts`) |

## Conventions when you add a row

- Name the component after the template and add a comment naming the template it mirrors, as the existing files do
  (`/** views/full/ng_recipe.tpl, ... */`).
- Template operators have helpers in `lib.ts` that behave like the PHP side: `shorten()`, `phpTrim()`,
  `phpUrlencode()`, `phpFloat()`, `htmlAttr()` (as `|wash`), `aliasHref()` (as `|ezurl`).
- Text the template writes in English stays English here; media's translations come through the siteaccess's
  `TranslationExtensions`.
- When media's template changes, the React component must change with it, or the parity gate fails on the next run.

## See also

- [Full views](full-views.md)
- [Item views and ITEM_SELECTION](item-views.md)
- [Block reference](block-reference.md)
- [Module pages and node views](module-pages.md)
- [Porting a page type: the method](porting-overview.md)
