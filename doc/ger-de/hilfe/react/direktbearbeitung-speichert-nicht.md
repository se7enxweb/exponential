---
title: Direktbearbeitung speichert nicht
audience: editor, admin
category: support
order: 95
summary: Die Bearbeitungsleiste einer React-Seite erscheint nicht, oder Änderungen werden nicht gespeichert - auf der Site angemeldet, das Recht zu bearbeiten, der Request Shield lehnt das POST an die GraphQL-Adresse des Siteaccess ab (405, EXP-POST), das Formular-Token, und Discard.
keywords: Direktbearbeitung, Inline-Bearbeitung, speichert nicht, Bearbeitungsleiste fehlt, 405, EXP-POST, graphql/query, Request Shield, Formular-Token, csrf-token, angemeldet, content/edit, verwerfen, Entwurf
type: help
---
# Direktbearbeitung speichert nicht

## Die Bearbeitungsleiste erscheint nicht

- **Auf der Site angemeldet?** Melden Sie sich über das Benutzermenü der Website selbst an; eine Session in der
  Administration auf einem anderen Host zählt nicht. Die Leiste wird nur mit dem Kernel-Cookie `is_logged_in=true`
  geladen.
- **Dürfen Sie diesen Eintrag bearbeiten?** Sie brauchen das Recht, ihn zu bearbeiten (`content/edit`). Probieren Sie
  denselben Eintrag in der Administration.
- **Eine Seite, die bearbeitet werden kann?** Titel und Einleitungen von Artikeln, Blogbeiträgen und Kategorien.

## Änderungen werden nicht gespeichert

Öffnen Sie den Netzwerkbereich des Browsers und beobachten Sie beim Tippen die Anfragen an `<Präfix>/graphql/query`:

| Antwort | Ursache | Lösung (Administrator) |
|---|---|---|
| 405, Regel `EXP-POST` im Shield-Protokoll | der Request Shield lehnt `POST` an die API-Adresse ab | `POST` an `<Präfix des Siteaccess>/graphql/query` in der Regeldatei der Site erlauben ([der Request Shield und React](der-request-shield-und-react.md)) |
| 403 | die Session ist nicht angemeldet oder hat kein Recht zu bearbeiten | neu anmelden; die Rolle prüfen |
| Ein Fehler zum Formular-Token | der Editor konnte das Formular-Token der Session nicht aus der PHP-Seite lesen | Seite neu laden; prüfen, dass die PHP-Seite derselben Adresse antwortet (`X-Exp-SSR: off`) |

## Veröffentlichen abgelehnt

Die Leiste veröffentlicht nicht über eine Änderung, die inzwischen ein anderer Redakteur veröffentlicht hat. Laden Sie
neu und bearbeiten Sie erneut.

## Discard

**Discard** entfernt Ihre Änderungen von der Seite. Bleibt danach ein Entwurf in der Administration, entfernen Sie
ihn dort unter **Meine Entwürfe**.

## Verwandte Seiten

- [Direkt auf der Seite bearbeiten](direkt-auf-der-seite-bearbeiten.md)
