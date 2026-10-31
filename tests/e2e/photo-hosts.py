import json,pathlib,urllib.parse
from playwright.sync_api import sync_playwright
r=pathlib.Path(__file__).resolve().parents[2];c=pathlib.Path.home()/'.cache/syzerma-order-return-tests';f=json.loads((c/'browser.json').read_text());base=f['base'];photo=urllib.parse.urlsplit(f['photo_url']);out=[]
with sync_playwright() as p:
 b=p.chromium.launch(headless=True,args=['--no-sandbox']);owner=b.new_context();page=owner.new_page();page.goto(base+'/wp-login.php');page.locator('#user_login').fill('alex-browser');page.locator('#user_pass').fill(f['alex-browser']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('domcontentloaded');anonymous=b.new_context()
 for host,port in [('nginx',8900),('apache',8901)]:
  url=f'http://127.0.0.1:{port}'+photo.path+'?'+photo.query;response=owner.request.get(url);assert response.status==200,(host,response.status);assert response.headers.get('x-content-type-options')=='nosniff';assert 'no-store' in response.headers.get('cache-control','');assert anonymous.request.get(url).status!=200
  for name in ['.syzerma-owner','../private-legacy/.syzerma-owner','%2e%2e/private-legacy/.syzerma-owner']:
   response=anonymous.request.get(f'http://127.0.0.1:{port}/'+name);assert not response.body().startswith(b'syzerma:')
  out.append({'server':host,'owner_photo':200,'anonymous_photo_denied':True,'private_marker_not_exposed':True,'topology':'loopback reverse proxy to isolated PHP server; private root outside document root'})
 b.close()
(r/'docs/evidence/photo-hosts.json').write_text(json.dumps(out,indent=2)+'\n');print('PASS: actual Apache and Nginx proxy retrieval; private owner bytes, denied anonymous bytes and traversal probes')
