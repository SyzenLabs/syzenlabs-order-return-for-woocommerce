import json,pathlib,os
from playwright.sync_api import sync_playwright
root=pathlib.Path(__file__).resolve().parents[2];f=json.loads((pathlib.Path.home()/'.cache/syzerma-order-return-tests'/os.environ.get('SYZERMA_BROWSER_FIXTURE','browser.json')).read_text());base=f['base']
def login(page,who):
 page.goto(base+'/wp-login.php');page.locator('#user_login').fill(who);page.locator('#user_pass').fill(f[who]['password']);page.locator('#wp-submit').click();page.wait_for_load_state('networkidle')
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox']);context=browser.new_context(viewport={'width':390,'height':844});page=context.new_page();errors=[];page.on('pageerror',lambda e:errors.append(str(e)));page.on('dialog',lambda d:d.accept());login(page,'browser-admin')
 page.goto(base+'/wp-admin/admin.php?page=syzerma-returns');page.wait_for_load_state('networkidle');assert page.get_by_role('heading',name='Returns',exact=True).count()==1
 assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
 page.screenshot(path=str(root/'docs/evidence/browser/admin-queue-390.png'),full_page=True)
 page.goto(base+'/wp-admin/admin.php?page=syzerma-returns&return='+str(f['return_id']));page.wait_for_load_state('networkidle')
 page.locator('#syzerma-staff-note').fill('Browser PRIVATE staff note');page.get_by_role('button',name='Save private note',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_text('Browser PRIVATE staff note',exact=True).count()==1
 page.get_by_role('button',name='Approve return',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_role('button',name='Mark received',exact=True).count()==1
 page.get_by_role('button',name='Mark received',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_role('button',name='Close without refund',exact=True).count()==1
 assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
 page.screenshot(path=str(root/'docs/evidence/browser/admin-received-390.png'),full_page=True)
 assert not errors,errors
 print('PASS: native staff queue and detail at 390px; private note; approval; receipt; no JS errors')
 context.close();context=browser.new_context();page=context.new_page();login(page,'alex-browser');page.goto(f['return_url']);assert 'Browser PRIVATE staff note' not in page.locator('body').inner_text();assert page.get_by_text('Merchant return instructions',exact=True).count()==1
 print('PASS: customer sees approved instructions and excludes staff note')
 browser.close()
