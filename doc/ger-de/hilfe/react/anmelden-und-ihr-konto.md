---
title: Anmelden und Ihr Konto auf einer React-Site
audience: user, editor
category: account
order: 12
summary: Anmelden, registrieren und Ihr Profil bearbeiten auf einer React-Site - die Session des Kernels bleibt maßgeblich, Zwei-Faktor-Anmeldung und Passkeys bleiben auf der Anmeldeseite, und was ein angemeldeter Besucher sieht.
keywords: anmelden, Login, user/login, registrieren, user/register, Profil, user/edit, Session, eZSESSID, is_logged_in, Passkey, Zwei-Faktor-Anmeldung, 2FA, Benutzermenü, angemeldet, privat
type: help
---
# Anmelden und Ihr Konto auf einer React-Site

## Dieselben Konten, dieselbe Session

Auf einer React-Site melden Sie sich bei Exponential an: Der Kernel prüft Ihr Passwort, Ihren Passkey oder den zweiten
Schritt und startet Ihre Session (das Cookie `eZSESSID...`, und `is_logged_in=true`, sobald Sie angemeldet sind).
React speichert nie ein Passwort oder einen Schlüssel.

- **Anmelden**: Öffnen Sie im Benutzermenü **Sign in** (`user/login`). Rechnen Sie zuerst mit der Browserprüfung
  ([Einen Moment, bitte](die-browserpruefung-einen-moment-bitte.md)).
- **Zwei-Faktor-Anmeldung und Passkeys** funktionieren auf der Anmeldeseite wie überall in Exponential; der zweite
  Schritt bleibt auf der Seite des Kernels.
- **Registrieren**: `user/register` prüft zuerst, ob Ihr Browser Cookies behält, und zeigt dann das Formular.
- **Ihr Profil**: `user/edit`, wenn Sie angemeldet sind.

Ob React oder PHP diese Seiten zeichnet, hängt von den Schaltern der Website ab (`user/login`, `user/register`,
`user/edit` in `enabledModules`; in der mitgelieferten Datei aus). Zeichnet React sie, dann nur für Ihre Session, nie
gecacht, mit den Cookies des Kernels. Die Seiten sehen in beiden Fällen gleich aus.

## Was sich nach der Anmeldung ändert

- Inhaltsseiten sind weiterhin React-Seiten aus demselben Cache, aber als `private, no-store` gekennzeichnet; kein
  gemeinsamer Cache bewahrt eine Seite auf, die Sie gesehen haben.
- Seiten mit öffentlichen Inhalten sehen genauso aus wie für alle. Persönliche Angaben (Ihr Name in einer Begrüßung,
  die Zahl der Artikel im Warenkorb) zeichnen die Seiten des Kernels, nicht die gecachten React-Seiten.
- Redakteure sehen die Bearbeitungsleiste auf Seiten, die sie bearbeiten dürfen: siehe
  [Direkt auf der Seite bearbeiten](direkt-auf-der-seite-bearbeiten.md).

## Abmelden

**Sign out** im Benutzermenü beendet die Session des Kernels auf jeder Seite, React oder PHP.

## Verwandte Seiten

- [Ihr Konto und die Anmeldung](../konten-und-anmeldung.md)
- [Sessions und angemeldete Besucher](sessions-und-angemeldete-besucher.md)
