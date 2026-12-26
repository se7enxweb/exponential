## 2026-12-26: the RAD tools write library custom tags and know every extension point of the library

### Added

- Added: the RAD catalogue lists the extension points of the custom tag library (tag definition, output template,
  shared base template, alias, enabling, consent facade kind, schema.org mapping, script module), and the extension
  point survey counts them from `rad.ini`. See [Extension points](../eng-us/bc/6.0/rad-extension-points.md).

### Updated

- Updated: the content extension wizard writes library custom tags from one line per tag (typed attributes,
  nesting, aliases, outputs, consent, schema.org, search text, scripts) with `expCustomTagScaffold`, the generator
  the console scaffold shares. See [Custom tags: the developer guide](../eng-us/guides/custom-tags-developer.md).
