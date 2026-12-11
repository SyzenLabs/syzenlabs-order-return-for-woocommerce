#!/usr/bin/env python3
"""Create a verified runtime ZIP from source and compiled WordPress assets."""
import hashlib
import json
import os
from pathlib import Path
import re
import tempfile
import zipfile

root = Path(__file__).resolve().parents[1]
slug = root.name
main = root / (slug + '.php')
match = re.search(r'^ \* Version:\s*([0-9][0-9A-Za-z.\-]*)\s*$', main.read_text(), re.M)
if not match:
    raise SystemExit('Plugin version header is missing')
version = match.group(1)
required = ['assets/build/admin.js', 'assets/build/admin.css', 'assets/build/admin-rtl.css',
            'assets/build/admin.asset.php', 'assets/licenses/THIRD-PARTY.txt']
for name in required:
    if not (root / name).is_file() or not (root / name).stat().st_size:
        raise SystemExit(f'Required distribution asset is missing: {name}; run npm run build')
if not list((root / 'assets/build/chunks').glob('*.js')) or not list((root / 'assets/build/fonts').glob('*.woff2')):
    raise SystemExit('Lazy admin chunks and the bundled font are required')
retired = ['src/Admin/Queue.php', 'templates/admin/queue.php', 'templates/admin/return-detail.php',
           'templates/admin/settings.php', 'assets/css/admin.css', 'assets/js/admin.js']
if any((root / name).exists() for name in retired):
    raise SystemExit('Retired admin files are still present')
files = [main, *[root / name for name in ['autoload.php', 'uninstall.php', 'readme.txt', 'LICENSE.txt']]]
for directory in ['src', 'templates', 'assets', 'languages']:
    files.extend(p for p in (root / directory).rglob('*') if p.is_file() and not p.is_symlink())
files = sorted(files)
dest = root / 'dist'
dest.mkdir(exist_ok=True)
archive = dest / f'{slug}-{version}.zip'
fd, temporary = tempfile.mkstemp(prefix='package-', suffix='.zip', dir=dest)
os.close(fd)
try:
    with zipfile.ZipFile(temporary, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as output:
        for source in files:
            name = slug + '/' + source.relative_to(root).as_posix()
            info = zipfile.ZipInfo(name, (2000, 1, 1, 0, 0, 0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o644 << 16
            output.writestr(info, source.read_bytes())
    with zipfile.ZipFile(temporary) as verify:
        if verify.testzip() is not None:
            raise RuntimeError('Archive CRC verification failed')
        for source in files:
            if verify.read(slug + '/' + source.relative_to(root).as_posix()) != source.read_bytes():
                raise RuntimeError('Archive bytes do not match the workspace')
    os.replace(temporary, archive)
finally:
    if Path(temporary).exists():
        Path(temporary).unlink()
manifest = {
    'archive': archive.name,
    'version': version,
    'sha256': hashlib.sha256(archive.read_bytes()).hexdigest(),
    'bytes': archive.stat().st_size,
    'files': len(files),
    'runtime_dependencies': 'WordPress/WooCommerce; compiled admin libraries, font and licenses are bundled. No Composer or Node installation is required.',
    'react_assets': [source.relative_to(root).as_posix() for source in files if source.is_relative_to(root / 'assets/build')],
}
(dest / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n')
print(json.dumps(manifest, indent=2))
