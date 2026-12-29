#!/usr/bin/env node
// Release helper: git is the source, the wordpress.org SVN checkout only receives clean builds.
//
//   node bin/svn.mjs link <dir>     remember where the SVN checkout is (the folder with trunk/, tags/, assets/);
//                                   with svn installed and <dir> missing, it is checked out first
//   node bin/svn.mjs unlink         forget it
//   node bin/svn.mjs status         what is linked, versions, and whether trunk matches a fresh build
//   node bin/svn.mjs build          clean copy in dist/<slug>/ (what wordpress.org gets)
//   node bin/svn.mjs trunk          build, then mirror it into SVN trunk/ and .wordpress-org/ into assets/
//   node bin/svn.mjs tag            copy trunk/ to tags/<version> (the version in the main plugin file)
//   add --dry-run to trunk or tag to see the plan without changing anything; tag --overwrite refreshes an
//   existing tags/<version> from trunk (only for a version that is not released yet: a commit there publishes)
//
// The same pattern as most wordpress.org plugins on GitHub (10up's deploy action, `wp dist-archive`):
// - `.distignore` lists what never ships (development files); .git, .svn and .DS_Store never ship either.
// - `.wordpress-org/` holds the plugin page assets (banners, icons, screenshots, blueprints).
// - `wporg.json` names the slug and the build step that runs first.
// - The link lives in `svn.local.json` (not in git) or in the WPORG_SVN environment variable, so anyone can
//   point a clone at their own checkout.
// Nothing is committed to SVN: with svn installed, new files are added and gone ones removed, then you
// review and commit (a commit to wordpress.org publishes). No dependencies.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const CONF = JSON.parse(fs.readFileSync(path.join(ROOT, 'wporg.json'), 'utf8'));
const SLUG = CONF.slug;
const LOCAL = path.join(ROOT, 'svn.local.json');
const DIST = path.join(ROOT, 'dist', SLUG);
const ALWAYS = ['.git', '.svn', '.DS_Store', 'svn.local.json', 'dist'];

const [cmd, ...rest] = process.argv.slice(2);
const DRY = rest.includes('--dry-run');
const OVERWRITE = rest.includes('--overwrite');
const args = rest.filter((a) => !a.startsWith('--'));
const svn = hasSvn();

switch (cmd) {
	case 'link': link(args[0]); break;
	case 'unlink': unlink(); break;
	case 'status': status(); break;
	case 'build': build(); break;
	case 'trunk': trunk(); break;
	case 'tag': tag(); break;
	default:
		console.log(fs.readFileSync(fileURLToPath(import.meta.url), 'utf8').split('\nimport ')[0].replace(/^#!.*\n/, '').replace(/^\/\/ ?/gm, ''));
		process.exit(cmd ? 1 : 0);
}

// ---------- commands ----------
function link(dir) {
	if (!dir) die('link <dir>: the SVN checkout folder (holds trunk/, tags/, assets/)');
	const abs = path.resolve(dir);
	if (!fs.existsSync(abs)) {
		if (!svn) die(`${abs} does not exist (check it out first: svn co https://plugins.svn.wordpress.org/${SLUG}/ ${dir})`);
		console.log(`checking out https://plugins.svn.wordpress.org/${SLUG}/ into ${abs} …`);
		execFileSync('svn', ['co', `https://plugins.svn.wordpress.org/${SLUG}/`, abs], { stdio: 'inherit' });
	}
	if (!fs.existsSync(path.join(abs, 'trunk'))) die(`${abs} has no trunk/: not an SVN checkout of the plugin`);
	if (fs.existsSync(path.join(abs, 'trunk', '.git'))) die(`${abs}/trunk holds a git clone: move it out first (git is the source, trunk only gets builds)`);
	fs.writeFileSync(LOCAL, JSON.stringify({ svn: path.relative(ROOT, abs) || '.' }, null, '\t') + '\n');
	console.log(`linked: ${abs}`);
}

function unlink() {
	if (fs.existsSync(LOCAL)) fs.unlinkSync(LOCAL);
	console.log('unlinked' + (process.env.WPORG_SVN ? ' (WPORG_SVN is still set in your environment)' : ''));
}

function status() {
	const v = version(ROOT);
	console.log(`${SLUG}  source ${v.version}  readme Stable tag ${v.stable}`);
	const dir = svnDir(false);
	if (!dir) return console.log('svn: not linked (node bin/svn.mjs link <dir>)');
	const tags = listTags(dir);
	console.log(`svn: ${dir}\n  trunk ${fs.existsSync(path.join(dir, 'trunk', mainFile(path.join(dir, 'trunk')) || '-')) ? version(path.join(dir, 'trunk')).version : '(empty)'}   tags ${tags.join(', ') || '(none)'}`);
	build(true);
	const plan = mirror(DIST, path.join(dir, 'trunk'), true);
	console.log(plan.total ? `  trunk differs from a fresh build: ${summary(plan)} (node bin/svn.mjs trunk)` : '  trunk matches a fresh build');
}

function build(quiet = false) {
	if (CONF.build) {
		try {
			execFileSync(CONF.build, { cwd: ROOT, shell: true, stdio: quiet ? 'pipe' : 'inherit' });
		} catch (e) {
			if (!CONF.buildOptional) die(`build step failed: ${CONF.build}`);
			console.warn(`build step failed (${CONF.build}); using what is already in the folder`);
		}
	}
	const ignore = distignore();
	fs.rmSync(DIST, { recursive: true, force: true });
	let n = 0;
	walk(ROOT, (rel) => ignore(rel), (rel) => {
		fs.mkdirSync(path.dirname(path.join(DIST, rel)), { recursive: true });
		fs.copyFileSync(path.join(ROOT, rel), path.join(DIST, rel));
		n++;
	});
	if (!mainFile(DIST)) die('the build has no main plugin file');
	if (!quiet) console.log(`dist/${SLUG}: ${n} files`);
	return n;
}

function trunk() {
	const dir = svnDir();
	build();
	const plan = mirror(DIST, path.join(dir, 'trunk'), DRY);
	console.log(`trunk: ${plan.total ? summary(plan) : 'already up to date'}`);
	list(plan);
	const assets = path.join(ROOT, '.wordpress-org');
	if (fs.existsSync(assets)) {
		const a = mirror(assets, path.join(dir, 'assets'), DRY);
		console.log(`assets: ${a.total ? summary(a) : 'already up to date'}`);
		list(a);
	}
	if (DRY) return console.log('\ndry run: nothing changed');
	svnSync(dir, ['trunk', 'assets']);
	if (!process.env.SVN_MJS_QUIET_NEXT) console.log(`\nnext: review, then commit trunk and assets (svn ci ${dir}/trunk ${dir}/assets -m "…"): a commit publishes`);
}

function tag() {
	const dir = svnDir();
	const src = version(ROOT);
	const t = path.join(dir, 'trunk');
	if (/-/.test(src.version)) die(`version ${src.version} is a development version: set the release version first`);
	if (src.stable !== src.version) die(`readme Stable tag is ${src.stable}, the plugin is ${src.version}: set Stable tag to ${src.version}`);
	if (!new RegExp(`^=\\s*v?${src.version.replace(/\./g, '\\.')}\\s*=`, 'm').test(fs.readFileSync(readme(ROOT), 'utf8'))) console.warn(`note: the readme has no "= ${src.version} =" changelog entry`);
	build(true);
	const plan = mirror(DIST, t, true);
	if (plan.total) die(`trunk differs from a fresh build (${summary(plan)}): run node bin/svn.mjs trunk first`);
	const dest = path.join(dir, 'tags', src.version);
	const exists = fs.existsSync(dest);
	if (exists && !OVERWRITE) die(`tags/${src.version} already exists (--overwrite refreshes it from trunk, only if ${src.version} is not released yet)`);
	if (exists) {
		const plan = mirror(t, dest, true);
		console.log(`tags/${src.version} exists, refreshed from trunk: ${plan.total ? summary(plan) : 'already the same'}`);
		list(plan);
		if (DRY) return console.log('dry run: nothing changed');
		mirror(t, dest, false);
		svnSync(dir, [`tags/${src.version}`]);
	} else {
		console.log(`tags/${src.version} ← trunk (${countFiles(t)} files)`);
		if (DRY) return console.log('dry run: nothing changed');
		if (svn) execFileSync('svn', ['cp', t, dest], { stdio: 'inherit' });
		else mirror(t, dest, false);
	}
	if (!process.env.SVN_MJS_QUIET_NEXT) console.log(`\nnext: commit trunk and the tag together${svn ? '' : ' (svn add the tag first; no svn here)'}: svn ci ${t} ${dest} -m "Release ${src.version}" (this publishes ${src.version})`);
}

// ---------- helpers ----------
function svnDir(required = true) {
	const set = process.env.WPORG_SVN || (fs.existsSync(LOCAL) && JSON.parse(fs.readFileSync(LOCAL, 'utf8')).svn);
	if (!set) {
		if (required) die('no SVN checkout linked: node bin/svn.mjs link <dir>');
		return null;
	}
	const dir = path.resolve(ROOT, set);
	if (!fs.existsSync(path.join(dir, 'trunk'))) die(`linked SVN checkout ${dir} has no trunk/`);
	return dir;
}

// .distignore: one pattern per line, # comments; "/x" anchors to the root, "x/" or "x" match a name anywhere, * is a wildcard.
function distignore() {
	const file = path.join(ROOT, '.distignore');
	const pats = [...ALWAYS, ...(fs.existsSync(file) ? fs.readFileSync(file, 'utf8').split('\n') : [])]
		.map((l) => l.trim()).filter((l) => l && !l.startsWith('#'))
		.map((l) => ({ anchored: l.startsWith('/') || l.replace(/\/$/, '').includes('/'), re: glob(l.replace(/^\/|\/$/g, '')) }));
	return (rel) => pats.some((p) => (p.anchored ? p.re.test(rel) : rel.split('/').some((seg) => p.re.test(seg))));
}

function glob(p) {
	return new RegExp('^' + p.split('*').map((s) => s.replace(/[.+?^${}()|[\]\\]/g, '\\$&')).join('[^/]*') + '$');
}

function walk(base, skip, onFile, rel = '') {
	for (const e of fs.readdirSync(path.join(base, rel), { withFileTypes: true })) {
		const r = rel ? `${rel}/${e.name}` : e.name;
		if (skip(r)) continue;
		if (e.isDirectory()) walk(base, skip, onFile, r);
		else if (e.isFile()) onFile(r);
	}
}

// Make dest hold exactly the files of src (dest's .svn and .DS_Store are left alone).
function mirror(src, dest, dry) {
	const keep = (rel) => /(^|\/)(\.svn|\.DS_Store)$/.test(rel);
	const want = new Set();
	const plan = { add: [], change: [], remove: [], total: 0 };
	walk(src, keep, (rel) => {
		want.add(rel);
		const d = path.join(dest, rel);
		if (!fs.existsSync(d)) plan.add.push(rel);
		else if (!fs.readFileSync(d).equals(fs.readFileSync(path.join(src, rel)))) plan.change.push(rel);
	});
	if (fs.existsSync(dest)) walk(dest, keep, (rel) => { if (!want.has(rel)) plan.remove.push(rel); });
	plan.total = plan.add.length + plan.change.length + plan.remove.length;
	if (dry) return plan;
	for (const rel of [...plan.add, ...plan.change]) {
		fs.mkdirSync(path.dirname(path.join(dest, rel)), { recursive: true });
		fs.copyFileSync(path.join(src, rel), path.join(dest, rel));
	}
	for (const rel of plan.remove) fs.rmSync(path.join(dest, rel));
	if (fs.existsSync(dest)) pruneEmpty(dest, true);
	return plan;
}

function pruneEmpty(dir, top = false) {
	for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
		if (e.isDirectory() && e.name !== '.svn') pruneEmpty(path.join(dir, e.name));
	}
	const left = fs.readdirSync(dir).filter((n) => n !== '.DS_Store');
	if (!top && !left.length) fs.rmSync(dir, { recursive: true, force: true });
}

// With svn installed: add new files, remove gone ones, so `svn ci` is all that is left.
function svnSync(dir, parts) {
	if (!svn) return console.log('\n(svn not installed here: add new files and remove gone ones in your SVN client before committing)');
	const paths = parts.map((p) => path.join(dir, p)).filter((p) => fs.existsSync(p));
	const lines = execFileSync('svn', ['status', ...paths], { encoding: 'utf8' }).split('\n');
	const add = lines.filter((l) => l[0] === '?').map((l) => l.slice(8).trim());
	const gone = lines.filter((l) => l[0] === '!').map((l) => l.slice(8).trim());
	if (add.length) execFileSync('svn', ['add', '--parents', ...add], { stdio: 'inherit' });
	if (gone.length) execFileSync('svn', ['rm', ...gone], { stdio: 'inherit' });
	console.log(`svn: ${add.length} added, ${gone.length} removed`);
}

function summary(p) {
	return `${p.add.length} new, ${p.change.length} changed, ${p.remove.length} removed`;
}

function list(p) {
	const rows = [...p.add.map((f) => `+ ${f}`), ...p.change.map((f) => `~ ${f}`), ...p.remove.map((f) => `- ${f}`)];
	for (const r of rows.slice(0, 40)) console.log(`  ${r}`);
	if (rows.length > 40) console.log(`  … ${rows.length - 40} more`);
}

function mainFile(dir) {
	if (!fs.existsSync(dir)) return null;
	return fs.readdirSync(dir).filter((f) => f.endsWith('.php'))
		.find((f) => /^[ \t/*#@]*Plugin Name:/im.test(fs.readFileSync(path.join(dir, f), 'utf8').slice(0, 8192))) || null;
}

function readme(dir) {
	return ['readme.txt', 'README.txt'].map((f) => path.join(dir, f)).find((f) => fs.existsSync(f));
}

function version(dir) {
	const main = mainFile(dir);
	const v = main && (/^[ \t/*#@]*Version:\s*(\S+)/im.exec(fs.readFileSync(path.join(dir, main), 'utf8')) || [])[1];
	const r = readme(dir);
	const stable = r && (/^Stable tag:\s*(\S+)/im.exec(fs.readFileSync(r, 'utf8')) || [])[1];
	return { version: v || '?', stable: stable || '?' };
}

function listTags(dir) {
	const t = path.join(dir, 'tags');
	return fs.existsSync(t) ? fs.readdirSync(t).filter((n) => /^\d/.test(n)).sort((a, b) => a.localeCompare(b, undefined, { numeric: true })) : [];
}

function countFiles(dir) {
	let n = 0;
	walk(dir, (rel) => /(^|\/)\.svn$/.test(rel), () => n++);
	return n;
}

function hasSvn() {
	try {
		execFileSync('svn', ['--version', '--quiet'], { stdio: 'ignore' });
		return true;
	} catch {
		return false;
	}
}

function die(msg) {
	console.error(`svn: ${msg}`);
	process.exit(1);
}
