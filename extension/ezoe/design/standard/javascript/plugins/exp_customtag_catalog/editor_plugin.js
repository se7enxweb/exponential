/**
 * The custom tag catalog for the Online Editor on TinyMCE 3 (ezoe.ini [EditorSettings] CustomTagCatalog=enabled).
 *
 * Insert custom tag (the custom button, mceCustom) opens the shared catalog of javascript/customtags/
 * exp-customtag-catalog.js: search, families, favorites, recently used, live preview, and a form with a typed widget
 * per attribute. Editing a custom tag (the button on a tag, the path, a double click) reopens its form with the stored
 * values. CustomTagSlashInsert=enabled: / at the start of an empty paragraph opens the catalog. Produces the markup of
 * eZOEXMLInput::inputTagXML(), so the input parser stores it unchanged. sub and sup keep their own dialog, and the
 * theme's dialog is used whenever the catalog cannot be loaded.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-editors.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
( function()
{
    var NATIVE = { sub: true, sup: true };
    var assets = window.expCustomTagCatalogAssets = window.expCustomTagCatalogAssets || {};

    function loadAsset( url, isScript )
    {
        if ( assets[url] )
            return assets[url];
        assets[url] = new Promise( function( resolve, reject )
        {
            var node = document.createElement( isScript ? 'script' : 'link' );
            if ( isScript )
                node.src = url;
            else
            {
                node.rel = 'stylesheet';
                node.href = url;
            }
            node.onload = function() { resolve(); };
            node.onerror = function() { delete assets[url]; reject( new Error( 'Could not load ' + url ) ); };
            document.getElementsByTagName( 'head' )[0].appendChild( node );
        });
        return assets[url];
    }

    function isCustomTag( n )
    {
        return n && n.nodeType === 1 && n.getAttribute( 'type' ) === 'custom';
    }

    function tagName( n )
    {
        if ( n.nodeName === 'U' )
            return 'underline';
        var classes = ( n.getAttribute( 'class' ) || '' ).split( /\s+/ );
        for ( var i = 0; i < classes.length; i++ )
        {
            if ( classes[i] && !/^(ezoeItem|ezoeAlign|mceItem|webkit-|Apple-|mceVisualAid)/.test( classes[i] ) )
                return classes[i];
        }
        return '';
    }

    tinymce.create( 'tinymce.plugins.exp_customtag_catalog',
    {
        init: function( ed, url )
        {
            var t = this;
            t.ed = ed;
            t.client = null;

            ed.addCommand( 'mceCustom', function( ui, v )
            {
                t.open( ui, v );
            });

            ed.onKeyDown.add( function( ed, e )
            {
                var s = t.settings();
                if ( !s || !s.slash_insert || e.ctrlKey || e.metaKey || e.altKey || ( e.key !== '/' && e.charCode !== 47 ) || !ed.selection.isCollapsed() )
                    return;
                var block = ed.dom.getParent( ed.selection.getNode(), 'p,li,td,th,h1,h2,h3,h4,h5,h6' );
                if ( !block || block.nodeName !== 'P' || ( block.textContent || '' ).replace( /[\s\u00a0\u200b\ufeff]+/g, '' ) !== '' )
                    return;
                tinymce.dom.Event.cancel( e );
                t.open( false, '' );
            });

            ed.onDblClick.add( function( ed, e )
            {
                var n = ed.dom.getParent( e.target, isCustomTag );
                if ( n && t.settings() && !NATIVE[ tagName( n ) ] )
                {
                    tinymce.dom.Event.cancel( e );
                    ed.selection.select( n );
                    t.open( false, tagName( n ) );
                }
            });
        },

        settings: function()
        {
            var s = this.ed.getParam( 'ez_customtag_catalog', null );
            return s && s.enabled && s.script && window.Promise && window.fetch ? s : null;
        },

        load: function()
        {
            var t = this, s = t.settings();
            if ( t.client )
                return Promise.resolve( t.client );
            return Promise.all( [ loadAsset( s.stylesheet, false ), loadAsset( s.script, true ) ] ).then( function()
            {
                var el = t.ed.getElement();
                t.client = t.client || window.ExpCustomTagCatalog.create( {
                    ezjscoreUrl: s.ezjscore_url,
                    formToken: t.ed.getParam( 'ez_form_token', '' ),
                    classAttribute: el ? el.getAttribute( 'data-exp-customtag-field' ) || '' : '',
                    previewStylesheet: s.preview_stylesheet,
                    language: t.ed.getParam( 'language', '' ) || document.documentElement.lang
                });
                return t.client;
            });
        },

        // the theme's own dialog: sub and sup, and whenever the catalog is not there
        fallback: function( ui, v )
        {
            var theme = this.ed.theme;
            if ( theme && theme._mceCustom )
                theme._mceCustom( ui, v );
        },

        open: function( ui, v )
        {
            var t = this, ed = t.ed;
            var target = ed.dom.getParent( ed.selection.getNode(), isCustomTag );
            if ( target && NATIVE[ tagName( target ) ] )
                target = null;
            if ( !t.settings() || NATIVE[ v ] )
                return t.fallback( ui, v );

            var bookmark = ed.selection.getBookmark();
            var restore = function()
            {
                ed.focus();
                ed.selection.moveToBookmark( bookmark );
            };

            t.load().then( function( client )
            {
                var C = window.ExpCustomTagCatalog;
                if ( target )
                {
                    client.edit( {
                        name: tagName( target ),
                        inline: target.nodeName !== 'DIV',
                        values: C.parseCustomAttributes( target.getAttribute( 'customattributes' ) ),
                        text: target.textContent || '',
                        onCancel: restore,
                        onSubmit: function( tag, values )
                        {
                            restore();
                            var serialized = C.serializeCustomAttributes( values );
                            ed.dom.setAttrib( target, 'customattributes', serialized || null );
                            ed.undoManager.add();
                            ed.nodeChanged();
                        }
                    });
                    return;
                }
                var parentEl = ed.dom.getParent( ed.selection.getNode(), isCustomTag );
                client.insert( {
                    parent: parentEl ? tagName( parentEl ) : null,
                    inlineOnly: !!parentEl && parentEl.nodeName !== 'DIV',
                    text: ed.selection.isCollapsed() ? '' : ed.selection.getContent( { format: 'text' } ),
                    onCancel: restore,
                    onSubmit: function( tag, values )
                    {
                        restore();
                        var content = ed.selection.isCollapsed() ? '' : ed.selection.getContent();
                        ed.execCommand( 'mceInsertContent', false, t.html( tag, values, content ) );
                        ed.undoManager.add();
                        ed.nodeChanged();
                    }
                });
            })[ 'catch' ]( function()
            {
                t.fallback( ui, v );
            });
        },

        // the markup of eZOEXMLInput::inputTagXML() for a custom tag; every name and value is escaped
        html: function( tag, values, content )
        {
            var C = window.ExpCustomTagCatalog, esc = C.escapeHtml, serialized = C.serializeCustomAttributes( values );
            var attrs = ' type="custom"' + ( serialized ? ' customattributes="' + esc( serialized ) + '"' : '' );
            if ( tag.inline === 'image' )
                return '<img src="' + esc( tag.image ) + '" class="ezoeItemCustomTag ' + esc( tag.name ) + '"' + attrs + ' width="22" height="22" />';
            if ( tag.inline )
            {
                var element = tag.name === 'underline' ? 'u' : 'span';
                return '<' + element + ' class="ezoeItemCustomTag ' + esc( tag.name ) + '"' + attrs + '>' + ( content || esc( tag.label || tag.name ) ) + '</' + element + '>';
            }
            return '<div class="ezoeItemCustomTag ' + esc( tag.name ) + '"' + attrs + '>' +
                   ( content && /^\s*<(p|h[1-6]|ul|ol|table|pre|div)\b/i.test( content ) ? content : '<p>' + ( content || esc( tag.name ) ) + '</p>' ) +
                   '</div>';
        },

        getInfo: function()
        {
            return {
                longname: 'Exponential custom tag catalog',
                author: 'Exponential Foundation and 7x',
                authorurl: 'https://exponential.earth',
                version: '1.0.0'
            };
        }
    });

    tinymce.PluginManager.add( 'exp_customtag_catalog', tinymce.plugins.exp_customtag_catalog );
})();
