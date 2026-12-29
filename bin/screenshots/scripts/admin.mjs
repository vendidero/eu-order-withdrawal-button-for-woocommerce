// node admin.mjs <out.png> <admin-url> [width]
// env: CSS (extra css), JS (evaluated in page before the shot, result is logged), WAIT (ms, default 1000)
import { open, go, sleep, ADMIN_CSS } from './lib.mjs';

const [ out, url, width = '1700' ] = process.argv.slice( 2 );
const { browser, page } = await open( { user: 'admin', width: parseInt( width ) } );

await go( page, url );
await page.addStyleTag( { content: ADMIN_CSS + ( process.env.CSS || '' ) } );

if ( process.env.JS ) {
	console.log( await page.evaluate( process.env.JS ) );
}
await sleep( parseInt( process.env.WAIT || '1000' ) );
console.log( out, '<-', page.url() );
await page.screenshot( { path: out } );
await browser.close();
