# Die offiziellen Exponential-Repositories mit fork-exponential forken

**fork-exponential** ist ein Kommandozeilenwerkzeug, in PHP geschrieben, das die offiziellen Exponential-Repositories
in ein eigenes Konto oder eine eigene Organisation forkt, auf GitHub, GitLab (gitlab.com oder selbst betrieben), Gitea
oder Forgejo, diese Kopien mit Upstream abgleicht und zeigt, wie weit sich jede entfernt hat. Diese Anleitung erklärt,
warum Sie solche Forks brauchen könnten, wie Sie das Werkzeug installieren, wie Sie die Forks anlegen und pflegen,
welches Token es braucht und was die Lizenz von Ihnen verlangt.

Diese Seite beschreibt fork-exponential 0.5.0. Das Werkzeug wird aktiv weiterentwickelt, spätere Releases können also
Befehle und Optionen hinzufügen; seine README und seine Dokumentation nennen immer die aktuellen.

| Punkt | Wert |
|---|---|
| Quellcode und Releases | https://github.com/se7enxweb/fork-exponential |
| Composer-Paket | `se7enxweb/fork-exponential` (Packagist) |
| Einzelne Datei | `fork-exponential.phar` in jedem GitHub-Release, mit einer `.sha256`-Prüfsumme |
| Voraussetzungen | PHP 8.0 bis 8.6 mit den Erweiterungen `curl` und `json`; git 2.31 oder neuer für die Git-Engine; keine weitere Laufzeitabhängigkeit |
| Befehle | `list`, `fork`, `sync`, `status`, `validate`, `doctor`, `completion`, `help`; `--dry-run` und `--json` bei jedem Befehl |
| Forges | GitHub und GitLab in jede Richtung (gitlab.com oder selbst betrieben); Gitea und Forgejo als Ziel (seit 0.4.0) |
| Repository-Liste | `data/official-repos.json`: 208 öffentliche Repositories in 9 Gruppen, 61 davon von einer lauffähigen Installation benötigt |
| Lizenz | GNU General Public License v2.0 oder später |

## Inhalt

1. [Warum forken](#warum-forken)
2. [Installieren](#installieren)
3. [Schnellstart](#schnellstart)
4. [Repositories auswählen](#repositories-auswählen)
5. [In jede Richtung: GitHub, GitLab, Gitea, Forgejo](#in-jede-richtung-github-gitlab-gitea-forgejo)
6. [Die Gruppen der offiziellen Repositories](#die-gruppen-der-offiziellen-repositories)
7. [Optionen](#optionen)
8. [Authentifizierung und Token-Berechtigungen](#authentifizierung-und-token-berechtigungen)
9. [Forks aktuell halten](#forks-aktuell-halten)
10. [Ausgabe und Exit-Codes](#ausgabe-und-exit-codes)
11. [Lizenz](#lizenz)
12. [Verwandte Seiten](#verwandte-seiten)

## Warum forken

Exponential verteilt sich auf viele Repositories: den Kernel, seine Kernel-Bibliotheken, Erweiterungen, Themes,
Clients, Apps, Dokumentation und Infrastruktur. Kopien davon unter Ihrem eigenen Konto sind nützlich, wenn Sie:

- **in Ihrer eigenen Organisation arbeiten**: Ihr Team ändert, prüft und veröffentlicht Code in Repositories, die Sie
  kontrollieren, mit Ihren eigenen Branch-Regeln, Ihrer CI und Ihren Zugriffsrechten, und schickt Korrekturen als
  Pull-Requests an Upstream zurück;
- **Spiegel vorhalten**: eine Kopie von allem, was ein Deployment braucht, auf GitHub oder auf Ihrem eigenen GitLab-,
  Gitea- oder Forgejo-Server, damit Builds und Installationen aus Repositories weiterlaufen, die Sie kontrollieren;
- **Exponential langfristig pflegen**: eine Kundenplattform, die über viele Jahre erhalten werden muss, braucht eine
  eigene Kopie jedes Pakets, auf dem sie läuft, aktuell mit Upstream und mit einem klaren Blick darauf, was abweicht.

Dutzende Repositories von Hand zu forken ist langsam und fehleranfällig. fork-exponential kennt die offizielle Liste
und forkt mit einem Befehl genau den Teil, den Sie brauchen, und hält ihn mit einem weiteren aktuell.

## Installieren

Mit Composer, global:

```bash
composer global require se7enxweb/fork-exponential
fork-exponential --version
```

Als einzelnes PHAR aus dem GitHub-Release:

```bash
curl -LO https://github.com/se7enxweb/fork-exponential/releases/latest/download/fork-exponential.phar
php fork-exponential.phar --version
```

Aus einem Klon (zum Ausführen ist kein `composer install` nötig):

```bash
git clone https://github.com/se7enxweb/fork-exponential.git
fork-exponential/bin/fork-exponential --version
```

## Schnellstart

```bash
export GITHUB_TOKEN=...            # or GH_TOKEN, or be signed in with `gh auth login`

fork-exponential list                                         # every official repository, by group
fork-exponential list --group=kernel --required               # what a working install needs from the kernel group
fork-exponential fork --required --target=my-org --dry-run    # see the plan, change nothing
fork-exponential fork --required --target=my-org              # make the forks
fork-exponential status --required --target=my-org            # commits ahead of and behind upstream
fork-exponential sync --required --target=my-org              # merge upstream into each fork's default branch
```

Ersetzen Sie `my-org` durch Ihre Organisation oder Ihren eigenen Benutzernamen. Ein Probelauf gibt je Repository eine
Zeile aus, zum Beispiel:

```text
DRY  se7enxweb/expui - would fork to my-org/expui
PASS: fork 1 planned
```

## Repositories auswählen

`fork`, `sync` und `status` arbeiten auf einer Auswahl. Standardmäßig ist nichts ausgewählt; alles zu forken muss
mit `--all` ausdrücklich verlangt werden.

- Die Repositories benennen: `fork-exponential fork ezfind expui --target=my-org`
- Nach Gruppe: `--group=kernel,extensions`
- Nur was eine lauffähige Installation braucht: `--required` (kombinierbar mit `--group`)
- Alles: `--all`
- Einige auslassen: `--exclude=a,b`

Weitere Beispiele:

```bash
# The kernel group and the extensions, but not ezoracle, into an organization
fork-exponential fork --group=kernel,extensions --exclude=ezoracle --target=my-org

# Everything into your own account, with an "exp-" prefix, default branches only
fork-exponential fork --all --target=my-user --prefix=exp- --default-branch-only
```

## In jede Richtung: GitHub, GitLab, Gitea, Forgejo

Seit 0.4.0 können die Quelle (aus der die Originale gelesen werden) und das Ziel (in das die Kopien gehen) jeweils
GitHub oder GitLab sein, gitlab.com oder selbst betrieben; Gitea und Forgejo funktionieren als Ziel.

| Quelle nach Ziel | `fork` | `sync` |
|---|---|---|
| GitHub nach GitHub | echter Fork | Merge-Upstream nach einer Prüfung auf Divergenz; Git-Engine auf Wunsch |
| GitHub nach GitLab | aus GitHub importiertes Projekt, Pull-Mirroring angefordert | Mirror-Aktualisierung (GitLab Premium/Ultimate), sonst die Git-Engine |
| GitLab nach GitLab, derselbe Host | GitLab-Fork | Git-Engine |
| GitLab nach GitLab, anderer Host | importiertes Projekt mit Pull-Mirroring | Mirror-Aktualisierung, sonst die Git-Engine |
| GitLab nach GitHub | neues Repository, mit `git push` gefüllt (alle Branches und Tags) | Git-Engine |
| GitHub oder GitLab nach Gitea/Forgejo | Pull-Mirror | Mirror-Aktualisierung |

Optionen: `--source-forge=github|gitlab`, `--source-url=<https address>` (GitLab, Standard `https://gitlab.com`),
`--source-owner=<account or group>` (Standard `se7enxweb`); `--forge=github|gitlab|gitea|forgejo`,
`--forge-url=<https address>`, `--target=<account or group>`.

```bash
# GitHub -> self-hosted GitLab, then keep it current
GITLAB_TOKEN=... fork-exponential fork --required --forge=gitlab --forge-url=https://git.example.com --target=exponential
GITLAB_TOKEN=... fork-exponential sync --required --forge=gitlab --forge-url=https://git.example.com --target=exponential

# GitLab -> GitHub
fork-exponential fork --group=kernel --source-forge=gitlab --source-url=https://git.example.com --source-owner=exponential --target=my-org

# Two-way re-sync of your own pair: GitHub my-org and GitLab my-group, both ways
fork-exponential sync --all --source-owner=my-org --forge=gitlab --target=my-group --two-way
```

Mehr zu jeder Forge: [docs/forges.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/forges.md).

## Die Gruppen der offiziellen Repositories

Das Werkzeug liest die offizielle Liste aus `data/official-repos.json`. Sie nennt jedes öffentliche Repository des
Kontos se7enxweb, das zu Exponential gehört, mit seiner Gruppe, seiner Beschreibung, seinem Standard-Branch und der
Angabe, ob eine lauffähige Installation es braucht. Die Liste wurde aus dem Abschnitt `require` der `composer.json`
des Kernels, der Liste der offiziell unterstützten Exponential-Pakete, der Liste der offiziellen Exponential-Clients
und den öffentlichen, nicht archivierten Repositories des Kontos erstellt. Private Repositories werden nie
aufgeführt.

| Gruppe | Inhalt | Repositories | Benötigt |
|---|---|---:|---:|
| `kernel` | der Kernel und seine Kernel-Bibliotheken | 24 | 20 |
| `extensions` | Erweiterungen | 76 | 35 |
| `themes` | Themes und Site-Pakete | 9 | 5 |
| `clients` | Clients und Konnektoren | 65 | 0 |
| `apps` | Apps | 3 | 0 |
| `tools` | Werkzeuge | 3 | 0 |
| `docs` | Dokumentation | 9 | 0 |
| `infrastructure` | Infrastruktur | 9 | 1 |
| `distributions` | sofort lauffähige Starter und Plattform-Distributionen | 10 | 0 |

Die vollständige Liste, Repository für Repository:
[docs/official-repositories.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/official-repositories.md).
`fork-exponential list --json` gibt dieselben Daten für Skripte aus, und `--data=<file>` verwendet eine andere Liste
im selben Format.

## Optionen

- `--target=<login>`: die Organisation oder das Benutzerkonto, das die Forks erhält. Ein Benutzer als Ziel muss Ihr
  eigenes Konto sein; GitHub erlaubt nicht, in das Konto eines anderen Benutzers zu forken.
- `--prefix=<p>`, `--suffix=<s>`: die Forks `<p><name><s>` statt `<name>` nennen.
- `--default-branch-only` (`fork`): nur den Standard-Branch kopieren.
- `--dry-run`: lesen, was existiert, und den Plan ausgeben, nichts ändern. Funktioniert ohne Token (dann kann es nicht
  prüfen, welche Forks schon existieren).
- `--json`: ein JSON-Dokument auf der Standardausgabe, für Skripte.
- `--data=<file>`: eine andere Repository-Liste im selben Format verwenden; `fork-exponential validate` prüft eine
  Liste gegen ihr Schema.
- `--concurrency=<n>`: wie viele Lesezugriffe gleichzeitig laufen (1 bis 32, Standard 8). Schreibzugriffe laufen
  immer einer nach dem anderen.
- `--max-wait=<seconds>`: die längste Zeit, die das Werkzeug auf das Zurücksetzen eines GitHub-Ratenlimits wartet
  (Standard 300).
- `-i` (`--interactive`): Gruppen aus einem Menü wählen und bestätigen, bevor `fork` oder `sync` etwas ändert; `-y`
  (`--yes`) überspringt die Frage.
- `-q`, `-v`, `-vv` und `--log-file=<file>`: weniger oder mehr Diagnose auf der Standardfehlerausgabe oder als
  JSON-Zeilen in einer Datei; Tokens werden nie protokolliert.

`fork` überspringt Forks, die schon existieren, ein erneuter Aufruf ist also sicher. `fork-exponential help <command>`
zeigt die Verwendung jedes Befehls, und `fork-exponential completion bash|zsh|fish` gibt ein Skript für die
Shell-Vervollständigung aus.

## Authentifizierung und Token-Berechtigungen

Das Token wird aus `GITHUB_TOKEN` gelesen, dann aus `GH_TOKEN`, dann aus `gh auth token` (der GitHub CLI). Es wird
nur im Header `Authorization` an `api.github.com` gesendet; das Werkzeug gibt es nie aus und protokolliert es nie. Eine
Option `--token` gibt es bewusst nicht, weil Kommandozeilenargumente für andere Benutzer der Maschine sichtbar sind.

- **Klassisches Personal Access Token**: `public_repo` deckt `fork`, `sync` und `status` für die öffentlichen
  offiziellen Repositories ab. Das Forken in eine Organisation braucht außerdem das Recht, dort Repositories anzulegen.
- **Fein granuliertes Token**: Resource Owner ist das Zielkonto oder die Zielorganisation; Repository-Berechtigungen
  *Administration: read and write* (Forks anlegen), *Contents: read and write* (abgleichen) und *Metadata: read*.
- **GitHub CLI**: die Standard-Berechtigungen von `gh auth login` genügen.

Bevor `fork` etwas ändert, prüft es die Berechtigungen des Tokens, und `fork-exponential doctor` zeigt Art des
Tokens, Konto, Berechtigungen und das verbleibende Ratenlimit (nie das Token selbst).

Andere Forges: Ein GitLab-Ziel liest `GITLAB_TOKEN` (Berechtigung `api`, dazu `write_repository` für die Git-Engine),
eine GitLab-Quelle `GITLAB_SOURCE_TOKEN`, sonst `glab`; Gitea liest `GITEA_TOKEN` und Forgejo `FORGEJO_TOKEN`. Jedes
Token geht nur an seinen eigenen Host, auch für git, und nie über die Kommandozeile oder in einer URL.

`list` und `--dry-run` funktionieren ganz ohne Token. Details:
[docs/authentication.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/authentication.md) und
[docs/security.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/security.md).

## Forks aktuell halten

`status` zeigt, wie viele Commits jede Kopie Upstream voraus ist und hinter Upstream liegt. `sync` bringt jede Kopie
auf den aktuellen Stand. Bei einem GitHub-Fork prüft es zuerst auf Divergenz und verwendet dann die
Merge-Upstream-Funktion von GitHub; ein Fork, der divergiert ist, wird abgelehnt, außer Sie geben `--merge` an, und ein
Fork, der schon aktuell ist, kostet keinen Schreibzugriff.

Für jedes andere Paar, und auf Wunsch (`--engine=git`), holt die Git-Engine die Quelle und die Kopie und ordnet jeden
Branch ein: aktuell, Fast-Forward, Kopie voraus oder divergiert. Nur sichere Schritte werden gepusht, immer mit
`--force-with-lease` gegen den gerade gesehenen Commit:

- ein Fast-Forward wird in die Kopie gepusht, ein fehlender Branch wird angelegt und fehlende Tags werden kopiert;
- eine Kopie, die voraus ist, bleibt unverändert, außer `--two-way` pusht sie zurück in die Quelle (ein Paar, das
  Ihnen gehört, zum Beispiel Ihre GitHub-Kopie und Ihre GitLab-Kopie);
- divergierte Historie wird nie überschrieben: dieses Repository schlägt fehl, und das Ergebnis sagt, wie viele
  Commits nur auf jeder Seite liegen; `--force-with-lease` ersetzt den Branch der Kopie durch den der Quelle;
- jedes Ergebnis sagt, was sich bewegt hat, zum Beispiel `main 1a2b3c4..5d6e7f8 (+5)`.

`--all-branches` gleicht jeden Branch der Quelle ab statt nur den Standard-Branch, und `status --engine=git` zählt die
Commits auf beiden Seiten für jedes Paar.

```bash
fork-exponential status --all --target=my-org
fork-exponential sync --all --target=my-org
```

Um Forks automatisch aktuell zu halten, führen Sie `sync` nach Zeitplan aus, zum Beispiel nachts in der CI, und lassen
den Job fehlschlagen, wenn ein Fork einen Konflikt hat:

```bash
fork-exponential sync --all --target=my-org --json > sync.json
```

## Ausgabe und Exit-Codes

Jedes Repository bekommt eine Zeile: `PASS`, `SKIP` (schon geforkt, oder kein Fork zum Abgleichen), `DRY` (Probelauf)
oder `FAIL`, gefolgt von einer Zusammenfassungszeile `PASS:` oder `FAIL:`.

| Exit-Code | Bedeutung |
|---|---|
| 0 | Alles ist gelungen (oder wurde übersprungen). |
| 1 | Mindestens ein Repository ist fehlgeschlagen; die anderen wurden bearbeitet. |
| 2 | Bedienfehler: unbekannter Befehl oder unbekannte Option, Gruppe, unbekannter Repository-Name oder eine ungültige Repository-Liste. |
| 3 | Kein Token, oder die Forge hat es abgelehnt. |
| 4 | Das Ratenlimit ist länger als `--max-wait` aufgebraucht; der Lauf hält an und meldet, was er erledigt hat. |
| 5 | Die Forge war nicht erreichbar oder schlug auch nach den Wiederholungen fehl. |
| 70 | Interner Fehler: bitte melden. |

## Lizenz

Ein Fork ist eine Kopie des Repositorys mit seiner vollständigen Historie, unter derselben Lizenz. Der größte Teil von
Exponential steht unter der GNU General Public License, Version 2 oder später; manche Repositories verwenden eine
andere Lizenz, prüfen Sie also die Datei `LICENSE` jedes Forks. Bei GPL-Code ist das Forken immer erlaubt. Wenn Sie
geänderte Versionen verbreiten, auch durch Auslieferung an Kunden, müssen Sie:

- die Lizenz und die Copyright-Hinweise erhalten;
- Ihre Änderungen ebenfalls unter der GPL lizenzieren;
- den Quellcode allen zugänglich machen, an die Sie ihn verbreiten. Ein öffentlicher Fork auf GitHub erfüllt diesen
  Punkt.

Ein Fork ist Ihr Projekt, nicht das offizielle. Wenn Sie Änderungen veröffentlichen, sagen Sie das in der README des
Forks, damit Benutzer wissen, wo sie Probleme melden.

## Verwandte Seiten

- fork-exponential auf GitHub: https://github.com/se7enxweb/fork-exponential
- Die offizielle Repository-Liste: https://github.com/se7enxweb/fork-exponential/blob/main/docs/official-repositories.md
- Der eZpedia-Artikel zu fork-exponential: https://ezpedia.exponential.earth/en/exp/fork-exponential
- Die offiziellen Repositories forken, auf doc.exponential.earth: https://doc.exponential.earth/exponential/6/technical-manual/installation/forking-the-official-repositories
- [Zu Exponential Components beitragen](zu-expcomponents-beitragen.md)
