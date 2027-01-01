# The content checks: unreferenced objects, broken relations and missing files

Read this page if you tidy up a content tree (images and files nobody uses any more) or look for published pages
that link to or embed something a visitor cannot reach; and if you decide who may do that.

## In short

- **Unreferenced objects** (`/contentcheck/unreferenced/<node id>`): the published **assets** (images, files,
  media) below a node that **nothing uses**: no other object, no layout, no setting, no template, no role, no shop or
  newsletter entry, no dynamic collection, and no parent that shows them. Filter by class, sort, page through them,
  and move the ticked ones to the trash, after a confirmation and only those you may remove. Pages, folders, users
  and other content are never listed: they are reached through the tree.
- **Broken relations** (`/contentcheck/brokenrelations/<node id>`): visible, published content that refers to an
  object or node that was deleted, is in the trash, is hidden or was never published, with the source, the field,
  the target, its state and what to do about it, and a link to edit the source; and on the first page the layouts
  whose blocks, collections or rules name such content. Read only.
- **Storage files** (`/contentcheck/storage/<node id>`): the files in `var/<site>/storage` that no content uses
  (orphan files), with their size and age and the totals, and the file-system problems of the files content uses
  (wrong owner or mode, empty, a name or path that does not match). Orphans can be moved to a quarantine, restored
  from there and deleted from there; owner and mode can be fixed. Nothing is ever deleted from the storage itself.
- Every check starts where you choose: the whole tree, the websites, Media, one site or section under the content
  root, or any node through the node picker; your choice is remembered (see [Where a check starts](#where-a-check-starts)).
- **Missing files**, a target of the broken relations (**Missing files in var/<site>/storage**): images, files and
  media whose file is missing from the storage (or the cluster's), in the published version and in drafts, and
  images whose aliases are missing or out of date. See [Missing files](#missing-files).
- Both are in the Setup menu and on the Setup overview (group Content model), and in the context menu of the content
  tree and the sub-items list (**Advanced > Unreferenced objects in subtree**, **Broken relations in subtree**),
  which open them for that node.
- Three policies of the new module `contentcheck`: `unreferenced`, `trash` and `brokenrelations`. Every list shows
  only what the user's `content/read` allows. Only Administrator has them in a new installation.
- Administration siteaccesses only. Moving to the trash is the kernel's own removal and is recorded in the audit
  as any removal to the trash (`content.node.remove.trash`).
- On the command line, report only: `./console exp:content-check` (`bin/php/contentcheck.php`), see
  [On the command line](#on-the-command-line).

## What "unreferenced" means

A published page is reached by navigation, menus, search and its address whether or not anything links to it, so
"nothing links to it" says nothing about whether it is needed. The list is therefore limited to **assets**: objects
of the classes in `contentcheck.ini [UnreferencedSettings] AssetClassList[]` (by default `image`, `file`, `video`,
`audio`, `flash`, `quicktime`, `windows_media`, `real_video`), which matter only when something uses them.

An asset is **unreferenced** when all of these hold:

1. it is published, its main location is below the node, and you may read it;
2. **every location's parent only stores it**: the parent's class is in `StorageParentClassList[]` (by default
   `folder`). An image below a gallery, an article, an event or a landing page is shown by that parent's template,
   so it counts as used ("shown by its parent");
3. no **relation row** refers to it (see below), and
4. nothing in the **reference index** names it: by object id, by the id of any of its locations, by its or its
   locations' remote id, by its path (URL alias), or by the path of one of its files; and no **dynamic collection**
   lists it.

Objects with sub-items are left out unless asked for. Published objects without any location are counted (for a user
who may read everything) but not listed: nothing can reach them, and the trash needs a location.

## What counts as a reference

### Relation rows

The relations the kernel keeps in `ezcontentobject_link`, of every type: object relations (common), relation fields
(attribute), and the embed and link relations the rich text editor registers. A relation counts when it comes

- from the **published version**, a **draft**, an **internal draft** (an edit in progress), a **pending** or a
  **queued** version, and
- from an object that is **published** or a **draft object** (never published yet).

These do **not** count: relations from an object **in the trash**, from **old (archived), rejected or repeat
versions**, and an object's relation **to itself**. So an image that only a draft uses is not listed (the draft may
still be published); an image that only a trashed page used is listed. When the trashed page is restored, its embed
shows as a broken relation.

### The reference index

Many references never make a relation row: content imported straight into the database, datatypes that do not
register relations, and everything outside the fields. The checks read them into a **reference index**
(`expContentCheckReferences`), from the same counting versions and objects as above:

| Source | What is read |
|---|---|
| Fields | `ezobjectrelation` (`data_int`), `ezobjectrelationlist` (`contentobject-id`, `node-id`), `ngenhancedlink` (an internal link's id, which may be an object or a node and writes no relation row: both count), and in the text of any field: `object_id`/`node_id` of links and embeds, `ezobject://`, `eznode://`, `ezcontent://`, `ezlocation://`, `exp-remote-location://`, `content/view/<mode>/<node>`, `content/download/<object>`, storage file paths (`var/.../storage/...`, looked up in `ezimagefile`, `ezbinaryfile`, `ezmedia`) and internal paths of links (`href="/media/images/logo"`, compared with the URL alias with or without a site access prefix or host) |
| Links | the `ezurl` table (links of rich text and URL fields), custom URL aliases (`ezurlalias_ml`, `is_alias`), URL wildcards |
| Layouts | collection items (the `value_id` of a location item is a **node** id, of a content item an object id), dynamic collections (their parent node and topic content; the children or the subtree of the parent, of the classes the collection lets through; a collection of the current location lists below the nodes its layout's rules target: the children of a node target, everything below a subtree target, and, for a rule without such targets, a shared layout or a layout without rules, anywhere, limited to parents of the classes of the rule's class conditions), block parameters (links as `exp-remote-location://<remote id>`, `ezlocation://`, `ibexa-location://` through `explayouts.ini [NexusNodeMap]`; ids in parameters named for content, images or nodes; HTML with storage paths or links), rule targets (node, subtree, content, paths). Every status, so a draft's blocks count; a shared layout's blocks are rows like any other |
| Settings | every settings file (`settings/`, its siteaccess and override directories, every extension's `settings/`): the whole numbers in a setting whose block or name speaks of nodes, objects, roots, parents, subtrees, containers or folders (`RootNode`, `MediaRootNode`, `TopNodeID`, `NexusFooterMenuID[]` ...), remote ids there, and `content/view/...` paths in any setting (`IndexPage`) |
| Templates | literal ids in the templates of every design: `hash( 'node_id', 58 )`, `parent_node_id`, `object_id`, `content/view/full/77` |
| Roles | role assignments limited to a subtree, policies limited by node, parent node or subtree |
| Tables | the columns of `ObjectColumns[]`, `NodeColumns[]` and `NodeListColumns[]`: by default the shop (product collections of baskets, wish lists and orders), collected information, pending actions, role assignments, subtree notifications, bookmarks, where drafts will be placed (`eznode_assignment`), and the newsletter (edition articles, sends, tracked links, schedules, approvals, lists). A table that does not exist is skipped, so an extension's tables can be added |
| Newsletter | the article pools: their parent nodes, and the children of those of the pool's classes |

`eztags` was checked and adds nothing: a tag link goes from an object to a tag, never to an object.

### What cannot be known

- A template that **computes** an id (`fetch( 'content', 'node', hash( 'node_id', $id ) )`), PHP code with an id,
  and anything outside this installation (another site, a newsletter already sent, a bookmark in a browser). Check
  an asset before you remove it when such code exists; the trash keeps it restorable.
- Settings are read by the names of their settings: a node id in a setting named otherwise is not seen.
- Ids of **imported content**: a site built from content of another installation may keep that installation's ids
  (the media site demo keeps them in enhanced links and layout component parameters) and resolve them in its
  templates by remote id or with an offset. Unless `[ReferenceSettings] ImportedIdRemotePatterns[]` and
  `ImportedIdObjectPatterns[]` name the same patterns, such a link shows as broken and its target may be listed
  as unused.
- An index older than `IndexTTL` (see [Settings](#settings)) may miss what was added since; the move to the trash
  always builds it again.

If a source cannot be read, the list shows nothing and says so: an incomplete index would call used content unused.

## Unreferenced objects

Open **Setup > Unreferenced objects**, or **Advanced > Unreferenced objects in subtree** in the context menu of a
node. Without a node in the address the list starts at the content tree's top node (`content.ini [NodeSettings]
RootNode`).

- **Listed** are the unreferenced assets whose **main location** is below the node (not the node itself). An object
  with locations elsewhere as well is listed under its main location; the column Location says how many it has.
- **Objects with sub-items** are left out unless **Also objects with sub-items** is ticked.
- **Classes**: the asset classes; none chosen lists every one of them.
- **Order by** name, class, last modified, published or object id, ascending or descending. The order is stable
  across pages (the object id breaks ties).
- **Columns**: name (a link to the node, with a Hidden tag for a hidden location), class, size, last modified and
  location (the path of the main location, the number of locations, and the number of sub-items when they are shown).
  The **size** is that of the files of the current version (image, binary file, media), read from the storage or
  the cluster for the rows of the page only; `–` for an object without files or whose files are missing.
- **Per page**: the sizes of `admininterface.ini [PaginationSettings]` (10, 25, 50 unless configured), kept as the
  preference `admin_contentcheck_list_limit`.
### Moving to the trash

Tick objects and press **Move ticked objects to the trash**. A row has a box only when you may move it: you hold
`contentcheck/trash`, you may remove its main location, and it has no sub-items. The next page lists every ticked
object with what will happen to it, and asks you to confirm. Only on **Move … objects to the trash** does anything
happen.

At the confirmation and again when it is done, each object is checked anew. It is moved only when

- it is still a published asset and **nothing uses it now**, judged against a reference index built at that
  moment (a relation, a layout block or anything else added in the meantime keeps it);
- you may read it and remove **every one of its locations** (`content/read`, `content/remove`);
- **none of its locations has sub-items**, hidden ones and ones you may not read included: the action moves single objects; remove a container from the content
  tree, where its sub-items are shown;
- its class allows the trash, it has no version waiting to be published, and no content job holds it.

The objects go to the **trash**, never deleted permanently, through the kernel's own removal (the operation
`content/delete` with `move_to_trash`, as **Remove** in the content tree), one object at a time: one that fails
leaves the others done. Workflows, caches and the search index are handled by that operation. Each is recorded
in the audit as `content.node.remove.trash` with who did it, and can be restored from the trash. The form posts with
the session's form token (and ezformtoken's); another method than POST is refused.

At most `MaxTrashBatch` objects (50) are taken from one confirmation; the page says so when more were ticked. The
confirmation is bound to exactly the objects it shows and to your session: when the objects or your access changed
in between, nothing is moved and the list says so.

## Broken relations

Open **Setup > Broken relations**, or **Advanced > Broken relations in subtree** for a node. Without a node the content
tree's top node is checked (`content.ini [NodeSettings] RootNode`); enter 1 to check the whole tree (Media, Users and
the other top nodes as well), which needs an unlimited `content/read`.

**Sources** are published objects whose main location is visible (not hidden, not below a hidden node), below the
node and not below an excluded one, that you may read. Of each source's **published version** the check reads

- its relations in `ezcontentobject_link` (object relations, relation fields, and the embed and link relations of its
  rich text), and
- the links and embeds in the text of its **XML fields** (`XmlDatatypes[]`, `ezxmltext` by default): `object_id` and
  `node_id` of `<link>`, `<embed>` and `<embed-inline>`, in every language. These still name an object or node after
  it was deleted, when its relation rows went with it;
- the data of its **relation fields** (`ezobjectrelation`, `ezobjectrelationlist`, `ngenhancedlink`), which name a
  target also where no relation row was written (an import; an enhanced link never writes one). An enhanced link's
  id is judged as the object, or as the node when no object has that id.

With the first page, for a user who may read all content, the **Layouts** section lists what the layouts name that
a visitor cannot reach: manual collection items (by node or object), the parent node of a dynamic collection (mapped
through `[NexusNodeMap]` as the layouts do), block links (`exp-remote-location://`, `ezlocation://`) and rule
targets by node or subtree, with the layout, the block or rule, and the target's state. Fix them in the layout
editor.

A **target** is reported when it is

| State | Meaning |
|---|---|
| Deleted | there is no object (or node) with that id any more |
| In the trash | the object is in the trash, or the node is (a node link or embed) |
| Hidden | every location of the object is hidden or below a hidden node; or the linked node is |
| Never published | the object is a draft that was never published |
| Without location | the object is published but has no location in the tree |
| Not available to you | with a limited `content/read`: the target has no location you may read, whatever its state |

A target that is fine is not listed, and neither is a source's relation to itself. A relation of the rich text and
the link in its text are one finding; the field is the one whose text holds the link.

Each finding shows the **source** (a link to its node, its class and object id), the **field** (the field's name,
the language for a link in rich text, and the way: link, embed, inline embed, object relation, relation field), the
**target** (object or node id; the name only of a target that is never published or without location and that you
may read: a deleted, trashed or hidden target is shown by its id and state only; a target you may not read as "not
available", see [What you may not read](#what-you-may-not-read)), its **state** with **what to do** (remove the
reference or choose another target; restore it from the trash; reveal it; publish it; give it a location; ask
someone who may read it), and an **Edit** button when you may edit the source. The filters:

- **Below node**: the subtree to check (1 checks the whole tree).
- **Leave out the nodes below**: node ids, separated by commas (up to 20); the sources below them are not checked,
  for example the Users and the Design subtree.
- **Targets**: the states to report.
- **References**: links and embeds in rich text, object relations and relation fields, or both.

### Pages

The check walks the sources by object id, `ChunkSize` objects (200) with one set of queries, and stops when a page
of findings is full or `ScanLimit` objects (5000) were checked. **Next page** goes on after the last object checked;
the page header says how many objects were checked and after which object. A page always ends after the whole of
one source, so it can show a few findings more than its size. There is no total: counting would mean reading the
whole tree, which is what the pages avoid. **From the start** begins again.

## Where a check starts

Each check has a **start location** field (the node id) and, beneath it, two rows of buttons:

- the **quick scope buttons** of `contentcheck.ini [ScopeSettings] PresetList[]`: **Whole tree** (node 1, for users
  with an unlimited `content/read`), **Websites** (the content root, `content.ini [NodeSettings] RootNode`) and
  **Media** (`MediaRootNode`), then **Choose with the node picker**, which opens the shared node picker
  (content/browse) and comes back to the same check. Users and any other node are reached through the picker. Other
  keys for the list: `users` (**Users**), `setup`, `design`, a node id or any URL alias path such as `media/images`
  (these show the node's name). A button whose node does not exist or that you may not read is left out. The content
  and media roots are the ones of `content.ini [NodeSettings]`; set them there;
- the **sites and sections** under the content root: one button per visible child of the content root you may read
  (not hidden, not invisible), in the content root's own sort order, so a check can start in one site's or
  section's subtree. Read live from the content tree on every page; names are escaped. At most `SiteRowLimit`
  (default 12); with more, **More…** opens the node picker at that level (`contentcheck/scope/<view>/<node
  id>/<start node id>`; a cancel goes back to the check where it was). The site the start location lies in is
  outlined. `SiteRow=disabled` hides the row; `SiteRowParent` (default `content`) takes another preset key, a node
  id or a URL alias path as the level to list.

The current start location's button is marked (`aria-current="true"`, the primary color). Every button is a plain
link to `contentcheck/<view>/<node id>`, so it works without JavaScript, by keyboard (Tab, Enter) and wraps on
phones; the storage files keep the list shown (`/(show)/...`). A check reads its node from the posted form (`NodeID`), else
from the address (`contentcheck/<view>/<node id>`), else from your last choice, else the content tree's top node. A
node given in the form or the address becomes your last choice (the preference `admin_contentcheck_scope`), so the
next check opens there; the address always carries it, so a link to a check shows the same subtree to everyone who
may read it.

```ini
# settings/override/contentcheck.ini.append.php
[ScopeSettings]
PresetList[]
PresetList[]=tree
PresetList[]=content
PresetList[]=media
PresetList[]=users
SiteRow=enabled
SiteRowParent=content
SiteRowLimit=12
```

The selector is one template, `design:contentcheck/scope.tpl` (the same file in design/admin and design/admin4),
included in the filter form of every check; the view passes `expContentCheckScope::forTemplate( $nodeID, '<view>' )`
(a third argument lists plain view parameters the links keep, e.g. `array( 'show' => 'problems' )`). Its styles are the shared component `.a4-quickpick` in
`stylesheets/components.css`, and the presets and rows come from `expNodeQuickPick`, which other pages' quick location
buttons share (`quick-location-buttons.md`). The views that take a start location (and that the node picker may return to) are
listed in `ViewList[]`; another check adds its view there.
## Options in the address

The options of every check are view parameters, never a query string (a `?Show=` or `?Kind[]=` is not read):

| View | View parameters |
|------|-----------------|
| `contentcheck/unreferenced/<node id>` | `(class)` (class ids, comma separated), `(sort)`, `(order)`, `(containers)/1`, `(selectall)/1`, `(offset)` |
| `contentcheck/brokenrelations/<node id>` | `(exclude)` (node ids), `(kind)`, `(relation)` (comma lists, `none` for none ticked), `(after)`, and of the missing files `(problem)`, `(version)`, `(selectall)/1`, `(file_offset)` |
| `contentcheck/storage/<node id>` | `(show)` (orphans, problems, quarantine), `(sort)`, `(order)`, `(kind)` (comma list or `none`), `(selectall)/1`, `(offset)` |

For example `contentcheck/brokenrelations/58/(kind)/deleted,trash/(after)/1200`. The filter forms are sent with POST
(they carry the form token) and answered with a 303 to that address, so a filtered list can be bookmarked and shared.

## One layout

Every check has the same order: the **start location**, the **filters** (a group of choices has **Select all** and
**Select none**, buttons after **Show** so that Enter still shows the list), the **results header** ("X to Y of N"), the
**table**, whose header box ticks or clears every row of the page and shows "n of m selected" (without JavaScript:
**Select all on this page** and **Select none**), the **bulk actions** (the ticked rows, or "all N results": the whole
list with its filters, at most one batch, always with the plan or the confirmation first) and the **pager** (page
sizes and page links, the filters kept in the address). The parts are shared templates in `contentcheck/`:
`scope.tpl`, `filter_choice.tpl` (`group=`, posted as `<group>Choice=all|none`; "none" is kept in the address as `/(<group>)/none`), `results_head.tpl`, `select_all.tpl`,
`bulkbar.tpl` (with `select_count.tpl`), `pager.tpl` (`offset_name` for a second list on a page) and
`contentcheck_select.js`.

## Storage files

Open **Setup > Storage files**. The page shows the last **scan** of the storage directory (`var/<site>/storage`,
the directories of `ScanDirectoryList[]`: `images`, `images-versioned`, `original`) and three lists:

- **Orphan files**: files no content uses, with their path, size, age, owner and mode, and the totals (count and
  bytes). They belong to no content, so the start location does not apply: the whole storage is listed. Order by
  path, size or age.
- **File problems**: files content uses, of the objects below the start location that you may read, with
  - **Wrong owner**: another owner than `ExpectedOwner` (empty: the owner of the storage directory);
  - **Wrong mode**: missing bits of the expected mode (`FileMode`, empty: `site.ini [FileSettings]
    StorageFilePermissions`); more bits are not a problem;
  - **Empty file**: zero bytes;
  - **Name differs in case**: the image XML names a file that is missing, but one with the same name in another case
    is there;
  - **Path differs from its parts**: an image's `url` is not its `dirpath` and `filename`;
  - **In another type directory**: a file or media file is not in `original/<first part of its MIME type>/` but in
    another type's directory.

  A file that is missing altogether is not listed here; the missing files check reports it.
- **Quarantine**: the files in the quarantine, by date, to restore or delete.

### What counts as used

A file is used when any of these names it, from **every** version and object state (also old versions and the trash:
an image of an old version is still shown in the history and restored with it):

1. `ezimagefile` (every image and alias file);
2. the image XML (`data_text`) of the attribute its directory names (`.../<attribute id>-<version>-<language>/`), by
   `url` or by `dirpath` and `filename`, of the original or any alias;
3. `ezbinaryfile` or `ezmedia`, by its name (files and media are stored as `original/<type>/<name>`);
4. the [reference index](#the-reference-index): a storage path in the text of any field, a layout block, a setting or a
   template.

A file younger than `MinAge` (a day) is never an orphan: an upload writes the file before its row. Paths in
`IgnorePathList[]` (by default `images/_video-thumbnails`, a cache of the media theme) are never listed. Symbolic links
are not followed. When the reference index cannot be read completely, the page says so and nothing can be moved.

### The scan

The scan reads `ScanBatchSize` files (2,000) at a time and judges them with one set of queries per batch; in the
browser a step runs for `StepSeconds` (4) and the page goes on by itself (a small script presses **Continue the
scan**; without it, press it). **Stop here** keeps what was read; **Continue the scan** goes on later, **Start again**
from the beginning. The scan then reads the image attributes and the file and media rows in chunks for the name and
path problems. Its state and result are kept in the cache directory (`contentcheck/storage-scan.json`); at most
`MaxListed` orphans and problems (5,000) are kept, the totals count all. On a large storage run the command line.

With a **cluster** file handler other than the file system (DFS, database) the files are read from its table
(`ezdfsfile`, `ezdbfile`); owner and mode are not checked and nothing can be changed: report only.

## Quarantine

Nothing is ever deleted from the storage. The actions, each for the ticked files of a list:

| Action | What it does | Policy |
|---|---|---|
| Move to the quarantine | moves orphans to `var/<site>/storage-quarantine/<date>/<their path below the storage>` (`QuarantineDirectory`), and records them in `.manifest.jsonl` there | `contentcheck/quarantine` |
| Restore | moves a quarantined file back to its place, never over a file that is there now | `contentcheck/quarantine` |
| Delete permanently | deletes a file from the quarantine; the confirmation needs the box "I understand ..." as well | `contentcheck/quarantine` |
| Fix owner and mode | sets only the expected owner and mode of a used file, nothing else | `contentcheck/permissions` |

Every action is a **dry run** first: the next page lists every ticked file with what would happen to it, and changes
nothing. Only **Confirm** does it, posted with the session's form token (and ezformtoken's) and a confirmation token
bound to exactly the files shown and to your session. Every file is checked again when it is done: a file that content
uses now, that is younger than `MinAge`, that is a link, that lies outside the storage or the quarantine, or whose
destination is taken, is left as it is. At most `MaxActionBatch` files (200) are taken from one confirmation. Each
action is recorded in the audit (`content.file.orphan.quarantine`, `content.file.orphan.restore`,
`content.file.orphan.delete`, `content.file.permissions.fix`, with the number of files, their bytes and their paths;
a refusal for a missing policy as `content.file.orphan.refused`).

**Owner and mode**: changing the owner needs root; changing the mode needs root or the file's owner. The plan says for
each file whether this server process can do it. Where two users write the storage (an application server running as
root and PHP-FPM as the site user, so some files end up owned by root), run the command line as root:
`./console exp:content-check --storage --fix-permissions` (a dry run), then with `--apply`.
## Missing files

Tick the target **Missing files in var/<site>/storage** on **Broken relations** (`/(kind)/...,missing_file`; Setup >
Content model > Broken relations, or the context menu's **Broken relations in subtree**) and the page lists, below the
broken relations, the file-backed fields of the content below the node whose file is not where the field says it
is, and the images whose aliases are missing or out of date. Ticked alone, no relation is checked and only the
missing files are listed. Two more filters appear with it: the problems and the versions. Each row shows the object (with a link to its node), the field and its language,
the version (published or draft), the **expected path** below `var/<site>/storage`, the time the version was last
modified (and, for an alias, the file's own time), and the problem:

| Problem | Meaning |
|---|---|
| **File missing** | the original file of the field version is not in the storage (an image original, a binary file, a media file) |
| **Alias missing** | the image's XML names an alias (e.g. `small`, `reference`) whose file is not there; the original is |
| **Alias out of date** | an alias made with other `image.ini` settings (its key differs from the alias's key now), before the aliases were last expired, or older than the original |
| **Alias never made** | an alias of `image.ini` the image does not have yet; normal (aliases are made when an image is first shown in them), so it is only listed when ticked |

- **Which fields**: every datatype named in `[MissingFileSettings] Handlers[]`: `ezimage` (the original and every
  alias its XML names), `ezbinaryfile` and `ezmedia` (the file in their table). An extension adds its own datatype
  with a class that implements `expContentCheckFileHandler`; a datatype that keeps its file in a table with the
  columns of `ezbinaryfile` only needs `Handlers[<datatype>]=expContentCheckFileTable` and `Tables[<datatype>]=<table>`.
- **Which versions**: the published version and the drafts (draft, internal draft, pending) of published objects
  whose main location is below the node; filter with **Published version** and **Drafts**. Archived versions are not
  checked: nothing shows them.
- **Where**: every file is looked up through `eZClusterFileHandler`, so on a cluster (DFS) the cluster's storage
  counts, not the local disk of one server.
- **Pages**: the list has a total ("1 to 25 of 446"), page links and the page size of the broken relations
  (`ItemsPerPageList_contentcheck_brokenrelations[]`); its pages are `(file_offset)` in the address, apart from the
  relations' own. To have a total, every object below the node is walked (`ChunkSize` objects, 200, per set of
  queries, at most `ListLimit`, 50,000; with more the list says so), and the findings are kept `ListCacheTTL` (60)
  seconds per user and filters, so the next pages do not walk them again; a resolution forgets them. The whole tree
  of the demonstration site (714 objects, 446 findings) takes 2.4 s; the next pages a few milliseconds.
- **Marked for review** shows on a row someone marked (see below), until the row is resolved.

### Resolving

Tick rows and choose what to do with them, or use a row's own button. The next page is always a **preview**: every
chosen row with what will happen to it, or why it cannot be done. Only a **POST** of that preview with the form
token and a confirmation token bound to exactly the rows shown does anything; if the files or your access changed
in between, nothing is done and the list says so.

- **Selecting**: the box in the table's header ticks or clears every row of the page and shows a mixed state when
  some are ticked; "N of M selected" counts them (`contentcheck_select.js`, the same as the other lists of the
  checks). Without JavaScript, **Select all on this page** and **Select none** do the same on the server
  (`/(selectall)/1`). When there are more pages, **Preview for all N results** takes every row of
  every page with the same filters, at most `MaxFixItems`, and shows the preview as well.
- The filter groups **Missing files: problems** and **Missing files: versions** have **Select all** and **Select
  none** buttons (submit buttons, so they work without JavaScript); with none ticked nothing is looked for.

| Action | What it does | Offered for |
|---|---|---|
| **Regenerate the aliases from the original** | removes the alias entries from the image's XML and makes each alias again from the original, as the image datatype does when an image is first shown (the files are written at their paths); the original is not changed | alias missing, out of date or never made |
| **Restore from another version** | copies the file of another version of the same field that still has it (the published version first, then the newest) to the expected path; an image then gets its aliases again | file missing |
| **Re-upload or replace the file** | puts an uploaded file at the expected path: it must have the same extension (never a script, HTML or SVG), and an image must be an image; `MaxReplaceSize` limits the size | file missing |
| **Remove the dead reference** | empties the field in that version (the image XML, or the row of the file table): it no longer names the missing file; the database only. A required field must be filled again at the next edit | file missing |
| **Mark for review** | marks the field version (who, when, the problem; in `ezsite_data` as `contentcheck.review.<attribute id>.<version>`), so someone can look at it later | every row |

- Nothing is ever deleted and nothing is overwritten: a file that came back in between is left alone (**A file is
  at the expected path now**), and each row is checked again against the storage just before it is done.
- The chosen rows are done `FixBatchSize` (10) at a time; between the batches the page shows the progress and goes
  on by itself (unless **Go on with the next batch by itself** is unticked, or you press a key or click), or with
  **Go on with the next batch**; **Stop here** goes back to the list. At most `MaxFixItems` (200) rows at once.
- Every row needs `content/edit` on its object (marking for review: `content/read`), on top of the policies below.
- Every row done or not done is recorded in the audit (channel `content`), with the object, the expected path, the
  field, version and language, and the result:

| Event | Action |
|---|---|
| `content.file.alias.regenerate` | Regenerate (also after a restore or a replacement of an image) |
| `content.file.restore` | Restore from another version (with the source version and path) |
| `content.file.replace` | Re-upload or replace |
| `content.file.reference.remove` | Remove the dead reference |
| `content.file.review.mark` | Mark for review |

How to look into a missing file, step by step: [Missing files and image aliases](../../guides/missing-files.md).
## Who may use them

| Policy | Opens |
|---|---|
| `contentcheck/unreferenced` | the list of unreferenced objects |
| `contentcheck/trash` | with `unreferenced`: moving them to the trash; each object needs `content/remove` as well |
| `contentcheck/brokenrelations` | the list of broken relations, and with the target "Missing files" the missing files |
| `contentcheck/fixfiles` | with `brokenrelations`: resolving missing files; each object needs `content/edit` as well (marking for review: `content/read`) |
| `contentcheck/storage` | the storage files: the scan, the orphans, the file problems and the quarantine list |
| `contentcheck/quarantine` | with `storage`: moving orphans to the quarantine, restoring them, deleting them there |
| `contentcheck/permissions` | with `storage`: setting the expected owner and mode of used files |
| `contentcheck/brokenrelations` | the list of broken relations, and with the target "Missing files" the missing files |

The policies have no limitations; what each list shows is limited by `content/read` (as a subtree fetch is, in its
SQL), and what may be moved by `content/remove`.

### What you may not read

What you may not read is left out completely, with the permission condition in the SQL of every query, not only in
what is drawn: from the lists, the counts, the pages and **Next page**, the number of objects checked, the locations
and sub-items a row shows, and the excluded subtrees (a node id you may not read is ignored like an unknown one).
Nothing of it is counted, named or logged. Adding or removing content you may not read changes nothing you see.

- **Broken relations**: a source you may not read is not checked. A target you may not read is shown as **Target
  not available** with the state **Not available to you**, without its id and without telling whether it is
  deleted, in the trash, hidden or fine: all look the same, so the list says nothing about content you may not see.
  With an unlimited `content/read` every target shows its real state and id.
- **Unreferenced objects**: whether an object you may read is unreferenced is decided against **every** reference,
  also from objects you may not read, and an object with sub-items you may not read is not offered for the trash;
  otherwise content in use would go to the trash. That an object you may read is missing from the list is
  therefore a weak hint that something refers to it (or lies below it). This cannot be avoided without offering
  referenced content for the trash; nothing about that something (number, name, id, class) is shown anywhere, and
  there is no view that says why an object is not listed. A start node you may not read answers as not found. A new
installation gives them to Administrator only (which holds every policy). Give them to a role for the people who
tidy up the content, not to every editor: the lists show the content of the whole subtree at once.

The context menu entries appear only for users with the matching policy. The Setup links use the same policies
(`PolicyList_unreferenced_objects[]`, `PolicyList_broken_relations[]` in `menu.ini`).

### Requests that are refused

`contentcheck/trash` takes only POST (405 otherwise), with the form token of the checks (a session secret) and, when
the extension is active, the token of `ezformtoken` (403 otherwise). The move itself needs the confirmation token
of the plan shown. Ids are read as whole numbers only; everything else in a request is left out. The checks answer
404 outside the administration siteaccesses and when `Enabled=false`.

## Settings

`settings/contentcheck.ini`; override it in `settings/override/contentcheck.ini.append.php`.

```ini
[ContentCheckSettings]
# true | false: with false the checks answer 404 everywhere
Enabled=true
# The siteaccesses they answer on; empty: every siteaccess with an administration design
SiteAccessList[]

[UnreferencedSettings]
# The classes the list covers (assets); pages, folders and users are never listed
AssetClassList[]=image
AssetClassList[]=file
AssetClassList[]=video
...
# An asset is listed only when every location's parent is of one of these classes
StorageParentClassList[]=folder
# At most this many objects moved to the trash in one confirmation (1 to 200)
MaxTrashBatch=50
# How long the reference index is kept, in seconds
IndexTTL=600
# false on very large installations: only the CLI script or the cronjob part builds the index
BuildOnRequest=true
# Fields read per query while building the index; candidates judged for one list at most
ScanChunkSize=2000
CandidateLimit=20000
# Table columns whose ids keep an object or node from being unreferenced (a missing table is skipped)
ObjectColumns[]=ezproductcollection_item.contentobject_id
ObjectColumns[]=cjwnl_edition_article.contentobject_id
...
NodeColumns[]=ezsubtree_notification_rule.node_id
NodeColumns[]=ezcontentbrowsebookmark.node_id
NodeColumns[]=eznode_assignment.parent_node
NodeListColumns[]

[ReferenceSettings]
# Ids of imported content, resolved as the site resolves them (%id, %id+N); the media site demo:
#ImportedIdRemotePatterns[]=media-o-%id+776
#ImportedIdRemotePatterns[]=media-o-%id
#ImportedIdObjectPatterns[]=%id+776

[BrokenRelationsSettings]
# The datatypes whose text is read for links and embeds
XmlDatatypes[]
XmlDatatypes[]=ezxmltext
# Objects checked with one set of queries (10 to 1000)
ChunkSize=200
# At most this many objects checked for one page (ChunkSize to 100000)
ScanLimit=5000

[MissingFileSettings]
# The class that says which files a field of a datatype stands for (expContentCheckFileHandler)
Handlers[ezimage]=expContentCheckFileImage
Handlers[ezbinaryfile]=expContentCheckFileTable
Handlers[ezmedia]=expContentCheckFileTable
# The table of each datatype handled by expContentCheckFileTable
Tables[ezbinaryfile]=ezbinaryfile
Tables[ezmedia]=ezmedia
# The aliases looked for by "Alias never made"; empty: every alias of image.ini
AliasList[]
# Objects checked with one set of queries (10 to 1000); objects walked for the list at most,
# and how long its findings are kept for its pages (seconds; 0: walked again for every page)
ChunkSize=200
ListLimit=50000
ListCacheTTL=60
# Rows in one resolution at most (1 to 1000); rows done per request (1 to 200)
MaxFixItems=200
FixBatchSize=10
# The largest replacement in bytes; 0: what PHP takes
MaxReplaceSize=0
# enabled: the cronjob part contentcheck also counts the missing files and alias problems
CronjobReport=disabled
```

```ini
[ScopeSettings]
# The presets: tree, content, media, users, setup, design, a node id or a URL alias path
PresetList[]=tree
PresetList[]=content
PresetList[]=media
PresetList[]=media/images
PresetList[]=users
# The views that take a start location
ViewList[]=unreferenced
ViewList[]=brokenrelations
ViewList[]=storage

[StorageSettings]
ScanDirectoryList[]=images
ScanDirectoryList[]=images-versioned
ScanDirectoryList[]=original
IgnorePathList[]=images/_video-thumbnails
ScanBatchSize=2000
StepSeconds=4
MaxListed=5000
# seconds; a younger file is never an orphan
MinAge=86400
# empty: the owner of the storage directory / site.ini StorageFilePermissions
ExpectedOwner=
FileMode=
QuarantineDirectory=storage-quarantine
MaxActionBatch=200
```

Page sizes: `admininterface.ini [PaginationSettings] ItemsPerPageList_contentcheck_unreferenced[]` and
`ItemsPerPageList_contentcheck_brokenrelations[]` (also the page size of the missing files).

## On the command line

Report only; nothing is changed or moved:

```
./console exp:content-check --build-index            # build the reference index (as the cronjob part does)
./console exp:content-check --unreferenced --node=2  # every unused asset below node 2
./console exp:content-check --broken --node=2        # every broken relation below node 2, and the layouts'
./console exp:content-check --why=123,456            # what uses objects 123 and 456 (the first reference found)
./console exp:content-check --unreferenced --json    # the same as JSON
./console exp:content-check --storage                # scan the storage files: orphans and file problems (totals)
./console exp:content-check --storage --quarantine --dry-run        # which orphans would be quarantined
./console exp:content-check --apply --storage --quarantine                  # move them (each checked again)
./console exp:content-check --storage --fix-permissions --dry-run   # which owners and modes would be set
```

`--storage` runs the whole scan and keeps it for the page; `--quarantine` and `--fix-permissions` change files only
without `--dry-run`, and record each batch in the audit like the page does.

Missing files and their resolutions; only `--fix` changes anything, and `--dry-run` shows its plan instead:

```
./console exp:content-check --missing-files --node=2                 # every missing file and alias problem below node 2
./console exp:content-check --missing-files --problems=missing --versions=published
./console exp:content-check --missing-files --fix=regenerate --dry-run  # what regenerating every finding would do
./console exp:content-check --apply --fix=restore --items=123-4,125-2       # restore two field versions (<attribute id>-<version>)
./console exp:content-check --apply --fix=replace --items=123-4 --replace-with=photo.jpg
./console exp:content-check --apply --fix=review --items=123-4             # mark for review
```

`--fix` takes `regenerate`, `restore`, `replace`, `remove` or `review`; without `--items` it takes every finding of
`--missing-files` below `--node`. It plans, checks and audits exactly as the administration does (the same
`content/edit` checks for the `--login` user, the same batches, the same audit events). Exit code 2 when a row could
not be done.

The lists are those of the user given by `--login` (default `admin`). Exit code 0 when nothing is found, 1 when
something is, 2 on an error and when a storage scan could not read every reference (it says that it is incomplete).
On a very large installation set `BuildOnRequest=false` and run the cronjob part
`contentcheck` (`php runcronjobs.php contentcheck`) more often than `IndexTTL`.

## Performance

**The reference index** reads, once: every field of the counting versions whose text looks like a reference, in
chunks by attribute id (`ScanChunkSize`), the `ezurl` table, the layout tables, the settings files and the templates.
It is kept in the cache for `IndexTTL` seconds. On a demo installation on SQLite (1,100 objects, 12,000 fields, 650
layout blocks, 4,700 templates, 800 settings files) it is built in 2.5 to 4.5 s; the list then takes a few hundred
milliseconds. Where building it on a request is too slow, set `BuildOnRequest=false` and build it with the cronjob
part `contentcheck`.

**The unreferenced list**: the candidates (assets below the node with no relation row, at most `CandidateLimit`)
come from one query in the chosen order, with the reference condition as a correlated `NOT EXISTS` on the indexes
`ezco_link_to_co_id` and `(contentobject_id, version)` of the versions and the permission condition of
`content/read` in the same SQL. They are judged in PHP against the index, with one query per 500 objects for their
locations and parents; the count is of what is left. Then a fixed number of queries for the page (locations,
sub-items, files, removable). The sizes are the one per-row lookup (a file stat, or a query of the cluster table),
on the rows of the page only.

**The broken relations** read one chunk of sources by primary key order (`id > last`), then their relations, their
XML fields, their relation fields and the state of every target in seven queries per chunk (plus one per enhanced
link, to tell an object from a node). Measured on MariaDB with a copy of a real installation plus 200,000 generated
articles below one folder (206,000 objects, 118,000 relations, 750,000 attributes), before the relation fields were
added:

| Request | Time |
|---|---|
| Broken relations, a page of 50 findings (about 1,600 sources checked) | 20 to 30 ms |
| Broken relations, a page that finds nothing: 5,000 sources checked | 50 to 350 ms |

The layouts section reads the layout tables once, with one query per target it judges.

## Databases

The queries are plain SQL with `NOT EXISTS`, `LIKE` on path strings and `LIMIT` through the database layer: MySQL
and MariaDB, PostgreSQL, SQLite and Oracle. On MongoDB the checks say they are not available.

## For developers

- Module `kernel/contentcheck/` (views `unreferenced`, `trash`, `brokenrelations`); the view code in
  `kernel/private/classes/views/contentcheck/`; the classes in `kernel/classes/contentcheck/`:
  `expContentCheck` (settings, access, tokens, the reference condition `referenceExistsSQL()`),
  `expContentCheckUnreferenced` (asset classes, parameters, SQL, judging, the page, `reasons()`),
  `expContentCheckReferences` (the reference index: one extractor per source, `build()`, the cache, `reason()`),
  `expContentCheckTrash` (plan and move), `expContentCheckBrokenRelations` (parameters, source query,
  `xmlReferences()`, `attributeTargets()`, target states, `hint()`, the scan, `layoutFindings()`).
- Missing files: the target of `brokenrelations` and the view `fixfiles` (POST only); `expContentCheckFiles`
  (parameters, the queries, `judge()` with the storage lookups passed in, the page, `target()`, `section()`,
  `inspect()`, review marks), `expContentCheckFileFix` (plan, execute in batches, the five actions, audit), the
  handler interface `expContentCheckFileHandler` with `expContentCheckFileImage` and `expContentCheckFileTable`.
  Templates `missingfiles.tpl` (the section), `missingfiles_filter.tpl`, the shared row `file_row.tpl`,
  `fixconfirm.tpl`, `fixprogress.tpl` (with `design/standard/javascript/contentcheck_fixfiles.js` for the next
  batch), `fixrefused.tpl`, `fixreason.tpl`. Tests: `expContentCheckFilesTest.php` and
  `expContentCheckFileFixTest.php` (no database).
- Command `exp:content-check` (`bin/php/contentcheck.php`, `kernel/private/classes/commands/contentcheck.php`) and
  the cronjob part `contentcheck` (`cronjobs/contentcheck.php`).
- To add a reference source of an extension's table, list its column in `ObjectColumns[]`, `NodeColumns[]` or
  `NodeListColumns[]`; for anything else, extend `expContentCheckReferences::build()` with a `from...()` method and an
  extractor with a test in `expContentCheckReferencesTest`.
- The start location: `expContentCheckScope` (presets, preference, `forTemplate()`), the view `contentcheck/scope`
  (the node picker, `browse.ini [ContentCheckScope]`) and the template `contentcheck/scope.tpl`.
- The storage files: `expContentCheckStorage` (settings, `usedAmong()`, the batched scan `scanStep()`, the result),
  `expContentCheckQuarantine` (the plans and actions, `listing()`), the views `contentcheck/storage` and
  `contentcheck/storageaction`, the templates `contentcheck/storage*.tpl` and the script `contentcheck_storage.js`.
  Test: `expContentCheckStorageTest.php` (no database).
- Templates `contentcheck/*.tpl` in `design/admin` and `design/admin4`; context menu entries in
  `popupmenu/popup_sub_advance_menu.tpl` of both.
- Tests: `tests/tests/kernel/contentcheck/expContentCheckQueryTest.php` needs no database (input, SQL, rich text,
  states); `expContentCheckReferencesTest.php` neither (every reference source's extractor, judging, the asset
  classes, relation fields and hints). `expContentCheckSandboxTest.php` writes content, users and roles and runs only in a throwaway
  installation: `EXP_CONTENTCHECK_SANDBOX=$PWD EXP_CONTENTCHECK_SANDBOX_DATABASE=<database>
  EXP_CONTENTCHECK_SANDBOX_SITEACCESS=<admin siteaccess> php vendor/bin/phpunit tests/tests/kernel/contentcheck/`.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
