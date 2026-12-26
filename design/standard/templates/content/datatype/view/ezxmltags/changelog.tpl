{* Library tag changelog (content.ini [changelog], data family): The history of versions of a product with what each version added, changed, fixed or removed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/changelog.md). Override per design. *}
<section class="exp-tag exp-tag-changelog exp-tag-data exp-tag-data--entries" data-exp-tag="changelog"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
