# The custom tag gallery and roadmap

Every custom tag of the kernel's [custom tag library](custom-tag-library.md) can be seen working before you use it:
the documentation site shows the whole library at
[doc.exponential.earth/custom-tags](https://doc.exponential.earth/custom-tags), and the tags still to come at
[doc.exponential.earth/custom-tags/roadmap](https://doc.exponential.earth/custom-tags/roadmap). Added on
26 December 2026, with Exponential 6.0.15.

Nobody writes these pages by hand. The documentation site is an Exponential installation that follows the kernel's
main branch, and the pages are generated from its custom tag registry: a tag that lands in the kernel appears in the
gallery with the site's next update, and moves from *Planned* to *Available* on the roadmap at the same moment.

## What the gallery shows

- **Families** with the number of tags in each (layout and text, media, data and content, commerce and marketing),
  and a search over the ids, labels and descriptions, in English and in the reader's language.
- **A family or a search**: each tag's example rendered live, as a page of your site would render it, with the stored
  ezxml next to it.
- **One tag** (`/custom-tags/(tag)/<id>`):
  - the facts: inline or block, what it may contain (and which tags it takes as items), since which version, whether
    it is in the default set, whether it needs JavaScript, whether it loads a third-party service behind the consent
    facade, its schema.org type and its aliases (old ids stored content may still use);
  - the **stored form**, the ezxml exactly as you type it by hand in the source view, an import, a script or the REST
    and content APIs:

    ```xml
    <paragraph><custom name="agenda" custom:title="Program"><paragraph>Text</paragraph></custom></paragraph>
    ```

  - the attributes: the `custom:` name, the field label, the type, required or not, the default and the rules
    (options, range, length, URL schemes);
  - the example **rendered in every output**: web, e-mail, print and feeds, each with the HTML it gives, and the
    structured form the REST and GraphQL APIs return.

The example of a tag is the stored form on its page in the help ([the custom tags, one page each](../../customtags/README.md)). A tag without one, for
example a tag a site adds through an extension on its own documentation install, gets an example built from its
definition: each attribute with its default, or a valid value of its type.

## What the roadmap shows

The custom tags planned for the library, one tag for each purpose: drawn from a survey of other systems' blocks,
shortcodes and macros, from schema.org, and from industry kits (education, health, government, events, real
estate and many more). For each tag: its purpose, its family, and whether it needs JavaScript, loads a third-party
service or carries a schema.org type. A filter shows one family or one status:

| Status | Meaning |
|---|---|
| Available | The tag is part of the kernel; it links to its gallery page |
| Coming in 6.0.15 | Planned for the next release |
| Planned | Planned for a later release |

## On your own installation

The gallery and roadmap are views of the documentation site's extension `exp_doc` (`doc/customtags`,
`doc/customtagroadmap`); its documentation describes their settings and how the roadmap file is updated. Which tags
your own sites offer is set in `content.ini` (the default set, per siteaccess, per field and per role), as the
[feature page](custom-tag-library.md) describes.

## See also

- [The custom tag library](custom-tag-library.md)
- [Custom tag definition reference](../../reference/custom-tag-definition.md)
- [Custom tags: the developer guide](../../guides/custom-tags-developer.md)
