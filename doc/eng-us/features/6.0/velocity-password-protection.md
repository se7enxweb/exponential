# Password protection with Velocity

**Exponential Velocity protects a whole site or a single folder with a user name and a password. It reads the `.htpasswd` files you already have. It needs no Apache and no nginx in front.**

The browser asks for the name and the password in its own small window. This is called HTTP Basic auth. Velocity has it from version 0.0.4.64. **Use the current version, at least 0.0.5.0.**

**Coming from Apache?** Velocity does not read `.htaccess` files. A folder that only a `.htaccess` file protects is **open** until you write its rule into the settings. Read [Moving .htaccess rules](velocity-htaccess-rules.md) first.

## Protect a folder in three steps

The examples use the site `www.example.com` with the document root `/var/www/example/web`. Put in your own names.

### 1. Make the password file

Keep it outside the document root, where no address leads to it.

```
htpasswd -cB /var/www/example/.htpasswd anna
```

The command asks for the password twice. `-c` makes a new file **and empties one that is there**: leave it out when you add a second user.

You do not have the command `htpasswd`? Either of these lines adds a user:

```
printf 'anna:%s\n' "$(openssl passwd -apr1)" >> /var/www/example/.htpasswd
php -r 'echo "anna:", password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT), "\n";' >> /var/www/example/.htpasswd
```

The first asks for the password. The second waits without a word: type the password and press Enter. It is visible while you type.

The user the server runs as must be able to read the file.

### 2. Name the folder and the file in the settings

The settings are a JSON file: the one you start the server with (`--config=`), or the file of the site under `/etc/vc/sites-available/`.

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "root": "/var/www/example/web",
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ]
    }
  }
} } } }
```

- `dir` is the folder, seen from the document root: `admin`, not `/var/www/example/web/admin`. It covers everything below, files and PHP pages alike.
- `realm` is the name the browser may show in its window.
- `userFile` is the password file, with its full path.

**Does Exponential start your Velocity?** Then it writes the file of the site anew from `velocity.ini` at every start, and your change in it would be lost. Put the rule into a file of its own, `/etc/vc/conf-available/passwords.conf`, without `root`:

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ]
    }
  }
} } } }
```

Switch the file on and restart, in the folder of your installation:

```
./console exp:velocity conf enable --apply passwords
./console exp:velocity restart
```

### 3. Restart or reload the server, then check

```
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/admin/
curl -s -o /dev/null -w '%{http_code}\n' -u anna https://www.example.com/admin/
```

The first line must answer **401**: no entry without a password. The second asks for the password and must answer **200**. If the first line answers 200, the folder is open: see "When it does not work" below.

## More examples

Each line goes into the list `auth`.

**The whole site**

```
{ "dir": "", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
```

**The whole site, with one open folder**

```
{ "dir": "", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" },
{ "dir": "public", "off": true }
```

The deepest folder decides.

**Two folders with different people**

```
{ "dir": "admin", "realm": "Administration", "userFile": "/var/www/example/admin.htpasswd" },
{ "dir": "clients", "realm": "Clients", "userFile": "/var/www/example/clients.htpasswd" }
```

**Close a folder for everybody**, also for people with a password. This goes beside `auth`, not into it:

```
"deny": [ { "dir": "private/" } ]
```

## Add, change and remove people

Change the password file. You do not restart anything: the next request already counts.

```
htpasswd -B /var/www/example/.htpasswd bert
htpasswd -D /var/www/example/.htpasswd anna
```

The first line adds Bert or gives Bert a new password. The second removes Anna.

## Which passwords work

| In the file | Made by | Works |
|---|---|---|
| `$2y$` (bcrypt) | `htpasswd -B`, PHP | yes, the best choice |
| `$apr1$` | `htpasswd`, `openssl passwd -apr1` | yes |
| `$5$`, `$6$` | `htpasswd -2`, `openssl passwd -6` | yes |
| `{SHA}` | `htpasswd -s` | yes, but weak: make a new password |
| plain text | `htpasswd -p` | no |
| `$argon2id$` | PHP | no |

A bcrypt check is slow on purpose, and it runs for every request, also for each picture of a page. Do not raise the cost of `htpasswd -B` on pages with many pictures.

## What Velocity answers

| Request | Answer |
|---|---|
| Protected file or page, no password | 401 |
| Wrong password | 401 |
| Right password | 200 |
| Open folder inside a protected one | 200 |
| Folder under `deny`, with or without a password | 403 |
| Password file missing, no password sent | 401 |
| Password file missing, password sent | 500, and a line in the error log |

A missing password file never opens the folder.

Your PHP pages find the name in `$_SERVER['PHP_AUTH_USER']`. `REMOTE_USER` and `AUTH_TYPE` are not set. A program that reads `REMOTE_USER` needs a small change.

## Behind a load balancer or a proxy

The proxy has to pass on two things: the host name the visitor asked for, and the header `Authorization`. In nginx, write `proxy_set_header Host $host;`.

If the proxy asks `/Q/health` to see whether the server is well, let it ask by address and not by the name of a site that has a password for everything. Under that name the answer is 401.

## When it does not work

| What you see | Why | What to do |
|---|---|---|
| 200 without a password | The rule is only in `.htaccess` | Write it into the settings |
| 200 without a password | The host name in the settings is not the one visitors use | List each name of the site |
| 200 without a password | `dir` has the full path of the server | Write it from the document root on |
| 200 without a password | The server was not restarted or reloaded | Do it, and check again |
| 401 with the right password | The file has the password in a form that does not work | Make it again with `htpasswd -B` |
| 401 with the right password | The proxy does not pass on `Authorization` | Correct the proxy |
| 500 | The server cannot read the password file | Check the path and the rights of the file |

## Good to know

- **Use HTTPS.** The browser sends the password with every request.
- **There is no sign-out.** People close the browser.
- **Wrong passwords are not limited.** Take long passwords. To slow down guessing, let fail2ban or your proxy count the answers with status 401 in the access log.
- **Everybody in the file may enter.** For a smaller circle, give the folder its own file.
- **The password of a folder is not the password of the control panel.** See [The server's own pages](velocity-own-pages-and-sign-ins.md).

## Read on

- [Moving .htaccess rules](velocity-htaccess-rules.md)
- [The server's own pages: who may open them](velocity-own-pages-and-sign-ins.md)
- [The full reference in the repository](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/password-protection.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
