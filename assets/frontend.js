( function () {
	'use strict';

	var cfg = window.OVTurnstileE4 || {};
	var SEND_ACTION = 'elementor_pro_atomic_forms_send_form';
	var FORM_SEL = 'form[data-element_type="e-form"]';
	var FIELD_SEL = '.ov-turnstile-field';
	var CLASSIC_ACTION = 'elementor_pro_forms_send_form';
	var widgets = new WeakMap();

	function getToken( form ) {
		return new Promise( function ( resolve ) {
			if ( typeof turnstile === 'undefined' ) { resolve( '' ); return; }

			var rec = widgets.get( form );
			if ( ! rec ) { resolve( '' ); return; }

			var existing = '';
			try { existing = turnstile.getResponse( rec.id ) || ''; } catch ( e ) {}
			if ( existing ) { resolve( existing ); return; }

			// No token yet (execution=execute, or expired): trigger and wait for the callback.
			rec.resolver = resolve;
			try { turnstile.execute( rec.id ); } catch ( e ) {}

			// Safety net so the submit never hangs forever.
			setTimeout( function () {
				if ( rec.resolver ) {
					var t = '';
					try { t = turnstile.getResponse( rec.id ) || ''; } catch ( e ) {}
					rec.resolver( t );
					rec.resolver = null;
				}
			}, 9000 );
		} );
	}

	// Intercept the atomic-form submit fetch and attach the Turnstile token to its FormData.
	var origFetch = window.fetch;
	window.fetch = function ( input, init ) {
		try {
			if ( init && init.body instanceof FormData && SEND_ACTION === init.body.get( 'action' ) ) {
				var formId = init.body.get( 'form_id' );
				var form = document.querySelector( FORM_SEL + '[data-id="' + formId + '"]' );
				if ( form ) {
					var body = init.body;
					return getToken( form ).then( function ( token ) {
						body.append( 'cf-turnstile-response', token || '' );
						return origFetch( input, init );
					} );
				}
			}
		} catch ( e ) {}
		return origFetch( input, init );
	};

	function renderWidgets() {
		if ( typeof turnstile === 'undefined' || ! turnstile.render ) { return; }

		document.querySelectorAll( FORM_SEL ).forEach( function ( form ) {
			if ( widgets.get( form ) ) { return; }

			var holder = document.createElement( 'div' );
			holder.className = 'ov-turnstile-e4';
			holder.style.margin = '8px 0';
			holder.style.flexBasis = '100%';

			var submit = form.querySelector( '.e-form-submit-button-base, button[type="submit"], input[type="submit"]' );
			if ( submit && submit.parentNode ) {
				submit.parentNode.insertBefore( holder, submit );
			} else {
				form.appendChild( holder );
			}

			var rec = {};
			var params = baseParams();
			Object.assign( params, {
				callback: function ( token ) {
					if ( rec.resolver ) { rec.resolver( token ); rec.resolver = null; }
				},
				'expired-callback': function () {
					try { turnstile.reset( rec.id ); } catch ( e ) {}
				},
				'error-callback': function () {
					if ( rec.resolver ) { rec.resolver( '' ); rec.resolver = null; }
				}
			} );

			try {
				rec.id = turnstile.render( holder, params );
				widgets.set( form, rec );
			} catch ( e ) {}
		} );

		document.querySelectorAll( FIELD_SEL ).forEach( renderField );
	}

	function baseParams() {
		var params = {
			sitekey: cfg.siteKey,
			theme: cfg.theme || 'auto',
			size: cfg.size || 'normal',
			appearance: cfg.appearance || 'always',
			execution: cfg.execution || 'render'
		};
		if ( cfg.action ) { params.action = cfg.action; }
		if ( cfg.language && 'auto' !== cfg.language ) { params.language = cfg.language; }
		return params;
	}

	/* Classic form widget: the token travels in the field's own hidden input. */
	function renderField( box ) {
		if ( widgets.get( box ) ) { return; }

		var input = box.parentNode.querySelector( '.ov-turnstile-response' );
		var fill = function ( value ) { if ( input ) { input.value = value; } };
		var params = baseParams();

		// Nothing calls turnstile.execute() on a classic submit, so "execute" would never yield a token.
		params.execution = 'render';
		params.callback = fill;
		params[ 'expired-callback' ] = function () { fill( '' ); };
		params[ 'error-callback' ] = function () { fill( '' ); };

		try {
			widgets.set( box, { id: turnstile.render( box, params ), fill: fill } );
		} catch ( e ) {}
	}

	/* A token works once, so after any classic submit the form needs a new one to retry. */
	function resetFields() {
		document.querySelectorAll( FIELD_SEL ).forEach( function ( box ) {
			var rec = widgets.get( box );
			if ( ! rec ) { return; }
			rec.fill( '' );
			try { turnstile.reset( rec.id ); } catch ( e ) {}
		} );
	}

	function isClassicSubmit( data ) {
		if ( typeof FormData !== 'undefined' && data instanceof FormData ) {
			return CLASSIC_ACTION === data.get( 'action' );
		}
		return 'string' === typeof data && -1 !== data.indexOf( CLASSIC_ACTION );
	}

	window.ovTurnstileE4Onload = function () { renderWidgets(); };

	document.addEventListener( 'DOMContentLoaded', function () {
		if ( typeof turnstile !== 'undefined' && turnstile.render ) { renderWidgets(); }
		if ( window.jQuery ) {
			window.jQuery( document ).ajaxComplete( function ( event, xhr, settings ) {
				if ( settings && isClassicSubmit( settings.data ) ) { resetFields(); }
			} );
		}
	} );
	// Watch for forms injected after load (Elementor popups, AJAX loops, loop grids).
	var renderScheduled = false;
	function scheduleRender() {
		if ( renderScheduled ) { return; }
		renderScheduled = true;
		window.setTimeout( function () {
			renderScheduled = false;
			renderWidgets();
		}, 50 );
	}
	if ( 'MutationObserver' in window ) {
		var mo = new MutationObserver( function ( mutations ) {
			for ( var i = 0; i < mutations.length; i++ ) {
				if ( mutations[ i ].addedNodes && mutations[ i ].addedNodes.length ) {
					scheduleRender();
					return;
				}
			}
		} );
		mo.observe( document.documentElement, { childList: true, subtree: true } );
	}
} )();