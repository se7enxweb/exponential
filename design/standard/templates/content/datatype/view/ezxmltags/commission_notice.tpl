{* Library tag commission_notice (content.ini [commission_notice]). The commission a buyer or tenant pays to the estate agent.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-commission-notice exp-cm exp-cm--block" data-exp-tag="commission_notice" role="note">
{if $customtag.attr.commission|ne( '' )}<p class="exp-cm__say">{'Buyer\'s commission: %1 % incl. VAT'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.commission ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
