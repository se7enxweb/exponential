# Velocity's own pages: who may open them

**Exponential Velocity has pages of its own below `/Q/`: a control panel, a dashboard, figures for monitoring. This page says who may open them, and how you get in from another machine.**

There are two separate passwords. The [password of a folder](velocity-password-protection.md) protects your site. The **panel password** protects the server's own pages. One does not open the other.

## Who may open what

| Address | What it is | A visitor | A program on the server itself |
|---|---|---|---|
| `/Q/health` | Is the server well? | yes, the status only | yes, with figures |
| `/Q/panel` | The control panel | the sign-in page, once a password is chosen; 403 before | yes |
| `/Q/dashboard` | Live figures | no, 403 | yes |
| `/Q/stats`, `/Q/metrics` | Figures for monitoring | no, 403 | yes |
| `/Q/docs` | The documentation | no, 403 | yes |
| `/Q/cluster/status` | The state of a cluster | no, 403 | yes |
| `/.well-known/openapi.json`, `/.well-known/mcp.json` | A description for programs | yes | yes |

"On the server itself" means a program that runs there and asks by address, such as `http://127.0.0.1/Q/stats`.

**You have a proxy on the same machine?** Let it pass on the host name and the address of the visitor. Velocity then knows that a visitor is asking. In nginx:

```
proxy_set_header Host $host;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
```

If your proxy cannot do that, set `Q.dashboard.local` to `false`. Then only the panel password or the token opens these pages, also on the server itself.

## Choose the panel password first

```
qbixctl panel:password --root=/var/www/example/web
```

The command asks twice. Give it the same `--root` as the server, and the same `--config` or `--conf-dir` if the server has one. No restart is needed.

Would you rather not think one up? This makes a strong one and shows it once:

```
qbixctl panel:password --root=/var/www/example/web --generate
```

**What a password needs:** at least 16 characters, ten of them different, with a capital letter, a small letter, a digit and a symbol. Common words and rows like `1234` are refused. The command tells you what is missing.

Until you choose one, a first password is valid: `panel`. From version 0.0.4.101 it works only on the server itself or with the dashboard token, and it ends the moment you choose your own.

## Get in from another machine

**With the panel password.** Open `/Q/panel` and sign in. The dashboard and the other pages then open too.

**With the dashboard token**, for programs such as a monitoring system. Set a long random value in the settings:

```
{ "Q": { "dashboard": { "token": "PUT-A-LONG-RANDOM-VALUE-HERE" } } }
```

With Exponential, the same value is `Token` in the block `DashboardSettings` of `velocity.ini`.

Then send it with each request:

```
curl -H "Authorization: Bearer PUT-A-LONG-RANDOM-VALUE-HERE" https://www.example.com/Q/metrics
```

`?token=` at the end of the address works as well. Prefer the header: addresses end up in logs.

## Open or close an address for visitors

```
{ "Q": { "webserver": { "builtin": { "visitors": {
  "/Q/docs": true, "/Q/docs/": true,
  "/.well-known/openapi.json": false
} } } } }
```

With these lines everybody may read the documentation of the server, and nobody from outside gets `openapi.json`.

## Check it from outside

Run this on **another** machine:

```
for a in health panel dashboard stats metrics docs; do
  curl -s -o /dev/null -w "%{http_code} $a\n" https://www.example.com/Q/$a
done
```

You want 200 for `health` and `panel`, and 403 for the others. A 200 on `dashboard` means that a proxy hides the visitor: see "Who may open what" above. A 403 on `panel` means that nobody has chosen a panel password yet.

## Read on

- [Password protection](velocity-password-protection.md)
- [Moving .htaccess rules](velocity-htaccess-rules.md)
- [The dashboard](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/dashboard.md) and [the rules for panel passwords](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/passwords.md) in the repository

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
