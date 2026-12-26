{* Library tag agenda (content.ini [agenda], data family): The program of an event or meeting, with its sessions in order of time.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/agenda.md). Override per design. *}
<section class="exp-tag exp-tag-agenda exp-tag-data exp-tag-data--entries" data-exp-tag="agenda"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.date|ne( '' )}<p class="exp-tag-data__when"><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'date' )}</time></p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
