#!/usr/bin/env python3
"""Create an isolated WordPress filesystem/config; never copy live application data."""
import os,pathlib,re,shutil
root=pathlib.Path(__file__).resolve().parents[1]
site=root.parents[2]
cache=pathlib.Path.home()/'.cache/syzerma-order-return-tests'
cache.mkdir(mode=0o700,parents=True,exist_ok=True)
wp=cache/'wordpress';wp.mkdir(exist_ok=True)
for f in site.iterdir():
 if f.name in ['wp-config.php','wp-content','.htaccess'] or f.is_symlink(): continue
 dest=wp/f.name
 if f.is_dir():
  if f.name not in ['wp-admin','wp-includes']: continue
  shutil.copytree(f,dest,dirs_exist_ok=True)
 elif f.suffix=='.php': shutil.copy2(f,dest)
plugins=wp/'wp-content/plugins';plugins.mkdir(parents=True,exist_ok=True)
(wp/'wp-content/themes').mkdir(parents=True,exist_ok=True)
for theme in (site/'wp-content/themes').iterdir():
 if theme.is_dir() and theme.name.startswith('twentytwenty'):
  shutil.copytree(theme,wp/'wp-content/themes'/theme.name,dirs_exist_ok=True)
for name,src in [('woocommerce',root.parent/'woocommerce'),(root.name,root)]:
 dest=plugins/name
 if not dest.exists(): dest.symlink_to(src,target_is_directory=True)
text=(site/'wp-config.php').read_text()
creds={k: re.search(r"define\(\s*['\"]"+k+r"['\"]\s*,\s*['\"]([^'\"]*)['\"]",text).group(1) for k in ['DB_USER','DB_PASSWORD','DB_HOST']}
# The live config's localhost host is supplemented by Local's site socket.
local=pathlib.Path.home()/'.config/Local'
import json
site_id=next(k for k,v in json.loads((local/'sites.json').read_text()).items() if v.get('name')=='mywp')
socket=local/'run'/site_id/'mysql/mysqld.sock'
if not socket.is_socket(): raise SystemExit('Local MySQL socket unavailable')
creds['DB_HOST']='localhost:'+str(socket)
def phpstr(s):return "'"+s.replace('\\','\\\\').replace("'","\\'")+"'"
# Separate databases for the two order-storage modes. The bootstrap refuses all other DBs.
for mode in ['legacy','hpos']:
 wp=cache/('wordpress' if mode=='legacy' else 'wordpress-hpos')
 if mode=='hpos':
  wp.mkdir(exist_ok=True)
  for name in ['wp-admin','wp-includes']:
   shutil.copytree(cache/'wordpress'/name,wp/name,dirs_exist_ok=True)
  for f in (cache/'wordpress').glob('*.php'):
   if f.name!='wp-config.php':shutil.copy2(f,wp/f.name)
  shutil.copytree(cache/'wordpress/wp-content/themes',wp/'wp-content/themes',dirs_exist_ok=True)
  plugins=wp/'wp-content/plugins';plugins.mkdir(parents=True,exist_ok=True)
  for name,src in [('woocommerce',root.parent/'woocommerce'),(root.name,root)]:
   if not (plugins/name).exists():(plugins/name).symlink_to(src,target_is_directory=True)
 port=8897 if mode=='legacy' else 8896
 cfg=cache/f'config-{mode}.php'
 lines=['<?php']+[f'define({phpstr(k)}, {phpstr(v)});' for k,v in creds.items()]
 lines += [f"define('DB_NAME', 'syzerma_test_{mode}');", "define('DB_CHARSET', 'utf8mb4');", "define('DB_COLLATE', '');", "$table_prefix = 'syrt_';", "define('WP_DEBUG', true);", "define('WP_DEBUG_DISPLAY', false);", "define('DISABLE_WP_CRON', true);", "define('WP_ENVIRONMENT_TYPE', 'local');", f"define('WP_HOME', 'http://127.0.0.1:{port}');", "define('WP_SITEURL', WP_HOME);", "define('SYZERMA_PRIVATE_UPLOAD_DIR', "+phpstr(str(cache/('private-'+mode)))+");", "if (!defined('ABSPATH')) { define('ABSPATH', "+phpstr(str(wp)+'/')+"); }", "require_once ABSPATH . 'wp-settings.php';"]
 cfg.write_text('\n'.join(lines)+'\n');cfg.chmod(0o600)
 if not (wp/'wp-config.php').exists():(wp/'wp-config.php').symlink_to(cfg)
 print('Isolated filesystem ready:',wp)
