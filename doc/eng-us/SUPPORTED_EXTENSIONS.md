# Supported Extensions

Exponential is more than its kernel. Every installation comes with a set of extensions, and many more are published
as Composer packages. This page says which extensions an installation has by default in each release line, what the
official status labels on a package mean, and which packages the App Store shows and why.

German: [Unterstützte Erweiterungen](../ger-de/SUPPORTED_EXTENSIONS.md)

## Contents

1. [Installed by default](#1-installed-by-default)
2. [The official status labels](#2-the-official-status-labels)
3. [What the App Store shows](#3-what-the-app-store-shows)
4. [Getting a package into the App Store](#4-getting-a-package-into-the-app-store)
5. [Where to find the App Store](#5-where-to-find-the-app-store)

## 1. Installed by default

An installation gets its default extensions from Composer, in two parts:

- the kernel's own requirements: the `require` section of `se7enxweb/exponential`'s `composer.json`;
- the PHP floor: `se7enxweb/exponential-php-floor` is a metapackage with one minor line per PHP floor. Composer picks
  the line that matches the PHP version the site runs, and that line adds the extensions which need that PHP.

### Exponential 6.0.15 (main, in development)

The kernel requires these se7enxweb packages (50):

bcgooglesitemaps, bcwebsitestatistics, birthday, enhancedezbinaryfile, enhancedselection2, exp_app_store,
exp_request_shield, exponential-legacy-installer, expui, ezautosave, ezdemo, ezflow, ezgmaplocation, ezie, ezmbpaex,
ezmultiupload, ezoracle, ezpaypal, ezprestapi, ezstarrating, ezupdate, ezurlmultisite, ezwebin, hcaptcha, ngclasslist,
owsimpleoperator, powercontent, recaptcha, sevenx_smarty, sevenx_themes_simple, swark, tron, xrowmetadata, and the 17
component libraries expcomponents-archive, -authentication, -base, -cache, -configuration, -console-tools, -database,
-debug, -event-log, -feed, -image-conversion, -mail, -mvc-tools, -persistent-object, -signal-slot, -system-information
and -webdav.

Third-party libraries: smarty/smarty, symfony/yaml and the symfony polyfills for PHP 7.3, 8.0 and 8.1.

Built-in kernel features need no extension and never appear in the App Store: they are already installed with the
kernel. Smarty templates (through smarty/smarty, next to the template language of Exponential), the help center, the
REST and GraphQL interfaces, the setup wizard and the database drivers are examples.

sevenx_smarty, the Smarty extension, is installed and activated by default as well (Officially Supported). On 6.0.15
it adds nothing to the Smarty feature and never replaces it: the engine is the kernel's (`lib/smarty`, the
`[SmartySettings]` of `smarty.ini`), and the autoload generator leaves the extension's directory alone
(`.autoloadignore`), so no class is registered twice. The extension brings the engine only to installations whose
kernel has no Smarty feature of its own. The App Store never shows it.

The PHP floor adds (the newest release of each line, 2026-12-03):

| php-floor line | PHP | Packages it adds |
|---|---|---|
| 1.0 (1.0.9) | 7.4 | bccie, cjw_newsletter, expwt, ezodf, eztags, git_manager, syndication, twig |
| 1.1 (1.1.15) | 8.0 | the 1.0 set and cjw_themes_jumper, cjw_tmv, exp_adminui, exp_code, exp_enhanced_link, exp_oe_tiptap, expai, expchangeclass, the Exponential Layouts packages (explayouts, -api, -content-browser, -content-browser-core, -content-browser-ui, -core, -relation-list-query, -site-api, -standard, -tags-query, -ui, -ui-api), exponential-editor-assets, exponential-velocity, expquery-translator, expqueue, expsite-api, expsite-app, expsite-core, expsite-data-media, expsite-installer, ezownerchange, sevenx-themes-media, sevenx_authentication_2fa, sevenx_dse, sqliimport, xrowextract (43) |
| 1.2 (1.2.15) | 8.1 to 8.3 | as 1.1, without twig (42) |
| 1.3 (1.3.16) | 8.4 and later | as 1.2 (42) |

### Exponential 6.0.14 (the current release)

The kernel requires bccie, bcgooglesitemaps, bcwebsitestatistics, birthday, enhancedezbinaryfile, enhancedselection2,
exponential-legacy-installer, ezautosave, ezdemo, ezflow, ezgmaplocation, ezie, ezmbpaex, ezmultiupload, ezodf,
ezpaypal, ezprestapi, ezprestapiprovider, ezstarrating, ezupdate, ezwebin, ezwt, hcaptcha, owsimpleoperator,
recaptcha, sevenx_themes_simple, swark, xrowextract and xrowmetadata, the Zeta Components it uses (zetacomponents/
archive, authentication, authentication-database-tiein, base, cache, configuration, console-tools, database, debug,
event-log, feed, image-conversion, mail, mvc-authentication-tiein, mvc-tools, persistent-object, signal-slot,
system-information, webdav) and symfony/polyfill-php73. It has no PHP floor package.

To see what your own installation has, open the App Store's Library in the administration, or run
`composer show --direct`.

## 2. The official status labels

Every Exponential package states one of four official statuses, in the same way in three places: `composer.json`
(`"extra": {"exponential": {"status": "supported"}}`), `ezinfo.php` (`'Official status' => "Supported"`) and
`extension.xml` (`<status>Supported</status>` inside `<metadata>`). A deprecated package also names what replaces it
(`"replaced-by"` in composer.json, `'Replaced by'` in ezinfo.php).

| Label | Meaning | In the App Store |
|---|---|---|
| **Officially Supported** | Maintained by 7x or the Exponential Foundation as part of the platform and released for the current release line. | shown |
| **Officially Approved** | Reviewed and accepted for the App Store; maintained by its author. | shown |
| **Official Community Project** | Published on Packagist and the registries, maintained by the community. | not shown (a store may show them case by case) |
| **Officially Deprecated** | No longer recommended, usually replaced by another package. | never shown, not even in a site's Library or Updates |

## 3. What the App Store shows

The App Store is the same extension, exp_app_store, on three surfaces: appstore.se7enx.com, appstore.exponential.earth
and the App Store tab of every site's administration. All three apply one set of display rules
(`appstore.ini [DisplayRules]`), whatever source a package comes from, so no registry and no Packagist search can put
an arbitrary package in front of a visitor. A package is shown only if:

- its Composer type is `exponential-extension` (a package of the original type `ezpublish-legacy-extension` is
  re-released with the new type first);
- its official status is Supported or Approved;
- it is not installed by default (section 1): neither on the release line's list nor a requirement of the kernel or
  the PHP floor of the installation itself. Component libraries (zetacomponents, expcomponents) that are installed by
  default are always hidden;
- it is not an eZ Platform, Ibexa or Exponential Platform bundle (Symfony bundles are not offered at this time);
- it is not excluded by name, pattern or type;
- it is on the owner-reviewed allow list (`ApprovedPackages[]`).

What a site has installed stays in its Library and Updates, approved or not; only a deprecated package is left out
there too. The App Store's Information page shows each rule, how many packages it hides, and why a given package is
shown or hidden. The full reference is in the extension: `extension/exp_app_store/doc/DISPLAY_RULES.md`.

## 4. Getting a package into the App Store

1. Release it as a Composer package of type `exponential-extension`, with its official status in composer.json,
   ezinfo.php and extension.xml.
2. Ask for it on a store site: `market/listing` on appstore.exponential.earth or appstore.se7enx.com.
3. The store reviews the type, the status, the code and the tests.
4. The owner approves it, and the package goes on the allow list. Then it shows on every surface.

## 5. Where to find the App Store

- [appstore.exponential.earth](https://appstore.exponential.earth): apps from Exponential Partners
- [appstore.se7enx.com](https://appstore.se7enx.com): apps from 7x Partners
- in your own site: the App Store tab of the administration (policy appstore/read)
- the packages themselves: [packages.exponential.earth](https://packages.exponential.earth) and
  [Packagist](https://packagist.org/packages/se7enxweb/)
