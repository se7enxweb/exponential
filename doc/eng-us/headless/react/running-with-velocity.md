# Running the SSR service behind Velocity (node module)

> Exponential React · developer and operations guide · [All pages](README.md)

When Velocity (`vc`) serves an installation on its own, with no nginx in front, its **node module** sends a URL prefix
to the SSR service and serves the page itself whenever the service cannot or will not. The module comes with the
Velocity release that includes it (pull request #22 of exponential-velocity, `docs/node.md` there). The SSR service
itself runs as a systemd service, as on any other server.

## Switching the module on

Debian style, in the configuration tree (`/etc/qbix`, or the `/etc/vc` overlay of the vc distribution):

```sh
./console exp:velocity mod enable node       # or: qbixctl mod:enable node
```

Enabling installs the engine's `mods-available/node.conf` when the tree has none (an existing one is kept) and links
it into `mods-enabled/`:

```json
{ "Q": { "webserver": { "node": { "enabled": true, "timeout": 5 } } } }
```

## The site's node option

In the site's file, `sites-available/<site>.conf`:

```json
{ "Q": { "webserver": { "hosts": { "www.example.com": {
    "root": "/var/www/example.com",
    "node": { "upstream": "127.0.0.1:7390", "prefix": "/react/", "timeout": 5 }
} } } } }
```

| Key | Meaning |
|---|---|
| `upstream` | `host:port` or `unix:/path.sock` of the SSR service |
| `prefix` | starts and ends with `/`, never `/` itself |
| `timeout` | seconds for the whole answer head; defaults to the module's |
| `Q.webserver.node.static` | a regex alternation of extensions that never go to the service (replaces the built-in list) |

Restart Velocity to apply (`./console exp:velocity restart`, or `exp:velocity deploy`).

## What goes where

To the service: **GET and HEAD** below the prefix that do not end in a static file extension (the service's own
assets below `<prefix>_ssr/` always go), unless the request carries `X-Exp-SSR: off`. The request keeps its headers
(`Cookie`, `Accept-Language` ...) and gets `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host` and an
`X-Request-Id`.

Velocity serves the page itself, exactly as without the module, when the service:

- refuses the connection or does not connect within 2 seconds;
- has not sent its whole answer head within `timeout`;
- answers any 5xx;
- answers `X-Exp-SSR: pass` or `X-Accel-Redirect` (a declined page);
- closes the connection before its answer head.

Any other answer (200, 3xx, 404 ...) is passed to the visitor. Other methods, other paths, static files and HTTP/2
requests never reach the service.

## Running the service

Use the shipped unit ([systemd and nginx](running-with-systemd-and-nginx.md)), without the nginx part:

```bash
systemctl enable --now exp-react-ssr@<site user>
curl -s http://127.0.0.1:7390/_ssr/health
```

Set `EXP_SSR_PATH_PREFIX` to the same prefix as the node option (`/react`), and `EXP_SSR_SITE_URL` to the site's
origin.

## Checking

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp'
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -i '^x-exp'
systemctl stop exp-react-ssr@<site user>; curl -sI https://www.example.com/react/ | head -1; systemctl start exp-react-ssr@<site user>
```

The first answer is rendered by React, the second and the third by Velocity's PHP: the page is there in every case.

## Velocity and vcc

On a Plesk node with Plesk's nginx in front, `vcc node` does the routing in nginx instead
([Running with vcc](running-with-vcc.md)). The node module is the route for an installation served by Velocity
alone. The engine's tests cover it: `tests/unit-node-module.php` and `tests/node-module.sh`.

## See also

- [Running the SSR service with vcc](running-with-vcc.md)
- [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md)
- [exp:velocity deploy and restarting the services](velocity-deploy.md)
- [The decline contract and the PHP fallback](decline-and-fallback.md)
- [Velocity engines](../../bc/6.0/velocity-engines.md)
