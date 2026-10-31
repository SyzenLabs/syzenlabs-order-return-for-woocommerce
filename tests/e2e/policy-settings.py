import json,pathlib,re
from playwright.sync_api import sync_playwright
root=pathlib.Path(__file__).resolve().parents[2];f=json.loads((pathlib.Path.home()/'.cache/syzerma-order-return-tests/browser.json').read_text());base=f['base']
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox']);page=browser.new_page(viewport={'width':390,'height':844});page.goto(base+'/wp-login.php');page.locator('#user_login').fill('browser-admin');page.locator('#user_pass').fill(f['browser-admin']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('domcontentloaded')
 url=base+'/wp-admin/admin.php?page=syzerma-settings';page.goto(url);page.wait_for_load_state('domcontentloaded');width=page.evaluate('({viewport:innerWidth,document:document.documentElement.scrollWidth})');assert width['document']<=width['viewport'],width
 page.screenshot(path=str(root/'docs/evidence/browser/settings-policy-390.png'),full_page=True)
 page.get_by_role('button',name='Create or open policy draft',exact=True).click();page.wait_for_url(re.compile(r'.*post\.php\?post=\d+&action=edit.*'));first=page.url
 page.goto(url);page.wait_for_load_state('domcontentloaded');page.get_by_role('button',name='Create or open policy draft',exact=True).click();page.wait_for_url(re.compile(r'.*post\.php\?post=\d+&action=edit.*'));assert page.url==first
 print('PASS: mobile settings fit; policy form creates/opens one draft and reuses its edit URL')
 browser.close()
