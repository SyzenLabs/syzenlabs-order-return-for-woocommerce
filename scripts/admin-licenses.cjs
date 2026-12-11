/* Keep the notices for the bundled runtime dependencies with distributed assets. */
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const visited = new Set();
const notices = [];

function collect(name, from) {
  let directory = from;
  let packageDirectory;
  while (true) {
    const candidate = path.join(directory, 'node_modules', name);
    if (fs.existsSync(path.join(candidate, 'package.json'))) {
      packageDirectory = candidate;
      break;
    }
    const parent = path.dirname(directory);
    if (parent === directory) throw new Error(`Cannot resolve license for ${name}`);
    directory = parent;
  }
  if (visited.has(packageDirectory)) return;
  visited.add(packageDirectory);
  const pkg = JSON.parse(fs.readFileSync(path.join(packageDirectory, 'package.json'), 'utf8'));
  const licenses = fs.readdirSync(packageDirectory).filter(file => /^licen[cs]e(?:[.-].*)?$/i.test(file) && fs.statSync(path.join(packageDirectory, file)).isFile());
  if (licenses.length) notices.push(`${pkg.name} ${pkg.version}\n${'='.repeat(72)}\n${licenses.map(file => fs.readFileSync(path.join(packageDirectory, file), 'utf8')).join('\n')}\n`);
  for (const dependency of Object.keys(pkg.dependencies || {})) collect(dependency, packageDirectory);
}

const pkg = JSON.parse(fs.readFileSync(path.join(root, 'package.json'), 'utf8'));
for (const name of Object.keys(pkg.dependencies)) collect(name, root);
fs.mkdirSync(path.join(root, 'assets/licenses'), { recursive: true });
fs.writeFileSync(path.join(root, 'assets/licenses/THIRD-PARTY.txt'), 'Runtime library and font licenses\n\n' + notices.sort().join('\n'));
console.log(`Preserved ${notices.length} runtime package license notices.`);
