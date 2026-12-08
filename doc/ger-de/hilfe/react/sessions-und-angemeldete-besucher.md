---
title: Sessions und angemeldete Besucher
audience: admin, website-creator, developer
category: hosting
order: 80
summary: Wie die React-Site Besucher mit Session behandelt - was als Session zählt, gecachte Seiten als privat gesendet, Modulformulare von PHP, Seiten pro Session mit dem eigenen Cookie des Besuchers, und warum der Dienst selbst anonym bleibt.
keywords: Session, angemeldet, eZSESSID, is_logged_in, Cookie, private, no-store, session form, pro Session, BYPASS, Formular-Token, anonym, Kernel-Session, maßgeblich
type: help
---
# Sessions und angemeldete Besucher

## Der Dienst ist anonym

Der SSR-Dienst liest die API ohne die Identität eines Besuchers. Jede gecachte React-Seite zeigt, was ein anonymer
Besucher sehen darf, und kann zwischen Besuchern geteilt werden. Die Session des Kernels bleibt allein maßgeblich
dafür, wer jemand ist.

## Was als Session zählt

| Cookie | Bedeutung |
|---|---|
| `eZSESSID...` | der Kernel hat eine Session gestartet (zum Beispiel, nachdem etwas in den Warenkorb gelegt wurde) |
| `is_logged_in=true` | der Besucher ist angemeldet |

## Wie jede Art von Seite eine Session behandelt

| Seite | Besucher ohne Session | Besucher mit Session |
|---|---|---|
| Inhaltsseiten | aus dem Seitencache, `public, max-age=60` | dieselbe Seite aus dem Cache, gesendet als `private, no-store` |
| Gecachte Modulseiten (Passwort vergessen, Suche) | React | PHP (`session form`): Formulare brauchen das Formular-Token der Session |
| Seiten pro Session (Warenkorb, Anmeldung, Registrierung, Profil, Wunschliste) | je nach Seite | React, für diese Anfrage mit dem eigenen Cookie des Besuchers gezeichnet, `BYPASS`, `private, no-store` |
| Direktbearbeitung | nicht geladen | für angemeldete Besucher geladen, mit deren Session |

Für eine Seite pro Session fragt der Dienst den Kernel mit dem Cookie des Besuchers, rendert die Seite nur für diese
Anfrage, bewahrt sie nie auf und gibt die `Set-Cookie`-Header des Kernels an den Browser weiter.

## Persönliche Inhalte

Gecachte React-Seiten enthalten keine persönlichen Angaben. Alles Persönliche wird pro Session oder von den eigenen
Seiten des Kernels gezeichnet.

## Verwandte Seiten

- [Rechte und was React zeigt](rechte-und-was-react-zeigt.md)
- [Anmelden und Ihr Konto](anmelden-und-ihr-konto.md)
