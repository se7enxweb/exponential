---
title: Kompatibilitätsmatrix der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Welcher Kernel auf jeder Plattformlinie von Exponential Platform (DXP 2.5, 3.3, 4.6, 5.x, 6.x) mit der Multi-Kernel Bridge im Prozess läuft und welcher über Proxy - die Linien mit ihren Synergy- und PHP-Versionen, jede unterstützte Kernel-Version mit dem Symfony und PHP, das sie braucht, und ihrem Gate, die vollständige Modustabelle, die standardmäßig eingeschalteten Gates, die Datenbank-Engines je Kernel und die Regeln, die eine Instanz in den Proxy-Modus verschieben.
keywords: Kompatibilitätsmatrix, Moduswahl, im Prozess, über Proxy, Proxy-Modus, Plattformlinie, PHP-Version, Gate, Datenbank-Engines, Kollisionsscanner, zweite Instanz, compatibility matrix, mode selection, in-process, proxy, platform line, Synergy, Symfony, PHP version, gate, laravel-shared-deps, symfony-app-bundles, drupal-session, drupal-session-12, PASSED_GATES, CompatibilityMatrix, WordPress, Laravel, Drupal, Joomla, Symfony app, CodeIgniter, Exponential, generic, Plone, WSGI, ASGI, Rack, database engines, collision scanner, second instance
type: guide
---
# Kompatibilitätsmatrix

[MKB-Anleitung](README.md) · Zurück: [Profile und Konformität](profile-und-konformitaet.md) · Weiter: [Fehlersuche](fehlersuche.md)

Der Kompatibilitätsprüfer entscheidet den Modus jeder Instanz, wenn sie hinzugefügt wird, und erneut, wenn der Doctor
läuft, anhand der Plattformlinie, des Kernels und seiner Version, der Datenbank und der PHP-Version. Die Quelle ist
`Compatibility\CompatibilityMatrix` im Bundle; diese Seite zeigt, was er entscheidet.

## Die Plattformlinien

| Linie | Symfony (7x Synergy) | PHP |
|---|---|---|
| DXP 2.5 | 3.4 | 7.4+ |
| DXP 3.3 | 5.4 | 8.0+ |
| DXP 4.6 | 5.4 | 7.4+ (bis 8.5) |
| DXP 5.x | 7.4 | 8.3+ |
| DXP 6.x | 8.2 | 8.4+ |

## Der Modus je Linie

**IP** = im Prozess (in-process), **P** = über Proxy (proxied). Die Tabelle gilt für eine Plattform mit MySQL oder
MariaDB, das PHP der Linie und die erste Instanz eines Kernels.

| Kernel und Version | Braucht | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|---|
| Exponential Legacy (Fallback) | die Legacy-Bridge | IP | IP | IP | IP | IP |
| WordPress 6 | PHP 7.2+, kein Symfony | IP | IP | IP | IP | IP |
| WordPress 7 | PHP 7.4+, kein Symfony | IP | IP | IP | IP | IP |
| Laravel 11 | Symfony 7.0+, PHP 8.2, Gate `laravel-shared-deps` | P | P | P | IP | P |
| Laravel 12 | Symfony 7.2+, PHP 8.2, Gate `laravel-shared-deps` | P | P | P | IP | P |
| Laravel 13 | Symfony 7.4+ oder 8.0+, PHP 8.3, Gate `laravel-shared-deps` | P | P | P | IP | IP |
| Drupal 10 | Symfony 6.4 | P | P | P | P | P |
| Drupal 11 | Symfony 7.0+, PHP 8.3, Gate `drupal-session` | P | P | P | IP | P |
| Drupal 12 | Symfony 8.2+, PHP 8.5, Gate `drupal-session-12` | P | P | P | P | P |
| Symfony-Anwendung 6.4 | Symfony 6.4, Gate `symfony-app-bundles` | P | P | P | P | P |
| Symfony-Anwendung 7 | Symfony 7.4, PHP 8.2, Gate `symfony-app-bundles` | P | P | P | IP | P |
| Symfony-Anwendung 8 | Symfony 8.0+, PHP 8.4, Gate `symfony-app-bundles` | P | P | P | P | IP |
| Joomla 5, 6 | nur Proxy | P | P | P | P | P |
| CodeIgniter 4 | PHP 8.1, Worker-Modus (4.7+) | P | P | P | IP | IP |
| Exponential (als Ziel) | nur Proxy | P | P | P | P | P |
| Generisch, Plone, WSGI, ASGI, Rack | nur Proxy | P | P | P | P | P |

Das Symfony eines Kernels muss die Synergy-Hauptversion der Linie haben, mit der Unterversion der Linie oder darunter.

## Gates

Manche Zellen im Prozess brauchen einen eigenen Nachweis, bevor sie eingeschaltet werden: ein Gate. Die bestandenen
Gates sind auf ihrer Linie standardmäßig eingeschaltet:

| Linie | Standardmäßig eingeschaltet |
|---|---|
| 5.x | `laravel-shared-deps` (Laravel 11 bis 13), `symfony-app-bundles` (Symfony-7-Anwendungen), `drupal-session` (Drupal 11, innerhalb des Sitzungswechsels) |
| 6.x | `laravel-shared-deps` (Laravel 13), `symfony-app-bundles` (Symfony-8-Anwendungen) |

`drupal-session-12` (Drupal 12 auf 6.x) ist noch nicht nachgewiesen, daher läuft Drupal 12 über Proxy. Eine Site kann
ein Gate ab- oder einschalten:

```yaml
exponential_multi_kernel:
    gates:
        laravel-shared-deps: false
```

`--mode=in-process`, bevor ein Gate nachgewiesen ist, wird angenommen und als erzwungen festgehalten; wo die Matrix aus
einem anderen Grund Proxy vorgibt, wird der Betrieb im Prozess zurückgewiesen.

## Was eine Instanz sonst in den Proxy-Modus verschiebt

Der Prüfer geht diese Regeln der Reihe nach durch; die erste, die zutrifft, gewinnt, und ihr Grund wird bei der Instanz
gespeichert (`mode_reason`) und von `kernel:list` und dem Doctor angezeigt:

1. Der Kernel läuft nur über Proxy (Joomla, Drupal 10, Exponential, generisch, Plone, WSGI, ASGI, Rack) oder auf dieser
   Linie über Proxy (CodeIgniter auf 2.5, 3.3 und 4.6);
2. ein Kernel derselben Art ist bereits im Prozess geladen: Eine zweite Kopie kann den Prozess nicht teilen;
3. der Kernel unterstützt die Datenbank der Plattform nicht: Er erhält im Proxy-Modus eine eigene Datenbank;
4. das Synergy der Linie ist nicht das Symfony, das der Kernel braucht;
5. das PHP der Site ist älter, als der Kernel braucht: Der Pool läuft mit eigenem PHP;
6. der Kollisionsscanner hat globale Funktionen, Klassen oder Konstanten gefunden, die mit einer Instanz im Prozess
   kollidieren: Die neuere Instanz wechselt zu Proxy;
7. das Gate des Kernels ist nicht bestanden.

`--mode=proxy` funktioniert immer.

## Datenbank-Engines

| Kernel | Engines, die er im Prozess unterstützt |
|---|---|
| WordPress | MySQL, MariaDB |
| Laravel | MySQL, MariaDB, PostgreSQL, SQLite |
| Drupal | MySQL, MariaDB, PostgreSQL, SQLite |
| Joomla | MySQL, MariaDB, PostgreSQL |
| CodeIgniter | MySQL, MariaDB, PostgreSQL, SQLite, Oracle |

## Unterstützte Versionen

WordPress 6 und 7, Laravel 11 bis 13, Drupal 10 bis 12, Symfony-Anwendungen 6.4 bis 8, Joomla 5 und 6, CodeIgniter 4
sowie Exponential-, WSGI-, ASGI-, Rack- und Plone-Ziele über Proxy. Die Bridges stehen in Konflikt mit WordPress Core 8.0
und später, Drupal Core 13.0 und später und Laravel 14.0 und später, bis ein Profil sie aufführt.

Siehe auch: [Installation](installation.md#auf-die-nächste-plattformlinie-wechseln) · [Profile und Konformität](profile-und-konformitaet.md)
