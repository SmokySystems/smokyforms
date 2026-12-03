/**
 * SmokyForms front end: checks fields in the browser, conditional logic, steps,
 * repeating groups, and sends the form without reloading the page.
 * Without JavaScript the form still works through admin-post.php (all steps and fields shown).
 */
( function () {
	'use strict';

	var text = window.smokyformsText || {};

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 ), n = 0;
		return String( s || '' ).replace( /%(?:(\d)\$)?s/g, function ( m, pos ) {
			var v = pos ? args[ pos - 1 ] : args[ n++ ];
			return v === undefined ? '' : v;
		} );
	}

	function fieldOf( el ) {
		return el.closest( '.smokyforms-field' );
	}

	function logicHidden( el ) {
		return !! el.closest( '[data-logic][hidden]' );
	}

	/* Form events for Google Analytics (gtag) or Google Tag Manager (dataLayer). Nothing is loaded or sent anywhere else. */
	function track( form, name, extra ) {
		var params = { smokyforms_form_id: form.getAttribute( 'data-form-id' ) || '', smokyforms_form_title: form.getAttribute( 'data-form-title' ) || '' }, key;
		if ( form.getAttribute( 'data-analytics' ) !== '1' ) {
			return;
		}
		for ( key in extra || {} ) {
			if ( Object.prototype.hasOwnProperty.call( extra, key ) ) {
				params[ key ] = extra[ key ];
			}
		}
		if ( typeof window.gtag === 'function' ) {
			window.gtag( 'event', 'smokyforms_' + name, params );
		} else if ( window.dataLayer && typeof window.dataLayer.push === 'function' ) {
			params.event = 'smokyforms_' + name;
			window.dataLayer.push( params );
		}
	}

	function typeOf( field ) {
		var m = field && /smokyforms-type-([a-z_]+)/.exec( field.className );
		return m ? m[ 1 ] : '';
	}

	function changed( el ) {
		el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	function showError( field, message ) {
		var box, inputs, i;
		if ( ! field ) {
			return;
		}
		box = field.querySelector( '.smokyforms-error' );
		inputs = field.querySelectorAll( 'input, select, textarea, fieldset' );
		field.classList.toggle( 'smokyforms-has-error', !! message );
		for ( i = 0; i < inputs.length; i++ ) {
			if ( message ) {
				inputs[ i ].setAttribute( 'aria-invalid', 'true' );
			} else {
				inputs[ i ].removeAttribute( 'aria-invalid' );
			}
		}
		// The error box of a group is its last one (rows have their own).
		if ( typeOf( field ) === 'repeater' ) {
			box = field.querySelector( ':scope > .smokyforms-error' );
		}
		if ( box ) {
			box.textContent = message || '';
			box.hidden = ! message;
		}
	}

	function rowEmpty( row ) {
		var items = row.querySelectorAll( 'input, select, textarea' ), i;
		for ( i = 0; i < items.length; i++ ) {
			if ( String( items[ i ].value || '' ).trim() ) {
				return false;
			}
		}
		return true;
	}

	function checkFiles( input, required ) {
		var files = input.files || [], max = parseInt( input.getAttribute( 'data-max-files' ), 10 ) || 1,
			size = parseInt( input.getAttribute( 'data-max-size' ), 10 ) || 0,
			exts = String( input.getAttribute( 'data-extensions' ) || '' ).split( ',' ), i, ext;
		if ( ! files.length ) {
			return required ? text.required : '';
		}
		if ( files.length > max ) {
			return input.getAttribute( 'data-too-many' ) || '';
		}
		for ( i = 0; i < files.length; i++ ) {
			ext = files[ i ].name.split( '.' ).pop().toLowerCase();
			if ( exts.indexOf( ext ) === -1 ) {
				return fmt( text.badType, files[ i ].name );
			}
			if ( size && files[ i ].size > size ) {
				return fmt( text.tooBig, files[ i ].name, input.getAttribute( 'data-max-mb' ) );
			}
		}
		return '';
	}

	function check( field ) {
		var type = typeOf( field ), input, required, value, checked, i, boxes, row, rows, filled;
		if ( logicHidden( field ) || type === 'calculation' ) {
			return '';
		}
		required = field.getAttribute( 'data-required' ) === '1' || ( type !== 'repeater' && !! field.querySelector( '[aria-required="true"], [required]' ) );
		if ( type === 'repeater' ) {
			rows = field.querySelectorAll( '.smokyforms-row' );
			filled = 0;
			for ( i = 0; i < rows.length; i++ ) {
				if ( ! rowEmpty( rows[ i ] ) ) {
					filled++;
				}
			}
			return required && ! filled ? text.required : '';
		}
		if ( type === 'signature' ) {
			input = field.querySelector( 'input[data-signature]' );
			return required && input && ! input.value ? text.required : '';
		}
		if ( type === 'likert' ) {
			boxes = field.querySelectorAll( 'tbody tr' );
			filled = 0;
			for ( i = 0; i < boxes.length; i++ ) {
				if ( boxes[ i ].querySelector( 'input:checked' ) ) {
					filled++;
				}
			}
			return required && filled < boxes.length ? ( filled ? text.likert : text.required ) : '';
		}
		if ( type === 'ranking' ) {
			return '';
		}
		if ( type === 'chained' ) {
			boxes = field.querySelectorAll( 'select' );
			filled = 0;
			for ( i = 0; i < boxes.length; i++ ) {
				if ( boxes[ i ].value ) {
					filled++;
				}
			}
			if ( ! filled ) {
				return required ? text.required : '';
			}
			return filled < boxes.length ? text.chained : '';
		}
		if ( type === 'address' ) {
			boxes = field.querySelectorAll( 'input[type="text"]' );
			filled = 0;
			checked = 0;
			for ( i = 0; i < boxes.length; i++ ) {
				if ( String( boxes[ i ].value ).trim() ) {
					filled++;
				}
				if ( ! String( boxes[ i ].value ).trim() && ! /-line2$/.test( boxes[ i ].id ) ) {
					checked++;
				}
			}
			return required && checked ? ( filled ? text.address : text.required ) : '';
		}
		row = field.closest( '.smokyforms-row' );
		if ( row && rowEmpty( row ) ) {
			return '';
		}
		input = field.querySelector( 'input:not([type="hidden"]), select, textarea' );
		if ( ! input ) {
			return '';
		}
		if ( input.type === 'file' ) {
			return checkFiles( input, required );
		}
		if ( input.type === 'radio' || input.type === 'checkbox' ) {
			boxes = field.querySelectorAll( 'input[type="radio"], input[type="checkbox"]' );
			checked = false;
			for ( i = 0; i < boxes.length; i++ ) {
				if ( boxes[ i ].checked ) {
					checked = true;
				}
			}
			return required && ! checked ? text.required : '';
		}
		value = String( input.value || '' ).trim();
		if ( ! value ) {
			return required ? text.required : '';
		}
		if ( input.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( value ) ) {
			return text.email;
		}
		if ( input.type === 'number' && input.validity && input.validity.badInput ) {
			return text.number;
		}
		return '';
	}

	/* Conditional logic (same rules as includes/Logic.php). */

	function answers( form, id ) {
		var items = form.querySelectorAll( '[name="smokyforms[' + id + ']"], [name="smokyforms[' + id + '][]"], [name="smokyforms_files[' + id + '][]"]' ),
			out = [], i, j, el;
		for ( i = 0; i < items.length; i++ ) {
			el = items[ i ];
			if ( el.disabled ) {
				continue;
			}
			if ( el.type === 'radio' || el.type === 'checkbox' ) {
				if ( el.checked ) {
					out.push( el.value );
				}
			} else if ( el.type === 'file' ) {
				for ( j = 0; j < ( el.files || [] ).length; j++ ) {
					out.push( el.files[ j ].name );
				}
			} else if ( String( el.value ).trim() !== '' ) {
				out.push( String( el.value ) );
			}
		}
		// A repeating group counts as answered when one of its rows is.
		if ( ! items.length ) {
			items = form.querySelectorAll( '.smokyforms-field[data-field="' + id + '"] .smokyforms-row' );
			for ( i = 0; i < items.length; i++ ) {
				if ( ! rowEmpty( items[ i ] ) ) {
					out.push( '1' );
				}
			}
		}
		return out;
	}

	function choiceNumber( form, id, list ) {
		var sum = 0, items = form.querySelectorAll( '[name="smokyforms[' + id + ']"], [name="smokyforms[' + id + '][]"]' ), i, opts, j;
		for ( i = 0; i < items.length; i++ ) {
			if ( items[ i ].tagName === 'SELECT' ) {
				opts = items[ i ].options;
				for ( j = 0; j < opts.length; j++ ) {
					if ( opts[ j ].selected && list.indexOf( opts[ j ].value ) !== -1 ) {
						sum += Number( opts[ j ].getAttribute( 'data-calc' ) ) || 0;
					}
				}
			} else if ( items[ i ].checked ) {
				sum += Number( items[ i ].getAttribute( 'data-calc' ) ) || 0;
			}
		}
		return sum;
	}

	function same( list, want ) {
		var i, a, b;
		want = String( want ).trim();
		if ( ! list.length ) {
			return want === '';
		}
		for ( i = 0; i < list.length; i++ ) {
			a = String( list[ i ] ).trim();
			b = want;
			if ( ( isFinite( parseFloat( a.replace( ',', '.' ) ) ) && /^-?[0-9.,]+$/.test( a ) && /^-?[0-9.,]+$/.test( b ) && parseFloat( a.replace( ',', '.' ) ) === parseFloat( b.replace( ',', '.' ) ) ) || a.toLowerCase() === b.toLowerCase() ) {
				return true;
			}
		}
		return false;
	}

	function test( form, id, list, op, want ) {
		var field = form.querySelector( '.smokyforms-field[data-field="' + id + '"]' ), type = typeOf( field ), n, w, d;
		switch ( op ) {
			case 'empty':
				return ! list.length;
			case 'not_empty':
				return !! list.length;
			case 'gt':
			case 'lt':
				w = String( want ).trim().replace( ',', '.' );
				if ( ! list.length || w === '' || ! isFinite( Number( w ) ) ) {
					return false;
				}
				if ( [ 'number', 'range', 'calculation', 'rating', 'nps', 'text' ].indexOf( type ) !== -1 || ! type ) {
					n = parseFloat( String( list[ 0 ] ).replace( ',', '.' ) ) || 0;
				} else if ( type === 'date' ) {
					d = /^(\d{4})-(\d{2})-(\d{2})$/.exec( list[ 0 ] );
					n = d ? Math.floor( Date.UTC( +d[ 1 ], d[ 2 ] - 1, +d[ 3 ] ) / 86400000 ) : 0;
				} else if ( type === 'file' || type === 'repeater' ) {
					n = list.length;
				} else {
					n = choiceNumber( form, id, list );
				}
				return op === 'gt' ? n > Number( w ) : n < Number( w );
			case 'contains':
				return want !== '' && list.join( ' ' ).toLowerCase().indexOf( String( want ).toLowerCase() ) !== -1;
			case 'is_not':
				return ! same( list, want );
			default:
				return same( list, want );
		}
	}

	// "Review answers" field: lists what the visitor has filled in so far.
	function refreshReview( form ) {
		var boxes = form.querySelectorAll( '.smokyforms-review' ), data, i, j, wraps, w, id, label, vals, lab, dl, dt, dd, inputs, k;
		if ( ! boxes.length ) {
			return;
		}
		data = new FormData( form );
		wraps = form.querySelectorAll( '.smokyforms-field[data-field]' );
		for ( i = 0; i < boxes.length; i++ ) {
			dl = boxes[ i ];
			while ( dl.firstChild ) {
				dl.removeChild( dl.firstChild );
			}
			for ( j = 0; j < wraps.length; j++ ) {
				w = wraps[ j ];
				id = w.getAttribute( 'data-field' );
				if ( w.hidden || w.closest( '[hidden]:not(.smokyforms-step)' ) || /smokyforms-type-(heading|html|review|hidden|calculation)/.test( w.className ) || id.indexOf( '.' ) !== -1 ) {
					continue;
				}
				vals = data.getAll( 'smokyforms[' + id + ']' ).concat( data.getAll( 'smokyforms[' + id + '][]' ) ).filter( function ( v ) {
					return typeof v === 'string' ? v !== '' : !! ( v && v.name );
				} ).map( function ( v ) {
					return typeof v === 'string' ? v : v.name;
				} );
				if ( ! vals.length ) {
					continue;
				}
				lab = w.querySelector( '.smokyforms-label' );
				label = lab ? lab.textContent.replace( /\s*\*\s*$/, '' ).trim() : id;
				dt = document.createElement( 'dt' );
				dt.textContent = label;
				dd = document.createElement( 'dd' );
				dd.textContent = vals.join( ', ' );
				dl.appendChild( dt );
				dl.appendChild( dd );
			}
		}
	}

	// Slider: show the chosen number beside it.
	function showRange( input ) {
		var out = input.parentNode && input.parentNode.querySelector( '.smokyforms-range-value' );
		if ( out ) {
			out.textContent = input.value;
		}
	}

	function applyLogic( form, depth ) {
		var boxes = form.querySelectorAll( '.smokyforms-field[data-logic]' ), rules = [], hidden = {}, pass, i, j, changedAny = false, logic, any, hit, ok, r, hide, items;
		if ( ! boxes.length ) {
			return;
		}
		// Rules can use calculation results: make sure they are up to date, whichever script ran first.
		if ( ! depth && form.smokyformsCalc ) {
			form.smokyformsCalc();
		}
		for ( i = 0; i < boxes.length; i++ ) {
			try {
				rules.push( JSON.parse( boxes[ i ].getAttribute( 'data-logic' ) ) );
			} catch ( e ) {
				rules.push( null );
			}
		}
		// Values of fields hidden now count as empty, so read them as if enabled and decide again.
		for ( pass = 0; pass <= boxes.length; pass++ ) {
			var moved = false;
			for ( i = 0; i < boxes.length; i++ ) {
				logic = rules[ i ];
				if ( ! logic ) {
					continue;
				}
				any = logic.match === 'any';
				hit = ! any;
				for ( j = 0; j < logic.rules.length; j++ ) {
					r = logic.rules[ j ];
					ok = test( form, r.field, hidden[ r.field ] ? [] : answers( form, r.field ), r.op, r.value );
					if ( any && ok ) {
						hit = true;
						break;
					}
					if ( ! any && ! ok ) {
						hit = false;
						break;
					}
				}
				hide = logic.action === 'show' ? ! hit : hit;
				if ( hide !== !! hidden[ boxes[ i ].getAttribute( 'data-field' ) ] ) {
					moved = true;
					if ( hide ) {
						hidden[ boxes[ i ].getAttribute( 'data-field' ) ] = true;
					} else {
						delete hidden[ boxes[ i ].getAttribute( 'data-field' ) ];
					}
				}
			}
			if ( ! moved ) {
				break;
			}
		}
		for ( i = 0; i < boxes.length; i++ ) {
			hide = !! hidden[ boxes[ i ].getAttribute( 'data-field' ) ];
			if ( hide !== boxes[ i ].hidden ) {
				changedAny = true;
			}
			boxes[ i ].hidden = hide;
			items = boxes[ i ].querySelectorAll( 'input, select, textarea' );
			for ( j = 0; j < items.length; j++ ) {
				if ( hide && ! items[ j ].disabled ) {
					items[ j ].disabled = true;
					items[ j ].setAttribute( 'data-logic-off', '1' );
				} else if ( ! hide && items[ j ].getAttribute( 'data-logic-off' ) ) {
					items[ j ].disabled = false;
					items[ j ].removeAttribute( 'data-logic-off' );
				}
			}
			if ( hide ) {
				showError( boxes[ i ], '' );
			}
		}
		if ( changedAny && ( depth || 0 ) < 5 ) {
			if ( form.smokyformsCalc ) {
				form.smokyformsCalc();
			}
			applyLogic( form, ( depth || 0 ) + 1 );
		}
		if ( changedAny && form.smokyformsSteps ) {
			form.smokyformsSteps.refresh();
		}
	}

	/* Steps */

	function setupSteps( form ) {
		var steps = form.querySelectorAll( '.smokyforms-step' ), current = 0,
			prev = form.querySelector( '.smokyforms-prev' ), next = form.querySelector( '.smokyforms-next' ),
			send = form.querySelector( '.smokyforms-send' ), captcha = form.querySelector( '.smokyforms-captcha' ),
			progress = form.querySelector( '.smokyforms-progress' ), api;
		if ( ! steps.length ) {
			return;
		}

		function usable( i ) {
			var fields = steps[ i ].querySelectorAll( '.smokyforms-fields > .smokyforms-field' ), j;
			for ( j = 0; j < fields.length; j++ ) {
				if ( ! fields[ j ].hidden ) {
					return true;
				}
			}
			return false;
		}
		function find( from, dir ) {
			var i;
			for ( i = from; i >= 0 && i < steps.length; i += dir ) {
				if ( usable( i ) ) {
					return i;
				}
			}
			return -1;
		}
		function show( i, focus ) {
			var j, before = find( i - 1, -1 ), after = find( i + 1, 1 ), list = [], pos;
			current = i;
			refreshReview( form );
			for ( j = 0; j < steps.length; j++ ) {
				steps[ j ].hidden = j !== i;
				if ( usable( j ) ) {
					list.push( j );
				}
			}
			prev.hidden = before === -1;
			prev.textContent = steps[ i ].getAttribute( 'data-prev' ) || '';
			next.hidden = after === -1;
			next.textContent = steps[ i ].getAttribute( 'data-next' ) || '';
			send.hidden = after !== -1;
			if ( captcha ) {
				captcha.hidden = after !== -1;
			}
			if ( progress ) {
				pos = list.indexOf( i ) + 1;
				progress.hidden = false;
				progress.querySelector( '.smokyforms-progress-text' ).textContent = fmt( text.step, pos, list.length );
				progress.querySelector( '.smokyforms-progress-bar span' ).style.width = ( list.length ? ( pos / list.length ) * 100 : 0 ) + '%';
			}
			if ( focus ) {
				track( form, 'step', { smokyforms_step: list.indexOf( i ) + 1, smokyforms_steps: list.length } );
				var target = steps[ i ].querySelector( '.smokyforms-step-title' ) || steps[ i ].querySelector( 'input:not([type="hidden"]), select, textarea' );
				if ( form.getBoundingClientRect().top < 0 ) {
					form.scrollIntoView( { behavior: 'smooth', block: 'start' } );
				}
				if ( target ) {
					if ( target.tagName === 'H3' ) {
						target.setAttribute( 'tabindex', '-1' );
					}
					target.focus( { preventScroll: true } );
				}
			}
		}
		function valid( i ) {
			var fields = steps[ i ].querySelectorAll( '.smokyforms-field' ), first = null, j, msg;
			for ( j = 0; j < fields.length; j++ ) {
				msg = check( fields[ j ] );
				showError( fields[ j ], msg );
				if ( msg && ! first ) {
					first = fields[ j ];
				}
			}
			if ( first ) {
				( first.querySelector( 'input:not([type="hidden"]), select, textarea' ) || first ).focus();
			}
			return ! first;
		}

		next.addEventListener( 'click', function () {
			var to = find( current + 1, 1 );
			if ( to !== -1 && valid( current ) ) {
				show( to, true );
			}
		} );
		prev.addEventListener( 'click', function () {
			var to = find( current - 1, -1 );
			if ( to !== -1 ) {
				show( to, true );
			}
		} );

		api = {
			last: function () {
				return find( current + 1, 1 ) === -1;
			},
			next: function () {
				next.click();
			},
			goTo: function ( el ) {
				var step = el && el.closest( '.smokyforms-step' );
				if ( step ) {
					show( parseInt( step.getAttribute( 'data-step' ), 10 ), false );
				}
			},
			refresh: function () {
				show( usable( current ) ? current : Math.max( find( current, 1 ), find( current, -1 ), 0 ), false );
			},
			reset: function () {
				show( Math.max( find( 0, 1 ), 0 ), false );
			},
		};
		form.smokyformsSteps = api;
		show( Math.max( find( 0, 1 ), 0 ), false );
	}

	/* Repeating groups */

	function setupRanking( box ) {
		var list = box.querySelector( '.smokyforms-ranking-list' ), live = box.querySelector( '[aria-live]' ), buttons = box.querySelectorAll( '.smokyforms-ranking-buttons' ), i;
		if ( ! list ) {
			return;
		}
		function refresh() {
			var items = list.children, j, up, down;
			for ( j = 0; j < items.length; j++ ) {
				up = items[ j ].querySelector( '.smokyforms-rank-up' );
				down = items[ j ].querySelector( '.smokyforms-rank-down' );
				up.disabled = j === 0;
				down.disabled = j === items.length - 1;
			}
		}
		for ( i = 0; i < buttons.length; i++ ) {
			buttons[ i ].hidden = false;
		}
		list.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( 'button' ), item, other, place;
			if ( ! btn || ! list.contains( btn ) ) {
				return;
			}
			item = btn.closest( '.smokyforms-ranking-item' );
			if ( btn.classList.contains( 'smokyforms-rank-up' ) ) {
				other = item.previousElementSibling;
				if ( other ) {
					list.insertBefore( item, other );
				}
			} else if ( btn.classList.contains( 'smokyforms-rank-down' ) ) {
				other = item.nextElementSibling;
				if ( other ) {
					list.insertBefore( other, item );
				}
			} else {
				return;
			}
			refresh();
			place = Array.prototype.indexOf.call( list.children, item ) + 1;
			if ( live ) {
				live.textContent = fmt( box.getAttribute( 'data-moved' ), item.querySelector( '.smokyforms-ranking-text' ).textContent, place, list.children.length );
			}
			// Keep the focus on the button that was used (it is disabled at the ends).
			if ( btn.disabled ) {
				btn = item.querySelector( btn.classList.contains( 'smokyforms-rank-up' ) ? '.smokyforms-rank-down' : '.smokyforms-rank-up' );
			}
			btn.focus();
		} );
		refresh();
	}

	function setupRepeater( form, box ) {
		var rows = box.querySelector( '.smokyforms-rows' ), tpl = box.querySelector( 'template' ), add = box.querySelector( '.smokyforms-add-row' ),
			min = parseInt( box.getAttribute( 'data-min' ), 10 ) || 0, max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 10,
			start = rows.children.length, next = parseInt( box.getAttribute( 'data-next' ), 10 ) || start;

		function update() {
			var count = rows.children.length, buttons = rows.querySelectorAll( '.smokyforms-remove-row' ), i;
			add.hidden = count >= max;
			for ( i = 0; i < buttons.length; i++ ) {
				buttons[ i ].hidden = count <= Math.max( 1, min );
			}
		}
		add.addEventListener( 'click', function () {
			var wrap = document.createElement( 'div' ), row, first;
			if ( rows.children.length >= max ) {
				return;
			}
			wrap.innerHTML = tpl.innerHTML.replace( /__i__/g, String( next++ ) );
			row = wrap.firstElementChild;
			rows.appendChild( row );
			update();
			first = row.querySelector( 'input, select, textarea' );
			if ( first ) {
				first.focus();
			}
			changed( rows );
		} );
		rows.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.smokyforms-remove-row' ), row, focus;
			if ( ! btn ) {
				return;
			}
			row = btn.closest( '.smokyforms-row' );
			focus = row.previousElementSibling || row.nextElementSibling;
			row.parentNode.removeChild( row );
			update();
			changed( rows );
			if ( focus ) {
				( focus.querySelector( 'input, select, textarea' ) || add ).focus();
			} else {
				add.focus();
			}
		} );
		form.addEventListener( 'reset', function () {
			while ( rows.children.length > start ) {
				rows.removeChild( rows.lastElementChild );
			}
			update();
		} );
		update();
	}

	/* Sending */

	function setMessage( form, state, html ) {
		var box = form.querySelector( '.smokyforms-message' );
		if ( ! box ) {
			return;
		}
		box.setAttribute( 'data-state', state );
		box.innerHTML = html;
		box.hidden = ! html;
	}

	function escapeHtml( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s;
		return d.innerHTML;
	}

	// Shows the next math question and clears the answer.
	function refreshMath( form, math ) {
		var q = form.querySelector( '.smokyforms-math-question' ), t = form.querySelector( 'input[name="smokyforms_math_token"]' ),
			input = form.querySelector( '.smokyforms-math-input' );
		if ( math && q && t ) {
			q.textContent = math.question;
			t.value = math.token;
		}
		if ( input ) {
			input.value = '';
		}
	}

	function resetCaptcha() {
		try {
			if ( window.grecaptcha ) {
				window.grecaptcha.reset();
			}
			if ( window.hcaptcha ) {
				window.hcaptcha.reset();
			}
		} catch ( e ) {}
	}

	function focusField( form, field ) {
		if ( form.smokyformsSteps ) {
			form.smokyformsSteps.goTo( field );
		}
		( field.querySelector( 'input:not([type="hidden"]), select, textarea, canvas' ) || field ).focus();
	}

	function submit( form, event ) {
		var fields = form.querySelectorAll( '.smokyforms-field' ),
			first = null, i, msg, button, label, data;

		event.preventDefault();
		// Enter on an earlier step moves to the next step.
		if ( form.smokyformsSteps && ! form.smokyformsSteps.last() ) {
			form.smokyformsSteps.next();
			return;
		}
		for ( i = 0; i < fields.length; i++ ) {
			msg = check( fields[ i ] );
			showError( fields[ i ], msg );
			if ( msg && ! first ) {
				first = fields[ i ];
			}
		}
		if ( first ) {
			track( form, 'error', { smokyforms_reason: 'validation' } );
			setMessage( form, 'error', '<p>' + escapeHtml( text.check ) + '</p>' );
			focusField( form, first );
			return;
		}

		button = form.querySelector( '.smokyforms-send' );
		label = button ? button.textContent : '';
		if ( button ) {
			button.disabled = true;
			button.textContent = text.sending;
		}
		form.setAttribute( 'aria-busy', 'true' );
		data = new FormData( form );

		fetch( form.getAttribute( 'data-endpoint' ), {
			method: 'POST',
			body: data,
			credentials: 'same-origin',
			headers: form.getAttribute( 'data-nonce' ) ? { 'X-WP-Nonce': form.getAttribute( 'data-nonce' ) } : {},
		} )
			.then( function ( r ) {
				return r.json().catch( function () {
					return { ok: false, message: text.failed };
				} );
			} )
			.then( function ( res ) {
				var key, field, focus = null, box;
				if ( res && res.ok ) {
					track( form, 'submit', res.quiz ? { smokyforms_quiz_percent: res.quiz.percent, smokyforms_quiz_passed: res.quiz.passed ? 1 : 0 } : {} );
					if ( res.redirect ) {
						window.location.href = res.redirect;
						return;
					}
					form.reset();
					refreshMath( form, res.math );
					setMessage( form, 'success', res.message || '' );
					box = form.querySelector( '.smokyforms-message' );
					if ( box ) {
						box.setAttribute( 'tabindex', '-1' );
						box.focus();
					}
					resetCaptcha();
					return;
				}
				if ( res && res.errors ) {
					for ( key in res.errors ) {
						if ( Object.prototype.hasOwnProperty.call( res.errors, key ) ) {
							field = form.querySelector( '.smokyforms-field[data-field="' + key + '"]' );
							showError( field, res.errors[ key ] );
							if ( field && ! focus ) {
								focus = field;
							}
						}
					}
				}
				track( form, 'error', { smokyforms_reason: 'server' } );
				setMessage( form, 'error', '<p>' + escapeHtml( ( res && res.message ) || text.failed ) + '</p>' );
				if ( res && ! focus && ! ( res.errors && Object.keys( res.errors ).length ) ) {
					// Not a field problem (for example a wrong answer): ask a new question.
					refreshMath( form, res.math );
				}
				if ( focus ) {
					focusField( form, focus );
				}
				resetCaptcha();
			} )
			.catch( function () {
				setMessage( form, 'error', '<p>' + escapeHtml( text.failed ) + '</p>' );
			} )
			.then( function () {
				form.removeAttribute( 'aria-busy' );
				if ( button ) {
					button.disabled = false;
					button.textContent = label;
				}
			} );
	}

	function setupChained( form, box ) {
		var tree = [], selects = box.querySelectorAll( 'select' ), k;
		try {
			tree = JSON.parse( box.getAttribute( 'data-tree' ) || '[]' );
		} catch ( e ) {
			tree = [];
		}
		function choices( level ) {
			var list = tree, i, j, found;
			for ( i = 0; i < level; i++ ) {
				found = null;
				for ( j = 0; j < list.length; j++ ) {
					if ( list[ j ].v === selects[ i ].value ) {
						found = list[ j ];
						break;
					}
				}
				if ( ! found ) {
					return [];
				}
				list = found.c;
			}
			return list;
		}
		function fill( level, keep ) {
			var sel = selects[ level ], list = choices( level ), current = keep ? sel.value : '', j, o, ok = false;
			while ( sel.options.length > 1 ) {
				sel.remove( 1 );
			}
			for ( j = 0; j < list.length; j++ ) {
				o = document.createElement( 'option' );
				o.value = list[ j ].v;
				o.textContent = list[ j ].v;
				sel.appendChild( o );
				if ( list[ j ].v === current ) {
					ok = true;
				}
			}
			sel.value = ok ? current : '';
			sel.disabled = level > 0 && ! list.length;
		}
		function refresh( from, keep ) {
			var i;
			for ( i = from; i < selects.length; i++ ) {
				fill( i, keep );
			}
		}
		refresh( 0, true );
		box.addEventListener( 'change', function ( e ) {
			for ( k = 0; k < selects.length; k++ ) {
				if ( selects[ k ] === e.target ) {
					refresh( k + 1, false );
				}
			}
		} );
		form.addEventListener( 'reset', function () {
			setTimeout( function () {
				refresh( 0, false );
			}, 0 );
		} );
	}

	function setup( form ) {
		var groups = form.querySelectorAll( '.smokyforms-repeater' ), i, ref = form.querySelector( '[name="smokyforms_referrer"]' );
		if ( ref ) {
			ref.value = document.referrer || '';
		}
		for ( i = 0; i < groups.length; i++ ) {
			setupRepeater( form, groups[ i ] );
		}
		groups = form.querySelectorAll( '.smokyforms-ranking' );
		for ( i = 0; i < groups.length; i++ ) {
			setupRanking( groups[ i ] );
		}
		groups = form.querySelectorAll( '.smokyforms-chained' );
		for ( i = 0; i < groups.length; i++ ) {
			setupChained( form, groups[ i ] );
		}
		track( form, 'view' );
		form.addEventListener( 'change', function once() {
			track( form, 'start' );
			form.removeEventListener( 'change', once );
		} );
		// Lets add-ons check one field the way the form does and show its error.
		form.smokyformsCheck = function ( field ) {
			var msg = check( field );
			showError( field, msg );
			return ! msg;
		};
		form.addEventListener( 'submit', function ( e ) {
			submit( form, e );
		} );
		form.addEventListener( 'change', function ( e ) {
			var field = fieldOf( e.target );
			applyLogic( form );
			refreshReview( form );
			// Clear an error as soon as the visitor fixes the field.
			if ( field && field.classList.contains( 'smokyforms-has-error' ) ) {
				showError( field, check( field ) );
			}
		} );
		form.addEventListener( 'input', function ( e ) {
			var field = fieldOf( e.target );
			if ( e.target.type === 'range' ) {
				showRange( e.target );
			}
			applyLogic( form );
			refreshReview( form );
			if ( field && field.classList.contains( 'smokyforms-has-error' ) && ! check( field ) ) {
				showError( field, '' );
			}
		} );
		form.addEventListener( 'reset', function () {
			setTimeout( function () {
				applyLogic( form );
				if ( form.smokyformsSteps ) {
					form.smokyformsSteps.reset();
				}
			}, 0 );
		} );
		setupSteps( form );
		applyLogic( form );
	}

	function init() {
		var forms = document.querySelectorAll( 'form.smokyforms' ), i;
		for ( i = 0; i < forms.length; i++ ) {
			if ( window.fetch && window.FormData ) {
				setup( forms[ i ] );
			}
		}
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
