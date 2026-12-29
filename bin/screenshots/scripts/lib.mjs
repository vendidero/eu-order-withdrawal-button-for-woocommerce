import puppeteer from 'puppeteer-core';

export const SITE = process.env.SHOT_SITE || 'screenshots.local';
export const LANG = process.env.SHOT_LANG || 'en-US';
export const CHROME = process.env.SHOT_CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

// The wrapper card is 2953x1827 px, so every capture uses that aspect ratio.
export const heightFor = ( w ) => Math.round( ( w * 1827 ) / 2953 );

// Always hidden: notices, update bubbles, license hints.
const HIDE_NOISE = `
#wp-admin-bar-woocommerce-site-visibility-badge, #wp-admin-bar-updates, #wp-admin-bar-comments, #wp-admin-bar-command-palette,
.update-plugins, .awaiting-mod, .wc-gzd-pro-register-license, a.page-title-action.not-registered,
.notice, .updated, .error:not(.woocommerce-error), #screen-meta-links { display:none !important; }
`;

// Admin screens: show only the main content (no admin bar, menu, footer, WC header, WC settings tabs).
export const ADMIN_CSS = `
#wpadminbar, #adminmenumain, #adminmenuback, #adminmenuwrap, #wpfooter { display:none !important; }
html.wp-toolbar { padding-top:0 !important; }
html, body { background:#f0f0f1 !important; }
#wpcontent, #wpfooter { margin-left:0 !important; }
body.admin-bar { --wp-admin--admin-bar--height:0px !important; }
.interface-interface-skeleton { top:0 !important; left:0 !important; }
.woocommerce-layout__header { display:none !important; }
.woocommerce-embed-page #wpbody { margin-top:0 !important; padding-top:0 !important; }
#wpbody-content { padding-top:16px !important; background:#f0f0f1 !important; }
nav.woo-nav-tab-wrapper, nav.nav-tab-wrapper { display:none !important; }
`;

export async function open( { user = null, demo = '1', width = 1700 } = {} ) {
	const browser = await puppeteer.launch( { executablePath: CHROME, headless: 'new', args: [ `--lang=${ LANG }` ] } );
	const page = await browser.newPage();
	await page.setExtraHTTPHeaders( { 'Accept-Language': LANG } );
	await page.setViewport( { width, height: heightFor( width ), deviceScaleFactor: 2 } );

	const cookies = [ { name: 'vd_shot_demo', value: demo, domain: SITE, path: '/' } ];

	if ( user ) {
		if ( ! process.env.SHOT_TOKEN ) {
			throw new Error( 'SHOT_TOKEN missing - run via shots.sh' );
		}
		cookies.push( { name: 'vd_shot', value: `${ process.env.SHOT_TOKEN }:${ user }`, domain: SITE, path: '/' } );
	}
	await page.setCookie( ...cookies );

	return { browser, page };
}

export async function go( page, url ) {
	await page.goto( `http://${ SITE }${ url }`, { waitUntil: 'networkidle0', timeout: 60000 } );
	await page.addStyleTag( { content: HIDE_NOISE } );
	await sleep( 800 );
}

export const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
