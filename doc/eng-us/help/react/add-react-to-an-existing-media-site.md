---
title: Add React to an existing media site
audience: website-creator, admin, hosting
category: website-creation
order: 43
summary: Turn a running media site into a React site step by step - install the extension, set the design list, switch on GraphQL, write site.config.json, build and start the service, route the prefix - without touching content.
keywords: switch to React, existing site, media, react_media, composer require, ActiveExtensions, SiteDesign, AdditionalSiteDesignList, exp:graphql:enable, exp:react:config, npm run build, vcc node enable, clear caches, step by step
type: help
---
# Add React to an existing media site

Content, addresses and settings stay as they are. Until the last step, the site keeps looking and working exactly as
before.

## Steps

1. **Install the extension**:

   ```bash
   composer require se7enxweb/sevenx-themes-react
   ```

2. **Activate it**: `ActiveExtensions[]=sevenx_themes_react` in `settings/override/site.ini.append.php`, or
   `ActiveAccessExtensions[]=sevenx_themes_react` in the siteaccess.
3. **Pick the siteaccess**: a new test siteaccess `react` next to the site
   ([how](siteaccesses-react-site-admin-editor.md)), or the site's own siteaccess.
4. **Set its design list** to `react_media`, then `media`, `ezwebin`, `standard`, `base`.
5. **Switch on the GraphQL API** for it:

   ```bash
   ./console exp:graphql:enable --siteaccess=react --apply
   ```

6. **Write the site settings** for the service:

   ```bash
   ./console exp:react:config --siteaccess=react
   ```

7. **Build the service** (Node.js 22 or later), or let the upgrade step put the prebuilt bundle in place:

   ```bash
   cd extension/sevenx_themes_react/ssr && npm run deps && npm run build
   ```

8. **Clear the caches** in this order: `--clear-tag=ini`, then template, template-override and design_base.
9. **Start the service and route the prefix** to it: [with vcc](run-with-vcc.md),
   [with Velocity](run-with-velocity.md) or [with systemd and nginx](run-with-systemd-and-nginx.md).

## Check

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'     # react-ssr
./console exp:react:parity --url=https://www.example.com/react/
```

## Then

- Register the publish webhook so changes appear within a minute: [Purging with the webhook](purging-with-the-webhook.md).
- Switch page types on one by one as you check them: [Switch page types on and off](switch-page-types-on-and-off.md).

## Related pages

- [Switch back to media](switch-back-to-media.md)
