// node frontend.mjs <out.png> <url> [width] [demo-cookie]
// env: USER_LOGIN (user_login to view the page as, e.g. a customer)
// env: CSS (extra css), FILL (JSON {selector: value}, selects are set, other fields typed), CLICK (selector clicked
//      before filling), SCROLL ("bottom" or a selector scrolled into view, default: back to the top), WAIT (ms, default 1000)
import { open, go, sleep } from './lib.mjs';

const [ out, url, width = '1500', demo = '1' ] = process.argv.slice( 2 );
const { browser, page } = await open( { demo, user: process.env.USER_LOGIN || null, width: parseInt( width ) } );

await go( page, url );
await page.addStyleTag( { content: process.env.CSS || '' } );

if ( process.env.CLICK ) {
	await page.click( process.env.CLICK ).catch( ( e ) => console.log( 'click failed', e.message ) );
	await sleep( 500 );
}

for ( const [ sel, val ] of Object.entries( JSON.parse( process.env.FILL || '{}' ) ) ) {
	const tag = await page.$eval( sel, ( e ) => e.tagName ).catch( () => null );

	if ( ! tag ) {
		console.log( 'missing field', sel );
	} else if ( 'SELECT' === tag ) {
		await page.select( sel, val );
	} else {
		await page.type( sel, val, { delay: 2 } );
	}
}
await page.click( 'body', { offset: { x: 5, y: 5 } } ).catch( () => {} );
// Filled fields should look like a normal form, not like a validated one (green borders).
await page.evaluate( () => document.querySelectorAll( '.woocommerce-validated' ).forEach( ( e ) => e.classList.remove( 'woocommerce-validated' ) ) );

if ( 'bottom' === process.env.SCROLL ) {
	await page.evaluate( () => window.scrollTo( 0, document.body.scrollHeight ) );
} else if ( process.env.SCROLL ) {
	await page.$eval( process.env.SCROLL, ( e ) => e.scrollIntoView( { block: 'start' } ) ).catch( () => {} );
} else {
	// Typing scrolls the focused field into view.
	await page.evaluate( () => window.scrollTo( 0, 0 ) );
}
await sleep( parseInt( process.env.WAIT || '1000' ) );
console.log( out, '<-', page.url() );
await page.screenshot( { path: out } );
await browser.close();
