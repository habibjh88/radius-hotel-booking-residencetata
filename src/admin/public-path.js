/**
 * Tell webpack where this bundle's lazy chunks live.
 *
 * Imported FIRST in src/admin/index.js. includes/Assets/Assets.php prints
 * `window.rtbpTataBuildUrl` (this plugin's build/ URL) before the bundle.
 *
 * Without it webpack works the folder out from the bundle's own <script src>,
 * and a caching/optimisation plugin that combines or moves the file (e.g.
 * SiteGround Optimizer's "Combine JS") makes every chunk 404. When the value
 * is missing, webpack's automatic guess stays in place.
 */
/* global __webpack_public_path__: writable */
const buildUrl = typeof window !== 'undefined' ? window.rtbpTataBuildUrl : '';

if ( typeof buildUrl === 'string' && buildUrl ) {
	// eslint-disable-next-line no-global-assign, camelcase
	__webpack_public_path__ = buildUrl.replace( /\/?$/, '/' );
}
