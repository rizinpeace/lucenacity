/* Contact form, email and permission checks. Local copy only: needs WP-CLI, a local mail catcher writing to MAIL_DIR, and the samples. Usage: node tests/forms.js */
const { chromium } = require( 'playwright' );
const { execFileSync } = require( 'child_process' );
const fs = require( 'fs' );
const base = 'http://localhost:8080';
const mailDir = process.env.MAIL_DIR || '/tmp/smtp';
const wp = ( code ) => execFileSync( 'wp', [ 'eval', code ], { encoding: 'utf8' } ).trim();
const mails = () => fs.readdirSync( mailDir ).filter( ( f ) => f.endsWith( '.eml' ) ).sort().map( ( f ) => fs.readFileSync( `${ mailDir }/${ f }`, 'utf8' ) );
const clearMail = () => fs.readdirSync( mailDir ).filter( ( f ) => f.endsWith( '.eml' ) ).forEach( ( f ) => fs.unlinkSync( `${ mailDir }/${ f }` ) );
const count = () => +wp( 'echo count(get_posts(["post_type"=>"lucena_message","post_status"=>"any","posts_per_page"=>-1]));' );
const resetLimits = () => wp( 'global $wpdb; $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE \'%lucena_rate_%\' OR option_name LIKE \'%lucena_dup_%\'"); wp_cache_flush();' );
let failed = 0, total = 0;
const check = ( name, ok, detail = '' ) => { total++; if ( ! ok ) { failed++; } console.log( `${ ok ? 'ok  ' : 'FAIL' } ${ name }${ ok ? '' : '  ' + detail }` ); };
const fill = async ( p, v = {} ) => {
	const d = { name: 'Test Person', email: 'person@example.test', phone: '0917 000 0000', topic: 'general', message: 'This is a test message <b>bold</b> & more.', ...v };
	await p.fill( '#lc-name', d.name ); await p.fill( '#lc-email', d.email ); await p.fill( '#lc-phone', d.phone );
	await p.selectOption( '#lc-topic', d.topic ); await p.fill( '#lc-message', d.message ); await p.check( '#lc-consent' );
};

( async () => {
	wp( 'foreach(get_posts(["post_type"=>"lucena_message","post_status"=>"any","posts_per_page"=>-1]) as $p) wp_delete_post($p->ID,true);' );
	resetLimits(); clearMail();
	const browser = await chromium.launch();
	const p = await ( await browser.newContext( { reducedMotion: 'reduce' } ) ).newPage();
	await p.goto( base + '/contact/' );
	await p.click( '.lc-form [type=submit]' );
	await p.waitForSelector( '#lc-name-error:not([hidden])' );
	check( 'empty form lists every problem', await p.locator( '.lc-error:not([hidden])' ).count() === 5 );
	check( 'focus goes to the first problem', await p.evaluate( () => document.activeElement.id ) === 'lc-name' );
	await fill( p, { email: 'not-an-email', phone: 'abc', message: 'short' } );
	await p.click( '.lc-form [type=submit]' );
	await p.waitForSelector( '#lc-email-error:not([hidden])' );
	check( 'wrong email, phone and short message are explained', await p.locator( '.lc-error:not([hidden])' ).count() === 3 );
	check( 'typed text is kept after an error', await p.inputValue( '#lc-name' ) === 'Test Person' && await p.inputValue( '#lc-message' ) === 'short' );
	check( 'nothing stored or emailed yet', count() === 0 && mails().length === 0 );
	await fill( p );
	await p.waitForTimeout( 3200 );
	await p.click( '.lc-form [type=submit]' );
	await p.waitForSelector( '.lc-sent', { timeout: 15000 } );
	const ref = await p.textContent( '.lc-sent strong' );
	check( 'success shows a reference number', /^LC-\d{8}-[A-Z0-9]{5}$/.test( ref ), ref );
	check( 'message is stored once', count() === 1 );
	let got = mails();
	const office = got.find( ( m ) => /^To: office@/m.test( m ) ) || '', receipt = got.find( ( m ) => /^To: person@/m.test( m ) ) || '';
	check( 'office email arrives with reply-to', got.length === 2 && /^Reply-To: person@example.test/m.test( office ), `${ got.length } mails` );
	check( 'office email has HTML and plain text', /multipart\/alternative/.test( office ) && /text\/plain/.test( office ) && /text\/html/.test( office ) );
	check( 'sent from the signed-in mailbox', /^From: City Government of Lucena <web@example.test>/m.test( office ) );
	check( 'HTML in a message is not live in the email', ! /<b>bold<\/b>/.test( office.split( 'text/html' )[ 1 ] || '<b>bold</b>' ) );
	check( 'receipt has the reference and not the message', receipt.includes( ref ) && ! /test message/.test( receipt ) );
	await p.goto( base + '/contact/?sent=LC-FAKE&k=x' );
	check( 'forged confirmation link shows the form', await p.locator( '.lc-sent' ).count() === 0 );

	// Direct requests: same message, bots, forged and too many.
	const page = async () => { await p.goto( base + '/contact/' ); return p.evaluate( () => Object.fromEntries( new FormData( document.querySelector( '.lc-form' ) ) ) ); };
	const post = async ( extra ) => { const r = await p.request.post( base + '/contact/', { form: { ...hidden, lc_name: 'Test Person', lc_email: 'person@example.test', lc_phone: '', lc_topic: 'general', lc_message: 'Another message ' + Math.random(), lc_consent: '1', ...extra }, headers: { Accept: 'application/json' } } ); return { status: r.status(), ...( await r.json() ) }; };
	let hidden = await page();
	const quick = await post( {} );
	check( 'instant submission is refused', ! quick.ok );
	await p.waitForTimeout( 3200 );
	const same = { lc_message: 'This is a test message <b>bold</b> & more.' };
	const again = await post( same );
	check( 'sending the same message twice stores it once', again.ok && count() === 1, JSON.stringify( [ again, count() ] ) );
	check( 'filled hidden field is refused', ! ( await post( { lc_website: 'x' } ) ).ok );
	check( 'forged token is refused', ! ( await post( { _lcnonce: 'bad' } ) ).ok );
	check( 'forged time stamp is refused', ! ( await post( { lc_stamp: '1700000000.aaaaaaaaaaaaaaaaaaaa' } ) ).ok );
	check( 'header injection in the email field is refused', ! ( await post( { lc_email: 'a@example.test\r\nBcc: b@example.test' } ) ).ok );
	check( 'list values do not break the form', ! ( await ( await p.request.post( base + '/contact/', { data: 'lucena_message=1&lc_name[]=x&lc_message[]=y', headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' } } ) ).json() ).ok );
	clearMail();
	check( 'business question is accepted', ( await post( { lc_topic: 'business' } ) ).ok );
	check( 'business question goes to the business inbox', mails().some( ( m ) => /^To: bplo@/m.test( m ) ) );
	// Mail server refuses.
	fs.writeFileSync( `${ mailDir }/reject`, '' );
	const before = count();
	const lost = await post( {} );
	fs.unlinkSync( `${ mailDir }/reject` );
	check( 'message is kept when email fails', lost.ok && count() === before + 1 );
	check( 'failure is recorded without addresses', wp( '$e=get_option("lucena_mail_error"); echo $e["reason"]; echo "|"; $p=get_posts(["post_type"=>"lucena_message","post_status"=>"any","posts_per_page"=>1]); echo get_post_meta($p[0]->ID,"msg_status",true);' ).match( /^[^@]+\|failed$/ ), wp( 'print_r(get_option("lucena_mail_error"));' ) );
	await post( {} ); await post( {} );
	const many = await post( {} );
	check( 'sixth message in an hour is refused', ! many.ok && /Too many/.test( many.errors.form ), JSON.stringify( many ) );
	resetLimits();
	// Without JavaScript.
	const q = await ( await browser.newContext( { javaScriptEnabled: false, reducedMotion: 'reduce' } ) ).newPage();
	await q.goto( base + '/contact/' );
	await fill( q, { email: 'bad' } );
	await q.waitForTimeout( 3100 );
	await q.click( '.lc-form [type=submit]' );
	check( 'without JavaScript: errors shown, text kept', await q.isVisible( '#lc-email-error' ) && await q.inputValue( '#lc-name' ) === 'Test Person' );
	await q.fill( '#lc-email', 'person@example.test' );
	await q.waitForTimeout( 3100 );
	await q.click( '.lc-form [type=submit]' );
	check( 'without JavaScript: message is confirmed', await q.isVisible( '.lc-sent' ) );
	// Privacy.
	const id = wp( '$p=get_posts(["post_type"=>"lucena_message","post_status"=>"any","posts_per_page"=>1]); echo $p[0]->ID;' );
	const leaks = await Promise.all( [ `/?p=${ id }`, '/wp-json/wp/v2/lucena_message', '/?s=another+message', '/?post_type=lucena_message', '/wp-json/wp/v2/users', '/?author=1' ].map( async ( u ) => /person@example|Test Person/.test( ( await ( await p.request.get( base + u ) ).text() ).replace( /value="[^"]*"/g, '' ).replace( /<title>.*<\/title>/, '' ) ) ? u : '' ) );
	check( 'messages are not public', ! leaks.join( '' ), leaks.join( ' ' ) );
	check( 'staff names are not public', ( await p.request.get( base + '/wp-json/wp/v2/users' ) ).status() === 404 );
	check( 'old remote publishing is closed', /not found|does not exist|requested method/i.test( await ( await p.request.post( base + '/xmlrpc.php', { data: '<?xml version="1.0"?><methodCall><methodName>wp.getUsersBlogs</methodName></methodCall>' } ) ).text() ) );
	wp( '$ids=get_posts(["post_type"=>"lucena_message","post_status"=>"any","fields"=>"ids","posts_per_page"=>1]); wp_update_post(["ID"=>$ids[0],"post_date"=>"2020-01-01 00:00:00","post_date_gmt"=>"2020-01-01 00:00:00"]);' );
	const n = count(); wp( 'do_action("lucena_daily");' );
	check( 'old messages are deleted', count() === n - 1 );
	// Roles, through the real dashboard.
	const roles = { lucena_manager: { can: [ 'edit.php?post_type=lucena_message', 'admin.php?page=lucena-settings', 'nav-menus.php', 'edit.php?post_type=page', 'post-new.php?post_type=lucena_document' ], not: [ 'plugins.php', 'users.php', 'themes.php', 'site-editor.php', 'options-general.php', 'customize.php' ] }, lucena_publisher: { can: [ 'post-new.php', 'post-new.php?post_type=lucena_event' ], not: [ 'edit.php?post_type=lucena_message', 'admin.php?page=lucena-settings', 'edit.php?post_type=page', 'post-new.php?post_type=lucena_document', 'nav-menus.php' ] }, lucena_contributor: { can: [ 'post-new.php', 'post-new.php?post_type=lucena_document' ], not: [ 'edit.php?post_type=lucena_message', 'post-new.php?post_type=lucena_official', 'admin.php?page=lucena-settings', 'plugins.php' ] }, editor: { can: [ 'edit.php?post_type=page', 'post-new.php?post_type=lucena_official' ], not: [ 'edit.php?post_type=lucena_message', 'admin.php?page=lucena-settings', 'plugins.php' ] } };
	for ( const [ role, { can, not } ] of Object.entries( roles ) ) {
		wp( `$u=get_user_by("login","t_${ role }"); if(!$u) wp_insert_user(["user_login"=>"t_${ role }","user_pass"=>"local-only-pass","user_email"=>"t_${ role }@example.test","role"=>"${ role }"]);` );
		const a = await ( await browser.newContext() ).newPage();
		await a.goto( base + '/wp-login.php' ); await a.fill( '#user_login', `t_${ role }` ); await a.fill( '#user_pass', 'local-only-pass' ); await a.click( '#wp-submit' );
		await a.waitForSelector( '#lucena_shortcuts' );
		const wrong = [];
		for ( const u of can ) { const r = await a.request.get( `${ base }/wp-admin/${ u }` ); if ( r.status() !== 200 ) { wrong.push( `cannot open ${ u } ${ r.status() }` ); } }
		for ( const u of not ) { const r = await a.request.get( `${ base }/wp-admin/${ u }` ); if ( r.status() !== 403 ) { wrong.push( `can open ${ u } ${ r.status() }` ); } }
		check( `${ role } sees only its own tools`, ! wrong.length, wrong.join( ', ' ) );
		if ( role === 'lucena_manager' ) { await a.screenshot( { path: '/tmp/dash.png' } ); await a.goto( `${ base }/wp-admin/post.php?post=${ wp( 'echo get_posts(["post_type"=>"lucena_message","post_status"=>"any","posts_per_page"=>1])[0]->ID;' ) }&action=edit` ); await a.screenshot( { path: '/tmp/msg.png' } ); check( 'manager can read a message', /Test Person/.test( await a.textContent( 'body' ) ) ); }
	}
	check( 'contributor cannot publish', wp( '$u=get_user_by("login","t_lucena_contributor"); echo (int) ($u->has_cap("publish_posts")||$u->has_cap("publish_lucena_documents")||$u->has_cap("edit_others_posts"));' ) === '0' );
	await browser.close();
	console.log( `${ total - failed } of ${ total } checks passed` );
	process.exit( failed ? 1 : 0 );
} )().catch( ( e ) => { console.error( e ); process.exit( 1 ); } );
