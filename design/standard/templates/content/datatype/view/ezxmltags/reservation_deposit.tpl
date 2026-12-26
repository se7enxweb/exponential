{* Library tag reservation_deposit (content.ini [reservation_deposit]). The deposit needed to reserve, and whether it is refunded.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-reservation-deposit exp-cm exp-cm--block" data-exp-tag="reservation_deposit" role="note">
{if $customtag.attr.amount|ne( '' )}<p class="exp-cm__say">{'Deposit to reserve: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
<p class="exp-cm__check">{if $customtag.value.refundable}<span class="exp-cm__mark" aria-hidden="true">&#10003;</span> {'Refundable: yes'|i18n( 'design/standard/content/datatype/customtag' )}{else}<span class="exp-cm__mark exp-cm__mark--no" aria-hidden="true">&#10007;</span> {'Refundable: no'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</p>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
