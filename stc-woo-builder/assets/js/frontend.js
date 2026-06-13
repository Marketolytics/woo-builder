/**
 * Ganexa Woo Builder — frontend behaviour.
 *
 * Handles: enquiry popup + submit, quick view, live search, AJAX filter,
 * load more / infinite scroll, and Swiper carousel init.
 *
 * Global config object: window.STCWB (ajaxUrl, nonce, popup, i18n, colors).
 */
( function ( $ ) {
	'use strict';

	var CFG = window.STCWB || {};

	/* ------------------------------------------------------------------ *
	 * Small AJAX helper (form-encoded POST to admin-ajax).
	 * ------------------------------------------------------------------ */
	function ajax( action, data ) {
		data = data || {};
		data.action = action;
		data.nonce = CFG.nonce;
		return $.post( CFG.ajaxUrl, data );
	}

	/* ================================================================== *
	 * ENQUIRY POPUP
	 * ================================================================== */
	var Enquiry = {
		modal: null,

		init: function () {
			this.modal = document.getElementById( 'stcwb-enquiry-modal' );
			if ( ! this.modal ) { return; }

			// Open via any enquire button (delegated for AJAX-loaded cards).
			$( document ).on( 'click', '[data-stcwb-enquire]', function ( e ) {
				e.preventDefault();
				Enquiry.open( this );
			} );

			// Submit handler.
			$( this.modal ).on( 'submit', '.stcwb-enquiry-form', function ( e ) {
				e.preventDefault();
				Enquiry.submit( this );
			} );
		},

		open: function ( btn ) {
			var $m = $( this.modal );
			$m.find( 'input[name="product_id"]' ).val( btn.getAttribute( 'data-product-id' ) || '' );
			$m.find( 'input[name="product_name"]' ).val( btn.getAttribute( 'data-product-name' ) || '' );
			$m.find( 'input[name="product_sku"]' ).val( btn.getAttribute( 'data-product-sku' ) || '' );
			$m.find( 'input[name="product_url"]' ).val( btn.getAttribute( 'data-product-url' ) || '' );

			$m.find( '.stcwb-enquiry-product__name' ).text( btn.getAttribute( 'data-product-name' ) || '' );
			var sku = btn.getAttribute( 'data-product-sku' );
			$m.find( '.stcwb-enquiry-product__sku' ).text( sku ? ( 'SKU: ' + sku ) : '' );

			// Reset form state.
			var form = $m.find( '.stcwb-enquiry-form' )[ 0 ];
			if ( form ) { form.reset(); }
			$m.find( '.stcwb-form__feedback' ).removeClass( 'is-error is-success' ).text( '' );
			$m.find( '.stcwb-field' ).removeClass( 'stcwb-field--error' );

			Modal.show( this.modal );
		},

		submit: function ( form ) {
			var $form = $( form );
			var $feedback = $form.find( '.stcwb-form__feedback' );
			var $submit = $form.find( '.stcwb-submit-btn' );

			// Client-side required validation.
			var valid = true;
			$form.find( '[required]' ).each( function () {
				var $field = $( this ).closest( '.stcwb-field' );
				var ok;
				if ( this.type === 'checkbox' || this.type === 'radio' ) {
					ok = this.checked;
				} else {
					ok = !! this.value.trim();
				}
				if ( ! ok ) {
					$field.addClass( 'stcwb-field--error' );
					valid = false;
				} else {
					$field.removeClass( 'stcwb-field--error' );
				}
			} );

			if ( ! valid ) {
				$feedback.addClass( 'is-error' ).text( ( CFG.i18n && CFG.i18n.required ) || 'Required.' );
				return;
			}

			var originalLabel = $submit.text();
			$submit.prop( 'disabled', true ).text( ( CFG.i18n && CFG.i18n.sending ) || 'Sending…' );
			$feedback.removeClass( 'is-error is-success' ).text( '' );

			ajax( 'stcwb_submit_enquiry', $form.serializeObject() )
				.done( function ( res ) {
					if ( res && res.success ) {
						$feedback.addClass( 'is-success' ).text( res.data.message );
						form.reset();
						setTimeout( function () { Modal.hide( Enquiry.modal ); }, 1800 );
					} else {
						$feedback.addClass( 'is-error' ).text( ( res && res.data && res.data.message ) || 'Error.' );
					}
				} )
				.fail( function ( xhr ) {
					var msg = ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || 'Network error.';
					$feedback.addClass( 'is-error' ).text( msg );
				} )
				.always( function () {
					$submit.prop( 'disabled', false ).text( originalLabel );
				} );
		}
	};

	/* serializeObject helper for cleaner POST data */
	$.fn.serializeObject = function () {
		var obj = {};
		$.each( this.serializeArray(), function () {
			obj[ this.name ] = this.value;
		} );
		return obj;
	};

	/* ================================================================== *
	 * QUICK VIEW
	 * ================================================================== */
	var QuickView = {
		modal: null,

		init: function () {
			this.modal = document.getElementById( 'stcwb-quickview-modal' );
			if ( ! this.modal ) { return; }

			$( document ).on( 'click', '[data-stcwb-quickview]', function ( e ) {
				e.preventDefault();
				QuickView.open( this.getAttribute( 'data-product-id' ) );
			} );
		},

		open: function ( productId ) {
			var $body = $( this.modal ).find( '.stcwb-modal__body' );
			$body.html( '<span class="stcwb-spinner"></span>' );
			Modal.show( this.modal );

			ajax( 'stcwb_quick_view', { product_id: productId } )
				.done( function ( res ) {
					if ( res && res.success ) {
						$body.html( res.data.html );
					} else {
						$body.html( '<p>' + ( ( CFG.i18n && CFG.i18n.noResults ) || 'Not found.' ) + '</p>' );
					}
				} )
				.fail( function () {
					$body.html( '<p>' + ( ( CFG.i18n && CFG.i18n.noResults ) || 'Error.' ) + '</p>' );
				} );
		}
	};

	/* ================================================================== *
	 * MODAL UTILITIES (shared)
	 * ================================================================== */
	var Modal = {
		init: function () {
			$( document ).on( 'click', '[data-stcwb-close]', function () {
				Modal.hide( $( this ).closest( '.stcwb-modal' )[ 0 ] );
			} );
			$( document ).on( 'keydown', function ( e ) {
				if ( e.key === 'Escape' ) {
					$( '.stcwb-modal:not([hidden])' ).each( function () { Modal.hide( this ); } );
				}
			} );
		},
		show: function ( el ) {
			if ( ! el ) { return; }
			el.hidden = false;
			document.body.style.overflow = 'hidden';
		},
		hide: function ( el ) {
			if ( ! el ) { return; }
			el.hidden = true;
			document.body.style.overflow = '';
		}
	};

	/* ================================================================== *
	 * LIVE SEARCH
	 * ================================================================== */
	var Search = {
		init: function () {
			$( '[data-stcwb-search]' ).each( function () {
				Search.bind( this );
			} );
		},

		bind: function ( el ) {
			var $wrap = $( el );
			var cfg = $wrap.data( 'config' ) || {};
			var $input = $wrap.find( '.stcwb-search__input' );
			var $results = $wrap.find( '.stcwb-search__results' );
			var timer = null;

			$input.on( 'input', function () {
				var term = $.trim( this.value );
				clearTimeout( timer );

				if ( term.length < ( cfg.minChars || 3 ) ) {
					$results.attr( 'hidden', true ).empty();
					return;
				}

				timer = setTimeout( function () {
					ajax( 'stcwb_search', { term: term, max: cfg.maxResults || 8 } )
						.done( function ( res ) {
							Search.render( $results, ( res && res.data && res.data.results ) || [] );
						} );
				}, 280 );
			} );

			// Close results on outside click.
			$( document ).on( 'click', function ( e ) {
				if ( ! $wrap.is( e.target ) && $wrap.has( e.target ).length === 0 ) {
					$results.attr( 'hidden', true );
				}
			} );
		},

		render: function ( $results, items ) {
			if ( ! items.length ) {
				$results.html( '<div class="stcwb-search__empty">' + ( ( CFG.i18n && CFG.i18n.noResults ) || 'No products found.' ) + '</div>' ).removeAttr( 'hidden' );
				return;
			}
			var html = '';
			items.forEach( function ( p ) {
				html += '<a class="stcwb-search__item" href="' + p.url + '">' +
					'<img src="' + p.thumbnail + '" alt="" />' +
					'<span>' +
						'<span class="stcwb-search__item-name">' + escapeHtml( p.name ) + '</span>' +
						'<span class="stcwb-search__item-meta">' + ( p.sku ? ( 'SKU: ' + escapeHtml( p.sku ) + ' · ' ) : '' ) + ( p.price || '' ) + '</span>' +
					'</span>' +
				'</a>';
			} );
			$results.html( html ).removeAttr( 'hidden' );
		}
	};

	/* ================================================================== *
	 * GRID: LOAD MORE / INFINITE SCROLL
	 * ================================================================== */
	var Grid = {
		init: function () {
			$( '[data-stcwb-grid]' ).each( function () {
				Grid.bind( this );
			} );
		},

		bind: function ( el ) {
			var $wrap = $( el );
			var config = $wrap.data( 'config' ) || {};
			var $grid = $wrap.find( '.stcwb-grid' );
			var type = config.pagination;

			$wrap.data( 'stcwbConfig', config );

			if ( type === 'load_more' ) {
				$wrap.find( '.stcwb-loadmore-btn' ).on( 'click', function () {
					Grid.loadNext( $wrap, $grid, $( this ) );
				} );
			}

			if ( type === 'infinite_scroll' ) {
				var trigger = $wrap.find( '.stcwb-infinite-trigger' )[ 0 ];
				if ( trigger && 'IntersectionObserver' in window ) {
					var observer = new IntersectionObserver( function ( entries ) {
						entries.forEach( function ( entry ) {
							if ( entry.isIntersecting && ! $wrap.data( 'loading' ) ) {
								Grid.loadNext( $wrap, $grid, null );
							}
						} );
					}, { rootMargin: '300px' } );
					observer.observe( trigger );
				}
			}
		},

		loadNext: function ( $wrap, $grid, $btn ) {
			var config = $wrap.data( 'stcwbConfig' );
			var current = parseInt( $wrap.attr( 'data-page' ) || '1', 10 );
			var next = current + 1;

			if ( next > ( config.maxPages || 1 ) ) {
				if ( $btn ) { $btn.prop( 'disabled', true ).hide(); }
				return;
			}

			$wrap.data( 'loading', true );
			var $spinner = $wrap.find( '.stcwb-spinner' ).removeAttr( 'hidden' );

			ajax( 'stcwb_load_more', {
				config: JSON.stringify( config ),
				page: next,
				filters: JSON.stringify( $wrap.data( 'stcwbFilters' ) || {} )
			} )
				.done( function ( res ) {
					if ( res && res.success && res.data.html ) {
						$grid.append( res.data.html );
						$wrap.attr( 'data-page', res.data.page );
						if ( res.data.page >= res.data.maxPages && $btn ) {
							$btn.prop( 'disabled', true ).hide();
						}
					}
				} )
				.always( function () {
					$wrap.data( 'loading', false );
					$spinner.attr( 'hidden', true );
				} );
		}
	};

	/* ================================================================== *
	 * AJAX FILTER
	 * ================================================================== */
	var Filter = {
		init: function () {
			$( '[data-stcwb-filter]' ).on( 'submit', function ( e ) {
				e.preventDefault();
				Filter.apply( this );
			} );
			$( '[data-stcwb-filter]' ).on( 'reset', function () {
				var form = this;
				setTimeout( function () { Filter.apply( form ); }, 10 );
			} );
		},

		collect: function ( form ) {
			var $form = $( form );
			var filters = {};

			$form.find( '.stcwb-filter__group[data-filter-field]' ).each( function () {
				var field = $( this ).data( 'filter-field' );
				var values = [];
				$( this ).find( '.stcwb-filter__checkbox:checked' ).each( function () {
					values.push( this.value );
				} );
				if ( values.length ) { filters[ field ] = values; }
			} );

			var min = $form.find( '.stcwb-filter__price-min' ).val();
			var max = $form.find( '.stcwb-filter__price-max' ).val();
			if ( min !== '' && min !== undefined ) { filters.price_min = min; }
			if ( max !== '' && max !== undefined ) { filters.price_max = max; }

			return filters;
		},

		apply: function ( form ) {
			var $form = $( form );
			var target = $form.data( 'target' );
			var $wrap = target ? $( '[data-widget-id="' + target + '"]' ) : $( '[data-stcwb-grid]' ).first();
			if ( ! $wrap.length ) { return; }

			var config = $wrap.data( 'stcwbConfig' ) || $wrap.data( 'config' );
			var $grid = $wrap.find( '.stcwb-grid' );
			var filters = Filter.collect( form );

			$wrap.data( 'stcwbFilters', filters );
			$wrap.attr( 'data-page', 1 );
			$grid.css( 'opacity', .4 );

			ajax( 'stcwb_filter', {
				config: JSON.stringify( config ),
				page: 1,
				filters: JSON.stringify( filters )
			} )
				.done( function ( res ) {
					if ( res && res.success ) {
						$grid.html( res.data.html || ( '<p class="stcwb-empty">' + ( ( CFG.i18n && CFG.i18n.noResults ) || 'No products found.' ) + '</p>' ) );
						config.maxPages = res.data.maxPages;
						$wrap.data( 'stcwbConfig', config );
					}
				} )
				.always( function () {
					$grid.css( 'opacity', 1 );
				} );
		}
	};

	/* ================================================================== *
	 * SWIPER CAROUSEL
	 * ================================================================== */
	var Carousel = {
		init: function () {
			if ( typeof Swiper === 'undefined' ) { return; }

			$( '[data-stcwb-carousel]' ).each( function () {
				var cfg = $( this ).data( 'config' ) || {};
				var opts = {
					slidesPerView: cfg.slidesPerView || 1,
					spaceBetween: 24,
					loop: !! cfg.loop,
					breakpoints: cfg.breakpoints || {}
				};

				if ( cfg.autoplay ) {
					opts.autoplay = { delay: ( cfg.autoplay.delay || 3500 ), disableOnInteraction: false };
				}
				if ( cfg.dots ) {
					opts.pagination = { el: this.querySelector( '.swiper-pagination' ), clickable: true };
				}
				if ( cfg.arrows ) {
					opts.navigation = {
						nextEl: this.querySelector( '.swiper-button-next' ),
						prevEl: this.querySelector( '.swiper-button-prev' )
					};
				}

				// eslint-disable-next-line no-new
				new Swiper( this, opts );
			} );
		}
	};

	/* ------------------------------------------------------------------ *
	 * Utility: escape HTML.
	 * ------------------------------------------------------------------ */
	function escapeHtml( str ) {
		return String( str == null ? '' : str ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Boot.
	 * ------------------------------------------------------------------ */
	function boot() {
		Modal.init();
		Enquiry.init();
		QuickView.init();
		Search.init();
		Grid.init();
		Filter.init();
		Carousel.init();
	}

	$( boot );

	// Re-init carousels rendered inside the Elementor editor preview.
	$( window ).on( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend ) {
			elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function () {
				Carousel.init();
				Grid.init();
			} );
		}
	} );

} )( jQuery );
