{* Library tag faq (content.ini [faq], data family): A list of questions and answers, marked up as a schema.org FAQ page for search engines.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/faq.md). Override per design. *}
<section class="exp-tag exp-tag-faq exp-tag-data exp-tag-data--entries" data-exp-tag="faq"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/FAQPage">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
