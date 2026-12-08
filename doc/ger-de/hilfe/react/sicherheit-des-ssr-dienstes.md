---
title: Sicherheit des SSR-Dienstes
audience: admin, hosting
category: hosting
order: 85
summary: Wie der SSR-Dienst sicher bleibt - nur Loopback, der eigene Benutzer der Site, kein Datenbankzugriff, anonymes Lesen, signierte eigene Anfragen, keine Geheimnisse in Seiten oder im Browser-Bundle, das geprüfte vorgebaute Bundle - und die wenigen Einstellungen, die Sorgfalt brauchen.
keywords: Sicherheit, Loopback, 127.0.0.1, EXP_SSR_ALLOW_PUBLIC, Site-Benutzer, keine Datenbank, anonym, self.key, Webhook-Geheimnis, öffentlicher Leseschlüssel, Leer-Endpunkt, SHA-256, bundle.sha256, MemoryMax, Formular-Token
type: help
---
# Sicherheit des SSR-Dienstes

## Eingebaut

- **Nur Loopback.** Der Dienst lauscht auf `127.0.0.1` und lehnt eine öffentliche Adresse ab, außer
  `EXP_SSR_ALLOW_PUBLIC=1` ist gesetzt.
- **Der eigene Benutzer der Site.** vcc und die systemd-Unit betreiben ihn unter dem Systembenutzer der Site, nie als
  root.
- **Keine Datenbank.** Der Dienst liest nur die öffentliche API, anonym. Er sieht nichts, was die anonyme Rolle nicht
  sieht.
- **Keine Geheimnisse in Seiten.** Gecachte Seiten enthalten kein Formular-Token, keine Session-Daten und keinen
  Schlüssel; das Browser-Bundle ebenso wenig. Redakteure arbeiten mit ihrer eigenen Session.
- **Signierte eigene Anfragen.** Der Request Shield erkennt den Dienst an einer kurzlebigen Signatur mit dem Schlüssel
  der Installation, der den Server nie verlässt.
- **Geprüftes Bundle.** Der vorgebaute Dienst wird nur angenommen, wenn seine SHA-256 dem Wert entspricht, der in der
  getaggten Erweiterung festgehalten ist.
- **Speichergrenze.** Die systemd-Unit begrenzt den Dienst auf 512 MB.

## Einstellungen, die Sorgfalt brauchen

| Einstellung | Sorgfalt |
|---|---|
| `EXP_SSR_ALLOW_PUBLIC=1` | nur in einem privaten Netz zwischen Webknoten; `/_ssr/purge` hat keine Anmeldung, also schließen Sie die Adresse nach außen |
| `EXP_SSR_WEBHOOK_SECRET` | behandeln Sie es wie ein Passwort: Umgebungsdatei nur für den Benutzer der Site lesbar; wechseln mit `--rotate` |
| `EXP_SSR_API_KEY` | trotz seines Namens nicht öffentlich: Er kennzeichnet Ihre Vorderseite und ihr Kontingent |
| `var/request-shield/cache/self.key` | nie in Umgebungsdateien, Repositories oder Images kopieren |

## Formulare und Schreibvorgänge

Jedes Formular sendet an den Kernel, der es prüft, das Formular-Token und die Richtlinien des Besuchers kontrolliert.
React fügt keinen eigenen Schreibweg hinzu.

## Verwandte Seiten

- [Der Request Shield und React](der-request-shield-und-react.md)
- [Sicherheitshärtung](../sicherheitshaertung.md)
