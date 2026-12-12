# Upgrading to 6.0.15: the request object cache

Exponential 6.0.15 keeps the rows that one request reads again and again in memory for the rest of that request: a
node by id, the main node of an object, the state links of an object, a URL by id and a user by id. The parent of a
node (`$node.parent` in a template) is fetched once per node. This page says what changes for an existing
installation, how the cache stays correct, and how to switch it off.

## In short

- **Nothing to do.** The cache is on by default (`site.ini [ContentSettings] RequestObjectCache=enabled`) and pages
  are the same byte for byte; only the number of statements sent to the database goes down.
- **A front page of story lines asks the database far less.** Every line of such a page read the same parent node,
  the same owner and creator, the same state links and the same URLs over and over: `$node.parent.name`,
  `$node.parent.url_alias` and the like fetched the parent again at every use, 6 to 10 times per line. Measured with
  every cache-block rendered (as a page is built the first time and for each new key):

  | Page                                              | Before | After |
  |---------------------------------------------------|-------:|------:|
  | slash front page (demo), signed-in member          |    320 |   211 |
  | slash front page (demo), anonymous                 |    308 |   203 |
  | Exponential Layouts front page (media theme)       |    498 |   389 |
  | the same, with the site's cache-blocks as shipped  |     82 |    57 |

- **Only MySQL/MariaDB, PostgreSQL and SQLite**, and the drivers built on them (TiDB, Aurora, CockroachDB, YugabyteDB
  and the rest of the MySQL and PostgreSQL wire family). With any other database the cache stays off.
- **Nothing is kept between requests.** A persistent Velocity worker starts every request empty.

## What is kept

| Read                                                                     | Kept as                                   |
|--------------------------------------------------------------------------|-------------------------------------------|
| `eZContentObjectTreeNode::fetch( $nodeID )` (one node; any language, any conditions) | the rows of the statement, keyed by the statement itself |
| `eZContentObjectTreeNode::findMainNode( $objectID )`, `eZContentObject::mainNodeID()` | the main node id of the object |
| `eZContentObject::stateIDArray()`, `stateIdentifierArray()`               | the state links of the object             |
| `eZURL::fetch( $id )`, `eZURL::url( $id )`, the link prefetch of the XML text output | the `ezurl` row of the id, read with one `IN` list for every id of a text |
| `eZUser::fetch( $id )` (the creator and owner of a version or an object)  | the `ezuser` row of the object id          |
| `eZContentObjectTreeNode::fetchParent()`, `$node.parent`                 | the parent node, beside the node object (a `WeakMap`), for its current parent node id |

Database rows are kept, never objects (the parent of a node is the one exception): every caller still gets an object
of its own, so code that changes an object it fetched does not change what the next caller gets.

## How it stays correct

Everything kept is forgotten at once when:

- the database runs a write (`INSERT`, `UPDATE`, `DELETE`, `REPLACE`, DDL) that names one of the tables the rows come
  from: `ezcontentobject*`, `ezcontentclass*`, `ezcobj_state*`, `ezurl`, `ezurl_object_link`, `ezuser`,
  `ezcontent_language`, `ezsection`, `eznode_assignment`. The SQL drivers report every statement that succeeded to
  `eZDBQueryCache::noteWrite()`, which passes it on whatever the SQL query cache's own mode is. Writes to other tables
  (the session, the last visit, URL aliases, user settings, view counters) change nothing;
- a transaction is rolled back (rows read inside it may be gone);
- the kernel's write paths run, also for code that writes another way: `eZContentObject::clearCache()`,
  `eZContentCacheManager::clearObjectViewCache()`, publishing (`setObjectStatusPublished`, `publishNode`), moving,
  swapping, hiding and unhiding, removing nodes and objects, changing a section, `assignState()`,
  `eZURL::setIsValid()` and `eZURL::removeByID()`, `updateMainNodeID()`;
- the database connection changes (`eZDB::setInstance()`, a test or a script that switches databases);
- a new request starts (`expKernelServiceScope::DEFAULT_RESET_HOOKS`, name `objectcache`): on PHP-FPM, in a persistent
  Velocity worker and in every request a warm-up made.

A script that runs for long (an import, a cronjob) sees its own writes at once, as above, and what other processes
wrote within `RequestObjectCacheMaxAge` seconds (30 by default): an entry older than that is read again. Within one
web request, writes of other processes are seen at the next request, as with the kernel's other in-memory caches
(`eZContentObject`'s object cache).

The cache holds at most `RequestObjectCacheSize` entries (2000 by default); the least recently used one goes first.

## Settings

`settings/site.ini`, section `[ContentSettings]`:

```ini
# enabled (the default) or disabled: read every time, as before 6.0.15
RequestObjectCache=enabled
# at most this many entries; the least recently used one goes first
RequestObjectCacheSize=2000
# an entry older than this many seconds is read again (long scripts)
RequestObjectCacheMaxAge=30
```

Switch it off in `settings/override/site.ini.append.php` if an extension writes to the tables above through its own
connection, outside `eZDB`:

```ini
[ContentSettings]
RequestObjectCache=disabled
```

## For extension developers

- Write through `eZDB` (`$db->query()`, `eZPersistentObject::store()`, `remove()`): the cache follows every write.
- Code that changes the database another way (a second connection, a stored procedure that writes other tables)
  calls `expRequestObjectCache::clear()` afterwards.
- `expRequestObjectCache::$stats` counts the hits, misses, clears and evictions of the request.

## Files

- `kernel/classes/exprequestobjectcache.php` (`expRequestObjectCache`)
- `kernel/classes/ezcontentobjecttreenode.php` (`fetch()`, `findMainNode()`, `fetchParent()`, the write paths)
- `kernel/classes/ezcontentobject.php` (`stateIDArray()`, `stateIdentifierArray()`, `assignState()`, `clearCache()`)
- `kernel/classes/datatypes/ezurl/ezurl.php` (`fetch()`, `url()`, `fetchRowsByIDList()`)
- `kernel/classes/datatypes/ezuser/ezuser.php` (`fetch()`)
- `kernel/classes/datatypes/ezxmltext/ezxmloutputhandler.php` (the link prefetch)
- `kernel/classes/ezcontentcachemanager.php`, `kernel/content/ezcontentoperationcollection.php` (write paths)
- `lib/ezdb/classes/ezdbquerycache.php` (`noteWrite()`, `afterRollback()` pass writes and rollbacks on)
- `kernel/classes/expkernelservicescope.php` (the request reset)
- `settings/site.ini`
- Tests: `tests/tests/kernel/classes/expRequestObjectCacheTest.php` (no database),
  `tests/tests/kernel/classes/expRequestObjectCacheDatabaseTest.php` (group `database`: publish, move, state change,
  URL changes and a rollback)
