---
title: CodeIgniter mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: CodeIgniter 4 neben Exponential Platform mit der CodeIgniter-Bridge - im Prozess über den eigenen Worker-Modus von CodeIgniter (ab 4.7) auf DXP 5.x und 6.x, über Proxy mit eigenem Composer-Projekt und eigenem PHP-FPM-Pool auf 2.5, 3.3 und 4.6 sowie für Versionen vor 4.7; der Begleiter-Filter mit Shield-Gruppen, spark über exponential:kernel:run und das Entfernen.
keywords: CodeIgniter, CodeIgniter 4, CodeIgniter 4.7, Worker-Modus, CodeIgniter-Bridge, im Prozess, Proxy, Begleiter, Filter, worker mode, codeigniter bridge, exponential-platform-codeigniter-bridge, in-process, proxy, Boot::bootWorker, spark, Shield, VerifyExponentialIdentity, filter, CI_ENVIRONMENT, site_url, codeigniter4/appstarter
type: guide
---
# CodeIgniter

[MKB-Anleitung](README.md) · Zurück: [Symfony-Anwendungen](symfony-anwendungen.md) · Weiter: [Generisch, Python, Ruby und Plone](generisch-python-ruby-und-plone.md)

**Paket:** `se7enxweb/exponential-platform-codeigniter-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-codeigniter-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-codeigniter`. **Versionen:** CodeIgniter 4.

Die Bridge verlangt CodeIgniter nie (nur als Entwicklungsabhängigkeit für ihre eigenen Tests).

## Modus je Plattformlinie

| CodeIgniter | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 4 | Proxy | Proxy | Proxy | **im Prozess** (4.7+) | **im Prozess** (4.7+) |

Im Prozess läuft CodeIgniter in seinem Worker-Modus, der mit 4.7 kam. Auf 2.5 lässt sich keine unterstützte Version von
CodeIgniter 4 neben Synergy 3.4 auflösen; auf 3.3 und 4.6 ist die neueste auflösbare Version 4.4.8, die keinen
Worker-Modus hat. Diese Linien laufen über Proxy.

Zwei weitere Grenzen: CodeIgniter hält seine Pfade in Konstanten (`APPPATH`, `FCPATH` ...), daher enthält ein Prozess
genau eine CodeIgniter-Anwendung, und eine zweite Instanz mit anderem Wurzelverzeichnis läuft über Proxy. Außerdem kann
es nicht neben einem WordPress im Prozess laufen: Beide deklarieren `site_url()`, daher verschiebt der Kollisionsscanner
die neuere Instanz in den Proxy-Modus.

## Installieren

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-codeigniter-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add codeigniter --name=tools --path=/tools --dry-run
```

`kernel:add` plant und führt aus:

- **im Prozess:** `composer require codeigniter4/framework --no-scripts` (wird bei einem Fehler zurückgesetzt), den
  Anwendungsstarter des Frameworks unter `codeigniter/<name>`, dessen Pfade auf die Kopie der Plattform zeigen, und eine
  Datei mit dem Verschlüsselungsschlüssel;
- **Proxy:** `composer create-project codeigniter4/appstarter --no-scripts` nach `codeigniter/<name>`, den
  Begleiter-Filter, den PHP-FPM-Pool unter `var/multi-kernel/system/<name>/` und die Datei mit dem Signaturschlüssel.

## Im Prozess

Die Bridge verwendet den eigenen Worker-Modus von CodeIgniter (`Boot::bootWorker()`). Das Framework startet einmal;
nach jeder Anfrage werden seine Dienste, Factories, Ereignisse und Datenbankverbindungen so zurückgesetzt, wie es der
FrankenPHP-Worker von CodeIgniter tut. Jede Anfrage läuft im Zustandsschutz des Bundles; die Umgebung der Anwendung
(`CI_ENVIRONMENT`, `encryption.key` ...) existiert nur darin, und die Sitzungs- und Anmelde-Cookies der Plattform
erreichen die Anwendung nie.

## Über Proxy

CodeIgniter lebt in einem eigenen Composer-Projekt und einem eigenen PHP-FPM-Pool. Der Begleiter-Filter
(`companion/VerifyExponentialIdentity.php`, eigenständig, nach `app/Filters` kopiert und als globaler Before-Filter
registriert) prüft die signierte Identität der Plattform und weist Wiederholungen über den ganzen Pool hinweg mithilfe
des Caches der Anwendung zurück. `VerifyExponentialIdentity::claims()` gibt der Anwendung den Login und die zugeordneten
Rollen der Instanz; mit CodeIgniter Shield werden die Gruppen des Benutzers auf die zugesicherten Rollen gesetzt, die
Shield-Gruppen sind. `EXP_MKB_APPLY_ROLES=0` schaltet die Rollen ab; `EXP_MKB_USERS=separate` hält die Benutzer der
Anwendung getrennt.

## Kommandozeile

```bash
bin/console exponential:kernel:run tools -- routes               # spark (im Prozess ein Shim)
```

`spark serve` und die Worker-Befehle werden zurückgewiesen: Die Plattform liefert aus.

## Entfernen

```bash
bin/console exponential:kernel:remove tools --yes
bin/console exponential:kernel:remove tools --purge --yes --confirm-name=tools --apply-system
```

## Migration von CodeIgniter

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add codeigniter --mode=proxy ... --dry-run`, oder unverändert mit `exponential:kernel:add generic --upstream-url=...`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle keine eigene Quelle: `sql`, `rest_api`, `json` oder `csv`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit CodeIgniter neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Siehe auch: [Identität](identitaet.md#rollenzuordnungen) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)
