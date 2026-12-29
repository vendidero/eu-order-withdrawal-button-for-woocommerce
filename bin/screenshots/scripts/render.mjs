// node render.mjs <in.html|in.svg> <out.png> <width> <height> [scale=1]
// Renders a local file with headless Chrome (transparent background, local fonts e.g. Public Sans).
import puppeteer from 'puppeteer-core';
import { pathToFileURL } from 'node:url';
import { readFileSync } from 'node:fs';
import { CHROME } from './lib.mjs';

const [ input, out, width, height, scale = '1' ] = process.argv.slice( 2 );
const browser = await puppeteer.launch( { executablePath: CHROME, headless: 'new' } );
const page = await browser.newPage();
await page.setViewport( { width: parseInt( width ), height: parseInt( height ), deviceScaleFactor: parseFloat( scale ) } );
if ( input.endsWith( '.svg' ) ) {
	// Wrap the SVG into a page and stretch it to the viewport.
	const svg = readFileSync( input, 'utf8' ).replace( /<\?xml[^>]*\?>/, '' );
	await page.setContent( `<!doctype html><style>html,body{margin:0;background:transparent}svg{width:100vw;height:100vh;display:block}</style>${ svg }`, { waitUntil: 'networkidle0' } );
} else {
	await page.goto( pathToFileURL( input ).href, { waitUntil: 'networkidle0' } );
}
await page.evaluate( () => document.fonts.ready );
await page.screenshot( { path: out, omitBackground: true } );
await browser.close();
console.log( out );
