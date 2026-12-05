{* The bell of the user notifications: a header item (design.ini [AdminHeaderSettings] HeaderItems[]). It is drawn
   inside the header's cache block, kept per user and roles, so it prints no count; admin4.js loads the count, the
   latest unread and the one-time notices from the feed usernotification::notices. *}
{if fetch( 'user', 'has_access_to', hash( 'module', 'usernotification', 'function', 'use' ) )}
{include uri='design:parts/a4_header_item.tpl'
         item_id='usernotification'
         item_label='Notifications'|i18n( 'design/admin/usernotification' )
         item_icon='bell'
         item_url='/usernotification/list'
         item_all='All notifications'|i18n( 'design/admin/usernotification' )
         item_empty='No new notifications'|i18n( 'design/admin/usernotification' )
         item_dismiss='Dismiss'|i18n( 'design/admin/usernotification' )
         item_feed=concat( 'ezjscore/call/usernotification::notices::8'|ezurl( 'no' ), '?ContentType=json' )}
{/if}
