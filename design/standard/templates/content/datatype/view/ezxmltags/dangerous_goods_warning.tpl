{* Library tag dangerous_goods_warning (content.ini [dangerous_goods_warning]). The signal word and hazard statements of a dangerous product.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-dangerous-goods-warning exp-cm exp-cm--block" data-exp-tag="dangerous_goods_warning" role="note">
<p class="exp-cm__badges"><span class="exp-cm__status exp-cm__status--{$customtag.attr.signal_word}">{if eq( $customtag.attr.signal_word, 'danger' )}{'Danger'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.signal_word, 'warning' )}{'Warning'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</span></p>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
