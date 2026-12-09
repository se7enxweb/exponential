---
title: The prebuilt SSR bundle
audience: admin, hosting
category: hosting
order: 87
summary: The built SSR service attached to every release of sevenx_themes_react - its name, the SHA-256 pinned in the tagged extension (ssr/bundle.sha256), who installs it (the site package's installer, the upgrade step), the mark that protects your own build, and building yourself.
keywords: prebuilt bundle, ssr/dist, sevenx_themes_react-ssr-dist, tar.gz, SHA-256, bundle.sha256, .bundle.sha256, release asset, GitHub release, npm run build, npm run deps, offline install, checksum, refused
type: help
---
# The prebuilt SSR bundle

Every release of `sevenx_themes_react` has the built service attached on GitHub:
`sevenx_themes_react-ssr-dist-<version>.tar.gz`. It lets a server without npm, or without access to npm, run React.

## How it is checked

The SHA-256 of the bundle is **pinned in the extension itself**, in `ssr/bundle.sha256`, committed in the version
commit before the release's tag. Installers and the upgrade step accept the download only when its SHA-256 equals
that value, and refuse it otherwise. The `.sha256` file next to the bundle on GitHub is a convenience only and is
never trusted.

## Who uses it

| Who | When |
|---|---|
| The installer of `sevenx_multisite_react` | when npm is not reachable or the build fails (or `EXP_REACT_SSR_NO_NPM=1`) |
| The upgrade step `expReactUpgradeStepSsrBundle` | when `ssr/dist` is missing or an older release bundle, after a Composer or xne update |

The unpacked copy is marked with its checksum (`ssr/dist/.bundle.sha256`), so the next release replaces it.

## Your own build is left alone

A build made with npm has no mark and is never replaced:

```bash
cd extension/sevenx_themes_react/ssr
npm run deps && npm run build        # Node.js 22 or later
```

## After it changes

Restart the service so it loads the new `ssr/dist`.

## Related pages

- [Upgrading with xne](upgrading-with-xne.md)
- [What the installer does](what-the-installer-does.md)
