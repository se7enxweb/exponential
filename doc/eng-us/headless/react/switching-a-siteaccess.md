# Switching a siteaccess between media and react_media

> Exponential React · developer and operations guide · [All pages](README.md)

`react_media` is the `media` design rendered by React. Both use the same content, the same URL aliases and the same
stylesheets, so a siteaccess switches in either direction at any time, and a test siteaccess can run next to the
media site on the same content. This page gives the operator's steps for both directions.

## A test siteaccess next to the media site

1. Copy the media site's siteaccess: `settings/siteaccess/site/` to `settings/siteaccess/react/`.
2. In `settings/siteaccess/react/site.ini.append.php`, set the design list:

   ```ini
   [DesignSettings]
   SiteDesign=react_media
   AdditionalSiteDesignList[]
   AdditionalSiteDesignList[]=media
   AdditionalSiteDesignList[]=ezwebin
   AdditionalSiteDesignList[]=standard
   AdditionalSiteDesignList[]=base
   ```

3. In `settings/override/site.ini.append.php`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=sevenx_themes_react

   [SiteAccessSettings]
   AvailableSiteAccessList[]=react
   ```

   With `MatchOrder=uri;host` the siteaccess answers at `https://www.example.com/react/`. Add `react` to the
   SiteAccess limitation of the Anonymous role's `user/login` policy so visitors can sign in there.
4. Switch the API on for it: `./console exp:graphql:enable --siteaccess=react --apply`, and the feature sets the
   pages use (`[ApiOperationSettings] EnabledSetList[]=view`, and `search` for the search page) in its
   `rest.ini.append.php`.
5. Clear the caches in this order: `--clear-tag=ini`, then template, template-override and design_base, then
   content (`./console exp:velocity deploy` does all of it in order).
6. Write the site settings and start the service: `./console exp:react:config --siteaccess=react`, then vcc, Velocity
   or systemd ([vcc](running-with-vcc.md), [Velocity](running-with-velocity.md),
   [systemd](running-with-systemd-and-nginx.md)) with `EXP_SSR_SITEACCESS=react` and `EXP_SSR_PATH_PREFIX=/react`.

The extension also ships the media site's settings for a siteaccess named `react` (`settings/siteaccess/react/` of
the extension: path prefix, translations, menus, overrides, the `view` set); the installation's own files outrank
them, which is why the design list goes into the installation's siteaccess.

Until step 6 is done, and whenever the service is down, the siteaccess renders with PHP media: `react_media` has no
templates of its own, so the design chain falls through to `media`.

## Switching the main site

Exactly the same steps on the site's own siteaccess (`site`, and its translations). The site package
`sevenx_multisite_react` does this at install. Route the whole site (`vcc node enable <site> --prefix=/ ...`,
`EXP_SSR_PATH_PREFIX=` empty) or keep a prefix.

## Switching back to media

1. Set `SiteDesign=media` and take `media` out of `AdditionalSiteDesignList[]`.
2. Clear the caches as above.
3. Stop routing the prefix to Node: `vcc node disable <site>`, remove the nginx location, or the Velocity site's
   `node` option.

Content, URLs and settings are shared, so nothing else changes. To keep React but stop it for some pages, use
[the switches](switches.md) instead.

## Comparing the two

Every address can be asked both ways: with the request header `X-Exp-SSR: off` the PHP media page, without it the
React page. `X-Exp-Render` in the answer says which one answered.

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-render'
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/recipes | grep -i '^x-exp-render'
./console exp:react:parity --url=https://www.example.com/react/recipes
```

## See also

- [The design chain](design-chain.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [The switches](switches.md)
- [Rolling back](rolling-back.md)
- [The parity gate](parity-gate.md)
