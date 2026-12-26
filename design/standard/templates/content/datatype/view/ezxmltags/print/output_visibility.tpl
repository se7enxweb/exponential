{* Library tag output_visibility in the print output: a static form without scripts. *}
{if or( eq( $customtag.value.show, 'print_only' ), eq( $customtag.value.show, 'not_email' ) )}<div>{$content}</div>{/if}
