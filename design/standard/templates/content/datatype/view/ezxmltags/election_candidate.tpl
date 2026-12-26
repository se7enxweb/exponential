{* Library tag election_candidate (content.ini [election_candidate], data family): A candidate in an election with party, constituency, list position, profession and age.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/election_candidate.md). Override per design. *}
<article class="exp-tag exp-tag-election-candidate exp-tag-data exp-tag-data--card" data-exp-tag="election_candidate"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Person">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.party|ne( '' ), $customtag.attr.constituency|ne( '' ), $customtag.attr.list_position|ne( '' ), $customtag.attr.profession|ne( '' ), $customtag.attr.born|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.party|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--party"><dt>{'Party'|i18n( 'content/customtags' )}</dt><dd itemprop="affiliation">{$customtag.attr.party}</dd></div>{/if}
{if $customtag.attr.constituency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--constituency"><dt>{'Constituency'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.constituency}</dd></div>{/if}
{if $customtag.attr.list_position|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--list-position"><dt>{'List position'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.list_position}</dd></div>{/if}
{if $customtag.attr.profession|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--profession"><dt>{'Profession'|i18n( 'content/customtags' )}</dt><dd itemprop="jobTitle">{$customtag.attr.profession}</dd></div>{/if}
{if $customtag.attr.born|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--born"><dt>{'Year of birth'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.born}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
