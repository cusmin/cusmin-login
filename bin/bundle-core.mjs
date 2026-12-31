// Copies cusmin-core into lib/cusmin-core (what a release ships): the runtime files only, with
// core's text domain changed to this plugin's, as WordPress.org asks for bundled libraries.
// By default it bundles core's release build (core's release.json, stamped with the release version);
// --dev copies the whole working copy instead (for trying unreleased core code locally).
// Usage: node bin/bundle-core.mjs [path to cusmin-core] [--dest dir] [--dev]  (core defaults to $CUSMIN_CORE, else ../../core or
// ../../../core; dest to lib/cusmin-core). No dependencies. bin/svn.mjs runs it before every build.
import { cpSync, rmSync, mkdirSync, readFileSync, writeFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, resolve, dirname, extname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const args = process.argv.slice(2);
const DEV = args.includes('--dev');
if (DEV) args.splice(args.indexOf('--dev'), 1);
const at = args.indexOf('--dest');
const DEST = at === -1 ? join(ROOT, 'lib', 'cusmin-core') : resolve(args.splice(at, 2)[1] || '');
const SRC = resolve(args[0] || process.env.CUSMIN_CORE || [join(ROOT, '..', '..', 'core'), join(ROOT, '..', '..', '..', 'core')].find((d) => existsSync(join(d, 'cusmin-core.php'))) || join(ROOT, '..', '..', 'core'));
const KEEP = ['cusmin-core.php', 'LICENSE', 'src', 'admin', 'js', 'data', 'defaults', 'schemas', 'templates', 'presets', 'markup', 'fonts'];
const DOMAIN = 'cusmin-login';

if (!existsSync(join(SRC, 'cusmin-core.php'))) {
	console.error('cusmin-core not found at ' + SRC);
	process.exit(1);
}
if (DEV) {
	rmSync(DEST, { recursive: true, force: true });
	mkdirSync(DEST, { recursive: true });
	for (const name of KEEP) {
		if (existsSync(join(SRC, name))) cpSync(join(SRC, name), join(DEST, name), { recursive: true });
	}
} else {
	const { buildRelease } = await import(pathToFileURL(join(SRC, 'tools', 'build-release.mjs')).href);
	buildRelease(SRC, DEST);
}

let files = 0;
let bytes = 0;
(function walk(dir) {
	for (const name of readdirSync(dir)) {
		const p = join(dir, name);
		const st = statSync(p);
		if (st.isDirectory()) {
			walk(p);
			continue;
		}
		files++;
		bytes += st.size;
		if (extname(p) !== '.php') continue;
		const before = readFileSync(p, 'utf8');
		// __( '…', 'cusmin' ) and friends; nothing else in core uses the bare string.
		const after = before.replace(/(,\s*)'cusmin'(\s*\))/g, "$1'" + DOMAIN + "'$2");
		if (after !== before) writeFileSync(p, after);
	}
})(DEST);

const version = (readFileSync(join(DEST, 'cusmin-core.php'), 'utf8').match(/cusmin_core_register\(\s*'([^']+)'/) || [])[1] || '?';
console.log(`${DEST === join(ROOT, 'lib', 'cusmin-core') ? 'lib/cusmin-core' : DEST}: core ${version}, ${files} files, ${(bytes / 1024).toFixed(0)} KB${DEV ? ' (working copy)' : ''}`);
