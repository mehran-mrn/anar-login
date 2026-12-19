( function () {
	'use strict';
	const root = document.querySelector( '[data-user-tools]' );
	if ( ! root || ! window.AnarUserTools ) { return; }
	const config = window.AnarUserTools;
	const text = config.strings;
	const scan = root.querySelector( '[data-user-scan]' );
	const migrate = root.querySelector( '[data-user-migrate]' );
	const status = root.querySelector( '[data-user-status]' );
	const headings = Array.from( root.querySelectorAll( 'thead th' ), function ( node ) { return node.textContent; } );
	let result = null;
	let busy = false;
	const lock = function ( value ) {
		busy = value;
		scan.disabled = value;
		if ( migrate ) { migrate.disabled = value || ! result || ! result.done || ! result.migration || result.counts.ready === 0; }
		root.querySelector( '[data-user-prev]' ).disabled = value || ! result || result.page <= 1;
		root.querySelector( '[data-user-next]' ).disabled = value || ! result || result.page >= result.pages;
	};
	const request = async function ( operation, extra ) {
		const body = new URLSearchParams( Object.assign( { action: 'anar_user_tools', nonce: config.nonce, operation: operation, token: result ? result.token : '' }, extra || {} ) );
		const response = await fetch( config.url, { method: 'POST', credentials: 'same-origin', body: body } );
		const json = await response.json();
		if ( ! response.ok || ! json.success ) { throw new Error( json.data && json.data.message ? json.data.message : text.failed ); }
		result = json.data;
		return result;
	};
	const render = function () {
		root.querySelector( '[data-user-report]' ).hidden = ! result.done;
		root.querySelectorAll( '[data-user-count]' ).forEach( function ( node ) { node.textContent = result.counts[ node.dataset.userCount ]; } );
		const table = root.querySelector( '[data-user-rows]' );
		table.replaceChildren();
		result.rows.forEach( function ( row ) {
			const tr = document.createElement( 'tr' );
			[ row.name + ' (#' + row.id + ')', row.phone || '—', row.status ].forEach( function ( value, index ) { const td = document.createElement( 'td' ); td.textContent = value; td.dataset.label = headings[index]; tr.appendChild( td ); } );
			const action = document.createElement( 'td' );
			action.dataset.label = headings[3];
			if ( row.url ) { const link = document.createElement( 'a' ); link.href = row.url; link.textContent = text.edit; link.target = '_blank'; link.rel = 'noopener noreferrer'; action.appendChild( link ); }
			tr.appendChild( action ); table.appendChild( tr );
		} );
		if ( result.rows.length === 0 ) { const tr = document.createElement( 'tr' ); const td = document.createElement( 'td' ); td.colSpan = 4; td.textContent = text.empty; tr.appendChild( td ); table.appendChild( tr ); }
		root.querySelector( '[data-user-page]' ).textContent = text.progress + ' ' + result.page + ' / ' + result.pages;
		if ( migrate && ! result.migration ) { root.querySelector( '[data-digits-migration]' ).hidden = true; }
		if ( result.tools === false ) {
			document.querySelectorAll( '.anar-admin__nav a[href], #toplevel_page_anar-login .wp-submenu a[href]' ).forEach( function ( link ) {
				if ( new URL( link.href, window.location.href ).searchParams.get( 'page' ) === 'anar-login-user-tools' ) {
					if ( link.closest( '.wp-submenu' ) ) { link.closest( 'li' ).remove(); }
					else { link.remove(); }
				}
			} );
		}
	};
	const run = async function ( work ) {
		if ( busy ) { return; }
		lock( true );
		status.classList.remove( 'is-error' );
		try { await work(); render(); }
		catch ( error ) { status.textContent = error.message || text.failed; status.classList.add( 'is-error' ); result = null; }
		finally { lock( false ); }
	};
	scan.addEventListener( 'click', function () { run( async function () {
		status.textContent = text.working;
		await request( 'start' );
		while ( ! result.done ) { status.textContent = text.scanning + ' ' + result.scanned; await request( 'scan' ); }
		status.textContent = text.finished;
	} ); } );
	if ( migrate ) { migrate.addEventListener( 'click', function () {
		if ( busy || ! result || ! window.confirm( text.confirm ) ) { return; }
		run( async function () {
			status.textContent = text.importing;
			do { await request( 'apply', { confirmed: '1', offset: String( result.offset ) } ); } while ( ! result.applied );
			status.textContent = text.imported;
		} );
	} ); }
	[ [ '[data-user-prev]', -1 ], [ '[data-user-next]', 1 ] ].forEach( function ( item ) {
		root.querySelector( item[0] ).addEventListener( 'click', function () { run( async function () { await request( 'report', { page: String( result.page + item[1] ) } ); } ); } );
	} );
	lock( false );
}() );

(() => {
	'use strict';
	const panel = document.querySelector('[data-billing-tools]');
	if (!panel || !window.AnarUserTools) return;
	const config = window.AnarUserTools;
	const labels = JSON.parse(panel.dataset.billingTools);
	const status = panel.querySelector('[role=status]');
	const list = panel.querySelector('ul');
	const [scan, pause, resume, sync, download] = panel.querySelectorAll('button');
	let rows, cursor, queue, paused, running;
	const review = row => ['invalid', 'review'].includes(row.status);
	const summarize = () => {
		list.replaceChildren();
		for (const [key, label] of Object.entries(labels)) {
			const item = document.createElement('li');
			item.textContent = label + ' — ' + rows.filter(row => row.status === key).length;
			list.append(item);
		}
		sync.disabled = !rows.some(row => row.status === 'ready');
		download.disabled = !rows.some(review);
		status.textContent = config.strings.finished + ' ' + rows.length;
	};
	const classify = () => {
		const owners = new Map();
		for (const row of rows) {
			for (const hash of [row.key, row.owner]) {
				if (!hash) continue;
				if (!owners.has(hash)) owners.set(hash, row.id);
				else if (owners.get(hash) !== row.id) owners.set(hash, 0);
			}
		}
		for (const row of rows) {
			if (owners.get(row.key) === 0 || owners.get(row.owner) === 0) row.status = 'review';
		}
	};
	const run = async () => {
		if (running) return;
		running = true;
		paused = false;
		scan.disabled = sync.disabled = resume.disabled = download.disabled = true;
		pause.disabled = false;
		try {
			while (!paused) {
				const body = new URLSearchParams({action: 'anar_billing_scan', nonce: config.nonce, cursor});
				const batch = queue?.slice(0, 100);
				if (batch) body.set('batch', JSON.stringify(Object.fromEntries(batch.map(row => [row.id, row.key]))));
				const result = await (await fetch(config.url, {method: 'POST', body})).json();
				if (!result.success) throw new Error();
				const data = result.data;
				if (batch) {
					const updated = new Map(data.rows.map(row => [row.id, row.status]));
					for (const row of batch) row.status = updated.get(row.id) || 'review';
					queue.splice(0, batch.length);
				} else {
					rows.push(...data.rows);
					cursor = data.cursor;
				}
				status.textContent = config.strings.scanning + ' ' + (queue ? rows.length - queue.length : rows.length);
				if (queue ? !queue.length : data.done) {
					paused = false;
					classify();
					summarize();
					break;
				}
			}
		} catch {
			paused = true;
			status.textContent = config.strings.failed;
		} finally {
			running = false;
			scan.disabled = false;
			resume.disabled = !paused;
			pause.disabled = true;
		}
	};
	scan.onclick = () => {
		rows = [];
		cursor = 0;
		queue = null;
		list.replaceChildren();
		run();
	};
	pause.onclick = () => { paused = true; };
	resume.onclick = run;
	sync.onclick = () => {
		queue = rows.filter(row => row.status === 'ready');
		run();
	};
	download.onclick = () => {
		const csv = ['ID,Status', ...rows.filter(review).map(row => row.id + ',' + labels[row.status])].join('\r\n');
		const link = document.createElement('a');
		link.href = URL.createObjectURL(new Blob(['\ufeff', csv], {type: 'text/csv;charset=utf-8'}));
		link.download = 'anar-review.csv';
		link.click();
		setTimeout(() => URL.revokeObjectURL(link.href), 5000);
	};
})();
