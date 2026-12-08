# Von den Templates von media zu React-Komponenten

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`react_media` hält für jedes Template von `media` eine React-Komponente mit den Klassennamen und dem Markup von media.
Diese Seite ist die Nachschlagetabelle: Welche Datei in `extension/sevenx_themes_react/ssr/src/` stellt dasselbe dar
wie ein Template in `extension/sevenx_themes_media/design/media/`, und worauf Sie achten, wenn Sie eine der Seiten
ändern.

## Der Seitenrahmen

| media | react_media |
|---|---|
| `templates/pagelayout.tpl`, `pagelayout/head/*` | `Document.tsx` (das ganze Dokument; den Kopfbereich liest `theme.ts` aus media) |
| `pagelayout/header.tpl`, `pagelayout/header/main_menu.tpl`, `search_box.tpl`, `color_mode.tpl`, `user_menu.tpl`, `language_selector.tpl` | `pagelayout/Header.tsx` |
| `pagelayout/footer.tpl` | `pagelayout/Footer.tsx` |
| `pagelayout/cookie_control.tpl` | `pagelayout/CookieControl.tsx` |
| `pagelayout/breadcrumbs.tpl` | `Breadcrumb` in `explayouts/Layout.tsx` |

## Layouts und Blöcke

| media | react_media |
|---|---|
| `explayouts/layout.tpl`, `explayouts/zone.tpl` | `Layout`, `Layout4`, `Zone` in `explayouts/Layout.tsx` |
| `explayouts/block/block.tpl` | `Block` (Wrapper-Klassen aus `blockClassName()` in `lib.ts`) |
| `block/title.tpl`, `button.tpl`, `rich_text.tpl`, `column.tpl`, `two_columns.tpl`, `tpl_block.tpl` | `Title`, `Button`, HTML direkt, `Children`, `TwoColumns`, `TplBlock` |
| `block/list.tpl`, `list/list.tpl`, `list/grid.tpl`, `list/grid_featured.tpl`, `list/mini.tpl` | `List`, `ListItems`, `Grid`, `GridFeatured` |
| seitenweise Sammlungen und `ajax-load-more.js` von media | `Paged` und `explayouts/LoadMore.tsx` |
| `block/gallery/sushi_bar.tpl` | `SushiBar` |

## Vollansichten

Die Vollansichten von media sind Overrides in `override/templates/node/view/full/`.

| media | react_media (`content/full.tsx`, `FULL_VIEWS`) |
|---|---|
| `full_ng_article.tpl`, `full_ng_blog_post.tpl`, `full_ng_news.tpl` | `Article` (für alle drei Klassen) |
| `full_ng_recipe.tpl` mit `content/parts/full_recipe_info.tpl` | `Recipe`, `RecipeInfo` |
| `full_ng_gallery.tpl` | `Gallery`, `GallerySwiper` |
| `full_ng_category.tpl` | `Category`, `Pager` |
| `full_ng_contact_form.tpl`, `content/views/payload/ng_contact_form.tpl`, `content/datatype/collect/*.tpl` | `content/ContactForm.tsx` |
| `showcase_s1_tour.tpl` | `content/tour.tsx` |
| `full_ng_frontpage.tpl`, `full_ng_landing_page.tpl`, `full_ng_topic.tpl` | nur das Layout (`LAYOUT_PAGES` in `data.ts`) |
| `full_ng_person.tpl` (leitet zur Startseite der Site um) | `REDIRECT_TO_ROOT` in `data.ts` |

## Listenansichten

| media | react_media (`content/views.tsx`, `ItemView`) |
|---|---|
| `content/views/overlay/<class>.tpl` | `Overlay` |
| `content/views/standard/<class>.tpl` | `Standard` (`standard_with_intro` mit Einleitung) |
| `content/views/listitem/<class>.tpl` | `ListItem` |
| `content/views/line/<class>.tpl` | `Line` |
| `content/views/mini/<class>.tpl` | `Mini` |

## Modulseiten und Knotenansichten

| media | react_media |
|---|---|
| `user/forgotpassword.tpl` | `module/ForgotPassword.tsx` |
| `user/login.tpl` | `module/Login.tsx` (für eine Sitzung dargestellt) |
| `user/edit.tpl` | `module/Profile.tsx` (für eine Sitzung dargestellt) |
| `user/register.tpl` | `module/Register.tsx` (für eine Sitzung dargestellt) |
| Warenkorb und Merkliste des Shops | `module/Basket.tsx`, `module/Wishlist.tsx` |
| `content/search.tpl`, `content/views/search.tpl` | `module/Search.tsx`, `module/Navigator.tsx`, Daten in `module/search.ts` |
| `node/view/sitemap.tpl`, `node/view/tagcloud.tpl` | `module/Sitemap.tsx`, `module/TagCloud.tsx` |
| `templates/error/kernel/*.tpl` | `module/ErrorPage.tsx` (`kernelErrorPage()` in `lib.ts`) |

## Konventionen für eine neue Zeile

- Benennen Sie die Komponente nach dem Template und nennen Sie in einem Kommentar das Template, dem sie entspricht,
  wie es die vorhandenen Dateien tun (`/** views/full/ng_recipe.tpl, ... */`).
- Template-Operatoren haben Hilfsfunktionen in `lib.ts`, die sich wie die PHP-Seite verhalten: `shorten()`,
  `phpTrim()`, `phpUrlencode()`, `phpFloat()`, `htmlAttr()` (wie `|wash`), `aliasHref()` (wie `|ezurl`).
- Text, den das Template auf Englisch schreibt, bleibt hier Englisch; die Übersetzungen von media kommen über die
  `TranslationExtensions` des Siteaccess.
- Ändert sich ein Template von media, muss sich die React-Komponente mitändern, sonst schlägt das Paritäts-Gate beim
  nächsten Lauf fehl.

## Siehe auch

- [Vollansichten](vollansichten.md)
- [Listenansichten und ITEM_SELECTION](listenansichten.md)
- [Block-Referenz](block-referenz.md)
- [Modulseiten und Knotenansichten](modulseiten.md)
- [Einen Seitentyp portieren: die Methode](portieren-ueberblick.md)
