---
title: Symfony-Anwendungen mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Symfony-6.4-, -7- und -8-Anwendungen neben Exponential Platform mit der Symfony-App-Bridge - im Prozess mit dem Symfony der Plattform und eigenem Kernel und Container, wo die Linie passt (7 auf DXP 5.x, 8 auf 6.x), sonst über Proxy mit eigenem Composer-Projekt und PHP-FPM-Pool; der Subscriber des Begleiters mit zugeordneten Rollen, bin/console über exponential:kernel:run, und das Entfernen.
keywords: Symfony-Anwendung, Symfony app, Symfony 6.4, Symfony 7, Symfony 8, Symfony-App-Bridge, symfony-app bridge, exponential-platform-symfony-app-bridge, im Prozess, in-process, Proxy, proxy, symfony-app-bundles, Micro-Kernel, micro-kernel, VerifyExponentialIdentity, Event-Subscriber, event subscriber, ROLE_, _exp_mkb_login, _exp_mkb_roles, EXP_MKB_APPLY_ROLES, EXP_MKB_USERS, APP_SECRET
type: guide
---
# Symfony-Anwendungen

[MKB-Anleitung](README.md) · Zurück: [Joomla](joomla.md) · Weiter: [CodeIgniter](codeigniter.md)

**Paket:** `se7enxweb/exponential-platform-symfony-app-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-symfony-app-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-symfony-app`. **Versionen:** Anwendungen mit Symfony 6.4, 7 und 8.

Die Bridge verlangt nie die Bundles der Anwendung (FrameworkBundle und Security sind nur Entwicklungsabhängigkeiten für
die eigenen Tests der Bridge).

## Modus pro Plattformlinie

| Anwendung auf | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| Symfony 6.4 | Proxy | Proxy | Proxy | Proxy | Proxy |
| Symfony 7 | Proxy | Proxy | Proxy | **im Prozess** | Proxy |
| Symfony 8 | Proxy | Proxy | Proxy | Proxy | **im Prozess** |

Im Prozess setzt voraus, dass die Symfony-Hauptversion der Anwendung die Synergy der Linie ist, und das Gate
`symfony-app-bundles`, das auf 5.x und 6.x bestanden hat und dort standardmäßig eingeschaltet ist.

## Installation

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-symfony-app-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add symfony-app --kernel-version=8 --name=partners --path=/partners --dry-run
```

`kernel:add` plant und wendet an:

- **im Prozess:** ein Micro-Kernel-Gerüst unter `symfony-app/<name>` im Namensraum `Mkb<Name>` und eine
  `APP_SECRET`-Datei; nichts wird installiert, das Symfony der Plattform wird verwendet;
- **Proxy:** `composer create-project symfony/skeleton --no-scripts` nach `symfony-app/<name>`, den Begleiter, den
  PHP-FPM-Pool unter `var/multi-kernel/system/<name>/` und die Datei mit dem Signaturschlüssel.

Geheimnisse sind Dateien unter `var/multi-kernel/secrets/` (Modus 0640), auf die Umgebungsvariablen verweisen, die der
Befehl nennt.

## Im Prozess

Die Anwendung teilt das Symfony der Plattform und behält ihren eigenen Kernel, Container, Cache und ihre Logs unter
ihrem Wurzelverzeichnis. Ihre Kernel-Klasse liegt in einem eigenen Namensraum, nie in `App` (das ist der der
Plattform); ihre PSR-4-Präfixe kommen zum Autoloader der Plattform hinzu. Der Kernel startet bei der ersten Verwendung
und bleibt gestartet; jeder Aufruf läuft im Zustandswächter des Bundles, sodass die Umgebung der Anwendung
(`APP_SECRET`, `APP_ENV` ...) nur darin existiert. Sitzungs- und Anmelde-Cookies der Plattform erreichen die Anwendung
nie; `reset()` fährt den Kernel herunter.

## Über Proxy

Die Anwendung lebt in ihrem eigenen Composer-Projekt und PHP-FPM-Pool. Der Subscriber des Begleiters (companion)
(`companion/VerifyExponentialIdentity.php`, eigenständig, kopiert nach `src/EventSubscriber`) prüft die signierte
Identität der Plattform und meldet, wenn die Security der Anwendung eingerichtet ist, den Benutzer nur für die Anfrage
an: mit seinen eigenen Rollen plus den zugeordneten Rollen der Instanz als `ROLE_<NAME>`. Die Claims liegen auch auf der
Anfrage (`_exp_mkb_login`, `_exp_mkb_roles`). `EXP_MKB_APPLY_ROLES=0` schaltet die Rollen aus;
`EXP_MKB_USERS=separate` hält die Benutzer der Anwendung getrennt.

## Befehlszeile

```bash
bin/console exponential:kernel:run partners -- cache:clear       # bin/console der Anwendung (im Prozess ein Shim)
```

## Entfernen

```bash
bin/console exponential:kernel:remove partners --yes
bin/console exponential:kernel:remove partners --purge --yes --confirm-name=partners --apply-system
```

## Migration von einer Symfony-Anwendung

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add symfony-app --mode=proxy ... --dry-run`, oder unverändert mit `exponential:kernel:add generic --upstream-url=...`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle keine eigene Quelle: `sql`, `rest_api`, `json` oder `csv`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit einer Symfony-Anwendung neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Verwandt: [Identität](identitaet.md#rollenzuordnungen) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)
