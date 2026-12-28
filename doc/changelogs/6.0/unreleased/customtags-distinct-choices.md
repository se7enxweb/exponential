## 2026-12-28: A safety notice never prints one word for two levels

### Updated

- Updated: The custom tag "Safety notice" prints WARNING and CAUTION in English in Bodo and Fulah, where both levels had
  the same word. "Proposition" of the custom tag "Theorem" is "Proposition" in German (it was "Satz", like "Theorem"),
  and "Tap" of the custom tag "Input action" is in English in Kabyle (it was the word for "Click").

### Added

- Added: A test compares, in every language, the options of each list and the texts a custom tag's template chooses
  between, and fails when two of them are the same.
