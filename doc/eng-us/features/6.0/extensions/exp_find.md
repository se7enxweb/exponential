# exp_find: the Apache Solr search engine

This page is for site builders and administrators who want Solr search on an Exponential site, and for anyone who
installed the extension under its earlier name. exp_find connects Exponential to Apache Solr: once it is enabled, every
search of the site, the administration and `fetch( 'content', 'search' )` runs on a Solr index, and templates gain
`fetch( 'ezfind', 'search' )` with relevance ranking, facets, filters, highlighting, spell checking, boosting,
elevation and more-like-this.

**New in Exponential 6.0.15: exp_find is included in every default installation, and it is not activated by
default.** The kernel's `composer.json` requires `se7enxweb/exp_find` `^3.0.21`, so `composer install` puts it in
`extension/ezfind`. Until a site enables it, the site keeps the built-in search (`SearchEngine=eZSearchEngine`,
"ezsearch"). A site enables it by activating the `ezfind` extension (its settings set `SearchEngine=ezsolr`), setting
`settings/solr.ini [SolrSettings] Enabled=true` when `exp:solr` runs the bundled Solr, starting Solr and reindexing
([Enabling it on a site](#enabling-it-on-a-site)).

## The new name and release 3.0.21

Release 3.0.21 (2026-12-20) is the first release under the new name.

| | |
|---|---|
| Package | `se7enxweb/exp_find` ([Packagist](https://packagist.org/packages/se7enxweb/exp_find)) |
| Repository | [se7enxweb/exp_find](https://github.com/se7enxweb/exp_find) (README, [install guide](https://github.com/se7enxweb/exp_find/blob/master/doc/INSTALL.md), [releases](https://github.com/se7enxweb/exp_find/releases)) |
| Replaces | `se7enxweb/ezfind`, `se7enxweb/ezfind-ls` and `ezsystems/ezfind-ls`; `se7enxweb/ezfind` is abandoned on Packagist in favor of `se7enxweb/exp_find` |
| Installs into | `extension/ezfind`, unchanged |
| Extension and module name | `ezfind`, unchanged: `ActiveExtensions[]=ezfind`, `ezfind.ini`, `solr.ini`, `fetch( 'ezfind', ... )`, the `ezfind/elevate` policy and the table `ezfind_elevate_configuration` |
| PHP | 7.4 and 8.0 to 8.6, checked in CI on every version |
| Solr | the bundled Apache Solr 4.10.1 (Java 8), or a Solr 4.x server of your own with the configuration in `java/solr/ezp-default/conf` |
| Required by | the Exponential 6 kernel from 6.0.15 (`se7enxweb/exponential`, `"se7enxweb/exp_find": "^3.0.21"`) |

What is new in 3.0.21:

- **Tags are indexed.** The bundled Solr schema (`java/solr/ezp-default/conf/schema.xml`) has the fields of the
  eztags extension, `ezf_df_tags` and `ezf_df_tag_ids`, so content with a tags attribute is in the index.
- **PHP 7.4 to 8.6.** The package installs on PHP 7.4 and 8.0 to 8.6; CI checks every version.
- **PHP 8.5 and 8.6 without deprecation notices.** Solr dates are written with `gmdate()`, and the connection to
  Solr frees its curl handle with its last reference on PHP 8.
- **A Solr integration test in CI.** A new Exponential installation with the package installed through Composer, the
  bundled Solr 4.10.1 on Java 8, indexing, `content/search`, `fetch( 'ezfind', 'search' )` with facets and filters,
  more-like-this and the administration's search tab, on PHP 7.4, 8.0, 8.3, 8.5 and 8.6.
- **Solr's own messages stay with the tools.** The message of a search Solr refused reaches tools as `error_detail`,
  never site visitors.

## Release 3.0.22

Release 3.0.22 (2026-12-20) fixes the spell check (it uses the spellcheck component of the default request handler,
which the bundled Solr has), the `facet_dates` of a search result, the `HighLightParams` of a search and distributed
search across shards. `ezfind.ini [SearchHandler] MaxBooleanClauses` is 10240 by default, the limit of the bundled Solr
4.10.1; a site on its own Solr 9 or later sets 1024 in an override or raises that Solr's limit.

**Upgrade note:** Solr now escapes search highlights (`hl.encoder=html`, setting `[HighLighting] Encoder`). A site
template that washes the highlight itself (`$node.highlight|wash`) shows it escaped twice: drop that `|wash`. The
shipped templates need nothing.

## Getting the package

On Exponential 6.0.15 and later there is nothing to install: the kernel requires the package.

```bash
composer show se7enxweb/exp_find
```

A project whose own `composer.json` names the old package switches to the new name:

```bash
composer remove se7enxweb/ezfind && composer require se7enxweb/exp_find:^3.0.22
```

An older project without the package adds it with `composer require se7enxweb/exp_find:^3.0.22`. Clear the caches afterwards.

## Upgrading to 3.0.21: the schema for tags

Content with a tags attribute is indexed from 3.0.21 on, with two new schema fields. After the update:

1. Copy `extension/ezfind/java/solr/ezp-default/conf/schema.xml` to the configuration of your Solr core. The bundled
   Solr already reads it from there.
2. Restart Solr (`./console exp:solr restart --allow-root-user` for the bundled one).
3. Rebuild the index:

```bash
php extension/ezfind/bin/php/updatesearchindexsolr.php -s <admin siteaccess> --clean
```

## Enabling it on a site

1. Activate the extension in `settings/override/site.ini.append.php`, before ezwebin, ezdemo and ezflow. Its own
   `settings/site.ini.append.php` sets `[SearchSettings] SearchEngine=ezsolr` and `ExtensionDirectories[]=ezfind`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=ezfind
   ActiveExtensions[]=ezwebin
   ```

2. Create the table `ezfind_elevate_configuration`: `extension/ezfind/share/db_schema.dba` with
   `bin/php/ezsqlinsertschema.php`, or the SQL file of your database in `extension/ezfind/sql/`.
3. Regenerate the autoloads and clear the caches:

   ```bash
   php bin/php/ezpgenerateautoloads.php -e
   php bin/php/ezcache.php --clear-all --allow-root-user
   ```

4. Start Solr ([The bundled Solr](#the-bundled-solr)).
5. Index the content:

   ```bash
   php extension/ezfind/bin/php/updatesearchindexsolr.php -s <admin siteaccess> --clean
   ```

6. Restart Velocity if it serves the site, so its workers load the extension.

## The bundled Solr

exp_find ships Apache Solr 4.10.1 with the ready core `ezp-default` in `extension/ezfind/java`; it runs on Java 8.
The kernel's `exp:solr` runs it when `settings/solr.ini [SolrSettings] Enabled=true` and `Url` and `BinaryPath` are
empty ([Server control commands](../web-server-and-solr-commands.md#expsolr-an-optional-search-server)):

```ini
# settings/override/solr.ini.append.php
[SolrSettings]
Enabled=true
```

```bash
./console exp:solr start --allow-root-user
./console exp:solr status --allow-root-user
```

Or start it directly: `cd extension/ezfind/java && java -Dezfind -jar start.jar`. The user running Java needs write
access to `extension/ezfind/java/solr/` and `extension/ezfind/java/logs/`. exp_find talks to the core named in its own
`solr.ini [SolrBase] SearchServerURI` (default `http://localhost:8983/solr/ezp-default`); one Solr instance can serve
several installations. Scripts to run the bundled Solr as a Linux service are in
`extension/ezfind/bin/scripts/<debian|rhel|gentoo>`.

## Solr and Lucene

Apache Solr is a search server built on the Apache Lucene library: Lucene indexes and matches, Solr adds the HTTP
interface, the schema, faceting and the request handlers. exp_find talks to Solr over HTTP; its bundled configuration
includes its own request handler for elevation.

## History

eZ Systems created eZ Find for eZ Publish 4 on Solr. The LS line (3.0.x) continued it for Exponential 6 as
`se7enxweb/ezfind`; from release 3.0.21 it is published as `se7enxweb/exp_find`.

## Related pages

- [Search with ezfind and Solr](../../../help/creators/website-creators/search-with-ezfind-and-solr.md)
- [Search backends](../../../help/hosting/basics/search-backends.md)
- [Search for CMS developers](../../../help/cms-developers/search.md)
- [Server control commands: exp:solr](../web-server-and-solr-commands.md)
- [Extensions of a new installation](../extensions-of-a-new-installation.md)
- [eztags](eztags.md)
