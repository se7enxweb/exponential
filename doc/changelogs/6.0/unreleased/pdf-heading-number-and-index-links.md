## 2026-12-29: The heading number in the header of a PDF and the links of its keyword index

### Fixed

- Fixed: `#levelIndex<X>`, the name the template `content/pdf/header.tpl` uses, gives the number of the current heading
  of level X in the header and footer of a PDF, as `#indexLevel<X>` does. It was written as it stands.
- Fixed: The keyword index of a PDF links to keywords with a space, an umlaut or another encoded character.
