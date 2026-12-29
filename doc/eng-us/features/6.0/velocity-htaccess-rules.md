# Moving .htaccess rules to Velocity

**Exponential Velocity does not read `.htaccess` files. No rule in one takes effect: no password, no closed folder, no redirect. You write the rules once into the settings of the site.**

**Do this before visitors reach the new server.** A folder that only a `.htaccess` file protects is open until its rule is in the settings.

## What works without any setting

An address that is no file goes to `index.php` in the document root. That is what the usual `.htaccess` of a content management system does for its normal pages. If yours has only those lines, you have nothing to do for them.

The files `.htaccess` and `.htpasswd` themselves are never sent to a visitor. The answer is 403.

## Find your files

List every `.htaccess` of the site, also those in the folders below:

```
find /var/www/example/web -name .htaccess
```

When Velocity starts, it helps you with the one in the document root. From version 0.0.4.101 it writes a line like this, as long as the settings of the site have no such rules:

```
Notice: /var/www/example/web/.htaccess has 2 access rules that are not applied; see docs/migrate-apache.md
```

It does not look at the folders below. Those are yours to check.

## What becomes what

All of it goes into the settings of the host: `Q`, `webserver`, `hosts`, then the name of the site.

| In `.htaccess` | In the settings |
|---|---|
| `AuthType Basic`, `AuthUserFile`, `Require valid-user` | `access.auth`, with the same password file |
| `Require all denied` | `access.deny` |
| `<Files>`, `<FilesMatch>` with `Require all denied` | `access.deny` with `files` or `filesMatch` |
| `RewriteRule ... [F]` | `access.deny` |
| `RewriteRule ... [R=301]` | `rewrite` |
| `DirectoryIndex` | `index` |
| `ErrorDocument` | `errorDocuments` |
| Everything to `index.php` | nothing to do |

**Does Exponential start your Velocity?** Then keep your rules in a file of their own below `/etc/vc/conf-available/`. [Password protection](velocity-password-protection.md) shows it in step 2. The rules Exponential itself needs are built in: you copy nothing from its `.htaccess`.

## A password

Apache, in the folder `admin`:

```
AuthType Basic
AuthName "Staff"
AuthUserFile /var/www/example/.htpasswd
Require valid-user
```

Velocity:

```
"access": { "auth": [
  { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
] }
```

The password file stays as it is. All details: [Password protection](velocity-password-protection.md).

## A closed folder

Apache:

```
RewriteRule ^private/ - [F]
```

Velocity:

```
"access": { "deny": [ { "dir": "private/" } ] }
```

## A redirect

Apache:

```
RewriteRule ^old/(.*)$ /new/$1 [R=301,L]
```

Velocity:

```
"rewrite": [ { "dir": "", "base": "/", "rules": [
  { "pattern": "^old/(.*)$", "target": "/new/$1", "flags": { "R": 301, "L": true } }
] } ]
```

Several rules go into one list `rules`, in the order of the file.

## A complete example

One site with a password, a closed folder and a redirect:

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "root": "/var/www/example/web",
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ],
      "deny": [ { "dir": "private/" } ]
    },
    "rewrite": [ { "dir": "", "base": "/", "rules": [
      { "pattern": "^old/(.*)$", "target": "/new/$1", "flags": { "R": 301, "L": true } }
    ] } ]
  }
} } } }
```

Restart or reload the server after each change of the settings.

## Check every rule

Ask each address without a password, before visitors come:

```
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/admin/
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/private/
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' https://www.example.com/old/page
```

You want **401** for the folder with a password, **403** for the closed one, and **301** with the new address for the redirect. A 200 on one of the first two means: open.

## What has no counterpart yet

- `Require user` and groups: give the folder a password file with only those people.
- `Require ip`, or "a password or an address".
- `AuthType Digest`.
- `Header` for a single folder. Headers for the whole server are in the settings.

## Read on

- [Password protection](velocity-password-protection.md)
- [The server's own pages: who may open them](velocity-own-pages-and-sign-ins.md)
- [Every directive and its setting](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/migrate-apache.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
