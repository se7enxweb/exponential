## Extension points in numbers: one total, everywhere the same (2026-12-30)

- Added: The console command `exp:rad:survey` prints how many extension points an installation has, the groups the total is the sum of, and with `--list` every one of them, as text, JSON or Markdown. It counts with the same code as **Setup > RAD** and changes nothing.
- Added: `share/extension-points.json`, the numbers of a fresh default installation for programs and AI assistants, and the block "Extension points in numbers" at the top of the pages about extension points (English and German).
- Updated: **Setup > RAD** and the extension point survey show the total first, with a label and a thousands separator, then how many points are explained one by one and how many have a tool, then the groups that add up to the total. What is read but not added stands apart.
- Updated: The page about the extension surface is generated from a fresh default installation (`exp:rad:survey --write-docs`); other pages link to its numbers instead of repeating them.
- Added: A test compares the documented numbers with the catalogue, and the installation test in CI compares the committed numbers with a new installation: a small move is printed, a large one is a warning, and an error in the nightly run.
- Updated: A registry entry that is checked against a list of another extension says which class it needs when that extension is not active, and is counted as waiting, apart from the entries that cannot work.
- Fixed: The extension point survey no longer counts a setting whose value happens to be the name of a class of PHP itself (`mysqli`, `Redis`), so the total is the same on two servers with the same code and different PHP extensions.
