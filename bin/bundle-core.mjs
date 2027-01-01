#!/usr/bin/env node
// Runs core's shared tool for this plugin: core/tools/plugin-bundle-core.mjs (usage and details there; wporg.json
// holds the slug, the text domain and the build step). Core is found at $CUSMIN_CORE, else ../../core or
// ../../../core. No dependencies.
import { existsSync } from 'node:fs';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const TOOL = join('tools', 'plugin-bundle-core.mjs');
const CORE = [process.env.CUSMIN_CORE, join(ROOT, '..', '..', 'core'), join(ROOT, '..', '..', '..', 'core')].filter(Boolean).find((d) => existsSync(join(d, TOOL)));
if (!CORE) {
	console.error('cusmin-core (with ' + TOOL + ') not found: set CUSMIN_CORE to its folder');
	process.exit(1);
}
process.env.CUSMIN_PLUGIN_ROOT = ROOT;
await import(pathToFileURL(join(CORE, TOOL)).href);
