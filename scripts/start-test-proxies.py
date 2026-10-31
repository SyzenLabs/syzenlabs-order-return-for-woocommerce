"""Owned loopback-only Apache/Nginx processes serving the disposable root."""
import pathlib,subprocess,os
c=pathlib.Path.home()/'.cache/syzerma-order-return-tests';root=c/'wordpress';ng=pathlib.Path.home()/'.config/Local/lightning-services/nginx-1.26.1+3/bin/linux';ap=c/'apache'
n=c/'nginx-test.conf';n.write_text(f'''pid {c}/nginx-test.pid;
error_log {c}/nginx-test-error.log;
events {{ worker_connections 64; }}
http {{ access_log off; server {{ listen 127.0.0.1:8900; root {root}; location / {{ try_files $uri @wordpress; }} location ~ \\.php$ {{ proxy_pass http://127.0.0.1:8897; }} location @wordpress {{ proxy_pass http://127.0.0.1:8897; }} }} }}
''')
env=dict(os.environ,LD_LIBRARY_PATH=str(ng/'shared-libs'));subprocess.run([str(ng/'sbin/nginx'),'-p',str(c),'-c',str(n)],env=env,check=True)
a=c/'apache-test.conf';a.write_text(f'''ServerRoot "{ap}"
PidFile "{c}/apache-test.pid"
Listen 127.0.0.1:8901
ServerName 127.0.0.1
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule unixd_module modules/mod_unixd.so
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_http_module modules/mod_proxy_http.so
User sam
Group sam
ErrorLog "{c}/apache-test-error.log"
DocumentRoot "{root}"
<Directory "{root}">
 Require all granted
 Options -Indexes
</Directory>
ProxyPass / http://127.0.0.1:8897/
ProxyPassReverse / http://127.0.0.1:8897/
''')
env=dict(os.environ,LD_LIBRARY_PATH=str(ap/'shared-libs'));subprocess.run([str(ap/'bin/httpd'),'-f',str(a),'-k','start'],env=env,check=True)
print('Isolated Nginx :8900 and Apache :8901 started')
