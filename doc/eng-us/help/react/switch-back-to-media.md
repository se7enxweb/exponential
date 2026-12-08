---
title: Switch back to media
audience: website-creator, admin
category: website-creation
order: 44
summary: Go back from react_media to the PHP media design at any time - for the whole siteaccess, for one page type, or for one address - and what stays shared.
keywords: switch back, media, react_media, SiteDesign, disable React, turn off React, rollback, enabledTypes, holdAliases, stop service, vcc node disable
type: help
---
# Switch back to media

Content, addresses and settings are shared by both designs, so going back is quick and loses nothing.

## The whole siteaccess

1. In the siteaccess's `site.ini.append.php`, set `SiteDesign=media` and remove `media` from
   `AdditionalSiteDesignList[]`.
2. Clear the caches: `--clear-tag=ini`, then template, template-override and design_base.
3. Stop sending the siteaccess's pages to the SSR service (disable the node route in vcc or Velocity, or remove the
   nginx `location`), and stop the service if nothing else uses it.

Even without step 3, a page the service declines is served by PHP; but with `SiteDesign=media` the PHP pages are the
reference anyway.

## Only some pages

You do not have to switch everything:

- **A page type**: remove its class from `enabledTypes` ([page types](switch-page-types-on-and-off.md)).
- **A module page** (search, cart ...): remove it from `enabledModules` ([module pages](switch-module-pages-on-and-off.md)).
- **One address**: add it to `holdAliases` with a reason ([hold back a page](hold-back-a-page.md)).

The service reads `site.config.json` again when the file changes; no restart is needed.

## For a moment, for one request

The request header `X-Exp-SSR: off` gets the PHP page at the same address, without changing anything.

## Related pages

- [Add React to an existing media site](add-react-to-an-existing-media-site.md)
- [Compare React and media](compare-react-and-media.md)
