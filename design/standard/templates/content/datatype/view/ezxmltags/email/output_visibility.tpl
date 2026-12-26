{* Library tag output_visibility in the e-mail output: a static form without scripts. *}
{if or( eq( $customtag.value.show, 'email_only' ), eq( $customtag.value.show, 'not_print' ) )}<div>{$content}</div>{/if}
