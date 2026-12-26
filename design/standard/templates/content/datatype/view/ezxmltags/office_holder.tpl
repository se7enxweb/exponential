{* Library tag office_holder (content.ini [office_holder], data family): A person in public office with the office, the term, party and predecessor and successor.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/office_holder.md). Override per design. *}
<section class="exp-tag exp-tag-office-holder exp-tag-data exp-tag-data--card" data-exp-tag="office_holder"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Person">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.office|ne( '' ), $customtag.attr.from_date|ne( '' ), $customtag.attr.to_date|ne( '' ), $customtag.attr.party|ne( '' ), $customtag.attr.predecessor|ne( '' ), $customtag.attr.successor|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.office|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--office"><dt>{'Office'|i18n( 'content/customtags' )}</dt><dd itemprop="jobTitle">{$customtag.attr.office}</dd></div>{/if}
{if $customtag.attr.from_date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--from-date"><dt>{'In office since'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.from_date}">{$customtag.value.from_date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.to_date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--to-date"><dt>{'In office until'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.to_date}">{$customtag.value.to_date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.party|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--party"><dt>{'Party'|i18n( 'content/customtags' )}</dt><dd itemprop="affiliation">{$customtag.attr.party}</dd></div>{/if}
{if $customtag.attr.predecessor|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--predecessor"><dt>{'Predecessor'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.predecessor}</dd></div>{/if}
{if $customtag.attr.successor|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--successor"><dt>{'Successor'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.successor}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
