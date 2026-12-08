# The prebuilt bundle and its pinned SHA-256

> Exponential React · developer and operations guide · [All pages](README.md)

Every release of `sevenx_themes_react` carries its SSR service ready built: the GitHub release has an asset
`sevenx_themes_react-ssr-dist-<version>.tar.gz` that holds the `dist/` folder of that version. A server without
Node.js tooling, or without a route to npm, can run React with it. The checksum that decides whether a download is
accepted is part of the tagged extension itself, so a bundle is trusted only when it is exactly the one that release
was made with.

## The pin

```text
# extension/sevenx_themes_react/ssr/bundle.sha256 (release 0.0.1.5)
4530f0e1600d6e2cb4b30dbc0265854e42fe456e8fdc6e4b882a58b8e6ba2514  sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz
```

- The file is written in the version commit right before the tag, so the tag and its checksum can never differ.
  Tags are permanent; a new bundle always comes with a new version.
- The `.sha256` file attached to the GitHub release is a convenience for people downloading by hand.
- A source checkout without `ssr/bundle.sha256` has no pin; there you build with `npm run build`.

## Using the bundle

Two parts of the system install it for you:

| Who | When | Checked against |
|---|---|---|
| The upgrade step `expReactUpgradeStepSsrBundle` | `./console exp:upgrade --apply` and `xne upgrade`, stage scripts | `ssr/bundle.sha256` of the installed release |
| The site package `sevenx_multisite_react` | at install, when npm is not reachable or the build failed | the release's SHA-256 file next to the asset |

By hand, on a node, as the site's user:

```bash
cd extension/sevenx_themes_react
v=$(sed -n "s/.*'Version' => \"\([^\"]*\)\".*/\1/p" ezinfo.php)
curl -sSLO "https://github.com/se7enxweb/sevenx_themes_react/releases/download/v$v/sevenx_themes_react-ssr-dist-$v.tar.gz"
sha256sum -c ssr/bundle.sha256          # must print: ... OK
mkdir -p ssr/dist && tar -xzf "sevenx_themes_react-ssr-dist-$v.tar.gz" -C ssr
```

The archive holds `dist/server.js` and the rest of the build, so unpacking into `ssr/` fills `ssr/dist/`. Prefer the
upgrade step, which also writes the mark described below; a bundle you unpack by hand has no mark and is then treated
as your own build.

## The mark

When the upgrade step unpacks a bundle, it writes the accepted checksum to `ssr/dist/.bundle.sha256`. The step uses
it to tell the cases apart:

| State of ssr/dist | Step says | What happens |
|---|---|---|
| no `server.js` | `ssr/dist/server.js is missing` | the pinned bundle is installed |
| marked, mark equals the pin | `ssr/dist is the pinned bundle of <version>` | nothing |
| marked, mark differs from the pin (an older release) | `ssr/dist is the bundle <old>, the release pins <new>` | the new bundle is installed |
| no mark | `ssr/dist is a local build (no bundle mark); left as it is` | nothing: your build is kept |

## Unpacking without tar

The step uses the system `tar` (`/usr/bin/tar`, `/bin/tar`, `/usr/local/bin/tar`) when `exec()` is allowed. Without
it, it uses `PharData`, putting back the `phar` stream wrapper (which the kernel keeps unregistered) only for the
unpacking and removing it again right after.

## After installing a bundle

Restart the service so it runs the new build, then purge its page cache:

```bash
vcc node restart <site>                       # or: systemctl restart exp-react-ssr@<site user>
curl -s http://127.0.0.1:7390/_ssr/health     # "client": true, counters from zero
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## See also

- [The upgrade step expReactUpgradeStepSsrBundle](upgrade-step-ssr-bundle.md)
- [Building the SSR service](building-the-ssr-service.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
- [The site package sevenx_multisite_react](site-package.md)
- [Security model](security-model.md)
