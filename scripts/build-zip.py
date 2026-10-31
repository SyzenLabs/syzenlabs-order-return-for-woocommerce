#!/usr/bin/env python3
"""Allowlisted runtime distribution with stable timestamps and no host dependencies."""
import pathlib,zipfile,hashlib,json
root=pathlib.Path(__file__).resolve().parents[1];slug=root.name;dest=root/'dist';dest.mkdir(exist_ok=True)
files=[root/name for name in [slug+'.php','autoload.php','uninstall.php','readme.txt','LICENSE.txt']]
for directory in ['src','templates','assets','languages']:
 files.extend(p for p in (root/directory).rglob('*') if p.is_file() and not p.is_symlink())
archive=dest/(slug+'-1.0.0.zip')
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
 for p in sorted(files):
  rel=p.relative_to(root);info=zipfile.ZipInfo(slug+'/'+str(rel),(2026,10,31,0,0,0));info.compress_type=zipfile.ZIP_DEFLATED;info.external_attr=0o644<<16;z.writestr(info,p.read_bytes())
manifest={'archive':archive.name,'sha256':hashlib.sha256(archive.read_bytes()).hexdigest(),'bytes':archive.stat().st_size,'files':len(files),'runtime_dependencies':'WordPress/WooCommerce only; no vendor packages'}
(dest/'manifest.json').write_text(json.dumps(manifest,indent=2)+'\n');print(json.dumps(manifest,indent=2))
