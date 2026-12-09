---
title: Security of the SSR service
audience: admin, hosting
category: hosting
order: 85
summary: How the SSR service is kept safe - loopback only, the site's own user, no database access, anonymous reads, signed own requests, no secrets in pages or the browser bundle, the checked prebuilt bundle - and the few settings that need care.
keywords: security, loopback, 127.0.0.1, EXP_SSR_ALLOW_PUBLIC, site user, no database, anonymous, self.key, webhook secret, public read key, purge endpoint, SHA-256, bundle.sha256, MemoryMax, form token
type: help
---
# Security of the SSR service

## Built in

- **Loopback only.** The service listens on `127.0.0.1` and refuses a public address unless
  `EXP_SSR_ALLOW_PUBLIC=1` is set.
- **The site's own user.** vcc and the systemd unit run it as the site's system user, never as root.
- **No database.** The service reads only the public API, anonymously. It cannot see what the anonymous role cannot.
- **No secrets in pages.** Cached pages carry no form token, no session data and no key; the browser bundle holds
  none either. Editors work with their own session.
- **Signed own requests.** The request shield recognizes the service by a short-lived signature made with the
  installation's key, which never leaves the server.
- **Checked bundle.** The prebuilt service is accepted only when its SHA-256 matches the value pinned in the tagged
  extension.
- **Memory limit.** The systemd unit caps the service at 512 MB.

## Settings that need care

| Setting | Care |
|---|---|
| `EXP_SSR_ALLOW_PUBLIC=1` | only on a private network between web nodes; `/_ssr/purge` has no sign-in, so close the address to the outside |
| `EXP_SSR_WEBHOOK_SECRET` | treat it as a password: environment file readable by the site's user only; rotate with `--rotate` |
| `EXP_SSR_API_KEY` | not public, despite its name: it identifies your front end and its quota |
| `var/request-shield/cache/self.key` | never copy it into environment files, repositories or images |

## Forms and writes

Every form posts to the kernel, which validates it, checks the form token and the visitor's policies. React adds no
write path of its own.

## Related pages

- [The request shield and React](the-request-shield-and-react.md)
- [Security hardening](../security-hardening.md)
