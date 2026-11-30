<?php /* #?ini charset="utf-8"?


[TemplateSettings]
ExtensionAutoloadPath[]=ezjscore

[RegionalSettings]
TranslationExtensions[]=ezjscore


[SSLZoneSettings] 
ModuleViewAccessMode[ezjscore/*]=keep


# Permissions to the specific ajax calls are handled inside the ezjscore/call
# view, so only comment this out if you want to disable it!
[RoleSettings]
PolicyOmitList[]=ezjscore/hello
PolicyOmitList[]=ezjscore/call

[SiteAccessSettings]
AnonymousAccessList[]=ezjscore/hello
# ezjscore/call is not listed. AnonymousAccessList only matters on a siteaccess with
# RequireUserLogin=true, normally the admin, where ezjscore/call needs a signed-in user.
# A front end (RequireUserLogin=false) does not need the entry. A siteaccess with
# RequireUserLogin=true whose pages call ezjscore/call anonymously adds the entry to its
# own settings; this file cannot leave it in, since extension settings rank above
# siteaccess settings and a siteaccess could not take it back.

# Cache item entry (for eZ Publish 4.3 and up)
[Cache]
CacheItems[]=ezjscore

# No tags: the packed files are cleared only by their id (ezcache.php --clear-id=ezjscore-packer,
# exp:cache clear --id=ezjscore-packer, the item of its own in Setup > Cache, exp:velocity deploy --packer)
# or with every cache, never by --clear-tag=template or --clear-tag=content. On a cluster they are on the
# storage every node shares while each node caches its own pages, which name them; a clear by tag on one
# node removed them for every node and left the other nodes' cached pages without style sheets. The
# kernel never lets a tag reach this cache, even if an override still gives it tags (eZCache::isExplicitOnly()).
# A clear by its id clears the content, exphttpcache and template-block caches right after it, and keeps
# packed files younger than ezjscore.ini [Packer] ClearGracePeriod.
[Cache_ezjscore]
name=eZJSCore Public Packer cache
id=ezjscore-packer
path=public
isClustered=true
class=ezjscCacheManager



*/ ?>
