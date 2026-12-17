# Der Headless-Vertrag

**Was das ist.** Der Vertrag zwischen einer Exponential-Installation und jedem Programm, das sie headless liest: ein
Klassenkatalog, veröffentlicht in zwei Formaten (ein OpenAPI-3.1-Dokument und ein GraphQL-Schema), versioniert,
gehasht, nach den Rechten der Anfrage gefiltert, auf brechende Änderungen geprüft und die Quelle, aus der jeder Client
generiert wird. Diese Seite ist die Übersicht; die Einzelheiten stehen in
[Die Content-REST-API und der Vertrag](rest-und-openapi.md).

**Wann Sie sie brauchen.** Lesen Sie sie, bevor Sie ein Frontend oder eine Integration bauen, bevor Sie eine
Inhaltsklasse auf einer Website mit Clients ändern, und wenn Sie den Vertrag in Ihre CI einbinden.

## Kurz

| | |
|---|---|
| Adressen | REST `/api/content/v1/...`, OpenAPI-Dokument `/api/openapi.json`, GraphQL `/api/graphql`, SDL `/api/graphql/schema.graphql`, jeweils pro Siteaccess |
| Standardmäßig an | ja (graphql.ini `Enabled=enabled`); `./console exp:graphql:disable --siteaccess=<name> --apply` schaltet ihn aus |
| Version | die Hauptversion steht im Pfad (`v1`); Änderungen innerhalb davon sind additiv |
| Hash | jede Antwort: `X-Exponential-Schema` (REST), `X-GraphQL-Schema` (GraphQL); `info.version` = `1.0.0+<hash>` |
| Wer was sieht | dieselbe Regel in beiden Formaten: die Klassen und Felder, die die Anfrage lesen darf; anonyme Anfragen lesen den öffentlichen Vertrag, nie Benutzer, Benutzergruppen oder Einstellungen |
| Export | `./console exp:api:openapi:export`, `./console exp:graphql:schema:export` |
| Prüfung | `./console exp:api:contract:check --against=<baseline>` endet bei einer brechenden Änderung mit 1 |
| Clients | aus dem Vertrag generiert, nie von Hand geschrieben; `@exponentialcms/client-typescript` für den Kernvertrag |
| GraphQL-Bibliothek | `webonyx/graphql-php` 15, standardmäßig installiert über `se7enxweb/exponential-php-floor` und das Metapaket `se7enxweb/exponential-graphql`; eine Distribution mit eigener GraphQL-Bibliothek (Platform Legacy, Nexus) ersetzt dieses Metapaket in ihrer Root-`composer.json` |
| Node.js | auf dem Server nie nötig; nur Frontends nutzen es, beim Bauen |

## Eine Quelle, zwei Formate

Der Klassenkatalog (`expGraphQLClassCatalogue`) wird einmal aus den definierten Inhaltsklassen und den
Freigabeeinstellungen der graphql.ini gebaut (`ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`,
`HiddenDatatypeList[]`). Das OpenAPI-Dokument und das GraphQL-Schema werden beide daraus generiert, deshalb nennen sie
immer dieselben Klassen, dieselben Felder, dieselbe Nullbarkeit und dieselben Veraltungen. Ein Kernel-Test belegt das
für jeden Datentyp (`expContentApiOpenApiTest::testBothFormatsAreOneContractSameClassesFieldsAndNullability`).

## Versionen und Hashes

- Die Hauptversion ist Teil des Pfads: `/api/content/v1`. Eine brechende Änderung der API selbst bekommt einen neuen
  Pfad, nie eine Änderung von `v1`.
- Das Inhaltsmodell ist die andere Hälfte des Vertrags. Sein Hash ändert sich mit jeder Klassenänderung und wird mit
  jeder Antwort gesendet. Generierter Code exportiert den Hash, aus dem er generiert wurde (`SCHEMA_HASH`); ein Client
  vergleicht beide und weiß, wann er neu generiert werden muss.

## Klassenänderungen sind Vertragsänderungen

- **Hinzufügen** einer Klasse oder eines Felds ist additiv: Clients arbeiten weiter; generieren Sie neu, um es zu nutzen.
- **Entfernen** eines Felds: Die Klassenbearbeitung warnt, bevor OK gedrückt wird ("Das Entfernen von Feldern ändert
  den API-Vertrag"). Das Feld bleibt für den Rest des Releases in beiden Formaten, mit seinem Typ, als veraltet
  markiert, und liefert null (oder den leeren Wert eines Typs ohne null). Mit dem nächsten Release ist es entfernt, und
  die Vertragsprüfung akzeptiert das, weil das Feld in der Baseline als veraltet markiert war. Eine Website kann ein Feld
  auch vorher bewusst als veraltet markieren: graphql.ini `DeprecatedFieldList[]`.
- **Ändern** des Typs oder der Nullbarkeit eines Felds oder das Entfernen einer Klasse ist brechend:
  `exp:api:contract:check` endet mit 1. Führen Sie die Prüfung in Ihrer CI gegen das Dokument aus, das Sie vor der
  Änderung exportiert haben:

  ```bash
  ./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json        # the baseline, in your repository
  ./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json
  ./console exp:api:contract:check --against=old.json --current=new.json                    # two files, no site
  ```

  Die CI des Kernels tut dasselbe mit ihrem Kerndokument für jeden Pull Request.

## Rechte

Der Vertrag, den eine Anfrage liest, ist der Vertrag dessen, was sie lesen darf: die Klassen ihrer
`content/read`-Richtlinien. Dieselbe Regel entscheidet über GraphQL, REST und die Dokumente selbst.

| Anfrage | Vertrag |
|---|---|
| anonym | der öffentliche Vertrag: die Klassen, die die Rolle *Anonymous* lesen darf; nie `user`, `user_group`, die Einstellungsklassen oder eine Klasse mit einem Konto- oder Passwortfeld |
| ein persönlicher API-Schlüssel (die Standard-Zugangsdaten, `/apikey/list`) | die Klassen des Besitzers, eingeschränkt auf die Klassen und Sektionen des Schlüssels, wenn er welche hat ([Authentifizierung](authentifizierung.md#auf-klassen-und-sektionen-beschränkte-schlüssel)) |
| ein OAuth-Token (PKCE) | die Klassen des angemeldeten Benutzers, dieselben Rechte wie bei GraphQL |

`Introspection=signed-in` in der graphql.ini beschränkt den Vertrag auf angemeldete Anfragen.

## Generierte Clients

Die Verträge haben keine Inhaltsklassen und gibt es in zwei Größen, beide von `exp:api:openapi:export` erzeugt:

- **core** (`share/api/exponential-core.openapi.json`, etwa 210 KB): die Inhalts-API und, seit 6.0.15, die
  Operationen der [Funktionsbereiche](funktionsbereiche.md), mit denen eine App bearbeitet (`editorial`: Entwürfe,
  Versionen, Veröffentlichen, Freigaben; `media`: Uploads; `access`). Jeder Client wird daraus generiert, auch die für
  kleine Plattformen.
- **extended** (`share/api/exponential-extended.openapi.json`, etwa 1,1 MB): der Kern und jeder weitere
  Funktionsbereich des Kernels (Benachrichtigungen, Benutzer, Cache, Health, Konto, Analysen ...), mit denselben
  Schemas.

Welcher Client woraus generiert wird: **core** für Amiga, DOS, Win32 C, Haiku, Qt, Vala und C++/WinRT; **extended** für
TypeScript, Dart, Swift, Kotlin, .NET (und PowerShell), Python (und exponentialcms-cli), PHP, Ruby, Rust und Go. Der
Generator jedes Clients nimmt `CONTRACT=core` (Standard) oder `CONTRACT=extended`. Ein Dokument je Funktionsbereich ist
eine mögliche spätere Option für Generatoren, die einzelne Bereiche wählen; es wird noch nicht veröffentlicht.

Die Operationen der Funktionsbereiche sind optional: jede nennt ihren Bereich (`x-exponential-feature-set`), und eine
Website, die den Bereich nicht eingeschaltet hat (`rest.ini [ApiOperationSettings] EnabledSetList[]`), antwortet 404;
ihre Probleme sind `OperationProblem`, die der Inhalts-API bleiben `Problem`. Keines der Dokumente hat `allOf`, damit
die Generatoren jeden nullbaren Typ behalten. Die CI prüft beide und vergleicht beide mit der Basis eines Pull Requests.

Clients werden aus dem Vertrag generiert, in der CI, nie von Hand geschrieben:

- **TypeScript**: [`@exponentialcms/client-typescript`](https://github.com/se7enxweb/exponentialcms-client-typescript)
  wird aus dem Kernvertrag des Kernels (`share/api/exponential-core.openapi.json`) generiert und neu generiert, wenn er
  sich ändert. Für die eigenen Klassen einer Website generieren Sie aus deren Dokument:
  `npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts`.
- **Dart und Flutter**: [`exponentialcms_client`](https://pub.dev/packages/exponentialcms_client) auf pub.dev
  (`dart pub add exponentialcms_client`), aus demselben Kernvertrag generiert, mit einer kleinen Flutter-Lese-App als
  Beispiel: [exponentialcms-example-flutter](https://github.com/se7enxweb/exponentialcms-example-flutter).
- **PHP**: [`se7enxweb/exponentialcms-client-php`](https://packagist.org/packages/se7enxweb/exponentialcms-client-php) auf
  Packagist (`composer require se7enxweb/exponentialcms-client-php`).
- **Python**: [`exponentialcms-client`](https://pypi.org/project/exponentialcms-client/) auf PyPI
  (`pip install exponentialcms-client`), auch aus PyQt- und PyGObject-Anwendungen nutzbar.
- **Swift und Objective-C**: [exponentialcms-client-swift](https://github.com/se7enxweb/exponentialcms-client-swift), ein
  Swift-Package-Manager-Paket für Linux und Apple-Plattformen, im
  [Swift Package Index](https://swiftpackageindex.com/se7enxweb/exponentialcms-client-swift) gelistet; ab 0.0.2 mit
  einer Objective-C-Brücke (das Produkt `ExponentialClientObjC`) und SwiftUI-Lese-Beispielen für macOS, iOS/iPadOS und
  Mac Catalyst.
- **Ruby**: [`exponentialcms-client`](https://rubygems.org/gems/exponentialcms-client) auf RubyGems
  (`gem install exponentialcms-client`), für Ruby 3.1+, mit Faraday 2 und den Problemen als Ausnahmen.
- **Rust**: [`exponentialcms-client`](https://crates.io/crates/exponentialcms-client) auf crates.io
  (`cargo add exponentialcms-client`, [docs.rs](https://docs.rs/exponentialcms-client/0.0.1/exponentialcms_client/)),
  asynchron mit reqwest und Tokio, mit einem optionalen blockierenden Feature.
- **Go**: [`exponentialcms-client-go`](https://pkg.go.dev/github.com/se7enxweb/exponentialcms-client-go)
  (`go get github.com/se7enxweb/exponentialcms-client-go@v0.0.1`), auf net/http der Standardbibliothek.
- **.NET (C#)**: [`ExponentialCMS.Client`](https://www.nuget.org/packages/ExponentialCMS.Client) auf NuGet
  (`dotnet add package ExponentialCMS.Client`), für .NET 8 und .NET Standard 2.0 (.NET Framework 4.6.2+, Unity, MAUI).
- **PowerShell**: [`ExponentialCMS`](https://www.powershellgallery.com/packages/ExponentialCMS) in der PowerShell
  Gallery (`Install-Module ExponentialCMS`), ein Modul auf dem .NET-Client für Windows PowerShell 5.1 und PowerShell 7.
- **Kotlin und Java**: [exponentialcms-client-kotlin](https://github.com/se7enxweb/exponentialcms-client-kotlin) für Android (API 24+) und die
  JVM (11+), auf [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client)
  (`implementation("earth.exponential:exponentialcms-client:0.0.1")`).
- **C++/Qt** für KDE und andere Qt-Anwendungen: [exponentialcms-client-qt](https://github.com/se7enxweb/exponentialcms-client-qt).
- **Vala/GObject** für GNOME-Anwendungen: [exponentialcms-client-vala](https://github.com/se7enxweb/exponentialcms-client-vala).
- **C++/WinRT**: [exponentialcms-client-cppwinrt](https://github.com/se7enxweb/exponentialcms-client-cppwinrt), nur Header, auf
  Windows.Web.Http, für Desktop- und paketierte Anwendungen ab Windows 10 1809.
- **C für Windows**: [exponentialcms-client-win32](https://github.com/se7enxweb/exponentialcms-client-win32), auf WinHTTP von Windows 7 SP1 bis 11
  (x86, x64, ARM64), mit einem Legacy-Build für Windows 2000 bis Vista, `expcat.exe` und dem Reader `ExpReader.exe`.
- **C für DOS**: [exponentialcms-client-dos](https://github.com/se7enxweb/exponentialcms-client-dos), 32-Bit-DOS mit DJGPP, Watt-32 und einem
  Paketreiber, TLS über Mbed TLS, mit `EXPCAT.EXE` und dem Textmodus-Reader `EXPREAD.EXE`.
- **Haiku**: [exponentialcms-client-haiku](https://github.com/se7enxweb/exponentialcms-client-haiku), natives C++ auf dem
  Network Kit, mit einem HaikuPorts-Rezept; der Qt-Client lässt sich auch auf Haiku bauen.
- **Amiga**: [exponentialcms-client-amiga](https://github.com/se7enxweb/exponentialcms-client-amiga), eine C89-Bibliothek
  für AmigaOS 3.x (68020+) auf bsdsocket.library mit HTTPS über AmiSSL, mit einem Shell-Befehl und einem
  Intuition-Reader; sie lässt sich auch für AmigaOS 4.x und MorphOS bauen (dort nur http), und jede Version enthält
  LHA-Archive.

Jeder Client wird von seiner eigenen CI aus dem Vertrag generiert und veröffentlicht; die erste Version ist jeweils 0.0.1.

## Kein Node.js auf dem Server

Die Standardinstallation installiert, aktualisiert und liefert den Vertrag ohne Node.js oder npm aus. Ein Kernel-Test
liest den Installationsweg (`NoNodeInDefaultInstallTest`), und ein CI-Job baut das Container-Image, stellt sicher, dass
kein node, npm, npx, yarn, pnpm, bun oder corepack darin ist, installiert eine Website auf SQLite und führt dort die
Vertragstests aus.

## Weiter

- In zehn Minuten von einer Installation zu einer typisierten App: [Headless mit Astro und React in 10 Minuten](astro-react-in-10-minuten.md)
- Jede Route, jeder Header, jede Einstellung: [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
- Schlüssel, Token und Sessions: [Authentifizierung](authentifizierung.md)
