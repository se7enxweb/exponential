{* Library tag financial_summary (content.ini [financial_summary], data family): The key financial figures of a period: revenue, operating result, net income, cash flow and the change from the year before.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/financial_summary.md). Override per design. *}
<section class="exp-tag exp-tag-financial-summary exp-tag-data exp-tag-data--record" data-exp-tag="financial_summary"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.period|ne( '' ), $customtag.attr.currency|ne( '' ), $customtag.attr.revenue|ne( '' ), $customtag.attr.operating_result|ne( '' ), $customtag.attr.net_income|ne( '' ), $customtag.attr.cash_flow|ne( '' ), $customtag.attr.employees|ne( '' ), $customtag.attr.change|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.period|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--period"><dt>{'Period'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.period}</dd></div>{/if}
{if $customtag.attr.currency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--currency"><dt>{'Currency'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.currency}</dd></div>{/if}
{if $customtag.attr.revenue|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--revenue"><dt>{'Revenue'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.revenue}</dd></div>{/if}
{if $customtag.attr.operating_result|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--operating-result"><dt>{'Operating result'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.operating_result}</dd></div>{/if}
{if $customtag.attr.net_income|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--net-income"><dt>{'Net income'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.net_income}</dd></div>{/if}
{if $customtag.attr.cash_flow|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cash-flow"><dt>{'Cash flow'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.cash_flow}</dd></div>{/if}
{if $customtag.attr.employees|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--employees"><dt>{'Employees'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.employees}</dd></div>{/if}
{if $customtag.attr.change|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--change"><dt>{'Revenue change from the year before'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.change} {'%'|i18n( 'content/customtags' )}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
