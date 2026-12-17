# The headless contract

**What this is.** The contract between an Exponential installation and every program that reads it headless: one
class catalogue, published in two formats (an OpenAPI 3.1 document and a GraphQL schema), versioned, hashed,
filtered by the requester's permissions, checked for breaking changes, and the source every client is generated from.
This page is the map; the details are in [The content REST API and the contract](rest-and-openapi.md).

**When to use it.** Read it before you build a front end or an integration, before you change a content class on a
site that has clients, and when you wire the contract into CI.

## In short

| | |
|---|---|
| Addresses | REST `/api/content/v1/...`, OpenAPI document `/api/openapi.json`, GraphQL `/api/graphql`, SDL `/api/graphql/schema.graphql`, all per siteaccess |
| On by default | yes (graphql.ini `Enabled=enabled`); `./console exp:graphql:disable --siteaccess=<name> --apply` switches it off |
| Version | the major version is in the path (`v1`); changes within it are additive |
| Hash | every answer: `X-Exponential-Schema` (REST), `X-GraphQL-Schema` (GraphQL); `info.version` = `1.0.0+<hash>` |
| Who sees what | the same rule in both formats: the classes and fields the requester may read; anonymous requests read the public contract, never users, user groups or settings |
| Export | `./console exp:api:openapi:export`, `./console exp:graphql:schema:export` |
| Check | `./console exp:api:contract:check --against=<baseline>` exits 1 on a breaking change |
| Clients | generated from the contract, never written by hand; `@exponentialcms/client-typescript` for the core contract |
| GraphQL library | `webonyx/graphql-php` 15, installed by default through `se7enxweb/exponential-php-floor` and the metapackage `se7enxweb/exponential-graphql`; a distribution with its own GraphQL library (Platform Legacy, Nexus) replaces that metapackage in its root `composer.json` |
| Node.js | never needed on the server; only front ends use it, at build time |

## One source, two formats

The class catalogue (`expGraphQLClassCatalogue`) is built once from the defined content classes and the exposure
settings of graphql.ini (`ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`, `HiddenDatatypeList[]`). The OpenAPI
document and the GraphQL schema are both generated from it, so they always name the same classes, the same fields, the
same nullability and the same deprecations. A kernel test proves it for every datatype
(`expContentApiOpenApiTest::testBothFormatsAreOneContractSameClassesFieldsAndNullability`).

## Versions and hashes

- The major version is part of the path: `/api/content/v1`. A breaking change of the API itself gets a new path, never
  a change of `v1`.
- The content model is the other half of the contract. Its hash changes with every class change and is sent with
  every answer. Generated code exports the hash it was generated from (`SCHEMA_HASH`); a client compares the two and
  knows when to regenerate.

## Class changes are contract changes

- **Adding** a class or a field is additive: clients keep working; regenerate to use it.
- **Removing** a field: the class edit warns before OK is pressed ("Removing fields changes the API contract"). The
  field stays in both formats for the rest of the release, with its type, deprecated, reading null (or the empty value
  of a type without null). With the next release it is gone, and the contract check accepts that because the field was
  deprecated in the baseline. A site can also deprecate a field on purpose first: graphql.ini `DeprecatedFieldList[]`.
- **Changing** a field's type or nullability, or removing a class, is breaking: `exp:api:contract:check` exits 1. Run it
  in your CI against the document you exported before the change:

  ```bash
  ./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json        # the baseline, in your repository
  ./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json
  ./console exp:api:contract:check --against=old.json --current=new.json                    # two files, no site
  ```

  The kernel's own CI does the same with its core document for every pull request.

## Permissions

The contract a requester reads is the contract of what it may read: the classes of its `content/read` policies. The
same rule decides GraphQL and REST, and the documents themselves.

| Requester | Contract |
|---|---|
| anonymous | the public contract: the classes the role *Anonymous* may read; never `user`, `user_group`, the settings classes or a class with an account or password field |
| a personal API key (the default credential, `/apikey/list`) | the owner's classes, narrowed to the key's classes and sections when the key has them ([Authentication](authentication.md#keys-limited-to-classes-and-sections)) |
| an OAuth token (PKCE) | the signed-in user's classes, the same permissions as GraphQL |

`Introspection=signed-in` in graphql.ini keeps the contract to signed-in requests.

## Generated clients

The contracts have no content classes and come in two sizes, both generated by `exp:api:openapi:export`:

- **core** (`share/api/exponential-core.openapi.json`, about 210 KB): the content API and, since 6.0.15, the
  operations of the [feature sets](feature-sets.md) an app edits with (`editorial`: drafts, versions, publishing,
  approvals; `media`: uploads; `access`). Every client is generated from it, also those for small platforms.
- **extended** (`share/api/exponential-extended.openapi.json`, about 1.1 MB): the core and every other feature set of
  the kernel (notifications, users, cache, health, account, analytics ...), with the same schemas.

Which client is generated from which: **core** for Amiga, DOS, Win32 C, Haiku, Qt, Vala and C++/WinRT; **extended**
for TypeScript, Dart, Swift, Kotlin, .NET (and PowerShell), Python (and exponentialcms-cli), PHP, Ruby, Rust and Go.
Each client's generator takes `CONTRACT=core` (the default) or `CONTRACT=extended`. A document per feature set is a
possible later option, for generators that pick single sets; it is not published yet.

The feature-set operations are optional: each names its set (`x-exponential-feature-set`) and a site that has not
switched the set on (`rest.ini [ApiOperationSettings] EnabledSetList[]`) answers 404; their problems are
`OperationProblem`, the content API's stay `Problem`. Neither document has `allOf`, so the generators keep every
nullable type. CI validates both and checks both against the base of a pull request.

Clients are generated from the contract, in CI, never written by hand:

- **TypeScript**: [`@exponentialcms/client-typescript`](https://github.com/se7enxweb/exponentialcms-client-typescript)
  is generated from the kernel's core contract (`share/api/exponential-core.openapi.json`) and regenerated when it
  changes. For a site's own classes, generate from the site's document:
  `npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts`.
- **Dart and Flutter**: [`exponentialcms_client`](https://pub.dev/packages/exponentialcms_client) on pub.dev
  (`dart pub add exponentialcms_client`), generated from the same core contract, with a small Flutter reader app as an
  example: [exponentialcms-example-flutter](https://github.com/se7enxweb/exponentialcms-example-flutter).
- **PHP**: [`se7enxweb/exponentialcms-client-php`](https://packagist.org/packages/se7enxweb/exponentialcms-client-php) on
  Packagist (`composer require se7enxweb/exponentialcms-client-php`).
- **Python**: [`exponentialcms-client`](https://pypi.org/project/exponentialcms-client/) on PyPI
  (`pip install exponentialcms-client`), usable from PyQt and PyGObject applications too.
- **Swift and Objective-C**: [exponentialcms-client-swift](https://github.com/se7enxweb/exponentialcms-client-swift), a
  Swift Package Manager package for Linux and Apple platforms, listed on the
  [Swift Package Index](https://swiftpackageindex.com/se7enxweb/exponentialcms-client-swift); from 0.0.2 with an
  Objective-C bridge (the product `ExponentialClientObjC`) and SwiftUI reader examples for macOS, iOS/iPadOS and Mac
  Catalyst.
- **Ruby**: [`exponentialcms-client`](https://rubygems.org/gems/exponentialcms-client) on RubyGems
  (`gem install exponentialcms-client`), for Ruby 3.1+, with Faraday 2 and the problems as exceptions.
- **Rust**: [`exponentialcms-client`](https://crates.io/crates/exponentialcms-client) on crates.io
  (`cargo add exponentialcms-client`, [docs.rs](https://docs.rs/exponentialcms-client/0.0.1/exponentialcms_client/)),
  async with reqwest and Tokio, with an optional blocking feature.
- **Go**: [`exponentialcms-client-go`](https://pkg.go.dev/github.com/se7enxweb/exponentialcms-client-go)
  (`go get github.com/se7enxweb/exponentialcms-client-go@v0.0.1`), on the standard library's net/http.
- **.NET (C#)**: [`ExponentialCMS.Client`](https://www.nuget.org/packages/ExponentialCMS.Client) on NuGet
  (`dotnet add package ExponentialCMS.Client`), for .NET 8 and .NET Standard 2.0 (.NET Framework 4.6.2+, Unity, MAUI).
- **PowerShell**: [`ExponentialCMS`](https://www.powershellgallery.com/packages/ExponentialCMS) on the PowerShell
  Gallery (`Install-Module ExponentialCMS`), a module on the .NET client for Windows PowerShell 5.1 and PowerShell 7.
- **Kotlin and Java**: [exponentialcms-client-kotlin](https://github.com/se7enxweb/exponentialcms-client-kotlin) for Android (API 24+) and the
  JVM (11+), on [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client)
  (`implementation("earth.exponential:exponentialcms-client:0.0.1")`).
- **C++/Qt** for KDE and other Qt applications: [exponentialcms-client-qt](https://github.com/se7enxweb/exponentialcms-client-qt).
- **Vala/GObject** for GNOME applications: [exponentialcms-client-vala](https://github.com/se7enxweb/exponentialcms-client-vala).
- **C++/WinRT**: [exponentialcms-client-cppwinrt](https://github.com/se7enxweb/exponentialcms-client-cppwinrt), header-only on
  Windows.Web.Http, for desktop and packaged apps on Windows 10 1809 and later.
- **C for Windows**: [exponentialcms-client-win32](https://github.com/se7enxweb/exponentialcms-client-win32), on WinHTTP from Windows 7 SP1 to 11
  (x86, x64, ARM64), with a legacy build for Windows 2000 to Vista, `expcat.exe` and the reader `ExpReader.exe`.
- **C for DOS**: [exponentialcms-client-dos](https://github.com/se7enxweb/exponentialcms-client-dos), 32-bit DOS with DJGPP, Watt-32 and a packet
  driver, TLS through Mbed TLS, with `EXPCAT.EXE` and the text-mode reader `EXPREAD.EXE`.
- **Haiku**: [exponentialcms-client-haiku](https://github.com/se7enxweb/exponentialcms-client-haiku), native C++ on the
  Network Kit, with a HaikuPorts recipe; the Qt client builds on Haiku too.
- **Amiga**: [exponentialcms-client-amiga](https://github.com/se7enxweb/exponentialcms-client-amiga), a C89 library for
  AmigaOS 3.x (68020+) on bsdsocket.library with HTTPS through AmiSSL, with a Shell command and an Intuition reader; it
  also builds for AmigaOS 4.x and MorphOS (http only there), and every release carries LHA archives.

Each client is generated and released from the contract by its own CI; the first version of each is 0.0.1.

## No Node.js on the server

The default installation installs, upgrades and serves the contract without Node.js or npm. A kernel test reads the
install path (`NoNodeInDefaultInstallTest`), and a CI job builds the container image, asserts that no node, npm, npx,
yarn, pnpm, bun or corepack is in it, installs a site on SQLite and runs the contract tests there.

## Next

- Ten minutes from an installation to a typed app: [Headless with Astro and React in 10 minutes](astro-react-in-10-minutes.md)
- Every route, header and setting: [The content REST API and the contract](rest-and-openapi.md)
- Keys, tokens and sessions: [Authentication](authentication.md)
