vcl 4.1;
#
# Reference Varnish configuration for Exponential 6.x
#
# Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
# Licensed under the GNU General Public License v2.0 (or any later version).
#
# Varnish 7.x (checked with varnishd -C on 7.7) and the xkey vmod from
# varnish-modules. It caches pages and static files for anonymous visitors,
# passes every signed-in visitor and every visitor with a session to the
# backend, and accepts the purges Exponential sends:
#
#   - tags   PURGE with the header xkey-purge (or xkey-softpurge): the xkey vmod
#            drops every object whose xkey header holds one of the tags. This is
#            what exp_proxy_purge sends with [Driver_<name>] TagMode=xkey, and
#            the tags are the ones the kernel sends in the header named by
#            httpcache.ini [HttpCacheSettings] TagHeader=xkey (l<node>,
#            pl<node>, c<object>, ct<class>, s<section>, p<node>, ez-all ...).
#   - bans   BAN with X-Ban-Tags + X-Ban-Header (TagMode=ban, no vmod needed),
#            or X-Ban-Url + X-Ban-Host (a path prefix, "everything" with
#            TagMode=none).
#   - URLs   PURGE of a path without xkey-purge: that one URL on its host
#            (UrlPurges=enabled).
#
# Explained section by section in doc/eng-us/guides/varnish/the-vcl-explained.md
# (German: doc/ger-de/anleitungen/varnish/die-vcl-erklaert.md).
#
# Before use, change at least: the backend address, the probe's Host header,
# the purgers and debuggers ACLs, and create the purge token file (see
# exp_purge_allowed below). Keep everything else until you have measured.
#
# The kernel emits no ESI, so this configuration does not switch ESI on.

import std;
import xkey;

# ---------------------------------------------------------------------------
# Backend: the web server that runs Exponential (Apache or nginx with PHP-FPM,
# or Exponential Velocity). Varnish listens on :80 or :6081 and is reached
# through a TLS terminator (nginx, HAProxy, hitch) for HTTPS.
# ---------------------------------------------------------------------------
backend exponential {
    .host = "127.0.0.1";
    .port = "8080";
    .connect_timeout = 3s;
    .first_byte_timeout = 60s;
    .between_bytes_timeout = 30s;
    .max_connections = 300;
    .probe = {
        # A page that boots the kernel: the front page of the public site. A
        # site whose "/" redirects (a language segment) needs the address it
        # redirects to here, or .expected_response = 301.
        .request =
            "HEAD / HTTP/1.1"
            "Host: www.example.com"
            "User-Agent: varnish-health-probe"
            "Connection: close";
        .expected_response = 200;
        .timeout = 5s;
        .interval = 10s;
        .window = 5;
        .threshold = 3;
    }
}

# Who may purge and ban: the web servers that run Exponential (the kernel and
# exp_proxy_purge send from there) and the cron host. Never a public range.
acl purgers {
    "127.0.0.1";
    "::1";
    # "10.0.0.0"/24;
}

# Who sees the purge tags and the cache headers (xkey, X-Cache) in answers.
# Nobody else: the tags name internal node and object ids.
acl debuggers {
    "127.0.0.1";
    "::1";
}

sub vcl_init {
    return (ok);
}

# ---------------------------------------------------------------------------
# Purge requests
# ---------------------------------------------------------------------------

# A purge is accepted from an address in the purgers ACL, and, when the token
# file exists and is not empty, only with the same value in X-Purge-Token
# (exp_proxy_purge: AuthHeaderName=X-Purge-Token, AuthHeaderValueFile= a 0600
# file with the same value). Create the file even if you use the ACL alone:
#   install -m 0640 -o root -g varnish /dev/null /etc/varnish/purge.token
# std.fileread() reads it once per loaded VCL: after changing the token, load
# the VCL again (varnishreload).
sub exp_purge_allowed {
    # A restart is the second half of a URL purge (vcl_purge), already checked.
    if (req.restarts == 0) {
        if (!(client.ip ~ purgers)) {
            return (synth(403, "Forbidden"));
        }
        set req.http.X-Exp-Purge-Token = regsub(std.fileread("/etc/varnish/purge.token"), "\s+$", "");
        if (req.http.X-Exp-Purge-Token != "" && req.http.X-Purge-Token != req.http.X-Exp-Purge-Token) {
            unset req.http.X-Exp-Purge-Token;
            return (synth(403, "Forbidden"));
        }
        unset req.http.X-Exp-Purge-Token;
        unset req.http.X-Purge-Token;
    }
}

sub exp_purge {
    if (req.method == "PURGE") {
        call exp_purge_allowed;
        if (req.http.xkey-purge) {
            # Tags, space-separated, as the kernel's TagHeader=xkey sends them.
            set req.http.X-Exp-Gone = xkey.purge(req.http.xkey-purge);
            return (synth(200, "Purged " + req.http.X-Exp-Gone + " objects"));
        }
        if (req.http.xkey-softpurge) {
            # Soft purge: the objects become stale and stay usable for grace,
            # so the next visitor is answered at once while they are fetched.
            set req.http.X-Exp-Gone = xkey.softpurge(req.http.xkey-softpurge);
            return (synth(200, "Soft-purged " + req.http.X-Exp-Gone + " objects"));
        }
        # One URL on its Host, every variant: the https copy first, then the
        # http copy (vcl_purge restarts once), since vcl_hash keeps them apart
        # and a purge request names neither.
        if (req.restarts == 0) {
            set req.http.X-Forwarded-Proto = "https";
        }
        return (purge);
    }

    if (req.method == "BAN") {
        call exp_purge_allowed;
        if (req.http.X-Ban-Tags) {
            # Tags as a regular expression on the page's tag header. Only the
            # header names the kernel can send are accepted.
            if (!req.http.X-Ban-Header) {
                set req.http.X-Ban-Header = "xkey";
            }
            if (req.http.X-Ban-Header !~ "^(?i)(xkey|Surrogate-Key|Cache-Tag)$") {
                return (synth(400, "Unknown tag header"));
            }
            # A ban argument ends at the first space, and the regular
            # expression exp_proxy_purge sends holds two: (^|[ ,])(l2|c57)([ ,]|$).
            # Each "[ ,]" becomes "[[:space:],]", which matches the same.
            set req.http.X-Ban-Tags = regsuball(req.http.X-Ban-Tags, "\[ ,\]", "[[:space:],]");
            if (req.http.X-Ban-Tags ~ "\s") {
                return (synth(400, "Space in X-Ban-Tags"));
            }
            if (!std.ban("obj.http." + req.http.X-Ban-Header + " ~ " + req.http.X-Ban-Tags)) {
                return (synth(400, std.ban_error()));
            }
            return (synth(200, "Banned tags"));
        }
        if (req.http.X-Ban-Url) {
            # A path prefix (regular expression) on one host; lurker friendly,
            # since it tests obj.http.* only (set in vcl_backend_response).
            if (!req.http.X-Ban-Host) {
                return (synth(400, "X-Ban-Host missing"));
            }
            if (req.http.X-Ban-Url ~ "\s" || req.http.X-Ban-Host ~ "\s") {
                return (synth(400, "Space in X-Ban-Url or X-Ban-Host"));
            }
            if (!std.ban("obj.http.x-url ~ " + req.http.X-Ban-Url + " && obj.http.x-host == " + req.http.X-Ban-Host)) {
                return (synth(400, std.ban_error()));
            }
            return (synth(200, "Banned URLs"));
        }
        return (synth(400, "Nothing to ban"));
    }
}

# ---------------------------------------------------------------------------
# Requests
# ---------------------------------------------------------------------------

sub vcl_recv {
    set req.backend_hint = exponential;

    # Never trust a client's own copy of the headers this VCL sets for the
    # backend. X-Forwarded-Proto comes from the TLS terminator in front; a
    # request without it came over plain HTTP.
    if (!req.http.X-Forwarded-Proto) {
        set req.http.X-Forwarded-Proto = "http";
    }

    call exp_purge;

    # Only GET and HEAD are cached; every form post, upload and API write goes
    # straight to the backend.
    if (req.method != "GET" && req.method != "HEAD") {
        if (req.method !~ "^(POST|PUT|PATCH|DELETE|OPTIONS)$") {
            return (synth(405, "Method not allowed"));
        }
        return (pass);
    }

    # HTTP/2 and websockets upgrades are not cached.
    if (req.http.Upgrade ~ "(?i)websocket") {
        return (pipe);
    }

    # Static files: cached for everybody, cookies never matter for them.
    if (req.url ~ "^/(design|share/icons|var/[^/]+/cache/public|var/([^/]+/)?storage/images|extension/[^/]+/design)/"
        && req.url ~ "\.(css|js|mjs|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf|eot)(\?.*)?$") {
        unset req.http.Cookie;
        return (hash);
    }

    # The administration and editing host(s), if they share this Varnish:
    # never cached. Change or remove the host pattern.
    if (req.http.Host ~ "^(admin|edit)\.") {
        return (pass);
    }

    # Module views that belong to one visitor or change state, under an
    # optional siteaccess segment (/eng/user/login).
    if (req.url ~ "^(/[a-z0-9_-]+)?/(user|shop|content/(edit|action|versionview|download|collectedinfo|tipafriend)|notification|ezjscore/call|exp_proxy_purge|layout/set|ezmultiupload|collaboration|search|content/search|ezinfo)(/|\?|$)") {
        return (pass);
    }

    # Signed-in visitors and visitors with a session are never answered from
    # here: the session cookie is site.ini [Session] SessionNamePrefix
    # (eZSESSID plus a digest per siteaccess with SessionNameHandler=custom)
    # or PHP's session.name (PHPSESSID) with SessionNameHandler=default, and
    # the kernel sets is_logged_in=true for every signed-in visitor (it is
    # removed on sign-out). Change PHPSESSID if your php.ini names it otherwise.
    if (req.http.Cookie ~ "(^|;\s*)(eZSESSID[^=]*|PHPSESSID|is_logged_in)=[^;]") {
        return (pass);
    }

    # Anonymous: no cookie the page depends on, so none is sent on. This also
    # makes every analytics cookie harmless for the hit rate.
    unset req.http.Cookie;

    # Tracking parameters never change a page; drop them and sort the rest so
    # one page is one object. Exponential passes view parameters in the path.
    if (req.url ~ "[?&](utm_[a-z]+|gclid|fbclid|msclkid|mc_[a-z]+)=") {
        set req.url = regsuball(req.url, "([?&])(utm_[a-z]+|gclid|fbclid|msclkid|mc_[a-z]+)=[^&]*&?", "\1");
        set req.url = regsub(req.url, "[?&]+$", "");
    }
    set req.url = std.querysort(req.url);

    # While the backend is healthy an expired object is served for 60 seconds
    # at most while it is fetched again (the kernel's own StaleWhileRevalidate
    # default); when the backend is down, for as long as beresp.grace allows.
    if (std.healthy(req.backend_hint)) {
        set req.grace = 60s;
    }

    return (hash);
}

sub vcl_hash {
    hash_data(req.url);
    if (req.http.Host) {
        hash_data(req.http.Host);
    } else {
        hash_data(server.ip);
    }
    # http and https pages differ (absolute links, the cookie's Secure flag).
    hash_data(req.http.X-Forwarded-Proto);
    return (lookup);
}

sub vcl_pipe {
    if (req.http.Upgrade) {
        set bereq.http.Upgrade = req.http.Upgrade;
        set bereq.http.Connection = req.http.Connection;
    }
}

# ---------------------------------------------------------------------------
# Backend responses
# ---------------------------------------------------------------------------

sub vcl_backend_response {
    # For bans by URL (lurker friendly: obj.http.* only).
    set beresp.http.x-url = bereq.url;
    set beresp.http.x-host = bereq.http.Host;

    # The xkey vmod indexes the "xkey" header. With httpcache.ini
    # TagHeader=Surrogate-Key (or Cache-Tag, comma-separated), copy it:
    # if (!beresp.http.xkey && beresp.http.Surrogate-Key) {
    #     set beresp.http.xkey = beresp.http.Surrogate-Key;
    # }
    # if (!beresp.http.xkey && beresp.http.Cache-Tag) {
    #     set beresp.http.xkey = regsuball(beresp.http.Cache-Tag, ",", " ");
    # }

    # A server error is never stored. During a background fetch the stale
    # object is kept instead.
    if (beresp.status >= 500) {
        if (bereq.is_bgfetch) {
            return (abandon);
        }
        set beresp.ttl = 0s;
        set beresp.uncacheable = true;
        return (deliver);
    }

    # Static files: one day unless the backend says less.
    if (bereq.url ~ "^/(design|share/icons|var/[^/]+/cache/public|var/([^/]+/)?storage/images|extension/[^/]+/design)/") {
        unset beresp.http.Set-Cookie;
        if (beresp.ttl <= 0s && beresp.status == 200) {
            set beresp.ttl = 1d;
        }
    }

    # Nothing that sets a cookie or is private to one visitor is stored. The
    # kernel sends "private, no-store" for every signed-in or session answer.
    if (beresp.http.Set-Cookie
        || beresp.http.Cache-Control ~ "(?i)(private|no-store|no-cache)"
        || beresp.http.Vary == "*") {
        set beresp.ttl = 120s;
        set beresp.uncacheable = true;
        return (deliver);
    }

    # Pages are stored only for as long as the backend says (Cache-Control:
    # public, max-age=...). Exponential sends no-cache by default; switch on
    # httpcache.ini Enabled=enabled (its anonymous answers carry public
    # max-age) or site.ini [HTTPHeaderSettings] with OnlyForAnonymous=enabled.
    if (beresp.ttl <= 0s) {
        set beresp.ttl = 120s;
        set beresp.uncacheable = true;
        return (deliver);
    }

    # With purges in place (exp_proxy_purge, TagMode=xkey) a tagged page may
    # be kept longer than the 300 seconds the kernel's answers allow; the
    # browser still gets the backend's own Cache-Control. Uncomment to use:
    # if (beresp.http.xkey) {
    #     set beresp.ttl = 1h;
    # }

    # Keep expired objects for a day: they are served while the backend is
    # down (vcl_recv limits this to 60 seconds while it is healthy), and kept
    # for conditional requests.
    set beresp.grace = 24h;
    set beresp.keep = 1h;

    # Compress text in the cache; Varnish unzips for clients that do not
    # accept gzip.
    if (beresp.http.Content-Type ~ "(?i)^(text/|application/(javascript|json|xml|rss\+xml|atom\+xml)|image/svg\+xml)") {
        set beresp.do_gzip = true;
    }
    return (deliver);
}

# ---------------------------------------------------------------------------
# Answers
# ---------------------------------------------------------------------------

sub vcl_deliver {
    if (client.ip ~ debuggers) {
        if (obj.uncacheable) {
            set resp.http.X-Cache = "PASS";
        } else if (obj.hits > 0) {
            set resp.http.X-Cache = "HIT";
            set resp.http.X-Cache-Hits = obj.hits;
        } else {
            set resp.http.X-Cache = "MISS";
        }
    } else {
        # The tags name internal node and object ids; the ban helpers name
        # the stored address. No visitor sees them.
        unset resp.http.xkey;
        unset resp.http.Surrogate-Key;
        unset resp.http.Cache-Tag;
        unset resp.http.X-Exp-Cache;
        unset resp.http.Via;
        unset resp.http.X-Varnish;
    }
    unset resp.http.x-url;
    unset resp.http.x-host;
}

sub vcl_purge {
    if (req.restarts == 0) {
        set req.http.X-Forwarded-Proto = "http";
        return (restart);
    }
    return (synth(200, "Purged"));
}

sub vcl_synth {
    set resp.http.Content-Type = "text/plain; charset=utf-8";
    set resp.body = resp.reason + {"
"};
    return (deliver);
}
