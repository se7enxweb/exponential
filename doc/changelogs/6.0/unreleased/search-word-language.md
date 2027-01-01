## 2027-01-01: The search index knows the language of each word in a shared database

### Updated

- Updated: in a database shared with Exponential Platform the built-in search engine stores each word with the language
  of its text. A search of the Platform that is limited to one language then finds no content because of a word in
  another language. Nothing has to be run: content gets the language when it is published the next time, and the search
  index can be rebuilt when it is convenient to have it for all content at once. Exponential's own search finds the
  same as before, and a database without the column `language_mask` in `ezsearch_object_word_link` is written as before.
