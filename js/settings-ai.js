( function( i18n ) {
	'use strict';

	const providerSelect = document.getElementById( 'ss-ai-provider' );
	const modelInput = document.getElementById( 'ss-ai-model' );
	const modelList = document.getElementById( 'ss-ai-model-list' );

	if ( ! providerSelect || ! modelInput || ! modelList ) {
		return;
	}

	/**
	 * Renders model suggestions into the datalist and restores the saved value when present.
	 *
	 * @param {string[]} models     Model ids returned from the REST API.
	 * @param {string}   savedModel Model id to restore as input value; empty skips.
	 */
	function populateModels( models, savedModel ) {
		modelList.innerHTML = '';

		models.forEach( function( model ) {
			const option = document.createElement( 'option' );
			option.value = model;
			modelList.appendChild( option );
		} );

		if ( savedModel ) {
			modelInput.value = savedModel;
		}
	}

	/**
	 * Loads model suggestions for a provider and updates the datalist.
	 *
	 * @param {string} provider   Provider slug (e.g. openai).
	 * @param {string} savedModel Model id to preserve after fetch; may be empty.
	 */
	function fetchModels( provider, savedModel ) {
		wp.apiFetch( {
			path: `/slim-seo/ai/models?provider=${ encodeURIComponent( provider ) }`,
		} ).then( models => {
			populateModels( models, savedModel );
		} ).catch( () => {
			populateModels( [] );
		} );
	}

	/**
	 * Initializes the model list from the current provider on page load.
	 */
	function init() {
		const provider = providerSelect.value || 'openai';
		fetchModels( provider, i18n.model );
	}

	providerSelect.addEventListener( 'change', e => fetchModels( e.target.value, '' ) );

	init();

	// Bulk AI Generation.
	const bulkButton = document.getElementById( 'ss-bulk-ai-start' );
	const progressEl = document.getElementById( 'ss-bulk-ai-progress' );
	const logBody = document.getElementById( 'ss-bulk-ai-log-body' );
	const showLogBtn = document.getElementById( 'ss-bulk-ai-show-log' );
	const logModal = document.getElementById( 'ss-bulk-ai-log-modal' );
	const logOverlay = document.getElementById( 'ss-bulk-ai-log-overlay' );
	const closeLogBtn = document.getElementById( 'ss-bulk-ai-close-log' );

	if ( ! bulkButton ) {
		return;
	}

	const MAX_CONSECUTIVE_RATE_LIMITS = 5;
	const MAX_RETRY_AFTER_SECONDS = 600;

	let state = {
		phase: 'posts',
		offset: 0,
		field: 'title',
		running: false,
		totalSuccess: 0,
		totalSkipped: 0,
		totalErr: 0,
		consecutiveRateLimits: 0,
	};
	const buttonLabel = bulkButton.textContent;
	const bulk = i18n.bulk;

	/**
	 * Formats the final run summary using the server-localized template.
	 *
	 * @returns {string} Human-readable summary (e.g. "Generated: 3, skipped: 1, errors: 0").
	 */
	const formatSummary = () => bulk.summary
		.replace( '%1$d', state.totalSuccess + state.totalSkipped + state.totalErr )
		.replace( '%2$d', state.totalSkipped )
		.replace( '%3$d', state.totalErr );

	/**
	 * Writes a single paragraph of HTML into a bulk-generation status element.
	 *
	 * @param {HTMLElement} element Target container (e.g. progress area).
	 * @param {string}      text    Message to show.
	 */
	const print = ( element, text ) => element.innerHTML = `<p>${ text }</p>`;

	/**
	 * Waits for the specified number of seconds while showing a countdown in the progress element.
	 *
	 * @param {number} seconds Number of seconds to wait.
	 * @returns {Promise<void>} Resolves when the countdown finishes.
	 */
	function waitForRetry( seconds ) {
		return new Promise( resolve => {
			const endTime = Date.now() + seconds * 1000;
			print( progressEl, bulk.rateLimitWait.replace( '%d', seconds ) );

			const timerId = setInterval( () => {
				const remaining = Math.ceil( ( endTime - Date.now() ) / 1000 );
				if ( remaining <= 0 ) {
					clearInterval( timerId );
					progressEl.innerHTML = '';
					resolve();
					return;
				}
				print( progressEl, bulk.rateLimitWait.replace( '%d', remaining ) );
			}, 1000 );
		} );
	}

	/**
	 * Shows the bulk generation log modal and overlay.
	 */
	function openLogModal() {
		logModal.style.display = '';
		logOverlay.style.display = '';
		document.body.classList.add( 'modal-open' );
	}

	/**
	 * Hides the bulk generation log modal and overlay.
	 */
	function closeLogModal() {
		logModal.style.display = 'none';
		logOverlay.style.display = 'none';
		document.body.classList.remove( 'modal-open' );
	}

	closeLogBtn.addEventListener( 'click', closeLogModal );
	logOverlay.addEventListener( 'click', closeLogModal );
	showLogBtn.addEventListener( 'click', openLogModal );

	/**
	 * Appends one log row to the bulk generation log table.
	 *
	 * @param {{time?: string, level?: string, ref?: string, message?: string}} entry Log line fields from the REST response or client.
	 */
	function appendLog( entry ) {
		const level = ( entry.level || 'INFO' ).toUpperCase();
		const rowClassName = level === 'ERROR' ? 'ss-danger' : level === 'OK' ? 'ss-success' : level === 'SKIP' ? 'ss-warning' : '';
		const tableRow = document.createElement( 'tr' );
		tableRow.className = rowClassName;
		[ entry.time, bulk.levels[ level ] || level, entry.ref, entry.message ].forEach( columnValue => {
			const tableCell = document.createElement( 'td' );
			tableCell.textContent = columnValue || '';
			tableRow.appendChild( tableCell );
		} );
		logBody.appendChild( tableRow );
	}

	/**
	 * Reads bulk tool form fields into the request body shape expected by the chunk endpoint.
	 *
	 * @returns {{post_types: string[], taxonomies: string[], skip_title: boolean, skip_description: boolean}} Payload for one chunk request.
	 */
	function readPayload() {
		const selectedPostTypes = [];
		document.querySelectorAll( "input[name='ss_bulk_post_types[]']:checked" ).forEach( input => selectedPostTypes.push( input.value ) );
		const selectedTaxonomies = [];
		document.querySelectorAll( "input[name='ss_bulk_taxonomies[]']:checked" ).forEach( input => selectedTaxonomies.push( input.value ) );

		return {
			post_types: selectedPostTypes,
			taxonomies: selectedTaxonomies,
			skip_title: !! document.querySelector( "input[name='ss_bulk_skip_title']" )?.checked,
			skip_description: !! document.querySelector( "input[name='ss_bulk_skip_description']" )?.checked,
		};
	}

	/**
	 * Posts one bulk-AI chunk, updates state and log UI, then recurses until the run is done or errors.
	 */
	async function runStep() {
		if ( ! state.running ) {
			return;
		}

		const requestBody = Object.assign( {}, readPayload(), {
			phase: state.phase,
			offset: state.offset,
			field: state.field,
		} );

		try {
			const response = await wp.apiFetch( {
				path: '/slim-seo/bulk-ai/chunk',
				method: 'POST',
				data: requestBody,
			} );

			( response.log_entries || [] ).forEach( appendLog );

			if ( response.batch_stats ) {
				state.totalSuccess += response.batch_stats.success || 0;
				state.totalSkipped += response.batch_stats.skipped || 0;
				state.totalErr += response.batch_stats.errors || 0;
			}

			state.phase = response.next_phase;
			state.offset = response.next_offset;
			state.field = response.next_field || 'title';

			if ( response.rate_limited ) {
				const retryAfter = response.retry_after;
				const generated = response.generated || 0;

				state.consecutiveRateLimits = generated > 0 ? 0 : state.consecutiveRateLimits + 1;

				if ( retryAfter > MAX_RETRY_AFTER_SECONDS ) {
					const reason = bulk.rateLimitTooLong.replace( '%d', retryAfter );
					print( progressEl, reason );
					appendLog( { time: new Date().toLocaleTimeString( [], { hour12: false } ), level: 'ERROR', ref: 'System', message: reason } );
					stop();
					return;
				}

				if ( state.consecutiveRateLimits >= MAX_CONSECUTIVE_RATE_LIMITS ) {
					print( progressEl, bulk.rateLimitExceeded );
					appendLog( { time: new Date().toLocaleTimeString( [], { hour12: false } ), level: 'ERROR', ref: 'System', message: bulk.rateLimitExceeded } );
					stop();
					return;
				}

				await waitForRetry( retryAfter );
				await runStep();
				return;
			}

			state.consecutiveRateLimits = 0;

			if ( response.done ) {
				const summary = formatSummary();
				print( progressEl, summary );
				appendLog( { time: new Date().toLocaleTimeString( [], { hour12: false } ), level: 'INFO', ref: 'System', message: summary } );
				stop();
			} else {
				await runStep();
			}
		} catch {
			appendLog( { level: 'ERROR', message: bulk.restFail } );
			stop();
		}
	}

	/**
	 * Ends a bulk generation run and restores the start button.
	 */
	function stop() {
		state.running = false;
		bulkButton.disabled = false;
		bulkButton.textContent = buttonLabel;
	}

	bulkButton.addEventListener( 'click', () => {
		if ( state.running ) {
			return;
		}

		const checkedPostTypeCount = document.querySelectorAll( "input[name='ss_bulk_post_types[]']:checked" ).length;
		state.phase = checkedPostTypeCount ? 'posts' : 'terms';
		state.offset = 0;
		state.field = 'title';
		state.running = true;
		state.totalSuccess = 0;
		state.totalSkipped = 0;
		state.totalErr = 0;
		state.consecutiveRateLimits = 0;

		logBody.innerHTML = '';
		progressEl.innerHTML = '';
		bulkButton.disabled = true;
		bulkButton.textContent = bulk.running;
		showLogBtn.style.display = '';
		appendLog( { time: new Date().toLocaleTimeString( [], { hour12: false } ), level: 'INFO', ref: 'System', message: bulk.started } );

		runStep();
	} );
} )( ssAiSettings );
