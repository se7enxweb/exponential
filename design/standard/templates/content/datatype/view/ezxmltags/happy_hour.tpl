{* Library tag happy_hour (content.ini [happy_hour]). A daily time with lower prices, with the times and the discount.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-happy-hour exp-cm exp-cm--block" data-exp-tag="happy_hour" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-happy-hour__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.percent|ne( '' )}<p class="exp-cm__percent"><span class="exp-cm__sr">{'Discount:'|i18n( 'design/standard/content/datatype/customtag' )} </span><span aria-hidden="true">&minus;</span>{$customtag.attr.percent}&nbsp;%</p>{/if}
{if $customtag.attr.time|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.time|ne( '' )}<div class="exp-cm__fact"><dt>{'Time'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.time}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
