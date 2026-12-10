# Layout sets: one page, other shapes (/layout/set/)

Every page of an Exponential site can be shown in another **layout**: the same content in another frame. Put
`/layout/set/<name>` in front of the page's address and the page is drawn with the page layout of that layout set
instead of the site's own:

```text
https://example.com/about                     the page as usual
https://example.com/layout/set/print/about    the same page as a clean sheet of paper
https://example.com/layout/set/opml/about     the same page as an OPML outline (XML)
https://example.com/layout/set/outline/about  the same outline to open and close in the browser
```

This guide explains how that works today, every setting you can change, the layouts that come with
Exponential 6.0.15 and later (**print**, **opml** and **outline**), and what could be built on top of it.

It is written for site builders, designers and developers. Everything below was checked against the code of this
repository on 9 December 2026; the files are listed under [References](#references).

[Guides](README.md) · Related: [Caches](caches.md) · [Links, URL aliases, wildcards and search statistics](urls-and-aliases.md) ·
[Printing a page and its outline](../help/printing-and-outlines.md) · [/layout/set](../examples/module-views/layout/set.md)

## In short

- `/layout/set/<name>/<path>` runs the view `layout/set`, which reads `settings/layout.ini` group `[<name>]`, sets the
  page layout, the content type and the link rules for this request, and then runs `<path>` as if it had been asked
  for directly. View parameters such as `/(offset)/10` travel with it.
- A layout set is a group in `layout.ini` (or `layout.ini.append.php` of an extension or siteaccess) plus a page
  layout template in a design. No PHP is needed.
- The content view cache keeps one copy per layout, so a page in the print layout never replaces the normal page.
- **print** shows the page as paper: a small header, the content without menus, forms and players, each link
  followed by a number, the numbered addresses at the end and a footer with the page's address.
- **opml** turns the page's rendered content into an OPML 2.0 outline: headings become nested nodes, paragraphs and
  list items the nodes under them, links and images `type="link"` nodes. `/(download)/1` saves it as a file.

## How it works

### The address

```text
/[siteaccess/]layout/set/<LayoutStyle>/<the page's own address>[/(name)/value ...]
```

`layout/set` is a view of the module `layout` (`kernel/layout/module.php`). It has one ordered parameter,
`LayoutStyle`, the name of the layout set; everything after it is the address of the page to show. The view does not
need a policy: `layout` is in `[RoleSettings] PolicyOmitList[]` of `site.ini`, so every visitor may use it, and the
page shown is checked as usual.

### What the view does

The view (`kernel/private/classes/views/layout/set.php`) does five things and then hands over:

1. It looks for the group `[<LayoutStyle>]` in `layout.ini`. When there is none, it logs *No such layout style* and the
   page is shown as usual.
2. `PageLayout` replaces the site's page layout (`pagelayout.tpl`) for this request.
3. `ContentType` sends the `Content-Type` header, with the charset of `i18n.ini [CharacterSettings] Charset` added:
   `ContentType=text/x-opml` gives `Content-Type: text/x-opml; charset=utf-8`.
4. It sets the design key `layout` to the name, so templates and overrides can tell which layout is drawing them (see
   [Templates that know the layout](#templates-that-know-the-layout)).
5. Unless `UseAccessPass=false`, it adds `layout/set/<name>` to the access path, so every link the page writes with
   `ezurl` stays inside the layout. `UseFullUrl=true` makes those links full addresses (`https://host/...`).

Then it gives the module `STATUS_RERUN` with the rest of the address and the view parameters, and the kernel runs
that page (`content/view/full/...`, a URL alias, a module view such as `content/view/sitemap/2`) the normal way.

### Redirects inside a layout

When the page's address has moved (an old URL alias, a history alias, a wildcard), the kernel answers with a redirect.
Inside a layout the redirect keeps the layout: `/layout/set/print/old-name` goes to `/layout/set/print/new-name`, not
to the normal page (`expLayoutSet::keepInRedirect()`, used by the error view for *moved*). A redirect to a full address
on another site is left as it is.

### Caching

- **View cache.** The content view cache (`var/<site>/cache/content/`) is keyed by the layout too
  (`eZNodeviewfunctions`, the key `layout`): `/about` and `/layout/set/print/about` are two cache files of the same node,
  both cleared together when the node is published. A layout set therefore costs nothing until someone opens it.
- **Page layout.** The page layout itself is not view-cached; it runs on every request, as the site's `pagelayout.tpl`
  does. Use `{cache-block}` in it for expensive parts, keyed by what they depend on. A template operator that works on
  `$module_result.content` (the print and outline operators) runs each time; it reads HTML that is already in memory.
- **HTTP caches.** The address is different, so browsers, the role-aware page cache, Velocity's response cache,
  LiteSpeed and a CDN keep the layout's answer apart from the normal page's. Purge both when you purge one by hand.
- **Debug report.** A layout whose output is not HTML sets `DebugOutput=disabled`: the kernel then appends no debug
  report to it, even for an address listed in `[DebugSettings] DebugByIP`, which would make the XML unreadable.

## The settings of a layout set

All keys of a `[<name>]` group in `layout.ini`:

| Key | Values | What it does |
| --- | --- | --- |
| `PageLayout` | a template name | The page layout of the layout set, found in the site's designs like any template (`print_pagelayout.tpl`). Without it the site's page layout is used. |
| `ContentType` | a MIME type | Sent as `Content-Type` with the site's charset. Without it, `text/html`. |
| `UseAccessPass` | `true` (default), `false` | `false`: links written by the page do not carry `/layout/set/<name>`, they go to the normal pages. Right for print and outlines, whose links should name the real page. |
| `UseFullUrl` | `false` (default), `true` | `true`: links written by `ezurl` are full addresses with scheme and host. |
| `DebugOutput` | `disabled` | No debug report is appended to the output of this layout. |
| `StripElements[]` | element names | What the operators `print_link_notes` and `page_outline` take out of the content, with everything inside: `script`, `form`, `nav` ... |
| `StripClasses[]` | class names | Elements with one of these classes are taken out too. A design adds the classes of its menus, players and widgets here. |

The shipped groups (`settings/layout.ini`):

| Layout | Page layout | What it is for |
| --- | --- | --- |
| `fullscreen` | `fullscreen_pagelayout.tpl` | The page without the site's frame, for a page that needs the whole window. |
| `popup` | `popup_pagelayout.tpl` | The page in a small window (pickers, previews). |
| `print` | `print_pagelayout.tpl` | The page as paper. See [The print layout](#the-print-layout). |
| `opml` | `opml_pagelayout.tpl` | The page as an OPML 2.0 outline. See [The OPML layout](#the-opml-layout). |
| `outline` | `outline_pagelayout.tpl` | The same outline in the browser, opening and closing, with the pages under the page. See [The outline browser](#the-outline-browser). |

Other layout sets exist in extensions and sites; the administration designs have their own `print_pagelayout.tpl`.
There is no shipped `json` or `xml` layout set: a site that wants one adds it as described in
[Make your own layout set](#make-your-own-layout-set).

## Everything you can customize today

### Change a shipped layout set

Override any key in `settings/override/layout.ini.append.php`, in a siteaccess (`settings/siteaccess/<name>/
layout.ini.append.php`) or in an extension's `settings/layout.ini.append.php` (the extension must be active):

```ini
<?php /* #?ini charset="utf-8"?

[print]
# keep visitors inside the print layout when they follow a link
UseAccessPass=true
# also take out the site's share buttons and the cookie notice
StripClasses[]=share-buttons
StripClasses[]=cookie-notice

*/ ?>
```

`StripElements[]` and `StripClasses[]` are lists: an empty `StripClasses[]` line first replaces the shipped list
instead of adding to it.

### Give a design its own page layout

Put a template of the same name in your design: `design/<your design>/templates/print_pagelayout.tpl`. The design
order of `site.ini [DesignSettings]` decides, as for every template. Start from the shipped one and change the header
(your logo), the fonts and the stylesheet. Keep the operator calls (`print_link_notes`, `page_outline`), and keep all
CSS in a stylesheet of the design, never in the template.

### Templates that know the layout

The design key `layout` holds the layout's name. Use it in `override.ini` to give a node, a class or any template a
version for one layout:

```ini
[full_article_print]
Source=node/view/full.tpl
MatchFile=print/full/article.tpl
Subdir=templates
Match[class_identifier]=article
Match[layout]=print
```

Because the view cache is kept per layout, such an override never shows in the normal page.

### Mark what paper and outlines should show instead

A player, a video still that plays on click, a "listen" button: none of them works on paper. Mark the element with
`data-exp-print-href` (and optionally `data-exp-print-text`); the print and outline layouts turn it into a plain link
to that address before they take buttons out:

```html
<button type="button" class="play" data-video="..."
        data-exp-print-href="https://www.youtube.com/watch?v={$id|wash}"
        data-exp-print-text="Video on YouTube: {$title|wash}">...</button>
```

The normal page ignores the two attributes. Give an element the class `exp-no-print` (print) or `exp-no-outline`
(opml) to leave it out of those layouts without a setting.

### Link to a layout from a page

Build the address from `$requested_uri_string`, which is the page's address as it was asked for, view parameters
included, so every page type works (content nodes, `content/view/sitemap/2`, a paged list):

```tpl
<a href={concat( '/layout/set/print/', $requested_uri_string|trim( '/' ) )|ezurl} rel="nofollow">Print</a>
<link rel="alternate" type="text/x-opml" title="Outline"
      href={concat( '/layout/set/opml/', $requested_uri_string|trim( '/' ) )|ezurl( , 'full' )}>
```

Inside a `{cache-block}`, add `$requested_uri_string` to its keys, or every page of a node shares the first link.

### Make your own layout set

A layout set is a settings group and a template. A JSON view of a page, for example:

```ini
[json]
PageLayout=json_pagelayout.tpl
ContentType=application/json
UseAccessPass=false
UseFullUrl=true
DebugOutput=disabled
```

```tpl
{* design/<your design>/templates/json_pagelayout.tpl: nothing may come before the JSON *}{*
*}{def $node = fetch( 'content', 'node', hash( 'node_id', $module_result.node_id ) )}{*
*}{concat( '{"name":', $node.name|json_encode, ',"url":', $node.url_alias|ezurl( 'no', 'full' )|json_encode, '}' )}
```

Two rules for layouts that are not HTML: start the template so that nothing (not even a line break) is written
before the document, joining the lines inside comments as above; and set `DebugOutput=disabled`. Check that the
operators you use exist on your site (`json_encode` is an example; use the operators your installation has).

## The print layout

`/layout/set/print/<path>`, page layout `design/standard/templates/print_pagelayout.tpl`, stylesheet
`stylesheets/exp_print.css`, script `javascript/exp_print.js`.

What a printed page shows:

- **A small header**: the site's name, the page's title and its date (published, and updated when it changed later).
- **The content**, made ready for paper by the operator `print_link_notes`: the elements of `StripElements[]` and
  `StripClasses[]` taken out, marked players turned into links, lazy images made to load at once, every link
  followed by its number in brackets, `[3]`.
- **Links**: the numbered list of every link's text and full address, as footnotes are. The same address
  linked twice keeps its first number; links inside the page (`#part`) and script links get none.
- **A footer** with the page's own address and the date it was printed.

On screen, the page is shown as a sheet of paper with a bar above it: **Print this page** (shown only with JavaScript;
without it, the browser's own print works the same) and **Back**. The bar is never printed.

The stylesheet is ink-friendly: black on white whatever the visitor's light or dark theme, a serif body, the accent
color only on headings, images at most the width of the page, no page break inside an image, a table or a heading and
its first lines, page margins set with `@page`. It works on A4 and US Letter, portrait and landscape.

The operator, for your own templates:

```tpl
{def $notes = $module_result.content|print_link_notes( hash( 'url', $page_url ) )}
{$notes.html}
{foreach $notes.links as $link}{$link.number} {$link.text|wash} {$link.url|wash}{/foreach}
```

`url` is the page's full address; relative links resolve against it. Without it, the address of the request without
`/layout/set/<name>` is used. `layout` in the hash reads the strip lists of another layout set.

The browser's own print of a normal page is a separate matter: give the site's stylesheet an `@media print` block that
hides the header, menus and players and sets black on white. The print layout does not depend on it.

## The OPML layout

`/layout/set/opml/<path>`, page layout `design/standard/templates/opml_pagelayout.tpl`, content type
`text/x-opml; charset=utf-8`.

OPML is an XML format for outlines ([the OPML 2.0 specification](http://opml.org/spec2.opml)). The layout writes the
page's **rendered** content as one, the way opml.org serves its pages with `?format=opml`:

- `<head>`: `title`, `dateCreated` and `dateModified` (the object's dates, in the format of RFC 822), `ownerName` (the
  site's name) and `docs`.
- Headings become nodes, nested by level: an `h3` is a node under the `h2` before it.
- Paragraphs, list items (nested lists stay nested), table rows (cells joined with `|`), quotations and captions
  become the nodes under the heading they follow.
- Links become nodes with `type="link"` and `url="..."` under the text that contains them; a paragraph that is only a
  link is the link itself. Images are `type="link"` nodes with the image's address, frames and players links to what
  they show.
- A node whose content has a date (`<time datetime="...">`) gets `created="..."`; the first node gets the page's date.
- A **card** or teaser (an element with exactly one heading that links somewhere, or whose image links somewhere: an
  article in a list, a grid item) is **one** node, as the page shows it: `text` is the heading, `type="link"` and
  `url` the card's address, `created` its date, `_note="..."` what else it says in a few words (author, duration,
  calories, a short summary, joined by ` · `; `_note` is the note attribute outliners read from OPML 2.0) and
  `image="..."` its first image. A card's heading opens no section, so the cards after it stay beside it, and a block
  title (an `h2` alone in its block, "Most popular this week") is the parent of the cards that follow it, as on the
  page. An element with more than 500 characters besides its heading, a heading without a link (a page of its own),
  a table or a player inside it is no card and is read as before.
- Nothing is cut short: the outline is as deep as the page.

`layout.ini [LayoutSetSettings]` (or the set's own group, `[opml]`, `[outline]`) chooses how cards are read:

```ini
[LayoutSetSettings]
# enabled: a card is one node (title, link, date, _note, image); disabled: its image, title, author ... are nodes of
# their own, as before 6.0.15
OutlineCards=enabled
# attribute: image="..." on the card's node; child: an "Image: ..." node under it; none: left out
OutlineCardImages=attribute
```

`/layout/set/opml/<path>/(download)/1` adds `Content-Disposition: attachment` with a file name from the page's URL
alias, so the browser saves `about.opml`. It is a view parameter, so it is cached apart and keeps working through
redirects.

The page's HTML is read with DOMDocument and the OPML written with DOMDocument (`expPageOutline`), so every text and
address is escaped as XML requires; characters XML cannot carry are dropped. The result is always well-formed, also
for an empty page.

The operator, for your own templates:

```tpl
{$module_result.content|page_outline( hash( 'title', $title, 'url', $page_url, 'date_created', $published,
                                            'date_modified', $modified, 'owner_name', $site_name,
                                            'download', $file_name ) )}
```

Output it as it is, never with `|wash`. Leave `download` empty unless the visitor asked for the file.

## The outline browser

`/layout/set/outline/<path>` shows the outline of the OPML layout as a tree a reader opens and closes, like an
outliner: every item starts closed, a wedge opens it, links go to the real pages, dates stand beside the items. Below
the page's own items, *Sub items* lists the pages below it; each opens into its own content outline and
its own pages, loaded when opened from `/layout/set/outline/<path>/(fragment)/children` (the same layout, so the same
caches and permissions). Keyboard (a WAI-ARIA tree), no-JS (`<details>`), light and dark, phones and 200% zoom are
covered; settings are in `layout.ini [outline]` (`MaxDepth`, `Subtree`, `ChildLimit`, `MaxSubtreeDepth`, class
filter, date formats, extra stylesheets and head scripts, `Strip*`).

Everything about it, from usage to the class reference, design tokens, the PHP API and extension points:
[The outline browser](../features/6.0/outline-browser.md). For readers: [Browsing a page as an outline](../help/outline-browser.md).

## The content of a node

The OPML layout and the outline browser show more than the rendered page: the **content of the page's node**, its
attributes grouped as the class groups them in the editor (the class attribute categories of
`content.ini [ClassAttributeSettings] CategoryList`: *Content*, *Meta* ...; an attribute without a category or with
one that is not listed belongs to `DefaultCategory`). After the page come one outline node per category, in the
order the class gives them and named with the category's name, and under each the attributes in class order, by
their names. A rich text keeps its structure (headings with what follows them, paragraphs, list items, tables, links
and embedded images), tags link to their tag pages, related objects to their pages, dates carry `created="..."`:

```xml
<outline text="Content">
  <outline text="Title: Power-up Smoothie"/>
  <outline text="Image: Power-up Smoothie" type="link" url="https://example.com/var/.../power-up-smoothie.jpg"/>
  <outline text="Body text">
    <outline text="INGREDIENTS">
      <outline text="85g / 3 ounces organic baby spinach"/>
      ...
    </outline>
  </outline>
  <outline text="Preparation time: 10"/>
  <outline text="Calories (per serving): 261"/>
  <outline text="Tags">
    <outline text="Health" type="link" url="https://example.com/tags/view/Topics/Health"/>
  </outline>
</outline>
<outline text="Meta">
  <outline text="Autoplay: No"/>
</outline>
```

Every **card or item that is nothing but a link to a node of the site** (a teaser in a block, a list item that is a
link) carries that node's groups too. The address is read through the URL alias system (with the siteaccess's path
prefix and URI part), so `https://example.com/fitness/running-free` and `/react/fitness/running-free` lead to the
same node. In OPML the groups are under the card, the first time a node is linked (a second card for the same node,
and a card for the page itself, get no copy), with one level of values (`LinkedNodeDepth`). In the outline browser
such a card opens: its content loads from `/layout/set/outline/<its path>/(fragment)/children` when it opens,
and that fragment is the node's groups, its own page when it has a layout of its own (an Exponential Layouts page:
its blocks are no attributes), then its *Sub items*, each of which opens the same way, level by level, down to
`[outline] MaxSubtreeDepth` page levels. The fragment is cached per node, depth, language, roles and siteaccess and
expires when content below the node is published (`subtree_expiry`). *Sub items* is shown only when there is a page
the reader may see under the node.

What the reader may not read stays out: a node without read access gives no groups, a related or embedded object the
user may not read is left out, and the outline is written for the user who asks (the outline browser's caches are
keyed by roles and limitations; an anonymous visitor gets an anonymous outline). Never in the outline: empty
attributes, the attributes of information collectors (form fields), user accounts and the other datatypes in
`SkipDatatypes[]`, and e-mail addresses unless `PublicEmailAttributes[]` names the class attribute. The attributes
are the object's current version in the language the siteaccess shows. The print layout is unchanged: it prints the
page.

```ini
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# enabled or disabled: the content of nodes in the OPML layout and the outline browser
NodeContent=enabled
# inline (OPML: the groups under the card), lazy (the outline browser: loaded when opened) or none
LinkedNodeContent=inline
# levels of values an attribute keeps (0: all): the page's node, a linked node
NodeDepth=0
LinkedNodeDepth=1
# the most items of node content in one outline, the most linked nodes read (0: no limit)
MaxItems=2000
MaxLinkedNodes=60

[outline]
LinkedNodeContent=lazy
```

### The datatype handlers

What an attribute becomes is up to its datatype's **handler**, a class named in `layout.ini [OutlineDatatypes]`:

| Datatype | Handler | In the outline |
|---|---|---|
| ezstring, eztext, ezisbn, ezidentifier | `expOutlineTextHandler` | "Name: text"; a text of several paragraphs: a node with one item per paragraph |
| ezxmltext, ezrichtext | `expOutlineRichTextHandler` | its structure: headings as parents, paragraphs and list items as items, links (url, node, object, href) as links, tables as "a \| b" rows, embedded images as image links, other embeds as links to their pages |
| ezurl | `expOutlineUrlHandler` | "Name: link text" linking to the address |
| eztags | `expOutlineTagsHandler` | a link per tag to its tag page (`/tags/view/...`) |
| ezkeyword | `expOutlineKeywordHandler` | an item per keyword |
| ezdate, ezdatetime | `expOutlineDateHandler` | "Name: date" in the locale's format, `created="..."` |
| ezimage | `expOutlineImageHandler` | "Name: alternative text (or file name)" linking to the `ImageAlias` (reference) |
| ezobjectrelation, ezobjectrelationlist | `expOutlineRelationHandler` | a link per readable related object to its page |
| ezauthor | `expOutlineAuthorHandler` | the names (never the e-mail addresses) |
| ezinteger, ezfloat, ezprice, ezboolean, ezselection, ezcountry, eztime | `expOutlineValueHandler` | "Name: value" (numbers and prices in the locale's format, Yes/No, the names of the options) |
| ezbinaryfile, ezmedia | `expOutlineFileHandler` | "Name: file name" linking to its download |
| ezemail | `expOutlineEmailHandler` | left out, unless `PublicEmailAttributes[]` names it |
| anything else | `expOutlineStringHandler` (`DefaultHandler`) | "Name: value" when the datatype's `toString()` is plain words; a document of fields (xrowmetadata) as "field: value" items; markup, serialized data and the like are left out |

To add one (a datatype of an extension, or another way to show a kernel datatype), write a class that extends
`expOutlineDatatypeHandler`, let the extension's autoload find it, and name it in the extension's
`settings/layout.ini.append.php`:

```php
<?php
class myRatingOutlineHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $rating = $attribute->content();
        // "Rating: 4.5 of 5 (12 votes)"
        return $outline->valueItem( $attribute, sprintf( '%.1f of 5 (%d votes)', $rating->attribute( 'rounded_average' ), $rating->attribute( 'rating_count' ) ) );
    }
}
```

```ini
[OutlineDatatypes]
Handler[ezsrrating]=myRatingOutlineHandler
# Handler[ezmatrix]=none leaves a datatype out
```

`$outline` gives what a handler writes with: `element( $text, $url )`, `valueItem( $attribute, $value, $url )`
("Name: value"), `listItem( $attribute, $children )` (a node named after the attribute), `name()`, `url()` (a path as a
full address with the siteaccess), `nodeUrl()`, `readableNode()`, `readableObjectNode()`, `readableObject()` (null for
what the user may not read), `urlById()`, `image( $attribute, $alias )`, `formatDate()`, `translate()`,
`setting()`. Return `null` to leave the attribute out; an empty attribute never reaches a handler. Each handler is
tested without a database in `tests/tests/kernel/classes/pageoutline/expNodeContentOutlineTest.php`: copy a test there
for yours.

## Exponential Layouts pages

On a site with Exponential Layouts, many pages are not drawn by their content view. The front page, a landing page or
a section page is drawn by the design's pagelayout from the page's layout: its zones and their blocks (lists, teasers,
titles, HTML), resolved for the page by the extension. The content view (`$module_result.content`) of such a page
holds little or nothing; a print sheet or an outline built from it alone would be an empty page.

The three page layouts of the layout sets (`print_pagelayout.tpl`, `opml_pagelayout.tpl`, `outline_pagelayout.tpl`)
therefore take the page from `design:layout_set/page_body.tpl`, which draws the page the way the pagelayout does:

1. It asks `fetch( 'layout', 'page_layout', hash( 'node_id', <node>, 'view_mode', 'full', 'layout_set', 'print' ) )`
   (class `expLayoutSetPage`) for the page's layout. That fetch calls the extension's
   `fetch( 'explayouts', 'resolve_layout_for_node' )` only when the module `explayouts` is there; it answers `false`
   without the extension, for a page without a layout, for a layout without a block and for a view mode not in
   `PageLayoutViewModes[]`.
2. A layout is drawn with `PageLayoutTemplate` (`design:explayouts/layout.tpl`, the design's own layout renderer,
   with `layout` and `module_result` as the pagelayout gives them), in a `{cache-block}` keyed by the layout set,
   the layout, the page, its content and the visitor's roles. Anything else is the content view, as before.
3. The print notes, the OPML outline and the outline browser are then built from that HTML.

The zones linked from a shared layout (the site's header, footer and pre-footer, the same on every page) carry
menus and site-wide lists that do not belong on a printout or in a page's outline; they are left out. The settings,
in `layout.ini [LayoutSetSettings]`:

```ini
[LayoutSetSettings]
# enabled or disabled: the layout of an Exponential Layouts page is the page
PageLayouts=enabled
PageLayoutViewModes[]
PageLayoutViewModes[]=full
PageLayoutTemplate=design:explayouts/layout.tpl
# exclude: zones linked from a shared layout are left out; include: they are drawn
LinkedZones=exclude
# zones left out by identifier
ExcludeZones[]
```

A layout set's own group may set `LinkedZones` and `ExcludeZones[]` for itself, for example a print layout that keeps
the pre-footer:

```ini
[print]
LinkedZones=include
ExcludeZones[]
ExcludeZones[]=header
ExcludeZones[]=footer
```

A site without Exponential Layouts changes nothing: the fetch is `false` and the page is the content view.

## React siteaccesses

A siteaccess whose pages a script draws in the browser (a React design, a single page application) answers the
server's request for a page with a shell, or with a design that has no content view templates of its own. A print
sheet, an OPML outline or the outline browser of such a page would be empty.

Such a siteaccess names, in its own settings, the siteaccess whose design draws the same pages on the server:

```ini
# settings/siteaccess/react/layout.ini.append.php
[LayoutSetSettings]
ClassicSiteAccess=site
# the layout sets drawn with that design (the default)
ClassicLayouts[]
ClassicLayouts[]=print
ClassicLayouts[]=opml
ClassicLayouts[]=outline
```

For a layout set in `ClassicLayouts[]`, the view `layout/set` (class `expLayoutSetClassic`) then draws the page with
the classic siteaccess's design list (`site.ini [DesignSettings] SiteDesign`, `AdditionalSiteDesignList[]`) and its
template overrides (`override.ini`), before any template of the page is drawn: the same content view templates and the
same Exponential Layouts zones and blocks as the classic site. Everything else stays the siteaccess's own: its
content, languages, URL prefix and links, so every link in the printout or the outline leads to the React pages
(`/react/...`).

- Only a siteaccess listed in `site.ini [SiteAccessSettings] AvailableSiteAccessList[]` is used, never the current
  one; a layout set not in `ClassicLayouts[]` keeps the siteaccess's own design.
- The change is for that request only, in memory. `ls-<siteaccess>` joins the request's cache variant key, which keeps
  the design base cache, compiled templates, `{cache-block}` and the content view cache apart from the siteaccess's
  own; a persistent Velocity worker puts the design back at the start of the next request.
- The front of a React site (its Node.js service) has to pass `/layout/set/` addresses to the kernel. The React media
  design does: an address without a node of its own is declined and answered by the kernel.

## Possible next

Ideas that the current design allows, none of which ships today:

- **More formats from the same reader.** `expRenderedHtml` already gives a clean DOM of a page's content. A Markdown
  layout (`text/markdown`) for writers and AI tools, a plain-text layout for e-mail, or an EPUB chapter could be
  added as layout sets with an operator each.
- **A JSON layout with the page's structure**, built like the OPML one, for apps that want the content of any page
  without the content API.
- **Choosing the layout by request header** (`Accept: text/x-opml`) instead of by address, with `Vary: Accept`.
- **Per-class print templates** shipped by the standard design (`Match[layout]=print`) for galleries, forms and
  products, where the generic content needs a different shape on paper.
- **QR codes** for each footnote address in the print layout, so a printed page's links can be opened with a phone.
- **OPML for whole subtrees**: the outline of a page followed by the outlines of the pages below it, bounded by depth
  (the outline browser does this in the browser already, one page at a time).
- **A layout picker in the website toolbar** that lists the layout sets of the site with their links.

## References

- `kernel/layout/module.php`, `kernel/layout/set.php`, `kernel/private/classes/views/layout/set.php`: the view.
- `settings/layout.ini`: the shipped layout sets and every key.
- `kernel/classes/explayoutset.php`: the layout of a request, redirects that keep it, the debug report.
- `kernel/classes/explayoutsetpage.php`, `design/standard/templates/layout_set/page_body.tpl`: an Exponential Layouts
  page drawn from its layout (`fetch( 'layout', 'page_layout' )`).
- `kernel/classes/explayoutsetclassic.php`: a React siteaccess's layout sets drawn with its classic siteaccess's design.
- `kernel/classes/pageoutline/exprenderedhtml.php`, `expprintlinknotes.php`, `exppageoutline.php`: reading the content,
  the print footnotes, the OPML outline.
- `kernel/common/exppageoutlineoperator.php`: the operators `print_link_notes` and `page_outline`.
- `design/standard/templates/print_pagelayout.tpl`, `opml_pagelayout.tpl`, `stylesheets/exp_print.css`,
  `javascript/exp_print.js`.
- `kernel/classes/eznodeviewfunctions.php`: the view cache key `layout`.
- `tests/tests/kernel/classes/pageoutline/`: the tests (no database).

---

Free documentation: [GFDL 1.3 or later](../help/free-documentation.md).

Page anchors stay out of the print and outline layouts (`[PageAnchorSettings] ExcludeLayouts`), and the OPML layout links each section's node to its anchor on the page (`page#anchor`). See [Page anchors](page-anchors.md).
