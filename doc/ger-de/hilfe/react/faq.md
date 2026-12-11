---
title: Exponential React FAQ
audience: user, editor, website-creator, admin, hosting, non-technical
category: support
order: 96
summary: Kurze Antworten zu Exponential React - was es ist, was es braucht, welche Seiten React sind, was geschieht, wenn Node nicht läuft, Bearbeiten, Geschwindigkeit, SEO, Sprachen, der Shop, zurückwechseln, Versionen und Lizenz.
keywords: FAQ, Fragen, Exponential React, react_media, Node.js, PHP-Fallback, Lizenz, MIT, LGPL, GPL, Versionen, Single-Page-App, SEO, Geschwindigkeit, Shop, Sprachen, zurückwechseln, Docker
type: help
---
# Exponential React FAQ

**Was ist es?**
Das Media-Design von Exponential, von React auf dem Server gezeichnet, mit dem PHP-Design als Sicherheitsnetz.
[Was Exponential React ist](was-exponential-react-ist.md).

**Ist es eine Single-Page-App?**
Nein. Jede Seite wird auf dem Server gerendert und funktioniert ohne JavaScript; Links sind normale Links.

**Welche Seiten sind React?**
Start-, Landing- und Themenseiten, Artikel, Blogbeiträge, Nachrichten, Kategorien, Rezepte, Galerien,
Kontaktformulare, die Sitemap, das Formular „Passwort vergessen“, der Warenkorb, die Suchseite und die 404-Seite,
jeweils in `site.config.json` eingeschaltet. [Seiten, die React heute rendert](seiten-die-react-heute-rendert.md).

**Was, wenn der Node.js-Dienst nicht läuft?**
Besucher erhalten dieselben Seiten aus PHP. [Der PHP-Fallback](der-php-fallback.md).

**Müssen Redakteure etwas lernen?**
Nein. [Eine React-Site bearbeiten](eine-react-site-bearbeiten.md).

**Ist es schneller?**
Seiten kommen aus dem SSR-Seitencache, fertig, bevor jemand fragt. React wurde gebaut, um mindestens so schnell zu
antworten wie das PHP-Design.

**Ist es gut für SEO?**
Ja: vollständiges Server-HTML und dieselben Head-Tags wie media. [SEO und Head-Tags](seo-und-head-tags.md).

**Funktioniert der Shop?**
Ja. Den Warenkorb zeichnet React, Bestell- und Zahlungsschritte der Kernel. [Shop und Warenkorb](shop-und-warenkorb.md).

**Mehrere Sprachen?**
Ein Dienst pro Sprach-Siteaccess. [Sprachen auf einer React-Site](sprachen-auf-einer-react-site.md).

**Was braucht es?**
Exponential 6.0.15, das Media-Design und Node.js 22 oder neuer auf dem Webserver.

**Können wir zurückwechseln?**
Jederzeit. [Zurück zu media wechseln](zurueck-zu-media-wechseln.md).

**Brauche ich Valkey oder Redis?**
Nein. Wenn Sie Valkey haben, teilt es API-Antworten zwischen Diensten und Knoten.

**Gibt es ein Docker-Image?**
Es wird keines mitgeliefert; der Dienst ist ein Node.js-Dateibaum (`ssr/dist`) und läuft überall, wo Node.js 22 läuft.

**Welche Version?**
`sevenx_themes_react` zählt in der letzten Stelle weiter (0.0.1.x), bis die Release-Prüfung bestanden ist; danach
folgt ein Release 1.x, wie beim TypeScript-SDK, dessen Pakete auf npm in Version 1.0.2 vorliegen
(`@exponentialcms/api` und `@exponentialcms/mock` in 1.0.3).

**Unter welcher Lizenz?**
`MIT OR LGPL-2.1-or-later OR GPL-2.0-or-later`, nach Ihrer Wahl, wie die SDK-Pakete `@exponentialcms`.

**Kann ich es für ein anderes Design verwenden?**
Die Komponenten kopieren die Templates und Klassen von media. Ein anderes Design forkt die Erweiterung; ihre Anleitung
„Fork us please!“ erklärt, wie.
