/**
 * Sicherung – admin page.
 *
 * Drives the step-by-step jobs with AJAX requests, shows progress and
 * handles list actions. No external libraries.
 *
 * @package Sicherung
 */
( function () {
	'use strict';

	var data = window.SicherungData || {};
	var t = data.i18n || {};
	var running = false;
	var failures = 0;
	var MAX_FAILURES = 8;

	function $( id ) {
		return document.getElementById( id );
	}

	function request( action, params ) {
		var body = new FormData();
		body.append( 'action', 'sicherung_' + action );
		body.append( 'nonce', data.nonce );
		Object.keys( params || {} ).forEach( function ( k ) {
			body.append( k, params[ k ] );
		} );
		return fetch( data.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( r ) {
				return r.text().then( function ( text ) {
					var json;
					try {
						json = JSON.parse( text );
					} catch ( e ) {
						var err = new Error( ( t.error || 'Fehler' ) + ' (HTTP ' + r.status + ')' );
						err.retry = true;
						throw err;
					}
					if ( ! json.success ) {
						var msg = json.data && json.data.message ? json.data.message : ( t.error || 'Fehler' );
						var e2 = new Error( msg );
						e2.retry = false;
						throw e2;
					}
					return json.data || {};
				} );
			} );
	}

	function setText( el, text ) {
		if ( el ) {
			el.textContent = text;
		}
	}

	function showKey( box, key ) {
		box.hidden = false;
		box.innerHTML = '';
		var title = document.createElement( 'strong' );
		title.textContent = t.keyTitle || '';
		var code = document.createElement( 'code' );
		code.className = 'sicherung-key-code';
		code.textContent = key;
		var copy = document.createElement( 'button' );
		copy.type = 'button';
		copy.className = 'button button-small';
		copy.textContent = t.copy || 'Kopieren';
		copy.addEventListener( 'click', function () {
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( key ).then( function () {
					copy.textContent = t.copied || 'OK';
				} );
			}
		} );
		var hint = document.createElement( 'p' );
		hint.className = 'description';
		hint.textContent = t.keyHint || '';
		box.appendChild( title );
		box.appendChild( document.createTextNode( ' ' ) );
		box.appendChild( code );
		box.appendChild( document.createTextNode( ' ' ) );
		box.appendChild( copy );
		box.appendChild( hint );
	}

	function render( state ) {
		var box = $( 'sicherung-progress' );
		if ( ! box || ! state ) {
			return;
		}
		box.hidden = false;
		setText( $( 'sicherung-progress-title' ), state.label || '' );
		var bar = $( 'sicherung-bar' );
		bar.style.width = state.progress + '%';
		bar.parentNode.setAttribute( 'aria-valuenow', String( state.progress ) );
		var status = $( 'sicherung-status' );
		status.className = 'sicherung-status';
		var log = $( 'sicherung-log' );
		log.textContent = ( state.log || [] ).join( '\n' );
		var cancel = $( 'sicherung-cancel' );
		var reload = $( 'sicherung-reload' );
		var resume = $( 'sicherung-resume' );
		document.querySelectorAll( '[data-sicherung-start]' ).forEach( function ( b ) {
			b.disabled = state.status === 'running';
		} );
		if ( state.status === 'running' ) {
			setText( status, ( state.message || t.running ) + ' ' + state.progress + ' %' );
			cancel.hidden = false;
			reload.hidden = true;
			if ( state.stalled && ! running ) {
				status.className = 'sicherung-status is-warning';
				setText( status, t.stalled );
				resume.hidden = false;
			}
			return;
		}
		cancel.hidden = true;
		resume.hidden = true;
		if ( state.status === 'done' ) {
			status.className = 'sicherung-status is-success';
			setText( status, t.done );
			if ( state.result && state.result.key ) {
				showKey( $( 'sicherung-key' ), state.result.key );
			}
			reload.hidden = false;
		} else if ( state.status === 'failed' ) {
			status.className = 'sicherung-status is-error';
			setText( status, ( t.failed || '' ) + ' ' + state.error );
			reload.hidden = false;
		} else if ( state.status === 'cancelled' ) {
			setText( status, t.cancelled );
			reload.hidden = false;
		}
	}

	function finished( state ) {
		running = false;
		render( state );
		if ( state && state.status === 'done' && state.type === 'restore' ) {
			window.alert( t.restoreDone );
			window.location.reload();
			return;
		}
		if ( state && state.status === 'done' && ! ( state.result && state.result.key ) ) {
			window.setTimeout( function () {
				window.location.reload();
			}, 1500 );
		}
	}

	function step() {
		if ( ! running ) {
			return;
		}
		request( 'step' ).then( function ( res ) {
			failures = 0;
			if ( res.busy ) {
				setText( $( 'sicherung-status' ), t.busy );
				window.setTimeout( step, 2500 );
				return;
			}
			var state = res.state;
			if ( ! state ) {
				running = false;
				return;
			}
			if ( state.status === 'running' ) {
				render( state );
				window.setTimeout( step, 300 );
			} else {
				finished( state );
			}
		} ).catch( function ( err ) {
			failures++;
			if ( err.retry !== false && failures <= MAX_FAILURES ) {
				setText( $( 'sicherung-status' ), t.retry + ' (' + failures + '/' + MAX_FAILURES + ')' );
				window.setTimeout( step, Math.min( 30000, 2000 * failures ) );
				return;
			}
			running = false;
			var status = $( 'sicherung-status' );
			status.className = 'sicherung-status is-error';
			setText( status, err.message + ' ' + ( err.retry !== false ? t.giveUp : '' ) );
			$( 'sicherung-resume' ).hidden = false;
		} );
	}

	function start( state ) {
		$( 'sicherung-key' ).hidden = true;
		render( state );
		running = true;
		failures = 0;
		step();
		$( 'sicherung-progress' ).scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	document.addEventListener( 'click', function ( ev ) {
		var el = ev.target.closest ? ev.target.closest( 'button' ) : null;
		if ( ! el ) {
			return;
		}
		if ( el.hasAttribute( 'data-sicherung-start' ) ) {
			el.disabled = true;
			request( 'start', { type: el.getAttribute( 'data-sicherung-start' ) } ).then( function ( res ) {
				start( res.state );
			} ).catch( function ( err ) {
				el.disabled = false;
				window.alert( err.message );
			} );
			return;
		}
		if ( el.hasAttribute( 'data-sicherung-delete' ) ) {
			if ( ! window.confirm( t.confirmDelete ) ) {
				return;
			}
			var id = el.getAttribute( 'data-sicherung-delete' );
			request( 'delete', { id: id } ).then( function () {
				var row = el.closest( 'tr' );
				if ( row ) {
					row.parentNode.removeChild( row );
				}
			} ).catch( function ( err ) {
				window.alert( err.message );
			} );
			return;
		}
		if ( el.hasAttribute( 'data-sicherung-key' ) || el.hasAttribute( 'data-sicherung-installer' ) ) {
			var isNew = el.hasAttribute( 'data-sicherung-installer' );
			var bid = el.getAttribute( isNew ? 'data-sicherung-installer' : 'data-sicherung-key' );
			var box = el.closest( 'td' ).querySelector( '.sicherung-inline-key' );
			el.disabled = true;
			request( isNew ? 'installer' : 'key', { id: bid } ).then( function ( res ) {
				showKey( box, res.key );
				if ( isNew ) {
					window.setTimeout( function () {
						var p = document.createElement( 'p' );
						var a = document.createElement( 'a' );
						a.href = window.location.href;
						a.textContent = t.done + ' ↻';
						p.appendChild( a );
						box.appendChild( p );
					}, 10 );
				}
			} ).catch( function ( err ) {
				el.disabled = false;
				window.alert( err.message );
			} );
			return;
		}
		if ( el.hasAttribute( 'data-sicherung-restore' ) ) {
			openRestore( el );
		}
	} );

	var restoreId = '';

	function openRestore( el ) {
		var modal = $( 'sicherung-restore' );
		restoreId = el.getAttribute( 'data-sicherung-restore' );
		setText( $( 'sicherung-restore-id' ), restoreId );
		var db = $( 'sicherung-restore-db' );
		var files = $( 'sicherung-restore-files' );
		db.disabled = el.getAttribute( 'data-db' ) !== '1';
		db.checked = el.getAttribute( 'data-db' ) === '1';
		files.disabled = el.getAttribute( 'data-files' ) !== '1';
		files.checked = el.getAttribute( 'data-files' ) === '1';
		$( 'sicherung-restore-wpconfig' ).checked = false;
		$( 'sicherung-restore-wpconfig' ).disabled = files.disabled;
		$( 'sicherung-restore-confirm' ).value = '';
		$( 'sicherung-restore-go' ).disabled = true;
		modal.hidden = false;
		$( 'sicherung-restore-confirm' ).focus();
	}

	function closeRestore() {
		$( 'sicherung-restore' ).hidden = true;
	}

	var confirmInput = $( 'sicherung-restore-confirm' );
	if ( confirmInput ) {
		confirmInput.addEventListener( 'input', function () {
			$( 'sicherung-restore-go' ).disabled = confirmInput.value.trim() !== data.confirm;
		} );
		$( 'sicherung-restore-close' ).addEventListener( 'click', closeRestore );
		document.addEventListener( 'keydown', function ( ev ) {
			if ( ev.key === 'Escape' && ! $( 'sicherung-restore' ).hidden ) {
				closeRestore();
			}
		} );
		$( 'sicherung-restore-go' ).addEventListener( 'click', function () {
			if ( confirmInput.value.trim() !== data.confirm ) {
				window.alert( t.wrongConfirm );
				return;
			}
			var go = $( 'sicherung-restore-go' );
			go.disabled = true;
			request( 'restore', {
				id: restoreId,
				confirm: confirmInput.value.trim(),
				db: $( 'sicherung-restore-db' ).checked ? '1' : '0',
				files: $( 'sicherung-restore-files' ).checked ? '1' : '0',
				wp_config: $( 'sicherung-restore-wpconfig' ).checked ? '1' : '0'
			} ).then( function ( res ) {
				closeRestore();
				start( res.state );
			} ).catch( function ( err ) {
				go.disabled = false;
				window.alert( err.message );
			} );
		} );
	}

	var cancelBtn = $( 'sicherung-cancel' );
	if ( cancelBtn ) {
		cancelBtn.addEventListener( 'click', function () {
			if ( ! window.confirm( t.confirmCancel ) ) {
				return;
			}
			running = false;
			request( 'cancel' ).then( function ( res ) {
				render( res.state );
			} ).catch( function ( err ) {
				window.alert( err.message );
			} );
		} );
		$( 'sicherung-resume' ).addEventListener( 'click', function () {
			$( 'sicherung-resume' ).hidden = true;
			running = true;
			failures = 0;
			step();
		} );
		$( 'sicherung-reload' ).addEventListener( 'click', function () {
			window.location.reload();
		} );
	}

	// A job is already running (e.g. page reloaded or scheduled backup): continue it.
	if ( data.state && $( 'sicherung-progress' ) ) {
		if ( data.state.status === 'running' ) {
			render( data.state );
			if ( ! data.state.stalled ) {
				running = true;
				step();
			}
		}
	}
}() );
