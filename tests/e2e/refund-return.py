import json,pathlib
from playwright.sync_api import sync_playwright
root=pathlib.Path(__file__).resolve().parents[2];f=json.loads((pathlib.Path.home()/'.cache/syzerma-order-return-tests/browser.json').read_text());base=f['base']
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox']);context=browser.new_context(viewport={'width':390,'height':844});page=context.new_page();errors=[];page.on('pageerror',lambda e:errors.append(str(e)));page.on('dialog',lambda d:d.accept())
 page.goto(base+'/wp-login.php');page.locator('#user_login').fill('browser-admin');page.locator('#user_pass').fill(f['browser-admin']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('networkidle');page.goto(base+'/wp-admin/admin.php?page=syzerma-returns&return='+str(f['return_id']));page.wait_for_load_state('networkidle')
 assert page.get_by_role('heading',name='Review refund',exact=True).count()==1
 page.get_by_role('button',name='Preview refund',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_role('heading',name='Confirm reviewed amount',exact=True).count()==1;assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
 page.screenshot(path=str(root/'docs/evidence/browser/refund-preview-390.png'),full_page=True)
 page.get_by_role('button',name='Process gateway refund',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_text('The gateway refund was confirmed and linked.',exact=False).count()==1
 assert page.get_by_role('button',name='Process gateway refund',exact=True).count()==0
 page.get_by_role('button',name='Complete return',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_text('This return is resolved.',exact=False).count()==1
 assert not errors,errors
 print('PASS: real WooCommerce preview → deterministic test gateway refund → completed; mobile confirmation fits; no JS errors')
 browser.close()
