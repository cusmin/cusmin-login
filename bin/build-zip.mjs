// Builds dist/cusmin-login-{version}.zip, the file a site installs: the plugin without
// development files, in the folder cusmin-login, with the bundled core (node bin/bundle-core.mjs first).
// No dependencies (Node 22+). Usage: node bin/build-zip.mjs
import { readFileSync, readdirSync, statSync, mkdirSync, writeFileSync, existsSync } from 'node:fs';
import { join, resolve, dirname, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { deflateRawSync, crc32 } from 'node:zlib';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const SLUG = 'cusmin-login';
const INCLUDE = ['cusmin-login.php', 'uninstall.php', 'readme.txt', 'LICENSE', 'features.json', 'src', 'admin', 'assets', 'screen', 'languages', 'lib'];
if (!existsSync(join(ROOT, 'lib', 'cusmin-core', 'cusmin-core.php'))) {
	console.error('lib/cusmin-core is missing: run node bin/bundle-core.mjs first');
	process.exit(1);
}

const main = readFileSync(join(ROOT, 'cusmin-login.php'), 'utf8');
const version = (main.match(/^\s*\*\s*Version:\s*(\S+)/m) || [])[1] || '0.0.0';

// [file on disk, path inside the plugin]
const files = [];
function walk(p, as) {
	const st = statSync(p);
	if (st.isDirectory()) {
		for (const n of readdirSync(p).sort()) if (n !== '.DS_Store' && n !== '.gitkeep') walk(join(p, n), as + '/' + n);
	} else files.push([p, as]);
}
for (const n of INCLUDE) if (existsSync(join(ROOT, n))) walk(join(ROOT, n), n);

// A plain ZIP (deflate), enough for WordPress's unzip.
const chunks = [];
const central = [];
let offset = 0;
const dos = (() => {
	const d = new Date();
	return { time: (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1), date: ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate() };
})();
for (const [f, as] of files) {
	const name = Buffer.from(SLUG + '/' + as);
	const data = readFileSync(f);
	const packed = deflateRawSync(data, { level: 9 });
	const crc = crc32(data);
	const local = Buffer.alloc(30);
	local.writeUInt32LE(0x04034b50, 0);
	local.writeUInt16LE(20, 4);
	local.writeUInt16LE(0x0800, 6);
	local.writeUInt16LE(8, 8);
	local.writeUInt16LE(dos.time, 10);
	local.writeUInt16LE(dos.date, 12);
	local.writeUInt32LE(crc, 14);
	local.writeUInt32LE(packed.length, 18);
	local.writeUInt32LE(data.length, 22);
	local.writeUInt16LE(name.length, 26);
	chunks.push(local, name, packed);
	const c = Buffer.alloc(46);
	c.writeUInt32LE(0x02014b50, 0);
	c.writeUInt16LE(20, 4);
	c.writeUInt16LE(20, 6);
	c.writeUInt16LE(0x0800, 8);
	c.writeUInt16LE(8, 10);
	c.writeUInt16LE(dos.time, 12);
	c.writeUInt16LE(dos.date, 14);
	c.writeUInt32LE(crc, 16);
	c.writeUInt32LE(packed.length, 20);
	c.writeUInt32LE(data.length, 24);
	c.writeUInt16LE(name.length, 28);
	c.writeUInt32LE(offset, 42);
	central.push(c, name);
	offset += local.length + name.length + packed.length;
}
const cd = Buffer.concat(central);
const end = Buffer.alloc(22);
end.writeUInt32LE(0x06054b50, 0);
end.writeUInt16LE(files.length, 8);
end.writeUInt16LE(files.length, 10);
end.writeUInt32LE(cd.length, 12);
end.writeUInt32LE(offset, 16);

mkdirSync(join(ROOT, 'dist'), { recursive: true });
const out = join(ROOT, 'dist', `${SLUG}-${version}.zip`);
writeFileSync(out, Buffer.concat([...chunks, cd, end]));
console.log(`${relative(ROOT, out)}: ${files.length} files, ${(statSync(out).size / 1024).toFixed(0)} KB`);
