{* Library tag ruby_annotation (content.ini [ruby_annotation], family layout): a small reading aid above characters, such as furigana for Japanese kanji.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">{$content}<rp>(</rp><rt>{$customtag.attr.reading}</rt><rp>)</rp></ruby>{$customtag.assets}
