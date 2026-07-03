import { createAppConfig } from '@nextcloud/vite-config'
import { join, resolve } from 'path'

export default createAppConfig(
	{
		// Entry point -> built as js/mdcookbook-main.mjs and loaded via
		// Util::addScript(APP_ID, 'mdcookbook-main')
		main: resolve(join('src', 'main.js')),
	},
	{
		createEmptyCSSEntryPoints: true,
		// The REUSE license plugin only emits appstore-compliance .license files
		// and blows up the Node heap during chunk rendering here; leave it off.
		extractLicenseInformation: false,
		thirdPartyLicense: false,
		// protocolImports (node: scheme) triggers an out-of-memory blow-up during
		// chunk rendering with Vite 7 / Rollup 4; keep the polyfills but disable it.
		nodePolyfills: { protocolImports: false },
		// Source-map generation for the large @nextcloud/vue bundle exhausts the
		// Node heap during chunk rendering; disable it for production builds.
		config: {
			build: {
				sourcemap: false,
			},
		},
	},
)
