( function () {
	const { __, sprintf } = wp.i18n;

	document.addEventListener( 'change', ( event ) => {
		const target = event.target;
		const isFeeRecovery = target.matches(
			'#wcdp_fee_recovery, .wcdp-donation-upsell__input'
		);
		const feeRecoveryChecked =
			document.querySelector( '#wcdp_fee_recovery' )?.checked === true;

		if ( isFeeRecovery || feeRecoveryChecked ) {
			triggerCheckoutUpdate();
		}
	} );

	if ( ! document.querySelector( '.wcdp-form' ) ) {
		return;
	}

	function initializeVariationOptionWidths() {
		document
			.querySelectorAll( '.variations .wcdp_options' )
			.forEach( ( list ) => {
				let widestLabel = 0;

				list.querySelectorAll( 'label' ).forEach( ( label ) => {
					const measuringLabel = label.cloneNode( true );
					measuringLabel.style.cssText =
						'position:absolute;visibility:hidden;width:max-content;max-width:none;white-space:nowrap';
					label.parentElement.append( measuringLabel );
					widestLabel =
						Math.max(
							widestLabel,
							measuringLabel.getBoundingClientRect().width
						) + 20; // add 10px for padding
					measuringLabel.remove();
				} );

				if ( widestLabel > 0 ) {
					list.style.setProperty(
						'--wcdp-variation-option-width',
						`${ Math.ceil( widestLabel ) }px`
					);
				}
			} );
	}

	let currentFormData;

	const serializeForm = ( form ) =>
		new URLSearchParams( new FormData( form ) ).toString();

	function getDonationForm( context ) {
		const contextNode = context?.target || context;
		if ( contextNode?.closest ) {
			const scopedForm = contextNode.closest(
				'form.wcdp-choose-donation'
			);
			if ( scopedForm ) {
				return scopedForm;
			}
		}

		return document.querySelector( 'form.wcdp-choose-donation' );
	}

	const overlayStepState = new WeakMap();

	function getOverlayStepRoot( form ) {
		return (
			form?.closest( '.wcdp' ) ||
			form?.closest( '.wc-donation-platform' ) ||
			null
		);
	}

	function ensureOverlayStepBackButton( form, step ) {
		if (
			! step.classList.contains( 'wcdp-overlay-step' ) ||
			step.hasAttribute( 'data-wcdp-overlay-step-no-back' ) ||
			step.querySelector( '.wcdp-overlay-step-back-wrap' )
		) {
			return;
		}

		const wrap = document.createElement( 'div' );
		wrap.className = 'wcdp-overlay-step-back-wrap';

		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wcdp-overlay-step-back';
		button.setAttribute(
			'aria-label',
			__( 'Go to previous step', 'wc-donation-platform' )
		);
		button.innerHTML =
			'<svg class="wcdp-overlay-step-back-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M15.05 18.2 8.95 12l6.1-6.2"/></svg>';
		button.addEventListener( 'click', () => {
			hideOverlayStep( form, step );
		} );

		wrap.appendChild( button );
		step.prepend( wrap );
	}

	function getOverlayStepFocusTarget( step ) {
		const candidates = step.querySelectorAll(
			'input:not([type="hidden"]), button, a[href], [tabindex]:not([tabindex="-1"])'
		);
		for ( const candidate of candidates ) {
			if ( ! candidate.closest( '.wcdp-overlay-step-back-wrap' ) ) {
				return candidate;
			}
		}
		return step;
	}

	function showOverlayStep( form, step ) {
		const root = getOverlayStepRoot( form );
		if ( ! root || ! step ) {
			return false;
		}

		if ( step.parentElement !== root ) {
			root.append( step );
		}

		ensureOverlayStepBackButton( form, step );

		const previousState = overlayStepState.get( root );
		const childAttributes = previousState?.childAttributes || new Map();
		Array.from( root.children ).forEach( ( child ) => {
			if ( ! childAttributes.has( child ) ) {
				childAttributes.set( child, {
					hidden: child.hidden,
					ariaHidden: child.getAttribute( 'aria-hidden' ),
				} );
			}
		} );
		Array.from( root.children ).forEach( ( overlayStep ) => {
			if ( overlayStep === step ) {
				overlayStep.hidden = false;
				overlayStep.setAttribute( 'aria-hidden', 'false' );
			} else if (
				overlayStep.classList.contains( 'wcdp-overlay-step' )
			) {
				overlayStep.hidden = true;
				overlayStep.setAttribute( 'aria-hidden', 'true' );
			} else {
				overlayStep.setAttribute( 'aria-hidden', 'true' );
			}
		} );

		root.classList.add( 'wcdp-show-overlay-step' );
		overlayStepState.set( root, {
			step,
			childAttributes,
			focusedElement:
				previousState?.focusedElement || document.activeElement,
		} );

		const focusTarget = getOverlayStepFocusTarget( step );
		if ( focusTarget === step && ! step.hasAttribute( 'tabindex' ) ) {
			step.tabIndex = -1;
		}
		focusTarget.focus( { preventScroll: true } );
		document.dispatchEvent(
			new CustomEvent( 'wcdp_overlay_step_shown', {
				detail: { form, step },
			} )
		);
		return true;
	}

	function hideOverlayStep( form, step, restoreFocus = true ) {
		const root = getOverlayStepRoot( form );
		const state = root ? overlayStepState.get( root ) : null;
		if ( ! root || ! state || ( step && state.step !== step ) ) {
			return false;
		}

		state.childAttributes.forEach( ( attributes, child ) => {
			child.hidden = attributes.hidden;
			if ( attributes.ariaHidden === null ) {
				child.removeAttribute( 'aria-hidden' );
			} else {
				child.setAttribute( 'aria-hidden', attributes.ariaHidden );
			}
		} );
		root.classList.remove( 'wcdp-show-overlay-step' );
		overlayStepState.delete( root );
		if ( restoreFocus && state.focusedElement?.isConnected ) {
			state.focusedElement.focus( { preventScroll: true } );
		}
		document.dispatchEvent(
			new CustomEvent( 'wcdp_overlay_step_hidden', {
				detail: { form, step: state.step },
			} )
		);
		return true;
	}

	function requestPopupClose( overlay, trigger ) {
		const beforeClose = new CustomEvent( 'wcdp_before_popup_close', {
			cancelable: true,
			detail: {
				form: overlay?.querySelector( 'form.wcdp-choose-donation' ),
				overlay,
				trigger,
			},
		} );
		if ( ! document.dispatchEvent( beforeClose ) ) {
			return false;
		}

		const form = beforeClose.detail.form;
		if ( form ) {
			hideOverlayStep( form, null, false );
		}
		closePopupForm( overlay );
		return true;
	}

	window.WCDPOverlaySteps = Object.freeze( {
		show: showOverlayStep,
		hide: hideOverlayStep,
		submitStep: ( form, step ) => {
			if ( ! form || ! checkFormValidity( form, true ) ) {
				return false;
			}
			currentFormData = serializeForm( form );
			submitDonationForm( step, form );
			return true;
		},
		closePopup: ( context ) => {
			const overlay =
				context?.closest?.( '.wcdp-overlay' ) ||
				( context?.matches?.( '.wcdp-overlay' ) ? context : null ) ||
				document.querySelector( '.wcdp-overlay' );
			if ( overlay ) {
				const form = context?.matches?.( 'form.wcdp-choose-donation' )
					? context
					: overlay.querySelector( 'form.wcdp-choose-donation' );
				if ( form ) {
					hideOverlayStep( form, null, false );
				}
				closePopupForm( overlay );
			}
		},
	} );

	function getAmountValidationMessage( amountInput ) {
		const minValue = Number( amountInput.min );
		const hasValidMin = Number.isFinite( minValue ) && minValue > 0;

		if ( amountInput.validity.valueMissing ) {
			return __(
				'Please provide a donation amount above.',
				'wc-donation-platform'
			);
		}

		if ( amountInput.validity.rangeUnderflow && hasValidMin ) {
			return sprintf(
				__(
					// translators: %s is the minimum donation amount
					'Please enter a donation amount of at least %s.',
					'wc-donation-platform'
				),
				minValue
			);
		}

		if ( amountInput.validity.rangeOverflow ) {
			return sprintf(
				// translators: %s is the maximum donation amount
				__( 'Maximum donation amount is %s.', 'wc-donation-platform' ),
				amountInput.max
			);
		}

		if ( amountInput.validity.stepMismatch ) {
			return sprintf(
				__(
					// translators: %s is the step value for the donation amount
					'Please enter an amount in increments of %s.',
					'wc-donation-platform'
				),
				amountInput.step
			);
		}

		return __(
			'Please enter a valid donation amount.',
			'wc-donation-platform'
		);
	}

	function validateAmountSelection( form, showValidationMessage = true ) {
		const amountInput = form.querySelector(
			'input[name="wcdp-donation-amount"]'
		);
		if ( ! amountInput ) {
			return false;
		}
		const isValid = amountInput.checkValidity();

		const message = isValid
			? ''
			: getAmountValidationMessage( amountInput );

		const noticeEl = form.querySelector( '.wcdp-amount-notice' );

		updateErrorMessage(
			noticeEl,
			isValid,
			message,
			showValidationMessage,
			amountInput
		);
		return isValid;
	}

	//Send donation selection form
	async function submitDonationForm( step, context, options = {} ) {
		const { showValidationMessage = true } = options;
		const formElement = getDonationForm( context );
		if ( ! formElement ) {
			return;
		}

		if ( checkFormValidity( formElement, showValidationMessage ) ) {
			const beforeSubmit = new CustomEvent( 'wcdp_before_step_submit', {
				cancelable: true,
				detail: { form: formElement, step },
			} );
			if ( ! document.dispatchEvent( beforeSubmit ) ) {
				return;
			}

			const spinner = formElement.querySelector( '#wcdp-spinner' );
			const ajaxButton = formElement.querySelector( '#wcdp-ajax-button' );
			if ( spinner ) {
				spinner.style.display = 'block';
			}
			if ( ajaxButton ) {
				ajaxButton.style.display = 'none';
			}

			const formData = serializeForm( formElement );
			const action =
				formElement.getAttribute( 'action' ) || window.location.href;

			try {
				const response = await fetch( action, {
					method: 'POST',
					headers: {
						'Content-Type':
							'application/x-www-form-urlencoded; charset=UTF-8',
					},
					body: formData,
					credentials: 'same-origin',
				} );

				const payload = await response.json();

				switch ( payload.success ) {
					case true:
						document
							.querySelectorAll( '.woocommerce-error' )
							.forEach( ( node ) => {
								node.remove();
							} );
						document.body.dispatchEvent(
							new CustomEvent( 'update_checkout' )
						);
						if ( ajaxButton ) {
							ajaxButton.style.display = 'block';
						}
						if ( spinner ) {
							spinner.style.display = 'none';
						}

						const createAccount =
							document.querySelector( '#createaccount' );
						if ( createAccount ) {
							if ( payload.recurring ) {
								createAccount.checked = true;
								createAccount.dispatchEvent(
									new Event( 'change', { bubbles: true } )
								);
							}
						}

						document
							.querySelectorAll(
								'.create-account:has(#createaccount)'
							)
							.forEach( ( node ) => {
								const nodeEl = node;
								if ( payload.recurring ) {
									nodeEl.style.display = 'none';
								} else {
									nodeEl.style.display = '';
								}
							} );

						hideOverlayStep( formElement, null, false );
						jumpToStep( step );
						break;
					default:
						hideOverlayStep( formElement, null, false );
						handleFormSubmitError(
							payload.message,
							payload.reload,
							payload.newParams
						);
						break;
				}
			} catch ( error ) {
				if ( spinner ) {
					spinner.style.display = 'none';
				}
				hideOverlayStep( formElement, null, false );
				console.error( 'Donation form submission error:', error );
				handleFormSubmitError(
					__(
						'An unexpected error occurred. Please reload the page and try again. If the problem persists, please contact our support team.',
						'wc-donation-platform'
					) || 'An unexpected error occurred.'
				);
			}
		}
	}

	function updateErrorMessage(
		noticeEl,
		isValid,
		message = '',
		showValidationMessage = false,
		focusElement = null
	) {
		if ( ! noticeEl ) {
			return;
		}

		if ( isValid ) {
			noticeEl.style.display = 'none';
			noticeEl.textContent = ''; // Clear stale text
			return;
		}

		if ( ! showValidationMessage ) {
			return;
		}

		noticeEl.textContent = message;
		noticeEl.style.display = 'block';

		scrollToElementWithOffset( noticeEl, 200 );
		if ( focusElement ) {
			focusElement.focus();
		}
	}

	function showRequiredNotice( firstInvalid ) {
		const noticeEl = document.querySelector(
			'.wcdp-step-2 .wcdp-invalid-field-notice'
		);
		if ( ! noticeEl || ! firstInvalid ) {
			return;
		}
		firstInvalid.append( noticeEl );
	}

	// Return true if the donation form is filled in correctly
	function checkFormValidity( context, showValidationMessage = true ) {
		const form = getDonationForm( context );
		if ( ! form ) {
			return false;
		}

		const variation = form.querySelector( '#variation_id' );
		try {
			const isFormValid = form.checkValidity();

			const isAmountValid = validateAmountSelection(
				form,
				showValidationMessage
			);
			if ( variation ) {
				updateErrorMessage(
					form.querySelector( '.wcdp-variation-error' ),
					false,
					variation.value === ''
						? __(
								'Please select a donation option before proceeding.',
								'wc-donation-platform'
							)
						: '',
					showValidationMessage
				);
			}
			return (
				isFormValid &&
				isAmountValid &&
				( ! variation || variation.value !== '' )
			);
		} catch ( e ) {
			return false;
		}
	}

	function findScrollableAncestor( el ) {
		let node = el;
		while (
			node &&
			node !== document.body &&
			node !== document.documentElement
		) {
			const style = window.getComputedStyle( node );
			if (
				/(auto|scroll)/.test(
					style.overflow + style.overflowY + style.overflowX
				)
			) {
				return node;
			}
			node = node.parentElement;
		}
		return document.scrollingElement || document.documentElement || window;
	}

	function scrollToElementWithOffset( el, offset = 200 ) {
		if ( ! el ) {
			return;
		}
		try {
			const rect = el.getBoundingClientRect();
			let absoluteTop = rect.top + window.pageYOffset - offset;
			if ( absoluteTop < 0 ) {
				absoluteTop = 0;
			}
			const ancestor = findScrollableAncestor( el );
			const behavior = 'smooth';
			if (
				ancestor === document.scrollingElement ||
				ancestor === document.documentElement ||
				ancestor === window
			) {
				window.scrollTo( { top: absoluteTop, behavior } );
			} else {
				// scroll the ancestor so the element is visible with offset
				const ancestorRect = ancestor.getBoundingClientRect();
				let scrollTop =
					ancestor.scrollTop +
					( rect.top - ancestorRect.top ) -
					offset;
				if ( scrollTop < 0 ) {
					scrollTop = 0;
				}
				ancestor.scrollTo( { top: scrollTop, behavior } );
			}
		} catch ( e ) {
			// ignore
		}
	}

	function focusFirstFocusableInStep( stepEl ) {
		stepEl
			.querySelector(
				'input:not([disabled]):not([type="hidden"]), button:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])'
			)
			?.focus();
	}

	/**
	 * Add error message banner to Dom
	 * @param message
	 * @param reload
	 * @param newParams
	 */
	function handleFormSubmitError(
		message = 'An unexpected error occurred. Please reload the page and try again. If the problem persists, please contact our support team.',
		reload = true,
		newParams = false
	) {
		if ( ! reload ) {
			const ajaxButton = document.querySelector( '#wcdp-ajax-button' );
			if ( ajaxButton ) {
				ajaxButton.style.display = 'block';
			}
		}

		if ( newParams ) {
			window.alert( message );
			const currentUrl = new URL( window.location.href );
			Object.entries( newParams ).forEach( ( [ key, value ] ) => {
				currentUrl.searchParams.set( key, value );
			} );
			window.location.href = currentUrl.toString();
			return;
		}

		const spinner = document.querySelector( '#wcdp-spinner' );
		if ( spinner ) {
			spinner.style.display = 'none';
		}

		const existingError = document.querySelector( '#wcdp-ajax-error' );
		if ( existingError ) {
			existingError.remove();
		}

		const checkoutForm = document.querySelector(
			'form.checkout.woocommerce-checkout'
		);
		if ( checkoutForm ) {
			const list = document.createElement( 'ul' );
			list.className = 'woocommerce-error';
			list.id = 'wcdp-ajax-error';
			list.setAttribute( 'role', 'alert' );

			const item = document.createElement( 'li' );
			item.textContent = message;
			list.appendChild( item );

			checkoutForm.prepend( list );
		}
	}

	/**
	 * Submit step 1 form automatically for style 2 and on checkout
	 */
	let time = 0;
	function autoSubmitDonationSelection( formElement ) {
		const serialized = serializeForm( formElement );
		if ( currentFormData !== serialized ) {
			time++;
			currentFormData = serialized;
			setTimeout( () => {
				time--;
				if ( time === 0 && checkFormValidity( formElement, false ) ) {
					submitDonationForm( undefined, formElement, {
						showValidationMessage: false,
					} );
				}
			}, 1300 );
		}
	}

	/**
	 * Handle update of express checkout amount for Stripe Apple/Google Pay & PayPal
	 */
	let expresstime = 0;
	let currentprice = 0;
	document
		.querySelector( '.wcdp-body' )
		?.addEventListener( 'input', function () {
			const button = document.querySelector(
				'.wcdp-body .single_add_to_cart_button'
			);
			const form = document.querySelector( '#wcdp-get-send' );
			const amountInput = document.querySelector(
				'input[name="wcdp-donation-amount"]'
			);

			if ( button && form && form.checkValidity() ) {
				button.classList.remove( 'disabled' );
			} else if ( button ) {
				button.classList.add( 'disabled' );
			}

			document
				.querySelectorAll( '.wcdp-express-amount' )
				.forEach( ( field ) => {
					field.value = amountInput ? amountInput.value : '';
				} );

			expresstime++;
			setTimeout( () => {
				expresstime--;
				const currentValue = amountInput ? amountInput.value : '';
				if ( expresstime === 0 && currentprice !== currentValue ) {
					currentprice = currentValue;
					document.body.dispatchEvent(
						new CustomEvent( 'woocommerce_variation_has_changed' )
					);
					if ( button ) {
						button.classList.toggle( 'wcdp_price_changed' );
					}
				}
			}, 500 );
		} );

	// Next and back buttons
	let currentStep = 1;
	document
		.querySelectorAll(
			'.wcdp-form .wcdp-button[data-step], .wcdp-step[data-step]'
		)
		.forEach( ( button ) => {
			button.addEventListener( 'click', ( event ) => {
				const clickedStep = Number.parseInt(
					button.getAttribute( 'data-step' ),
					10
				);

				if ( currentStep === clickedStep || isNaN( clickedStep ) ) {
					return;
				}

				let targetStep = clickedStep;
				if ( currentStep === 1 && clickedStep === 3 ) {
					targetStep = 2;
				}

				if ( currentStep === 1 ) {
					event.preventDefault();
					const donationForm = getDonationForm( button );
					if ( ! checkFormValidity( donationForm, true ) ) {
						return;
					}

					const ajaxSend = donationForm
						? serializeForm( donationForm )
						: '';
					if ( currentFormData !== ajaxSend ) {
						currentFormData = ajaxSend;
						submitDonationForm( targetStep, donationForm );
						return;
					}
				}

				if ( currentStep === 2 && targetStep === 3 ) {
					const currentForm =
						button.closest( 'form' ) || getDonationForm( button );
					const validationScope = currentForm || document;

					const fields = Array.from(
						validationScope.querySelectorAll(
							'input:not([type="hidden"]), select, textarea'
						)
					).filter( ( field ) => isElementVisible( field ) );

					fields.forEach( ( field ) => {
						field.dispatchEvent(
							new Event( 'validate', { bubbles: true } )
						);
					} );

					const invalids = Array.from(
						validationScope.querySelectorAll(
							'.woocommerce-invalid'
						)
					).filter( ( field ) => isElementVisible( field ) );

					if ( invalids.length > 0 ) {
						const firstInvalid = invalids[ 0 ];
						showRequiredNotice( firstInvalid );
						scrollToElementWithOffset( firstInvalid, 200 );
						const focusable = firstInvalid.querySelector(
							'input, select, textarea, button'
						);
						if ( focusable ) {
							focusable.focus();
						}
						return;
					}
				}

				jumpToStep( targetStep );
			} );
		} );

	function jumpToStep( step ) {
		const root = document.documentElement;

		// Guard clause for invalid steps
		if ( step < 1 || step > 3 ) return;

		root.style.setProperty(
			'--wcdp-step-2',
			step >= 2 ? 'var(--wcdp-main-2)' : 'var(--wcdp-main)'
		);
		root.style.setProperty(
			'--wcdp-step-3',
			step === 3 ? 'var(--wcdp-main-2)' : 'var(--wcdp-main)'
		);

		document
			.querySelectorAll( '.wcdp-style5-active' )
			.forEach( ( node ) => {
				node.classList.remove( 'wcdp-style5-active' );
			} );

		const styleStep = document.querySelector(
			`#wcdp-style5-step-${ step }`
		);
		if ( styleStep ) {
			styleStep.classList.add( 'wcdp-style5-active' );
		}

		const progressBar = document.querySelector( '#wcdp-progress-bar' );
		if ( progressBar ) {
			progressBar.style.width = `${ 33.33 * ( Number.parseInt( step, 10 ) - 1 ) }%`;
		}

		const stepEl = document.getElementById( `wcdp-step-${ step }` );
		if ( stepEl ) {
			document.querySelectorAll( '.wcdp-tab' ).forEach( ( tab ) => {
				tab.style.display = 'none';
			} );
			stepEl.style.display = 'block';
			scrollToElementWithOffset( stepEl, 200 );
			focusFirstFocusableInStep( stepEl );
			currentStep = step;
		}
	}

	let expressHeadingTimeout = 10;
	//initialize WCDP in Frontend
	document.addEventListener( 'DOMContentLoaded', () => {
		initializeVariationOptionWidths();

		const spinners = document.querySelectorAll( '.wcdp-loader' );
		const forms = document.querySelectorAll( '.wc-donation-platform' );

		//show the forms and hide the spinners
		spinners.forEach( ( spinner ) => {
			spinner.style.display = 'none';
		} );
		forms.forEach( ( form ) => {
			form.style.visibility = 'visible';
			form.style.animationName = 'wcdp-appear-animation';
			form.style.animationDuration = '1s';
		} );

		// init popup
		openPopupForm( false );

		try {
			const amountInput = document.querySelector(
				'input[name="wcdp-donation-amount"]'
			);
			if ( amountInput && Number( amountInput.value ) !== 0 ) {
				const ajaxSend = document.querySelector( '#wcdp-ajax-send' );
				if ( ajaxSend ) {
					// auto-submit the form to update the checkout with the pre-filled amount
					ajaxSend.dispatchEvent(
						new Event( 'change', { bubbles: true } )
					);
				}
			}

			document
				.querySelectorAll( 'form.woocommerce-checkout select' )
				.forEach( ( select ) => {
					if ( typeof select.selectWoo === 'function' ) {
						select.selectWoo();
					}
				} );
		} finally {
			const triggerTargets = document.querySelectorAll(
				'#wcdp-ajax-send, .wcdp_options'
			);
			triggerTargets.forEach( ( target ) => {
				target.dispatchEvent(
					new Event( 'change', { bubbles: true } )
				);
			} );
			setTimeout( expressCheckoutHeading, expressHeadingTimeout );
		}
	} );

	/**
	 * Show the Express Donation Header when Stripe or PayPal express checkout available
	 */
	function expressCheckoutHeading() {
		const stripeButtons = document.querySelectorAll(
			'#wc-stripe-payment-request-button'
		);
		const ppcButtons = document.querySelectorAll(
			'#ppc-button, #ppc-button-ppcp-gateway'
		);

		if (
			Array.from( stripeButtons ).reduce(
				( count, node ) => count + node.children.length,
				0
			) +
				Array.from( ppcButtons ).reduce(
					( count, node ) => count + node.children.length,
					0
				) >
			0
		) {
			const heading = document.querySelector( '.wcdp-express-heading' );
			if ( heading ) {
				heading.style.display = 'block';
			}
		} else if ( expressHeadingTimeout < 10000 ) {
			expressHeadingTimeout *= 2;
			setTimeout( expressCheckoutHeading, expressHeadingTimeout );
		}
	}

	//Modal window hash
	window.onhashchange = function () {
		openPopupForm( false );
	};

	document.querySelectorAll( '.wcdp-modal-open' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			openPopupForm( true );
		} );
	} );

	//Close modal when escape is pressed
	document.addEventListener( 'keydown', ( event ) => {
		if (
			event.key === 'Escape' &&
			event.target instanceof HTMLInputElement
		) {
			const overlay = event.target.closest( '.wcdp-overlay' );
			if ( overlay ) {
				requestPopupClose( overlay, 'escape' );
			}
		}
	} );

	//Close modal when clicking on the close button
	document.querySelectorAll( '.wcdp-modal-close' ).forEach( ( button ) => {
		button.addEventListener( 'click', ( event ) => {
			const overlay = event.currentTarget.closest( '.wcdp-overlay' );
			if ( overlay && ! requestPopupClose( overlay, 'button' ) ) {
				event.preventDefault();
			}
		} );
	} );

	let wcdpOpen = false;
	//Close modal function
	function closePopupForm( context ) {
		if ( wcdpOpen ) {
			const overlay =
				context?.closest?.( '.wcdp-overlay' ) ||
				( context?.matches?.( '.wcdp-overlay' ) ? context : null ) ||
				document.querySelector( '.wcdp-overlay' );
			if ( overlay ) {
				overlay.style.display = 'none';
			}
			document.body.style.overflowY = 'auto';
			history.pushState(
				'',
				document.title,
				window.location.pathname + window.location.search
			);
			wcdpOpen = false;
		}
	}

	//Open modal function
	function openPopupForm( direct ) {
		const overlay = document.querySelector( '.wcdp-overlay' );
		if (
			overlay &&
			( direct || ( location.hash === '#wcdp-form' && overlay ) )
		) {
			overlay.style.display = 'block';
			document.body.style.overflowY = 'hidden';
			wcdpOpen = true;
		}
	}

	function triggerCheckoutUpdate( delay = 400 ) {
		setTimeout( () => {
			document.body.dispatchEvent( new CustomEvent( 'update_checkout' ) );
		}, delay );
	}

	//copy value of range slider
	document.addEventListener( 'input', ( event ) => {
		const range = event.target;
		if (
			! ( range instanceof HTMLInputElement ) ||
			! range.classList.contains( 'wcdp-range' )
		) {
			return;
		}

		const formId = range.closest( 'form' )?.dataset.formid;
		const amount = formId
			? document.querySelector(
					`form[data-formid="${ formId }"] .wcdp_donation_amount_field`
				)
			: null;

		if ( amount ) {
			amount.value = range.value;

			if ( range.value === range.max ) {
				amount.select();
			}
		}
	} );

	//copy value of amount input to range slider
	document
		.querySelectorAll( '.wcdp-amount-range-field' )
		.forEach( ( field ) => {
			field.addEventListener( 'input', () => {
				const range = document.querySelector( '#wcdp-range' );
				const amountInput = document.querySelector(
					'input[name="wcdp-donation-amount"]'
				);
				if ( range && amountInput ) {
					range.value = amountInput.value;
				}
			} );
		} );

	//Focus donation amount textfield when "other"-button is selected
	document
		.querySelectorAll( 'input.wcdp_value_other' )
		.forEach( ( input ) => {
			input.addEventListener( 'change', ( e ) => {
				const inputField = input.parentElement?.querySelector(
					"input[name='wcdp-donation-amount']"
				);
				if ( inputField ) {
					inputField.focus();
					inputField.value = '';
				}
			} );
		} );

	function syncVariationButtons( form ) {
		const getSelectForGroup = ( group ) => {
			const input = group.querySelector( 'input[name]' );
			if ( ! input ) {
				return null;
			}
			return (
				group.closest( '.wcdp_variation' )?.querySelector( 'select' ) ||
				form.querySelector(
					`select[name="attribute_${ input.name }"]`
				) ||
				form.querySelector( `select[name="${ input.name }"]` )
			);
		};

		form.querySelectorAll( '.wcdp_su' ).forEach( ( group ) => {
			const select = getSelectForGroup( group );
			if ( ! select ) {
				return;
			}

			const available = new Set(
				Array.from( select.options )
					.filter(
						( option ) =>
							option.value &&
							! option.disabled &&
							! option.classList.contains( 'disabled' )
					)
					.map( ( option ) => option.value )
			);

			group.querySelectorAll( 'input' ).forEach( ( input ) => {
				const disabled = ! available.has( input.value );
				input.disabled = disabled;
				if ( disabled ) {
					input.checked = false;
				}
			} );

			const selectedInput = group.querySelector(
				'input:checked:not([disabled])'
			);
			const nextValue = selectedInput ? selectedInput.value : '';
			if ( select.value !== nextValue ) {
				select.value = nextValue;
				select.dispatchEvent(
					new Event( 'change', { bubbles: true } )
				);
			}
		} );
	}

	function syncAmountSelection( form, preferSelectedSuggestion = true ) {
		const selectedAmount = form.querySelector(
			'.wcdp_amount_suggestion:checked'
		);
		const amountInput = form.querySelector(
			'input[name="wcdp-donation-amount"]'
		);
		const amountAttributeInput = form.querySelector(
			'input[name="attribute_wcdp_donation_amount"]'
		);

		if ( preferSelectedSuggestion && selectedAmount && amountInput ) {
			amountInput.value = selectedAmount.value;
		}

		if ( amountAttributeInput && amountInput ) {
			amountAttributeInput.value = amountInput.value;
		}
	}

	function syncSelection( form ) {
		syncVariationButtons( form );
		syncAmountSelection( form );
	}

	function setupAmountInputSync( form ) {
		const amountInput = form.querySelector(
			'input[name="wcdp-donation-amount"]'
		);
		if ( ! amountInput ) {
			return;
		}

		amountInput.addEventListener( 'input', () => {
			const selectedSuggestion = form.querySelector(
				'.wcdp_amount_suggestion:checked'
			);
			if (
				selectedSuggestion &&
				selectedSuggestion.value !== amountInput.value
			) {
				selectedSuggestion.checked = false;
			}
			syncAmountSelection( form, false );
			validateAmountSelection( form, false );
		} );
	}

	function isElementVisible( element ) {
		if ( ! element ) {
			return false;
		}

		const style = window.getComputedStyle( element );
		return (
			style.display !== 'none' &&
			style.visibility !== 'hidden' &&
			element.offsetParent !== null
		);
	}

	function setupDonationFormListeners() {
		const forms = document.querySelectorAll( 'form.wcdp-choose-donation' );
		forms.forEach( ( form ) => {
			let variationSyncQueued = false;
			let variationSyncInProgress = false;
			const scheduleVariationSync = () => {
				if ( variationSyncQueued ) {
					return;
				}
				variationSyncQueued = true;
				requestAnimationFrame( () => {
					variationSyncQueued = false;
					variationSyncInProgress = true;
					try {
						syncVariationButtons( form );
					} finally {
						variationSyncInProgress = false;
					}
				} );
			};

			const onFormChange = () => {
				if ( variationSyncInProgress ) {
					return;
				}
				variationSyncInProgress = true;
				try {
					syncSelection( form );
				} finally {
					variationSyncInProgress = false;
				}
				scheduleVariationSync();
				if (
					form.dataset.style === '2' ||
					form.dataset.style === 'checkout'
				) {
					autoSubmitDonationSelection( form );
				}

				updateErrorMessage(
					form.querySelector( '.wcdp-variation-error' ),
					true,
					'',
					false
				);
			};

			// Listen for changes on the form to update the selection and sync variations
			form.addEventListener( 'change', onFormChange );

			// Stop submission if the form is invalid, and show validation messages
			form.addEventListener( 'submit', ( event ) => {
				if ( form.dataset.style !== '4' ) {
					event.preventDefault();
				}

				const isValid = checkFormValidity( form, true );

				if ( ! isValid ) {
					event.preventDefault();
				}
			} );

			[
				'update_variation_values',
				'woocommerce_update_variation_values',
				'found_variation',
				'reset_data',
				'hide_variation',
				'show_variation',
			].forEach( ( eventName ) => {
				form.addEventListener( eventName, scheduleVariationSync );
			} );

			setupAmountInputSync( form );

			variationSyncInProgress = true;
			try {
				syncSelection( form );
			} finally {
				variationSyncInProgress = false;
			}
		} );
	}
	setupDonationFormListeners();
} )();
