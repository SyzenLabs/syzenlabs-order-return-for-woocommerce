import json,pathlib
from playwright.sync_api import sync_playwright
root=pathlib.Path(__file__).resolve().parents[2];f=json.loads((pathlib.Path.home()/'.cache/syzerma-order-return-tests/browser.json').read_text());base=f['base']
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox']);page=browser.new_page(viewport={'width':390,'height':844});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 page.goto(base+'/wp-login.php');page.locator('#user_login').fill('browser-admin');page.locator('#user_pass').fill(f['browser-admin']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('networkidle')
 page.goto(base+'/wp-admin/admin.php?page=wc-settings&tab=email&section=syzerma_approved');page.wait_for_load_state('networkidle')
 page.locator('#woocommerce_syzerma_approved_subject').fill('Return {return_id} — {status}');page.locator('#woocommerce_syzerma_approved_body').fill('<p>Hello {customer_name}. Return {return_id}.</p>');page.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_load_state('networkidle')
 assert page.locator('#woocommerce_syzerma_approved_subject').input_value()=='Return {return_id} — {status}'
 width=page.evaluate('({viewport:innerWidth,document:document.documentElement.scrollWidth,wide:[...document.querySelectorAll("body *")].filter(e=>e.getBoundingClientRect().right>innerWidth+2).slice(0,8).map(e=>e.tagName+"."+e.className)})');assert width['document']<=width['viewport'],width
 assert not errors,errors
 page.screenshot(path=str(root/'docs/evidence/browser/email-settings-390.png'),full_page=True)
 print('PASS: WooCommerce email configuration saved at 390px without overflow or JavaScript errors')
 browser.close()
