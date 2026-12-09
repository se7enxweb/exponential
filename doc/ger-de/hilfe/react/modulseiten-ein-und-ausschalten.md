---
title: Modulseiten ein- und ausschalten
audience: website-creator, admin
category: website-creation
order: 52
summary: Mit enabledModules in site.config.json wählen, welche Modulseiten und Knotenansichten React rendert - die bekannten Namen (Suche, Warenkorb, Wunschliste, Anmeldung, Registrierung, Profil, Passwort vergessen, Sitemap, Tag-Wolke), die mitgelieferten, und die Regeln für Sessions.
keywords: enabledModules, Modulseiten, content/search, shop/cart, shop/basket, shop/wishlist, user/login, user/register, user/edit, user/forgotpassword, content/view/sitemap, content/view/tagcloud, module switched off, session form
type: help
---
# Modulseiten ein- und ausschalten

`enabledModules` in `ssr/site.config.json` nennt die Modulseiten und Knotenansichten, die React rendert. Eine Seite,
die nicht genannt ist, geht **sofort** an PHP (`X-Exp-SSR-Reason: module switched off`), auch wenn noch eine
React-Kopie im Cache liegt.

## Die Namen

| Name | Seite | Mitgeliefert (0.0.1.6) | Gezeichnet |
|---|---|---|---|
| `content/view/sitemap` | die Sitemap eines Knotens, `content/view/sitemap/<ID>` | an | gecacht, wie Inhalte |
| `content/view/tagcloud` | die Tag-Wolke eines Knotens | aus | gecacht; braucht die Tag-Wolke der API |
| `content/search` | die Suchseite | an | pro Suche, kurz gecacht |
| `shop/cart`, `shop/basket` | der Warenkorb (nach `basketViewName`) | `shop/cart` an | leerer Warenkorb gecacht; der Warenkorb einer Session pro Anfrage |
| `shop/wishlist` | die Wunschliste eines angemeldeten Benutzers | aus | pro Anfrage |
| `user/forgotpassword` | das Formular „Passwort vergessen“ | an | gecacht |
| `user/login` | das Anmeldeformular | aus | pro Anfrage, nie gecacht |
| `user/register` | das Registrierungsformular | aus | pro Anfrage, sobald der Browser eine Session hat |
| `user/edit` | das Profil des angemeldeten Benutzers | aus | pro Anfrage |

## Die Regeln für Sessions

- Die gecachten Modulseiten (Passwort vergessen, Suche) gehen für einen Besucher mit Session an PHP
  (`session form`): Eine gecachte Seite kann kein Formular-Token einer Session tragen, also zeichnet PHP das Formular.
- Die Seiten pro Anfrage lesen die Session des Besuchers über den Kernel und werden `private, no-store` gesendet.
- Das Anmeldeformular für jemanden, der schon angemeldet ist, und das Profil für jemanden, der es nicht ist, gehen an
  PHP.

## Ändern

Bearbeiten Sie die Liste und speichern Sie; kein Neustart. Ein Beispiel, das Suche und Warenkorb bei PHP lässt:

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword"]
```

## Verwandte Seiten

- [Suche auf einer React-Site](suche-auf-einer-react-site.md)
- [Shop und Warenkorb](shop-und-warenkorb.md)
- [Anmelden und Ihr Konto](anmelden-und-ihr-konto.md)
