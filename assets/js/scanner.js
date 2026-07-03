/**
 * Smart Internal Link Finder - batch scan controller.
 */
( function () {
	'use strict';

	var config = window.silfScan || null;

	function text( key, fallback ) {
		return ( config && config.i18n && config.i18n[ key ] ) || fallback || '';
	}

	function request( action, extra ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', config.nonce );

		if ( extra ) {
			Object.keys( extra ).forEach( function ( key ) {
				body.append( key, extra[ key ] );
			} );
		}

		return fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function formatNumber( value ) {
		var number = Number( value ) || 0;
		try {
			return number.toLocaleString();
		} catch ( e ) {
			return String( number );
		}
	}

	function initScanner() {
		var scanner = document.querySelector( '[data-silf-scanner]' );

		if ( ! scanner || ! config ) {
			return;
		}

		var startBtn = scanner.querySelector( '[data-silf-start]' );
		var cancelBtn = scanner.querySelector( '[data-silf-cancel]' );
		var clearBtn = scanner.querySelector( '[data-silf-clear]' );
		var bar = scanner.querySelector( '[data-silf-progressbar]' );
		var fill = scanner.querySelector( '[data-silf-progress-fill]' );
		var progressText = scanner.querySelector( '[data-silf-progress-text]' );
		var statusEl = scanner.querySelector( '[data-silf-status]' );
		var running = false;

		function setStatus( message ) {
			if ( statusEl ) {
				statusEl.textContent = message;
			}
		}

		function setProgress( percent ) {
			var value = Math.max( 0, Math.min( 100, Math.round( Number( percent ) || 0 ) ) );
			if ( fill ) {
				fill.style.width = value + '%';
			}
			if ( bar ) {
				bar.setAttribute( 'aria-valuenow', String( value ) );
			}
			if ( progressText ) {
				progressText.textContent = value + '%';
			}
		}

		function toggleControls( isRunning ) {
			running = isRunning;
			if ( startBtn ) {
				startBtn.disabled = isRunning || scanner.getAttribute( 'data-silf-can-scan' ) !== '1';
			}
			if ( cancelBtn ) {
				cancelBtn.hidden = ! isRunning;
			}
		}

		function finish( message ) {
			toggleControls( false );
			setStatus( message );
		}

		function applyProgress( data ) {
			if ( ! data ) {
				return;
			}
			setProgress( data.percent );
			if ( data.phase === 'analyze' ) {
				setStatus( text( 'analyzing', 'Analyzing…' ) );
			} else if ( typeof data.processed_posts !== 'undefined' && typeof data.total_posts !== 'undefined' ) {
				setStatus(
					text( 'scanning', 'Scanning…' ) + ' ' +
					formatNumber( data.processed_posts ) + ' / ' + formatNumber( data.total_posts ) + ' ' +
					text( 'posts', 'posts' )
				);
			}
		}

		function loop() {
			if ( ! running ) {
				return;
			}
			request( config.actions.continue ).then( function ( json ) {
				if ( ! json || ! json.success ) {
					finish( ( json && json.data && json.data.message ) || text( 'error', 'Error' ) );
					return;
				}
				var data = json.data;
				applyProgress( data );
				if ( data.status === 'complete' ) {
					setProgress( 100 );
					finish( text( 'complete', 'Scan complete.' ) );
					window.setTimeout( function () {
						window.location.reload();
					}, 800 );
					return;
				}
				if ( data.status !== 'running' ) {
					finish( text( 'cancelled', 'Scan cancelled.' ) );
					return;
				}
				loop();
			} ).catch( function () {
				finish( text( 'error', 'Error' ) );
			} );
		}

		function start() {
			if ( running ) {
				return;
			}
			toggleControls( true );
			setStatus( text( 'starting', 'Starting…' ) );
			setProgress( 0 );
			request( config.actions.start ).then( function ( json ) {
				if ( ! json || ! json.success ) {
					finish( ( json && json.data && json.data.message ) || text( 'error', 'Error' ) );
					return;
				}
				applyProgress( json.data );
				loop();
			} ).catch( function () {
				finish( text( 'error', 'Error' ) );
			} );
		}

		function cancel() {
			if ( ! running ) {
				return;
			}
			running = false;
			request( config.actions.cancel ).then( function () {
				finish( text( 'cancelled', 'Scan cancelled.' ) );
				setProgress( 0 );
			} );
		}

		function clearCache() {
			request( config.actions.clear ).then( function ( json ) {
				if ( json && json.success ) {
					setStatus( ( json.data && json.data.message ) || text( 'cacheClear', 'Cache cleared.' ) );
				}
			} );
		}

		if ( startBtn ) {
			startBtn.addEventListener( 'click', start );
		}
		if ( cancelBtn ) {
			cancelBtn.addEventListener( 'click', cancel );
		}
		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', clearCache );
		}

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( running ) {
				event.preventDefault();
				event.returnValue = text( 'cleaveWarn', '' );
			}
		} );

		if ( scanner.getAttribute( 'data-silf-active' ) === '1' ) {
			toggleControls( true );
			setStatus( text( 'scanning', 'Scanning…' ) );
			loop();
		} else if ( config.autoScan && scanner.getAttribute( 'data-silf-can-scan' ) === '1' ) {
			start();
		}
	}

	function initSuggestions() {
		if ( ! config ) {
			return;
		}

		document.querySelectorAll( '[data-silf-insert]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				button.disabled = true;
				request( config.actions.insert, {
					source_id: button.getAttribute( 'data-source-id' ) || '',
					target_id: button.getAttribute( 'data-target-id' ) || '',
					keyword: button.getAttribute( 'data-keyword' ) || '',
					suggestion_id: button.getAttribute( 'data-suggestion-id' ) || ''
				} ).then( function ( json ) {
					if ( json && json.success ) {
						var row = button.closest( '[data-silf-suggestion-row]' );
						if ( row ) {
							row.remove();
						}
						return;
					}
					button.disabled = false;
					window.alert( ( json && json.data && json.data.message ) || text( 'insertFail', 'Could not insert link.' ) );
				} ).catch( function () {
					button.disabled = false;
					window.alert( text( 'insertFail', 'Could not insert link.' ) );
				} );
			} );
		} );

		document.querySelectorAll( '[data-silf-delete]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( ! window.confirm( text( 'confirm', 'Are you sure?' ) ) ) {
					return;
				}
				request( config.actions.delete, {
					suggestion_id: button.getAttribute( 'data-suggestion-id' ) || ''
				} ).then( function ( json ) {
					if ( json && json.success ) {
						var row = button.closest( '[data-silf-suggestion-row]' );
						if ( row ) {
							row.remove();
						}
					}
				} );
			} );
		} );
	}

	initScanner();
	initSuggestions();
}() );
