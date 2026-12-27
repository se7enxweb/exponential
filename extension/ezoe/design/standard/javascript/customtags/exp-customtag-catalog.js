/**
 * Exponential custom tag catalog for the editors: window.ExpCustomTagCatalog
 *
 * One dialog shared by every editor engine (Online Editor TinyMCE 3 and TinyMCE 8, exp_oe_tiptap): a searchable
 * catalog of the custom tags a field offers (families, favorites, recently used, live preview), and the attribute
 * form of a tag with a typed widget per attribute (text, textarea, number, url, color token, node and image with a
 * picker and preview, select with translated option labels, boolean, date, html), reopened with the stored values
 * when an existing tag is edited. The tags come from the server (ezjscore expcustomtag::catalog), so labels, help
 * and option labels are translated there.
 *
 *   var client = ExpCustomTagCatalog.create( { ezjscoreUrl, formToken, classAttribute, language } );
 *   client.insert( { parent: 'collapsible_section' | null, inlineOnly: false, query: '', onSubmit( tag, values ) } );
 *   client.edit( { name: 'callout', values: { variant: 'info' }, onSubmit( tag, values ) } );
 *   ExpCustomTagCatalog.parseCustomAttributes( 'a|1attribute_separationb|2' ), .serializeCustomAttributes( obj )
 *
 * No innerHTML anywhere: every name, label and value reaches the page through textContent, attributes or
 * properties; the preview is server-rendered HTML shown in a sandboxed frame without scripts.
 * Vanilla JavaScript, no framework. Guide: doc/eng-us/features/6.0/custom-tag-editors.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
( function ( window, document ) {
    'use strict';

    if ( window.ExpCustomTagCatalog )
        return;

    var VERSION = '1.0.0';
    var ATTRIBUTE_SEPARATOR = 'attribute_separation';
    var STORE_KEY = 'expCustomTagCatalog';
    var RECENT_LIMIT = 8;
    var PREVIEW_DELAY = 350;

    // English source texts; the server sends them translated (catalog.texts), German is built in as a fallback
    var TEXTS = {
        title: 'Insert custom tag',
        editTitle: 'Edit custom tag: %s',
        search: 'Search custom tags',
        searchPlaceholder: 'Search by name, description or family',
        all: 'All',
        favorites: 'Favorites',
        recent: 'Recently used',
        families: 'Families',
        noResults: 'No custom tag matches.',
        noneHere: 'No custom tag may be placed here.',
        favorite: 'Add to favorites',
        unfavorite: 'Remove from favorites',
        preview: 'Preview',
        previewEmpty: 'Choose a custom tag to see its preview.',
        previewFailed: 'The preview could not be loaded.',
        back: 'Back to the catalog',
        insert: 'Insert',
        update: 'Update',
        cancel: 'Cancel',
        close: 'Close',
        required: 'required',
        noAttributes: 'This tag has no attributes.',
        fillIn: 'Please fill in this field.',
        tooShort: 'At least %s characters.',
        tooLong: 'At most %s characters.',
        notNumber: 'Please enter a number.',
        tooSmall: 'At least %s.',
        tooLarge: 'At most %s.',
        badUrl: 'Please enter an address starting with %s, or a relative address.',
        badDate: 'Please enter a date.',
        nodeSearch: 'Search content by name',
        nodeNone: 'No content chosen.',
        nodeClear: 'Remove',
        nodeChoose: 'Choose',
        nodeNotFound: 'No content found.',
        nodeId: 'Node ID',
        selectNone: '(none)',
        inline: 'Inline',
        block: 'Block',
        loading: 'Loading…',
        loadFailed: 'The custom tags could not be loaded.',
        trustedHelp: 'Raw HTML, stored only for users with the custom tag trusted policy.',
        count: '%s custom tags'
    };

    var GERMAN = {
        title: 'Custom Tag einfügen',
        editTitle: 'Custom Tag bearbeiten: %s',
        search: 'Custom Tags suchen',
        searchPlaceholder: 'Nach Name, Beschreibung oder Familie suchen',
        all: 'Alle',
        favorites: 'Favoriten',
        recent: 'Zuletzt verwendet',
        families: 'Familien',
        noResults: 'Kein Custom Tag passt.',
        noneHere: 'Hier darf kein Custom Tag stehen.',
        favorite: 'Zu den Favoriten',
        unfavorite: 'Aus den Favoriten entfernen',
        preview: 'Vorschau',
        previewEmpty: 'Wählen Sie ein Custom Tag, um seine Vorschau zu sehen.',
        previewFailed: 'Die Vorschau konnte nicht geladen werden.',
        back: 'Zurück zum Katalog',
        insert: 'Einfügen',
        update: 'Übernehmen',
        cancel: 'Abbrechen',
        close: 'Schließen',
        required: 'Pflichtfeld',
        noAttributes: 'Dieses Tag hat keine Attribute.',
        fillIn: 'Bitte füllen Sie dieses Feld aus.',
        tooShort: 'Mindestens %s Zeichen.',
        tooLong: 'Höchstens %s Zeichen.',
        notNumber: 'Bitte geben Sie eine Zahl ein.',
        tooSmall: 'Mindestens %s.',
        tooLarge: 'Höchstens %s.',
        badUrl: 'Bitte geben Sie eine Adresse mit %s oder eine relative Adresse ein.',
        badDate: 'Bitte geben Sie ein Datum ein.',
        nodeSearch: 'Inhalte nach Namen suchen',
        nodeNone: 'Kein Inhalt gewählt.',
        nodeClear: 'Entfernen',
        nodeChoose: 'Wählen',
        nodeNotFound: 'Keine Inhalte gefunden.',
        nodeId: 'Knoten-ID',
        selectNone: '(keine Auswahl)',
        inline: 'Im Text',
        block: 'Block',
        loading: 'Wird geladen …',
        loadFailed: 'Die Custom Tags konnten nicht geladen werden.',
        trustedHelp: 'Reines HTML, gespeichert nur für Benutzer mit der Richtlinie customtag/trusted.',
        count: '%s Custom Tags'
    };

    // ------------------------------------------------------------------ helpers

    function el( name, attributes, children ) {
        var node = document.createElement( name );
        Object.keys( attributes || {} ).forEach( function ( key ) {
            var value = attributes[key];
            if ( value === null || value === undefined || value === false )
                return;
            if ( key === 'text' )
                node.textContent = String( value );
            else if ( key === 'className' )
                node.className = value;
            else if ( key.indexOf( 'on' ) === 0 && typeof value === 'function' )
                node.addEventListener( key.slice( 2 ), value );
            else
                node.setAttribute( key, value === true ? '' : String( value ) );
        } );
        ( children || [] ).forEach( function ( child ) {
            if ( child !== null && child !== undefined && child !== false )
                node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
        } );
        return node;
    }

    function format( text, value ) {
        return String( text ).replace( '%s', String( value ) );
    }

    function escapeHtml( value ) {
        return String( value === undefined || value === null ? '' : value )
            .replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /'/g, '&#39;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
    }

    function parseCustomAttributes( value ) {
        var result = {};
        String( value || '' ).split( ATTRIBUTE_SEPARATOR ).forEach( function ( part ) {
            var pos = part.indexOf( '|' );
            if ( pos > 0 )
                result[ part.slice( 0, pos ) ] = part.slice( pos + 1 );
        } );
        return result;
    }

    function serializeCustomAttributes( values ) {
        return Object.keys( values || {} ).filter( function ( key ) {
            return /^[A-Za-z][A-Za-z0-9_\-]*$/.test( key ) && values[key] !== null && values[key] !== undefined && values[key] !== '';
        } ).map( function ( key ) {
            // the separators of the format cannot be stored inside a value
            return key + '|' + String( values[key] ).split( ATTRIBUTE_SEPARATOR ).join( '' );
        } ).join( ATTRIBUTE_SEPARATOR );
    }

    function safeImageUrl( url ) {
        url = String( url || '' );
        return /^(https?:\/\/|\/(?!\/))/i.test( url ) ? url : '';
    }

    function store() {
        try {
            var data = JSON.parse( window.localStorage.getItem( STORE_KEY ) || '{}' );
            return { favorites: Array.isArray( data.favorites ) ? data.favorites : [], recent: Array.isArray( data.recent ) ? data.recent : [] };
        } catch ( e ) {
            return { favorites: [], recent: [] };
        }
    }

    function saveStore( data ) {
        try {
            window.localStorage.setItem( STORE_KEY, JSON.stringify( data ) );
        } catch ( e ) { /* private mode: favorites last for the page only */ }
    }

    var memoryStore = null;
    function state() {
        if ( !memoryStore )
            memoryStore = store();
        return memoryStore;
    }

    function toggleFavorite( name ) {
        var data = state(), pos = data.favorites.indexOf( name );
        if ( pos === -1 )
            data.favorites.push( name );
        else
            data.favorites.splice( pos, 1 );
        saveStore( data );
        return pos === -1;
    }

    function rememberUse( name ) {
        var data = state();
        data.recent = [ name ].concat( data.recent.filter( function ( n ) { return n !== name; } ) ).slice( 0, RECENT_LIMIT );
        saveStore( data );
    }

    function normalizeText( text ) {
        text = String( text || '' ).toLowerCase();
        return text.normalize ? text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ) : text;
    }

    // ------------------------------------------------------------------ nesting

    /**
     * Whether tag may be placed inside the custom tag parent (its Contains= and AllowedChildren[]), and whether an
     * inline-only place (inside text) accepts it.
     */
    function allowedIn( tag, parent, inlineOnly ) {
        if ( inlineOnly && !tag.inline )
            return false;
        if ( !parent )
            return true;
        var contains = parent.contains || 'any';
        if ( contains === 'none' || contains === 'text' )
            return false;
        if ( contains === 'inline' && !tag.inline )
            return false;
        if ( parent.allowed_children && parent.allowed_children.length )
            return parent.allowed_children.indexOf( tag.name ) !== -1;
        return true;
    }

    // ------------------------------------------------------------------ validation (the server validates again)

    function validateValue( attribute, value, texts ) {
        value = String( value === undefined || value === null ? '' : value ).trim();
        if ( value === '' )
            return attribute.required && !attribute.hidden && attribute.type !== 'boolean' ? texts.fillIn : null;
        var min = attribute.min, max = attribute.max;
        switch ( attribute.type ) {
            case 'number':
                if ( !/^-?\d+(\.\d+)?$/.test( value ) )
                    return texts.notNumber;
                if ( min !== null && min !== undefined && min !== '' && parseFloat( value ) < parseFloat( min ) )
                    return format( texts.tooSmall, min );
                if ( max !== null && max !== undefined && max !== '' && parseFloat( value ) > parseFloat( max ) )
                    return format( texts.tooLarge, max );
                return null;
            case 'text':
            case 'textarea':
                if ( min && value.length < parseInt( min, 10 ) )
                    return format( texts.tooShort, min );
                if ( max && value.length > parseInt( max, 10 ) )
                    return format( texts.tooLong, max );
                return null;
            case 'url':
                var schemes = attribute.schemes && attribute.schemes.length ? attribute.schemes : [ 'https', 'http', 'mailto', 'tel' ];
                var m = /^([a-z][a-z0-9+.\-]*):/i.exec( value );
                if ( m ? schemes.indexOf( m[1].toLowerCase() ) === -1 : /^\/\/|[\x00-\x1f]/.test( value ) )
                    return format( texts.badUrl, schemes.join( ', ' ) );
                return null;
            case 'date':
                if ( !/^\d{4}-\d{2}-\d{2}$/.test( value ) )
                    return texts.badDate;
                if ( min && value < min )
                    return format( texts.tooSmall, min );
                if ( max && value > max )
                    return format( texts.tooLarge, max );
                return null;
            case 'node':
            case 'image':
                return /^[1-9]\d*$/.test( value ) ? null : texts.notNumber;
        }
        return null;
    }

    // ------------------------------------------------------------------ client

    function Client( options ) {
        // previewStylesheet: the address of exp-customtag-preview.css (the frame's base look)
        this.options = Object.assign( { ezjscoreUrl: '/ezjscore/', formToken: '', classAttribute: '', previewStylesheet: '', language: document.documentElement.lang || '' }, options || {} );
        this.catalog = null;
        this.loading = null;
        var german = /^(de|ger)/i.test( this.options.language );
        this.texts = Object.assign( {}, TEXTS, german ? GERMAN : {}, this.options.texts || {} );
    }

    Client.prototype.call = function ( functionArguments, params ) {
        var body = new URLSearchParams( params || {} );
        body.append( 'ezjscServer_function_arguments', functionArguments );
        body.append( 'ezxform_token', this.options.formToken || '' );
        var url = String( this.options.ezjscoreUrl || '/ezjscore/' ).replace( /\/?$/, '/' ) + 'call';
        return fetch( url, {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        } ).then( function ( response ) {
            if ( !response.ok )
                throw new Error( 'HTTP ' + response.status );
            return response.json();
        } ).then( function ( data ) {
            if ( data.error_text )
                throw new Error( data.error_text );
            return data.content;
        } );
    };

    Client.prototype.fieldArguments = function () {
        var parts = String( this.options.classAttribute || '' ).split( '/' );
        return parts.length === 2 && /^[a-z0-9_]+$/i.test( parts[0] ) && /^[a-z0-9_]+$/i.test( parts[1] ) ? '::' + parts[0] + '::' + parts[1] : '';
    };

    /** The catalog of the field, loaded once. */
    Client.prototype.load = function () {
        var self = this;
        if ( this.catalog )
            return Promise.resolve( this.catalog );
        if ( !this.loading ) {
            this.loading = this.call( 'expcustomtag::catalog' + this.fieldArguments() ).then( function ( catalog ) {
                catalog.tags = Array.isArray( catalog.tags ) ? catalog.tags : [];
                if ( catalog.texts )
                    Object.assign( self.texts, catalog.texts );
                self.catalog = catalog;
                return catalog;
            }, function ( error ) {
                self.loading = null;
                throw error;
            } );
        }
        return this.loading;
    };

    /** The tag of that name, or the library tag an old id (Aliases[]) stands for */
    Client.prototype.tag = function ( name ) {
        if ( !this.catalog )
            return null;
        var find = function ( tags, n ) { return tags.filter( function ( t ) { return t.name === n; } )[0] || null; };
        var aliases = this.catalog.aliases || {};
        return find( this.catalog.tags, name ) ||
               ( Object.prototype.hasOwnProperty.call( aliases, name ) ? find( this.catalog.tags, aliases[name] ) : null );
    };

    /** Stored values with the attribute names of the tag (AttributeAliases[]: a value under the new name wins) */
    function mapAttributeAliases( tag, values ) {
        var aliases = tag.attribute_aliases || {}, result = {};
        Object.keys( values || {} ).forEach( function ( name ) {
            if ( Object.prototype.hasOwnProperty.call( aliases, name ) ) {
                if ( !Object.prototype.hasOwnProperty.call( values, aliases[name] ) )
                    result[aliases[name]] = values[name];
            } else {
                result[name] = values[name];
            }
        } );
        return result;
    }

    Client.prototype.preview = function ( name, values, text ) {
        return this.call( 'expcustomtag::preview' + this.fieldArguments(), { tag: name, values: JSON.stringify( values || {} ), text: text || '' } );
    };

    Client.prototype.findNodes = function ( query, images ) {
        if ( /^\s*\d+\s*$/.test( query ) )
            return this.call( 'expcustomtag::node::' + parseInt( query, 10 ) );
        return this.call( 'expcustomtag::nodes' + ( images ? '::images' : '' ), { query: query } );
    };

    /** Opens the catalog; the chosen tag's form follows (a tag without visible attributes is inserted at once). */
    Client.prototype.insert = function ( request ) {
        var self = this;
        request = request || {};
        var dialog = new Dialog( this );
        dialog.showLoading();
        this.load().then( function () {
            var parent = request.parent ? self.tag( request.parent ) : null;
            dialog.showCatalog( {
                parent: parent,
                inlineOnly: !!request.inlineOnly,
                query: request.query || '',
                text: request.text || '',
                onSubmit: request.onSubmit,
                onCancel: request.onCancel
            } );
        }, function ( error ) {
            dialog.showError( self.texts.loadFailed + ' ' + error.message );
        } );
        return dialog;
    };

    /** Opens the form of a stored tag with its values. */
    Client.prototype.edit = function ( request ) {
        var self = this;
        var dialog = new Dialog( this );
        dialog.showLoading();
        this.load().then( function () {
            var tag = self.tag( request.name );
            if ( !tag ) {
                // a tag no longer offered here: its stored values stay editable as text
                tag = { name: request.name, label: request.name, description: '', family: 'general', inline: !!request.inline, attributes: Object.keys( request.values || {} ).map( function ( name ) {
                    return { name: name, type: 'text', label: name, required: false, 'default': '', options: [] };
                } ) };
            }
            dialog.showForm( tag, { values: mapAttributeAliases( tag, request.values || {} ), edit: true, text: request.text || '', onSubmit: request.onSubmit, onCancel: request.onCancel } );
        }, function ( error ) {
            dialog.showError( self.texts.loadFailed + ' ' + error.message );
        } );
        return dialog;
    };

    // ------------------------------------------------------------------ dialog

    function Dialog( client ) {
        var self = this;
        this.client = client;
        this.texts = client.texts;
        this.previewTimer = null;
        this.previewSeq = 0;
        this.titleId = 'exp-cte-title-' + Math.random().toString( 36 ).slice( 2 );
        this.title = el( 'h2', { id: this.titleId, className: 'exp-cte__title', text: this.texts.title } );
        this.body = el( 'div', { className: 'exp-cte__body' } );
        this.node = el( 'dialog', { className: 'exp-cte', 'aria-labelledby': this.titleId }, [
            el( 'div', { className: 'exp-cte__head' }, [
                this.title,
                el( 'button', { type: 'button', className: 'exp-cte__close', 'aria-label': this.texts.close, title: this.texts.close, onclick: function () { self.cancel(); } }, [ '×' ] )
            ] ),
            this.body
        ] );
        this.node.addEventListener( 'cancel', function ( e ) {
            e.preventDefault();
            self.cancel();
        } );
        // the admin4 theme (data-a4-theme) and color scheme follow the page
        var theme = document.documentElement.getAttribute( 'data-a4-theme' );
        if ( theme )
            this.node.setAttribute( 'data-theme', theme );
        document.body.appendChild( this.node );
        if ( typeof this.node.showModal === 'function' )
            this.node.showModal();
        else
            this.node.setAttribute( 'open', '' );
    }

    Dialog.prototype.close = function () {
        clearTimeout( this.previewTimer );
        if ( this.node.open && typeof this.node.close === 'function' )
            this.node.close();
        if ( this.node.parentNode )
            this.node.parentNode.removeChild( this.node );
    };

    Dialog.prototype.cancel = function () {
        var onCancel = this.request && this.request.onCancel;
        this.close();
        if ( onCancel )
            onCancel();
    };

    Dialog.prototype.clear = function () {
        while ( this.body.firstChild )
            this.body.removeChild( this.body.firstChild );
    };

    Dialog.prototype.showLoading = function () {
        this.clear();
        this.body.appendChild( el( 'p', { className: 'exp-cte__status', role: 'status', text: this.texts.loading } ) );
    };

    Dialog.prototype.showError = function ( message ) {
        this.clear();
        this.body.appendChild( el( 'p', { className: 'exp-cte__error', role: 'alert', text: message } ) );
    };

    // ---- catalog view

    Dialog.prototype.showCatalog = function ( request ) {
        var self = this, texts = this.texts, catalog = this.client.catalog;
        this.request = request;
        this.title.textContent = texts.title;
        this.clear();

        var candidates = catalog.tags.filter( function ( tag ) {
            return !tag.hidden && allowedIn( tag, request.parent, request.inlineOnly );
        } );
        var filter = { family: '', query: request.query || '' };
        var active = 0, shown = [];

        var search = el( 'input', { type: 'search', className: 'exp-cte__search', 'aria-label': texts.search, placeholder: texts.searchPlaceholder,
                                    autocomplete: 'off', spellcheck: 'false', 'aria-controls': this.titleId + '-list' } );
        search.value = filter.query;
        var count = el( 'p', { className: 'exp-cte__count', 'aria-live': 'polite' } );
        var list = el( 'ul', { className: 'exp-cte__list', id: this.titleId + '-list', role: 'listbox', 'aria-label': texts.title } );
        var families = el( 'div', { className: 'exp-cte__families', role: 'toolbar', 'aria-label': texts.families } );
        var preview = this.previewPane();

        var familyButton = function ( id, label ) {
            return el( 'button', { type: 'button', className: 'exp-cte__family', 'data-family': id, 'aria-pressed': filter.family === id ? 'true' : 'false',
                onclick: function () {
                    filter.family = id;
                    Array.prototype.forEach.call( families.children, function ( b ) {
                        b.setAttribute( 'aria-pressed', b.getAttribute( 'data-family' ) === id ? 'true' : 'false' );
                    } );
                    active = 0;
                    render();
                } }, [ label ] );
        };
        families.appendChild( familyButton( '', texts.all ) );
        families.appendChild( familyButton( '@favorites', texts.favorites ) );
        families.appendChild( familyButton( '@recent', texts.recent ) );
        ( catalog.families || [] ).forEach( function ( family ) {
            if ( candidates.some( function ( t ) { return t.family === family.id; } ) )
                families.appendChild( familyButton( family.id, family.label ) );
        } );

        var matches = function ( tag ) {
            var data = state();
            if ( filter.family === '@favorites' && data.favorites.indexOf( tag.name ) === -1 )
                return false;
            if ( filter.family === '@recent' && data.recent.indexOf( tag.name ) === -1 )
                return false;
            if ( filter.family && filter.family.charAt( 0 ) !== '@' && tag.family !== filter.family )
                return false;
            var words = normalizeText( filter.query ).split( /\s+/ ).filter( Boolean );
            if ( !words.length )
                return true;
            var haystack = normalizeText( [ tag.label, tag.name, tag.description, tag.family ].join( ' ' ) );
            return words.every( function ( w ) { return haystack.indexOf( w ) !== -1; } );
        };

        var choose = function ( tag ) {
            var visible = tag.attributes.filter( function ( a ) { return !a.hidden; } );
            if ( !visible.length ) {
                self.submit( tag, self.defaults( tag, {} ) );
                return;
            }
            self.showForm( tag, { values: {}, edit: false, text: request.text, onSubmit: request.onSubmit, onCancel: request.onCancel, back: request } );
        };

        var setActive = function ( index ) {
            if ( !shown.length )
                return;
            active = ( index + shown.length ) % shown.length;
            Array.prototype.forEach.call( list.children, function ( item, i ) {
                item.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
                if ( i === active ) {
                    search.setAttribute( 'aria-activedescendant', item.id );
                    if ( item.scrollIntoView )
                        item.scrollIntoView( { block: 'nearest' } );
                }
            } );
            self.schedulePreview( shown[active], self.defaults( shown[active], {} ), request.text );
        };

        var render = function () {
            var data = state();
            shown = candidates.filter( matches );
            if ( filter.family === '@recent' )
                shown.sort( function ( a, b ) { return data.recent.indexOf( a.name ) - data.recent.indexOf( b.name ); } );
            while ( list.firstChild )
                list.removeChild( list.firstChild );
            count.textContent = format( texts.count, shown.length );
            if ( !candidates.length ) {
                list.appendChild( el( 'li', { className: 'exp-cte__empty', role: 'presentation', text: texts.noneHere } ) );
                return;
            }
            if ( !shown.length ) {
                list.appendChild( el( 'li', { className: 'exp-cte__empty', role: 'presentation', text: texts.noResults } ) );
                self.showPreviewMessage( texts.previewEmpty );
                return;
            }
            shown.forEach( function ( tag, index ) {
                var isFavorite = data.favorites.indexOf( tag.name ) !== -1;
                var star = el( 'button', { type: 'button', className: 'exp-cte__star', 'aria-pressed': isFavorite ? 'true' : 'false',
                    'aria-label': isFavorite ? texts.unfavorite : texts.favorite, title: isFavorite ? texts.unfavorite : texts.favorite, tabindex: '-1',
                    onclick: function ( e ) {
                        e.stopPropagation();
                        var on = toggleFavorite( tag.name );
                        star.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
                        star.setAttribute( 'aria-label', on ? texts.unfavorite : texts.favorite );
                        star.title = on ? texts.unfavorite : texts.favorite;
                        if ( filter.family === '@favorites' )
                            render();
                    } }, [ isFavorite ? '★' : '☆' ] );
                var item = el( 'li', { id: self.titleId + '-o' + index, role: 'option', className: 'exp-cte__item', 'aria-selected': 'false', 'data-tag': tag.name,
                    onclick: function () { choose( tag ); },
                    onmousemove: function () { if ( active !== index ) setActive( index ); } }, [
                    self.icon( tag ),
                    el( 'span', { className: 'exp-cte__item-text' }, [
                        el( 'span', { className: 'exp-cte__item-label', text: tag.label } ),
                        tag.description ? el( 'span', { className: 'exp-cte__item-description', text: tag.description } ) : null
                    ] ),
                    el( 'span', { className: 'exp-cte__badge', text: tag.inline ? texts.inline : texts.block } ),
                    star
                ] );
                list.appendChild( item );
            } );
            setActive( Math.min( active, shown.length - 1 ) );
        };

        search.addEventListener( 'input', function () {
            filter.query = search.value;
            active = 0;
            render();
        } );
        search.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'ArrowDown' ) { setActive( active + 1 ); e.preventDefault(); }
            else if ( e.key === 'ArrowUp' ) { setActive( active - 1 ); e.preventDefault(); }
            else if ( e.key === 'Enter' ) {
                e.preventDefault();
                if ( shown[active] )
                    choose( shown[active] );
            }
        } );

        this.body.appendChild( el( 'div', { className: 'exp-cte__catalog' }, [
            el( 'div', { className: 'exp-cte__browse' }, [ search, families, count, list ] ),
            preview
        ] ) );
        render();
        search.focus();
    };

    Dialog.prototype.icon = function ( tag ) {
        // no data-icon attribute here: the admin designs draw any element that has one with their icon font
        var icon = el( 'span', { className: 'exp-cte__icon', 'aria-hidden': 'true' } );
        var src = safeImageUrl( tag.image );
        var base = safeImageUrl( this.client.catalog.icon_base );
        if ( src ) {
            var img = el( 'img', { alt: '' } );
            img.src = src;
            icon.appendChild( img );
        } else if ( base && /^[a-z0-9-]+$/.test( tag.icon || '' ) ) {
            var glyph = el( 'span', { className: 'exp-cte__glyph' } );
            glyph.style.setProperty( '--exp-cte-glyph', 'url("' + encodeURI( base + tag.icon ) + '.svg")' );
            icon.appendChild( glyph );
        }
        return icon;
    };

    // ---- preview

    Dialog.prototype.previewPane = function () {
        this.previewFrame = el( 'iframe', { className: 'exp-cte__frame', title: this.texts.preview, sandbox: '', referrerpolicy: 'no-referrer', loading: 'lazy' } );
        this.previewMessage = el( 'p', { className: 'exp-cte__preview-message', 'aria-live': 'polite', text: this.texts.previewEmpty } );
        return el( 'section', { className: 'exp-cte__preview', 'aria-label': this.texts.preview }, [
            el( 'h3', { className: 'exp-cte__preview-title', text: this.texts.preview } ),
            this.previewMessage,
            this.previewFrame
        ] );
    };

    Dialog.prototype.showPreviewMessage = function ( message ) {
        if ( this.previewMessage ) {
            this.previewMessage.textContent = message;
            this.previewMessage.hidden = false;
        }
    };

    Dialog.prototype.schedulePreview = function ( tag, values, text ) {
        var self = this;
        clearTimeout( this.previewTimer );
        this.previewTimer = setTimeout( function () { self.loadPreview( tag, values, text ); }, PREVIEW_DELAY );
    };

    Dialog.prototype.loadPreview = function ( tag, values, text ) {
        var self = this, seq = ++this.previewSeq;
        if ( !this.previewFrame || !tag )
            return;
        this.client.preview( tag.name, values, text ).then( function ( result ) {
            if ( seq !== self.previewSeq )
                return;
            if ( result.error ) {
                self.showPreviewMessage( result.error );
                return;
            }
            self.previewMessage.hidden = true;
            self.previewFrame.srcdoc = self.previewDocument( result );
            if ( self.onServerErrors )
                self.onServerErrors( result.errors || {} );
        }, function () {
            if ( seq === self.previewSeq )
                self.showPreviewMessage( self.texts.previewFailed );
        } );
    };

    // the frame's document: the server-rendered tag with the shared tag style sheets; the frame has no scripts
    Dialog.prototype.previewDocument = function ( result ) {
        var dark = document.documentElement.getAttribute( 'data-a4-theme' ) === 'dark' ||
                   ( !document.documentElement.getAttribute( 'data-a4-theme' ) && window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches );
        var sheets = ( result.stylesheets || [] ).concat( this.client.options.previewStylesheet ? [ this.client.options.previewStylesheet ] : [] );
        var links = sheets.map( function ( href ) {
            href = safeImageUrl( href );
            return href ? '<link rel="stylesheet" href="' + escapeHtml( new URL( href, window.location.href ).href ) + '">' : '';
        } ).join( '' );
        return '<!DOCTYPE html><html lang="' + escapeHtml( document.documentElement.lang || 'en' ) + '"' + ( dark ? ' data-theme="dark"' : '' ) + '><head><meta charset="utf-8">' +
               '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src *; img-src * data:; font-src *">' +
               '<meta name="color-scheme" content="' + ( dark ? 'dark' : 'light' ) + '">' + links +
               '</head><body class="exp-cte-preview">' +
               String( result.html || '' ) + '</body></html>';
    };

    // ---- form view

    Dialog.prototype.defaults = function ( tag, values ) {
        var result = {};
        tag.attributes.forEach( function ( attribute ) {
            var value = Object.prototype.hasOwnProperty.call( values, attribute.name ) ? values[attribute.name] : attribute['default'];
            if ( value !== undefined && value !== null && value !== '' )
                result[attribute.name] = String( value );
        } );
        return result;
    };

    Dialog.prototype.showForm = function ( tag, request ) {
        var self = this, texts = this.texts;
        this.request = request;
        this.title.textContent = request.edit ? format( texts.editTitle, tag.label ) : tag.label;
        this.clear();

        var values = Object.assign( {}, request.values || {} );
        var widgets = [];
        var form = el( 'form', { className: 'exp-cte__form', novalidate: true } );

        var head = el( 'div', { className: 'exp-cte__form-head' }, [
            request.back ? el( 'button', { type: 'button', className: 'exp-cte__back', onclick: function () { self.showCatalog( request.back ); } }, [ '← ' + texts.back ] ) : null,
            tag.description ? el( 'p', { className: 'exp-cte__description', text: tag.description } ) : null
        ] );
        form.appendChild( head );

        var fields = el( 'div', { className: 'exp-cte__fields' } );
        var visible = tag.attributes.filter( function ( a ) { return !a.hidden; } );
        if ( !visible.length )
            fields.appendChild( el( 'p', { className: 'exp-cte__status', text: texts.noAttributes } ) );
        visible.forEach( function ( attribute, index ) {
            var widget = createWidget( self, attribute, values, 'exp-cte-' + self.titleId + '-' + index );
            widget.onChange = function () { self.schedulePreview( tag, collect(), request.text ); };
            widgets.push( widget );
            fields.appendChild( widget.node );
        } );

        var declared = {};
        tag.attributes.forEach( function ( attribute ) { declared[attribute.name] = true; } );
        var collect = function () {
            var result = {};
            // stored attributes the tag does not declare are kept as they are
            Object.keys( values ).forEach( function ( name ) {
                if ( !declared[name] && values[name] !== undefined && values[name] !== null && values[name] !== '' )
                    result[name] = String( values[name] );
            } );
            // hidden attributes keep their stored value or default
            tag.attributes.forEach( function ( attribute ) {
                if ( attribute.hidden ) {
                    var kept = Object.prototype.hasOwnProperty.call( values, attribute.name ) ? values[attribute.name] : attribute['default'];
                    if ( kept !== undefined && kept !== null && kept !== '' )
                        result[attribute.name] = String( kept );
                }
            } );
            widgets.forEach( function ( widget ) {
                var value = widget.get();
                if ( value !== null && value !== '' )
                    result[widget.attribute.name] = value;
            } );
            return result;
        };

        this.onServerErrors = function ( errors ) {
            widgets.forEach( function ( widget ) {
                if ( errors[widget.attribute.name] && widget.touched )
                    widget.setError( errors[widget.attribute.name] );
            } );
        };

        form.appendChild( el( 'div', { className: 'exp-cte__form-main' }, [ fields, this.previewPane() ] ) );
        var submitButton = el( 'button', { type: 'submit', className: 'exp-cte__button exp-cte__button--primary', text: request.edit ? texts.update : texts.insert } );
        form.appendChild( el( 'div', { className: 'exp-cte__actions' }, [
            el( 'button', { type: 'button', className: 'exp-cte__button', text: texts.cancel, onclick: function () { self.cancel(); } } ),
            submitButton
        ] ) );

        form.addEventListener( 'submit', function ( e ) {
            e.preventDefault();
            var first = null;
            widgets.forEach( function ( widget ) {
                widget.touched = true;
                var message = validateValue( widget.attribute, widget.get(), texts );
                widget.setError( message );
                if ( message && !first )
                    first = widget;
            } );
            if ( first ) {
                first.focus();
                return;
            }
            self.submit( tag, collect() );
        } );

        this.body.appendChild( form );
        this.schedulePreview( tag, collect(), request.text );
        if ( widgets.length )
            widgets[0].focus();
        else
            submitButton.focus();
    };

    Dialog.prototype.submit = function ( tag, values ) {
        var onSubmit = this.request && this.request.onSubmit;
        rememberUse( tag.name );
        this.close();
        if ( onSubmit )
            onSubmit( tag, values );
    };

    // ------------------------------------------------------------------ widgets

    function createWidget( dialog, attribute, values, id ) {
        var texts = dialog.texts;
        var stored = Object.prototype.hasOwnProperty.call( values, attribute.name ) ? String( values[attribute.name] ) : null;
        var initial = stored !== null ? stored : ( attribute['default'] !== undefined && attribute['default'] !== null ? String( attribute['default'] ) : '' );
        var helpId = id + '-help', errorId = id + '-error';
        var label = el( 'label', { className: 'exp-cte__label', 'for': id }, [
            attribute.label || attribute.name,
            attribute.required ? el( 'span', { className: 'exp-cte__required', title: texts.required, 'aria-hidden': 'true', text: ' *' } ) : null
        ] );
        var helpText = attribute.help || ( attribute.type === 'html' ? texts.trustedHelp : '' );
        var help = helpText ? el( 'p', { className: 'exp-cte__help', id: helpId, text: helpText } ) : null;
        var error = el( 'p', { className: 'exp-cte__field-error', id: errorId, hidden: true } );
        var widget = { attribute: attribute, touched: false, onChange: null };
        var control, describedBy = ( help ? helpId + ' ' : '' ) + errorId;
        var changed = function () {
            widget.touched = true;
            widget.setError( null );
            if ( widget.onChange )
                widget.onChange();
        };

        var common = function ( input ) {
            input.id = id;
            input.name = attribute.name;
            input.setAttribute( 'aria-describedby', describedBy );
            if ( attribute.required )
                input.setAttribute( 'aria-required', 'true' );
            if ( attribute.disabled )
                input.disabled = true;
            input.addEventListener( 'input', changed );
            input.addEventListener( 'change', changed );
            return input;
        };

        switch ( attribute.type ) {
            case 'textarea':
            case 'html':
                control = common( el( 'textarea', { className: 'exp-cte__input', rows: attribute.type === 'html' ? 6 : 3 } ) );
                if ( attribute.max ) control.maxLength = parseInt( attribute.max, 10 );
                control.value = initial;
                widget.get = function () { return control.value.trim(); };
                break;
            case 'number':
                control = common( el( 'input', { type: 'number', className: 'exp-cte__input exp-cte__input--short', step: 'any', inputmode: 'decimal' } ) );
                if ( attribute.min !== null && attribute.min !== undefined && attribute.min !== '' ) control.min = attribute.min;
                if ( attribute.max !== null && attribute.max !== undefined && attribute.max !== '' ) control.max = attribute.max;
                control.value = initial;
                widget.get = function () { return control.value.trim(); };
                break;
            case 'url':
                control = common( el( 'input', { type: 'text', inputmode: 'url', className: 'exp-cte__input', autocomplete: 'url', spellcheck: 'false',
                                                 placeholder: ( attribute.schemes && attribute.schemes[0] ? attribute.schemes[0] : 'https' ) + '://' } ) );
                control.value = initial;
                widget.get = function () { return control.value.trim(); };
                break;
            case 'date':
                control = common( el( 'input', { type: 'date', className: 'exp-cte__input exp-cte__input--short' } ) );
                if ( attribute.min ) control.min = attribute.min;
                if ( attribute.max ) control.max = attribute.max;
                control.value = /^\d{4}-\d{2}-\d{2}$/.test( initial ) ? initial : '';
                widget.get = function () { return control.value; };
                break;
            case 'boolean':
                control = common( el( 'input', { type: 'checkbox', className: 'exp-cte__checkbox' } ) );
                var truthy = function ( v ) { return /^(1|true|yes|on)$/i.test( String( v ).trim() ); };
                control.checked = truthy( initial );
                widget.get = function () {
                    // unchecked: 'false' only where the default would be true, else nothing is stored
                    return control.checked ? 'true' : ( truthy( attribute['default'] ) ? 'false' : '' );
                };
                label = el( 'label', { className: 'exp-cte__label exp-cte__label--check', 'for': id }, [ control, ' ', attribute.label || attribute.name ] );
                break;
            case 'select':
                control = common( el( 'select', { className: 'exp-cte__input' } ) );
                var hasEmpty = ( attribute.options || [] ).some( function ( o ) { return o.value === ''; } );
                if ( !attribute.required && !hasEmpty )
                    control.appendChild( el( 'option', { value: '', text: texts.selectNone } ) );
                ( attribute.options || [] ).forEach( function ( option ) {
                    control.appendChild( el( 'option', { value: option.value, text: option.label || option.value } ) );
                } );
                if ( initial !== '' && !( attribute.options || [] ).some( function ( o ) { return o.value === initial; } ) )
                    control.appendChild( el( 'option', { value: initial, text: initial } ) );
                control.value = initial;
                widget.get = function () { return control.value; };
                break;
            case 'color':
                control = colorWidget( dialog, attribute, initial, id, describedBy, changed );
                widget.get = control.get;
                widget.focusTarget = control.focusTarget;
                label = el( 'span', { className: 'exp-cte__label', id: id + '-label' }, [ attribute.label || attribute.name,
                    attribute.required ? el( 'span', { className: 'exp-cte__required', 'aria-hidden': 'true', text: ' *' } ) : null ] );
                control.node.setAttribute( 'aria-labelledby', id + '-label' );
                control = control.node;
                break;
            case 'node':
            case 'image':
                var picker = nodeWidget( dialog, attribute, initial, id, describedBy, changed );
                widget.get = picker.get;
                widget.focusTarget = picker.focusTarget;
                control = picker.node;
                label = el( 'label', { className: 'exp-cte__label', 'for': id }, [ attribute.label || attribute.name,
                    attribute.required ? el( 'span', { className: 'exp-cte__required', 'aria-hidden': 'true', text: ' *' } ) : null ] );
                break;
            default:
                control = common( el( 'input', { type: 'text', className: 'exp-cte__input' } ) );
                if ( attribute.max ) control.maxLength = parseInt( attribute.max, 10 );
                control.value = initial;
                widget.get = function () { return control.value.trim(); };
        }

        widget.node = el( 'div', { className: 'exp-cte__field exp-cte__field--' + attribute.type, 'data-attribute': attribute.name },
            attribute.type === 'boolean' ? [ label, help, error ] : [ label, control, help, error ] );
        widget.setError = function ( message ) {
            error.textContent = message || '';
            error.hidden = !message;
            var target = widget.focusTarget || widget.node.querySelector( 'input,select,textarea' );
            if ( target )
                target.setAttribute( 'aria-invalid', message ? 'true' : 'false' );
        };
        widget.focus = function () {
            var target = widget.focusTarget || widget.node.querySelector( 'input,select,textarea' );
            if ( target )
                target.focus();
        };
        return widget;
    }

    // color: the design's color tokens as radio buttons with a swatch
    function colorWidget( dialog, attribute, initial, id, describedBy, changed ) {
        var tokens = dialog.client.catalog.color_tokens || [];
        var group = el( 'div', { className: 'exp-cte__swatches', role: 'radiogroup', 'aria-describedby': describedBy } );
        var radios = [];
        var add = function ( value, text ) {
            var radio = el( 'input', { type: 'radio', name: id, value: value, className: 'exp-cte__swatch-input' } );
            radio.checked = value === initial;
            radio.addEventListener( 'change', changed );
            radios.push( radio );
            group.appendChild( el( 'label', { className: 'exp-cte__swatch' }, [
                radio,
                el( 'span', { className: 'exp-cte__swatch-color', 'data-token': value, 'aria-hidden': 'true' } ),
                el( 'span', { className: 'exp-cte__swatch-label', text: text } )
            ] ) );
        };
        if ( !attribute.required )
            add( '', dialog.texts.selectNone );
        tokens.forEach( function ( token ) { add( token.value, token.label ); } );
        if ( !radios.some( function ( r ) { return r.checked; } ) && radios.length )
            radios[0].checked = true;
        radios[0] && ( radios[0].id = id );
        return {
            node: group,
            focusTarget: radios.filter( function ( r ) { return r.checked; } )[0] || radios[0],
            get: function () {
                var checked = radios.filter( function ( r ) { return r.checked; } )[0];
                return checked ? checked.value : '';
            }
        };
    }

    // node / image: search by name or node id, choose from the results, a preview card of the chosen node
    function nodeWidget( dialog, attribute, initial, id, describedBy, changed ) {
        var texts = dialog.texts, client = dialog.client, images = attribute.type === 'image';
        var value = /^[1-9]\d*$/.test( initial ) ? initial : '';
        var timer = null, seq = 0;
        var input = el( 'input', { type: 'search', id: id, className: 'exp-cte__input', placeholder: texts.nodeSearch, autocomplete: 'off',
                                   'aria-describedby': describedBy, 'aria-controls': id + '-results', 'aria-expanded': 'false' } );
        var results = el( 'ul', { className: 'exp-cte__node-results', id: id + '-results', role: 'listbox', hidden: true } );
        var card = el( 'div', { className: 'exp-cte__node-card', 'aria-live': 'polite' } );

        var showCard = function ( node ) {
            while ( card.firstChild )
                card.removeChild( card.firstChild );
            if ( !value ) {
                card.appendChild( el( 'p', { className: 'exp-cte__help', text: texts.nodeNone } ) );
                return;
            }
            var thumb = node && safeImageUrl( node.thumbnail );
            var img = null;
            if ( thumb ) {
                img = el( 'img', { className: 'exp-cte__node-thumb', alt: '' } );
                img.src = thumb;
            }
            card.appendChild( el( 'div', { className: 'exp-cte__node-chosen' }, [
                img,
                el( 'span', { className: 'exp-cte__node-text' }, [
                    el( 'strong', { text: node ? node.name : '#' + value } ),
                    el( 'span', { className: 'exp-cte__node-meta', text: node ? [ node.class_name, node.path, texts.nodeId + ' ' + node.node_id ].filter( Boolean ).join( ' · ' ) : texts.nodeId + ' ' + value } )
                ] ),
                el( 'button', { type: 'button', className: 'exp-cte__button exp-cte__button--small', text: texts.nodeClear,
                    onclick: function () { value = ''; showCard( null ); changed(); input.focus(); } } )
            ] ) );
        };

        var pick = function ( node ) {
            value = String( node.node_id );
            results.hidden = true;
            input.setAttribute( 'aria-expanded', 'false' );
            input.value = '';
            showCard( node );
            changed();
        };

        var search = function () {
            var query = input.value.trim(), mySeq = ++seq;
            if ( !query ) {
                results.hidden = true;
                input.setAttribute( 'aria-expanded', 'false' );
                return;
            }
            client.findNodes( query, images ).then( function ( nodes ) {
                if ( mySeq !== seq )
                    return;
                while ( results.firstChild )
                    results.removeChild( results.firstChild );
                if ( !nodes || !nodes.length )
                    results.appendChild( el( 'li', { className: 'exp-cte__empty', role: 'presentation', text: texts.nodeNotFound } ) );
                ( nodes || [] ).forEach( function ( node ) {
                    var thumb = safeImageUrl( node.thumbnail ), img = null;
                    if ( thumb ) {
                        img = el( 'img', { className: 'exp-cte__node-thumb', alt: '' } );
                        img.src = thumb;
                    }
                    results.appendChild( el( 'li', { role: 'option', className: 'exp-cte__node-result', tabindex: '0',
                        onclick: function () { pick( node ); },
                        onkeydown: function ( e ) { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); pick( node ); } } }, [
                        img,
                        el( 'span', { className: 'exp-cte__node-text' }, [
                            el( 'strong', { text: node.name } ),
                            el( 'span', { className: 'exp-cte__node-meta', text: [ node.class_name, node.path ].filter( Boolean ).join( ' · ' ) } )
                        ] )
                    ] ) );
                } );
                results.hidden = false;
                input.setAttribute( 'aria-expanded', 'true' );
            }, function () {
                results.hidden = true;
            } );
        };

        input.addEventListener( 'input', function () {
            clearTimeout( timer );
            timer = setTimeout( search, 250 );
        } );
        input.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Enter' ) {
                e.preventDefault();
                clearTimeout( timer );
                search();
            } else if ( e.key === 'ArrowDown' && !results.hidden ) {
                var first = results.querySelector( '[role=option]' );
                if ( first ) { e.preventDefault(); first.focus(); }
            }
        } );

        showCard( null );
        if ( value ) {
            client.findNodes( value, images ).then( function ( nodes ) {
                showCard( nodes && nodes[0] ? nodes[0] : null );
            }, function () { showCard( null ); } );
        }

        return {
            node: el( 'div', { className: 'exp-cte__node' }, [ input, results, card ] ),
            focusTarget: input,
            get: function () { return value; }
        };
    }

    window.ExpCustomTagCatalog = {
        version: VERSION,
        create: function ( options ) { return new Client( options ); },
        parseCustomAttributes: parseCustomAttributes,
        serializeCustomAttributes: serializeCustomAttributes,
        escapeHtml: escapeHtml,
        allowedIn: allowedIn,
        validateValue: validateValue,
        texts: TEXTS
    };
}( window, document ) );
