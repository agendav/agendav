import { defineConfig } from 'vite';

// The PHP packages import .wasm, .so and .dat files and expect their URL
const phpFilesAsUrl = {
	name: 'php-files-as-url',
	enforce: 'pre',
	async resolveId(source, importer, options) {
		if (!importer?.includes('@php-wasm') || !/\.(wasm|so|dat)$/.test(source)) {
			return null;
		}
		const resolved = await this.resolve(source, importer, { ...options, skipSelf: true });
		return resolved && `${resolved.id}?url`;
	},
};

export default defineConfig({
	// Relative URLs, so the site works in any folder
	base: './',
	plugins: [phpFilesAsUrl],
	build: {
		rolldownOptions: { input: ['index.html', 'demo/index.html'] },
	},
});
