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
  Die Warnung und das Festhalten des entfernten Felds hängen nicht vom Siteaccess der Bearbeitung ab: Sie gelten,
  sobald der Vertrag in irgendeinem Siteaccess ausgeliefert wird (`SiteAccessList[]`) und die Klasse freigegeben ist,
  also auch in der Administration, die normalerweise nicht in dieser Liste steht.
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

- **core** (`share/api/exponential-core.openapi.json`, etwa 300 KB): die Inhalts-API und, seit 6.0.15, die
  Operationen der [Funktionsbereiche](funktionsbereiche.md), mit denen eine App bearbeitet (`editorial`: Entwürfe,
  Versionen, Veröffentlichen, Freigaben; `media`: Uploads; `access`). Jeder Client wird daraus generiert, auch die für
  kleine Plattformen.
  Eine App bearbeitet einen Entwurf an Ort und Stelle (`PATCH .../editorial/objects/{objectId}/versions/{version}`,
  die Feldkodierung von `editorial.content.create`), prüft ihn mit `If-Match` gegen das gelesene `ETag` (412, wenn er
  sich geändert hat) und veröffentlicht mit `expectedVersion` (409, wenn zuerst eine andere Version veröffentlicht
  wurde): [Versionen und redaktionelle Arbeit](versionen-und-redaktion.md). Die Antworten von `access.capabilities`
  und `access.check` sind Element für Element beschrieben ([Zugriff](zugriff.md)).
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

Für die eigenen Klassen einer Website generieren Sie aus deren Dokument:
`npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts`.

<!-- exp:clients:start (generated by xsh clients:pages-sync from the client data; edit the data, not this list) -->

41 Clients, in der CI aus dem Vertrag generiert, und 47 Framework-Integrationen, Bibliotheken, Werkzeuge und Beispiele. Jedes Repository nennt alle anderen in seinem README.

### Web und JavaScript

- **TypeScript**: typed client for browsers, Node.js and edge runtimes. `npm install @exponentialcms/client-typescript`, [npm](https://www.npmjs.com/package/@exponentialcms/client-typescript), source [exponentialcms-client-typescript](https://github.com/se7enxweb/exponentialcms-client-typescript).
- **WebAssembly (WASI)**: WASI 0.2 component built from the Rust client on wasi-http, for wasmtime, jco (Node.js and browsers), Spin and wasmCloud. `wkg oci pull ghcr.io/se7enxweb/exponentialcms-client-wasm:0.0.1`, [GitHub Container Registry](https://github.com/se7enxweb/exponentialcms-client-wasm/pkgs/container/exponentialcms-client-wasm), source [exponentialcms-client-wasm](https://github.com/se7enxweb/exponentialcms-client-wasm).

### Mobil und Apple-Plattformen

- **Dart and Flutter**: client for Dart and Flutter apps on every Flutter platform. `dart pub add exponentialcms_client`, [pub.dev](https://pub.dev/packages/exponentialcms_client), source [exponentialcms-client-dart](https://github.com/se7enxweb/exponentialcms-client-dart).
- **Swift and Objective-C**: Swift package for Linux and Apple platforms, with an Objective-C bridge and SwiftUI examples. `.package(url: "https://github.com/se7enxweb/exponentialcms-client-swift.git", from: "0.0.2")`, [Swift Package Index](https://swiftpackageindex.com/se7enxweb/exponentialcms-client-swift), source [exponentialcms-client-swift](https://github.com/se7enxweb/exponentialcms-client-swift).

### Desktop

- **C++/Qt**: library for KDE and other Qt 5 and Qt 6 applications, built with CMake. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-qt/releases), source [exponentialcms-client-qt](https://github.com/se7enxweb/exponentialcms-client-qt).
- **Vala/GObject**: library for GNOME applications, built with Meson. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-vala/releases), source [exponentialcms-client-vala](https://github.com/se7enxweb/exponentialcms-client-vala).
- **C++/WinRT**: header-only client for Windows 10 1809+ desktop and packaged apps, with a vcpkg port. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cppwinrt/releases), source [exponentialcms-client-cppwinrt](https://github.com/se7enxweb/exponentialcms-client-cppwinrt).
- **C for Windows**: WinHTTP client from Windows 7 SP1 to 11, with a legacy build for Windows 2000 to Vista. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-win32/releases), source [exponentialcms-client-win32](https://github.com/se7enxweb/exponentialcms-client-win32).

### Systemsprachen

- **Rust**: async client on reqwest and Tokio, with an optional blocking feature ([docs.rs](https://docs.rs/exponentialcms-client/0.0.1/exponentialcms_client/)). `cargo add exponentialcms-client`, [crates.io](https://crates.io/crates/exponentialcms-client), source [exponentialcms-client-rust](https://github.com/se7enxweb/exponentialcms-client-rust).
- **Go**: client on the standard library's net/http. `go get github.com/se7enxweb/exponentialcms-client-go@v0.0.1`, [pkg.go.dev](https://pkg.go.dev/github.com/se7enxweb/exponentialcms-client-go), source [exponentialcms-client-go](https://github.com/se7enxweb/exponentialcms-client-go).
- **Zig**: native client on std.http.Client and std.json for Zig 0.17 and 0.16. `zig fetch --save git+https://github.com/se7enxweb/exponentialcms-client-zig#v0.0.1`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-zig/releases), source [exponentialcms-client-zig](https://github.com/se7enxweb/exponentialcms-client-zig).
- **D**: DUB package on Phobos (std.net.curl, std.json) for DMD and LDC on Linux, macOS and Windows. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-d/releases), source [exponentialcms-client-d](https://github.com/se7enxweb/exponentialcms-client-d).
- **Pascal**: client for Free Pascal 3.2+ and Delphi, with a Lazarus package; fphttpclient and fpjson. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-pascal/releases), source [exponentialcms-client-pascal](https://github.com/se7enxweb/exponentialcms-client-pascal).
- **Nim**: client on std/httpclient and std/json for Nim 2.2 and 2.0. `requires "https://github.com/se7enxweb/exponentialcms-client-nim#v0.0.1"`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-nim/releases), source [exponentialcms-client-nim](https://github.com/se7enxweb/exponentialcms-client-nim).
- **Crystal**: shard on HTTP::Client and JSON::Serializable for Crystal 1.10+, no dependencies. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-crystal/releases), source [exponentialcms-client-crystal](https://github.com/se7enxweb/exponentialcms-client-crystal).
- **Ada**: Alire crate for Ada 2012 and later on the Ada Web Server client (HTTP and HTTPS) and GNATCOLL.JSON. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-ada/releases), source [exponentialcms-client-ada](https://github.com/se7enxweb/exponentialcms-client-ada).
- **C++**: standard C++17 library on libcurl and nlohmann/json for Linux, macOS and Windows, with a CMake package, pkg-config, a vcpkg port and a Conan recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cpp/releases), source [exponentialcms-client-cpp](https://github.com/se7enxweb/exponentialcms-client-cpp).

### JVM

- **Kotlin and Java**: client for Android (API 24+) and the JVM (11+). `implementation("earth.exponential:exponentialcms-client:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client), source [exponentialcms-client-kotlin](https://github.com/se7enxweb/exponentialcms-client-kotlin).
- **Java**: pure Java client for Java 11+ on java.net.http and Jackson, synchronous and CompletableFuture, with a JPMS module. `implementation("earth.exponential:exponentialcms-client-java:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-java), source [exponentialcms-client-java](https://github.com/se7enxweb/exponentialcms-client-java).
- **Scala**: client for Scala 3 and 2.13 on sttp client 4 and circe, for any sttp backend (JDK HTTP client, Futures, cats-effect, ZIO). `libraryDependencies += "earth.exponential" %% "exponentialcms-client-scala" % "0.0.1"`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-scala_3), source [exponentialcms-client-scala](https://github.com/se7enxweb/exponentialcms-client-scala).
- **Clojure**: data-oriented client on hato (the JDK's HttpClient) and jsonista, with the contract as data, for Clojure 1.11+ on JDK 11+. Source on GitHub; the Clojars release is pending: [exponentialcms-client-clojure](https://github.com/se7enxweb/exponentialcms-client-clojure).

### .NET

- **.NET (C#)**: client for .NET 8 and .NET Standard 2.0 (.NET Framework 4.6.2+, Unity, MAUI). `dotnet add package ExponentialCMS.Client`, [NuGet](https://www.nuget.org/packages/ExponentialCMS.Client), source [exponentialcms-client-dotnet](https://github.com/se7enxweb/exponentialcms-client-dotnet).
- **PowerShell**: module on the .NET client for Windows PowerShell 5.1 and PowerShell 7. `Install-Module ExponentialCMS`, [PowerShell Gallery](https://www.powershellgallery.com/packages/ExponentialCMS), source [exponentialcms-powershell](https://github.com/se7enxweb/exponentialcms-powershell).
- **F#**: records, Async and Task functions with Result errors, on top of the .NET client ExponentialCMS.Client. Source on GitHub; the NuGet release is pending: [exponentialcms-client-fsharp](https://github.com/se7enxweb/exponentialcms-client-fsharp).

### Skriptsprachen

- **PHP**: client for PHP applications. `composer require se7enxweb/exponentialcms-client-php`, [Packagist](https://packagist.org/packages/se7enxweb/exponentialcms-client-php), source [exponentialcms-client-php](https://github.com/se7enxweb/exponentialcms-client-php).
- **Python**: client for Python, also from PyQt and PyGObject applications. `pip install exponentialcms-client`, [PyPI](https://pypi.org/project/exponentialcms-client/), source [exponentialcms-client-python](https://github.com/se7enxweb/exponentialcms-client-python).
- **Ruby**: client for Ruby 3.1+ on Faraday 2. `gem install exponentialcms-client`, [RubyGems](https://rubygems.org/gems/exponentialcms-client), source [exponentialcms-client-ruby](https://github.com/se7enxweb/exponentialcms-client-ruby).
- **CFML**: components for Lucee 5.4 and 6, Adobe ColdFusion 2021 to 2025 and BoxLang on cfhttp, also a ColdBox and CommandBox module. Source on GitHub; the ForgeBox release is pending: [exponentialcms-client-cfml](https://github.com/se7enxweb/exponentialcms-client-cfml).
- **Lua**: client for Lua 5.1 to 5.4 and LuaJIT, on OpenResty (lua-resty-http), LuaSocket and Neovim. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-lua/releases), source [exponentialcms-client-lua](https://github.com/se7enxweb/exponentialcms-client-lua).
- **Perl**: CPAN distribution for Perl 5.16 and later, on HTTP::Tiny, LWP or Mojo::UserAgent. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-perl/releases), source [exponentialcms-client-perl](https://github.com/se7enxweb/exponentialcms-client-perl).
- **Tcl**: package for Tcl 8.6 and 9, on the http and tls packages. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-tcl/releases), source [exponentialcms-client-tcl](https://github.com/se7enxweb/exponentialcms-client-tcl).

### Funktionale Sprachen

- **Elixir and Erlang**: client on Req and Finch with Telemetry events, and the module exponentialcms for Erlang and rebar3. `{:exponentialcms_client, "~> 0.0.1"}`, [Hex](https://hex.pm/packages/exponentialcms_client), source [exponentialcms-client-elixir](https://github.com/se7enxweb/exponentialcms-client-elixir).
- **OCaml**: client on cohttp-lwt-unix and Yojson, records and variants for every schema, results with the API's problem details. Source on GitHub; the opam release is pending: [exponentialcms-client-ocaml](https://github.com/se7enxweb/exponentialcms-client-ocaml).
- **Haskell**: client on http-client and http-client-tls with aeson records, errors as values with the API's problem details, and a replaceable transport for tests. Source on GitHub; the Hackage release is pending: [exponentialcms-client-haskell](https://github.com/se7enxweb/exponentialcms-client-haskell).

### Daten und Wissenschaft

- **R**: R package on httr2, with content lists as data frames (tibbles when installed). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-r/releases), source [exponentialcms-client-r](https://github.com/se7enxweb/exponentialcms-client-r).
- **Julia**: Julia package ExponentialCMS on HTTP.jl and JSON3, with typed results. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-julia/releases), source [exponentialcms-client-julia](https://github.com/se7enxweb/exponentialcms-client-julia).

### Retro- und alternative Systeme

- **Haiku**: native C++ on the Network Kit, with a HaikuPorts recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-haiku/releases), source [exponentialcms-client-haiku](https://github.com/se7enxweb/exponentialcms-client-haiku).
- **Amiga**: C89 library for AmigaOS 3.x with HTTPS through AmiSSL, also AmigaOS 4.x and MorphOS, as LHA archives. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-amiga/releases), source [exponentialcms-client-amiga](https://github.com/se7enxweb/exponentialcms-client-amiga).
- **C for DOS**: client for 32-bit DOS with DJGPP and Watt-32, TLS through Mbed TLS. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-dos/releases), source [exponentialcms-client-dos](https://github.com/se7enxweb/exponentialcms-client-dos).
- **COBOL**: batch programs on fixed-length records generated from the contract: GnuCOBOL 3.x on libexponentialcms (Linux, the BSDs, macOS, Windows) and a z/OS Enterprise COBOL set on the Client Web Enablement Toolkit (HWTHTTP, HWTJSON). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-cobol/releases), source [exponentialcms-client-cobol](https://github.com/se7enxweb/exponentialcms-client-cobol).

### Eingebettete Systeme

- **C for POSIX and embedded systems**: libexponentialcms for Linux, the BSDs, macOS and illumos (libcurl or Mbed TLS) and for ESP-IDF, Zephyr and FreeRTOS with lwIP, with expcat and the curses reader expread; the canonical copy of the shared C core. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-c/releases), source [exponentialcms-client-c](https://github.com/se7enxweb/exponentialcms-client-c).

### Beispiele

- **Flutter example**: a reader app built on the Dart client. Source [exponentialcms-example-flutter](https://github.com/se7enxweb/exponentialcms-example-flutter).
- **Swift server example**: a Vapor web server that renders a site and serves JSON for apps, built on the Swift client. Source [exponential-swift-server](https://github.com/se7enxweb/exponential-swift-server).

### Framework-Integrationen

- **React**: React bindings for the Exponential CMS: provider, query hook, rich text and image components. `npm install @exponentialcms/react`, [npm](https://www.npmjs.com/package/@exponentialcms/react), source [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react).
- **Next.js**: Next.js App Router integration for the Exponential CMS: revalidation by cache tags and draft previews. `npm install @exponentialcms/next`, [npm](https://www.npmjs.com/package/@exponentialcms/next), source [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next).
- **React Router and Remix**: React Router 7 (framework mode) and Remix integration for the Exponential CMS: queries in loaders with the purge tags of the page, header merging for routes, the webhook action and the draft preview loaders. `npm install @exponentialcms/react-router`, [npm](https://www.npmjs.com/package/@exponentialcms/react-router), source [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router).
- **Vue**: Vue 3 integration for the Exponential CMS: a plugin that provides the client, a query composable that follows reactive variables and drops stale answers, and rich text and image components built with render functions. `npm install @exponentialcms/vue`, [npm](https://www.npmjs.com/package/@exponentialcms/vue), source [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue).
- **Nuxt**: Nuxt integration for the Exponential CMS: query composable on useAsyncData and a tag index for the Nitro cache. `npm install @exponentialcms/nuxt`, [npm](https://www.npmjs.com/package/@exponentialcms/nuxt), source [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt).
- **Angular**: Angular integration for the Exponential CMS: the client as a provider, queries that hydrate through TransferState, the page's purge tags. `npm install @exponentialcms/angular`, [npm](https://www.npmjs.com/package/@exponentialcms/angular), source [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular).
- **SvelteKit**: SvelteKit integration for the Exponential CMS: queries in load functions with the page's purge tags, the webhook route and draft previews. `npm install @exponentialcms/sveltekit`, [npm](https://www.npmjs.com/package/@exponentialcms/sveltekit), source [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit).
- **Astro**: Astro integration for the Exponential CMS: content loader, webhook endpoint and cache tag header. `npm install @exponentialcms/astro`, [npm](https://www.npmjs.com/package/@exponentialcms/astro), source [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro).
- **SolidJS and SolidStart**: SolidJS and SolidStart integration for the Exponential CMS: a query resource that aborts stale requests and exposes cache tags, webhook and preview routes, cache-tag headers for server functions, and safe rich text and image helpers. `npm install @exponentialcms/solid`, [npm](https://www.npmjs.com/package/@exponentialcms/solid), source [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid).
- **Qwik City**: Qwik City integration for the Exponential CMS: queries in routeLoader$ with the purge tags of the page, the webhook end point as onPost and the draft preview routes as onGet. `npm install @exponentialcms/qwik`, [npm](https://www.npmjs.com/package/@exponentialcms/qwik), source [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik).
- **Lit**: Lit integration for the Exponential CMS: a reactive controller for queries that aborts on disconnect and drops stale answers, and rich text and image templates. `npm install @exponentialcms/lit`, [npm](https://www.npmjs.com/package/@exponentialcms/lit), source [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit).
- **Ember**: Ember integration for the Exponential CMS: plain-function template helpers for rich text and images, a deduplicating, tag-invalidated store for route model hooks, and live invalidation over subscriptions. `npm install @exponentialcms/ember`, [npm](https://www.npmjs.com/package/@exponentialcms/ember), source [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember).
- **Gatsby**: Gatsby 5 source plugin for the Exponential CMS: ExponentialContent nodes from a cursor walk that deletes nothing when it fails, explicit base types, and incremental builds through the plugin cache. `npm install @exponentialcms/gatsby`, [npm](https://www.npmjs.com/package/@exponentialcms/gatsby), source [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby).
- **Eleventy**: Eleventy 3 integration for the Exponential CMS: rich text and image filters, an async shortcode, global data, and collections for _data files built on a cursor walk that fails the build instead of publishing a partial site. `npm install @exponentialcms/eleventy`, [npm](https://www.npmjs.com/package/@exponentialcms/eleventy), source [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy).
- **Docusaurus**: Docusaurus 3 integration for the Exponential CMS: a plugin that loads content into global data, and an exporter that writes Markdown docs with escaped frontmatter and MDX-safe bodies, removing only files it wrote, after a complete walk. `npm install @exponentialcms/docusaurus`, [npm](https://www.npmjs.com/package/@exponentialcms/docusaurus), source [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus).
- **VitePress**: VitePress integration for the Exponential CMS: data loaders for *.data.ts files and dynamic route paths with rich text as Markdown that VitePress's Vue compiler cannot misread, built on a cursor walk that fails the build when incomplete. `npm install @exponentialcms/vitepress`, [npm](https://www.npmjs.com/package/@exponentialcms/vitepress), source [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress).
- **Deno Fresh**: Fresh 2 (Deno) integration for the Exponential CMS: a middleware with a query function on ctx.state that tags responses with the purge tags of every answer, the webhook handler and the draft preview handlers. `npm install @exponentialcms/deno-fresh`, [npm](https://www.npmjs.com/package/@exponentialcms/deno-fresh), source [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh).
- **Web components**: Framework-free custom elements for the Exponential CMS: <exp-node> fills a template with the text of a node, <exp-richtext> renders rich text safely and <exp-image> renders an image alias. `npm install @exponentialcms/web-components`, [npm](https://www.npmjs.com/package/@exponentialcms/web-components), source [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components).
- **Expo and React Native**: Expo and React Native bindings for the Exponential CMS: native rich text, image sources and secure-store auth. `npm install @exponentialcms/expo`, [npm](https://www.npmjs.com/package/@exponentialcms/expo), source [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo).
- **Electron**: Electron integration for the Exponential CMS: the client and its API key stay in the main process, renderers run named operations of an allow-list over IPC, and the key is stored encrypted with safeStorage. `npm install @exponentialcms/electron`, [npm](https://www.npmjs.com/package/@exponentialcms/electron), source [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron).
- **Tauri**: Tauri integration for the Exponential CMS: the web view's client sends requests through a Tauri command that adds the API key from the OS keyring on the Rust side, so the key never reaches the web view. `npm install @exponentialcms/tauri`, [npm](https://www.npmjs.com/package/@exponentialcms/tauri), source [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri).
- **Edge runtimes**: Edge runtime integration for the Exponential CMS (Cloudflare Workers, Vercel and Netlify edge functions, Deno Deploy): the webhook fetch handler, query answers cached in the Cache API by purge tag, and tag purges for Cloudflare and Netlify. `npm install @exponentialcms/edge`, [npm](https://www.npmjs.com/package/@exponentialcms/edge), source [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge).
- **Node servers**: Node server integration for the Exponential CMS: the webhook route that drops cached pages on content changes, draft previews and CDN cache tags for Express, Fastify, Hono and NestJS, on shared raw-body and Web Request helpers. `npm install @exponentialcms/node`, [npm](https://www.npmjs.com/package/@exponentialcms/node), source [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node).

### Bibliotheken und Werkzeuge

- **GraphQL client**: Typed, dependency-free TypeScript client for the Exponential CMS GraphQL API. `npm install @exponentialcms/client`, [npm](https://www.npmjs.com/package/@exponentialcms/client), source [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client).
- **Feature-set API client**: The typed client of the Exponential feature sets, generated from the kernel's reference OpenAPI document. `npm install @exponentialcms/api`, [npm](https://www.npmjs.com/package/@exponentialcms/api), source [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api).
- **Code generator**: TypeScript types for the content classes of an Exponential CMS siteaccess. `npm install @exponentialcms/codegen`, [npm](https://www.npmjs.com/package/@exponentialcms/codegen), source [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen).
- **Field types**: Field value types and mutation value formats of the Exponential CMS GraphQL API. `npm install @exponentialcms/datatypes`, [npm](https://www.npmjs.com/package/@exponentialcms/datatypes), source [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes).
- **Query builder**: A typed query builder for the Exponential CMS GraphQL API. `npm install @exponentialcms/query`, [npm](https://www.npmjs.com/package/@exponentialcms/query), source [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query).
- **Mutations**: Typed mutations of the Exponential CMS GraphQL API. `npm install @exponentialcms/write`, [npm](https://www.npmjs.com/package/@exponentialcms/write), source [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write).
- **Rich text**: The rich text of the Exponential CMS as a typed tree, rendered to HTML, text or Markdown. `npm install @exponentialcms/richtext`, [npm](https://www.npmjs.com/package/@exponentialcms/richtext), source [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext).
- **Forms**: Forms of an Exponential site (information collection) for any front end: per-class form definitions, Zod and Valibot schemas generated from the content classes, validation by the kernel's own rules, submit with typed errors, a honeypot and idempotency keys, and adapters for React, Vue, Solid and Qwik. `npm install @exponentialcms/forms`, [npm](https://www.npmjs.com/package/@exponentialcms/forms), source [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms).
- **Sign-in (OAuth and OpenID Connect)**: Sign users of an Exponential site, or any OpenID Connect provider, into apps: authorization code with PKCE where the site's own web form does login and two-step sign-in, single-flight token refresh, a browser redirect flow, a back end for front end with an encrypted HttpOnly cookie, and id_token validation with JWKS. `npm install @exponentialcms/auth`, [npm](https://www.npmjs.com/package/@exponentialcms/auth), source [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth).
- **Live updates**: Live updates for front ends of an Exponential site: one shared SSE or WebSocket connection per tab or per browser, resumed with Last-Event-ID, and cache-tag invalidation that refetches exactly the queries an event made stale, with adapters for React, Vue, TanStack Query, SWR, Next.js, Nuxt and SvelteKit and a server relay for back ends fo. `npm install @exponentialcms/realtime`, [npm](https://www.npmjs.com/package/@exponentialcms/realtime), source [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime).
- **Commerce**: The shop of an Exponential site for any front end: exact money with the kernel's rounding, VAT per country, prices of ezprice and ezmultiprice fields, a basket, checkout, order and business-customer client over the proposed shop API, a back end for front end that keeps the basket token on the server and never trusts client totals, and Rea. `npm install @exponentialcms/commerce`, [npm](https://www.npmjs.com/package/@exponentialcms/commerce), source [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce).
- **Exponential Layouts**: Exponential Layouts (the page builder of the Exponential CMS) in React, Vue, Svelte and Astro: a typed layout, zone and block model, a block registry, zone linking and cache tags; and a click-to-edit overlay that writes drafts, updates the preview over postMessage without a reload, and publishes with a separate Publish button. `npm install @exponentialcms/layouts`, [npm](https://www.npmjs.com/package/@exponentialcms/layouts), source [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts).
- **Mock API**: An in-memory mock of Exponential's GraphQL API for unit and end-to-end tests: real GraphQL execution against the site's schema, fixture and generated content, mutations, cache tags, persisted queries, keys, faults, subscriptions and signed webhooks, with a fetch and an HTTP server. `npm install @exponentialcms/mock`, [npm](https://www.npmjs.com/package/@exponentialcms/mock), source [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock).
- **Developer tools**: Developer tools for the Exponential CMS TypeScript SDK, without a browser extension: a client middleware that records each request (cache tags, schema hash, request id, cache state, rate limit, error codes), an overlay element for development, and the exponential-devtools command line. `npm install @exponentialcms/devtools`, [npm](https://www.npmjs.com/package/@exponentialcms/devtools), source [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools).
- **AI agent tools**: Typed tools for AI agents on the Exponential CMS: read tools, Exponential Tron's tools and their types, adapters for the Vercel AI SDK, LangChain.js and Mastra. `npm install @exponentialcms/ai-tools`, [npm](https://www.npmjs.com/package/@exponentialcms/ai-tools), source [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools).
- **Shared CI**: the shared CI of the @exponentialcms TypeScript packages: the reusable package workflow, the cross-repository version and type sync check, and the internal pin updates. Source [exponentialcms-ci](https://github.com/se7enxweb/exponentialcms-ci).

### Werkzeuge

- **Command line and shells**: `exp`, the content tree as a file system, with an interactive shell and completion for bash, zsh and fish. `pipx install exponentialcms-cli`, [PyPI](https://pypi.org/project/exponentialcms-cli/), source [exponentialcms-cli](https://github.com/se7enxweb/exponentialcms-cli).
- **DuckDB extension**: table functions exp_children, exp_search, exp_content, exp_resolve and exp_classes, with filter pushdown, paging and secrets. [GitHub releases](https://github.com/se7enxweb/exponentialcms-duckdb/releases), source [exponentialcms-duckdb](https://github.com/se7enxweb/exponentialcms-duckdb).
- **PostgreSQL foreign data wrapper**: foreign tables exp_locations, exp_content and exp_search, IMPORT FOREIGN SCHEMA per content class, qual and LIMIT pushdown. [GitHub releases](https://github.com/se7enxweb/exponentialcms-pg-fdw/releases), source [exponentialcms-pg-fdw](https://github.com/se7enxweb/exponentialcms-pg-fdw).
- **Exponential Edge (Swift web front end)**: a Vapor server in front of one Exponential installation or a cluster: SSR with Leaf, static pages renewed by the publish webhook, API and GraphQL routes, image aliases, preview, Valkey/Redis cache, failover between backend nodes. `docker pull ghcr.io/se7enxweb/exponential-edge:0.1.0`, [GitHub Container Registry](https://github.com/se7enxweb/exponential-edge/pkgs/container/exponential-edge), source [exponential-edge](https://github.com/se7enxweb/exponential-edge).
- **The Exponential app**: read, edit and administer any Exponential site; eight apps from one specification: Flutter, the web (PWA), SwiftUI, WinUI 3, Qt for KDE, GTK for GNOME, Jetpack Compose and Haiku. [GitHub releases](https://github.com/se7enxweb/exponential-app/releases), source [exponential-app](https://github.com/se7enxweb/exponential-app).
- **fork-exponential**: forks the official Exponential repositories into a GitHub organization or user account, keeps the forks in sync and reports how far each is ahead or behind; a PHP 8.0 to 8.5 command line tool. [Packagist](https://packagist.org/packages/se7enxweb/fork-exponential), source [fork-exponential](https://github.com/se7enxweb/fork-exponential).

<!-- exp:clients:end -->

## Kein Node.js auf dem Server

Die Standardinstallation installiert, aktualisiert und liefert den Vertrag ohne Node.js oder npm aus. Ein Kernel-Test
liest den Installationsweg (`NoNodeInDefaultInstallTest`), und ein CI-Job baut das Container-Image, stellt sicher, dass
kein node, npm, npx, yarn, pnpm, bun oder corepack darin ist, installiert eine Website auf SQLite und führt dort die
Vertragstests aus.

## Weiter

- In zehn Minuten von einer Installation zu einer typisierten App: [Headless mit Astro und React in 10 Minuten](astro-react-in-10-minuten.md)
- Jede Route, jeder Header, jede Einstellung: [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
- Schlüssel, Token und Sessions: [Authentifizierung](authentifizierung.md)
