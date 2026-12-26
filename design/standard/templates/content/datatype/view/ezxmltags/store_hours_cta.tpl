{* Library tag store_hours_cta (content.ini [store_hours_cta]). The opening hours of a store, with a note on holidays.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-store-hours-cta exp-cm exp-cm--block" data-exp-tag="store_hours_cta"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-store-hours-cta__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.hours|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.hours|ne( '' )}<div class="exp-cm__fact"><dt>{'Opening hours'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.hours|nl2br}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
