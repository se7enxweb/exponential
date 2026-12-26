{* Library tag grant_info (content.ini [grant_info], data family): States the funding of a project: funder, program, grant number, amount and period, marked up as a schema.org Grant.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/grant_info.md). Override per design. *}
<aside class="exp-tag exp-tag-grant-info exp-tag-data exp-tag-data--record" data-exp-tag="grant_info" role="note">
{if or( $customtag.attr.funder|ne( '' ), $customtag.attr.program|ne( '' ), $customtag.attr.number|ne( '' ), $customtag.attr.amount|ne( '' ), $customtag.attr.currency|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.funder|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--funder"><dt>{'Funder'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.funder}</dd></div>{/if}
{if $customtag.attr.program|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--program"><dt>{'Program'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.program}</dd></div>{/if}
{if $customtag.attr.number|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--number"><dt>{'Grant number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.number}</dd></div>{/if}
{if $customtag.attr.amount|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--amount"><dt>{'Amount'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.amount}</dd></div>{/if}
{if $customtag.attr.currency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--currency"><dt>{'Currency'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.currency}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'From'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.start}">{$customtag.value.start.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.end|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--end"><dt>{'To'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.end}">{$customtag.value.end.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.jsonld}{$customtag.assets}
