"""Real isolated WordPress/WooCommerce browser checks; never uses live-site credentials."""
import json,pathlib,os
from playwright.sync_api import sync_playwright
repo=pathlib.Path(__file__).resolve().parents[2]
fixture=json.loads((pathlib.Path.home()/'.cache/syzerma-order-return-tests'/os.environ.get('SYZERMA_BROWSER_FIXTURE','browser.json')).read_text())
base=fixture['base']
def login(page,login):
 page.goto(base+'/wp-login.php');page.locator('#user_login').fill(login);page.locator('#user_pass').fill(fixture[login]['password']);page.locator('#wp-submit').click();page.wait_for_load_state('networkidle')
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox'])
 context=browser.new_context(java_script_enabled=False,viewport={'width':390,'height':844})
 page=context.new_page();login(page,'alex-browser')
 page.goto(base+'/my-account/returns/?order='+str(fixture['order_id']));page.wait_for_load_state('networkidle')
 assert page.get_by_role('heading',name='Request a return',exact=True).count()==1,page.locator('body').inner_text()[-2000:]
 page.locator('input[name="items[]"]').first.check();page.locator('#syzerma-reason').select_option('wrong-size');page.locator('#syzerma-notes').fill('Browser public customer note');page.locator('#syzerma-photos').set_input_files([str(pathlib.Path.home()/'.cache/syzerma-order-return-tests/browser-photo.png')]*3)
 page.get_by_role('button',name='Submit return request',exact=True).click();page.wait_for_load_state('networkidle')
 assert 'return=' in page.url,page.locator('body').inner_text()[-2000:]
 assert page.get_by_text('Pending merchant review.',exact=False).count()>0
 assert page.get_by_text('Merchant return instructions',exact=True).count()==0
 photo_url=page.locator('.syzerma-photo').first.get_attribute('href'); response=context.request.get(photo_url);assert response.status==200;assert 'no-store' in response.headers.get('cache-control','');assert response.headers.get('x-content-type-options')=='nosniff';fixture['photo_url']=photo_url
 fixture['return_url']=page.url;fixture['return_id']=int(page.url.split('return=')[-1].split('&')[0])
 page.screenshot(path=str(repo/'docs/evidence/browser/customer-pending-390.png'),full_page=True)
 page.goto(base+'/my-account/returns/');assert page.get_by_role('heading',name='Your returns',exact=True).count()==1
 print('PASS: no-JavaScript customer submission, pending detail, history at 390px')
 context.close()
 context=browser.new_context(viewport={'width':390,'height':844});page=context.new_page();login(page,'alex-browser');page.goto(fixture['return_url']);page.wait_for_load_state('networkidle')
 page.locator('.syzerma-photo').first.click();assert page.locator('dialog[open]').count()==1
 page.keyboard.press('ArrowRight');assert page.locator('dialog img').get_attribute('alt')=='Return evidence photo 2'
 page.keyboard.press('Escape');assert page.locator('dialog[open]').count()==0;assert page.locator('.syzerma-photo').first.evaluate('(el)=>el===document.activeElement')
 width=page.evaluate('({viewport:innerWidth,document:document.documentElement.scrollWidth})');assert width['document']<=width['viewport'],width
 page.goto(base+'/my-account/returns/?order='+str(fixture['order_id']));page.wait_for_load_state('networkidle')
 page.locator('#syzerma-reason').select_option('wrong-size');page.get_by_role('button',name='Submit return request',exact=True).click()
 assert page.locator('.syzerma-error').count()==1
 print('PASS: mobile overflow and selection error focus')
 context.close()
 context=browser.new_context();page=context.new_page();login(page,'other-browser');page.goto(fixture['return_url']);assert page.get_by_text('Return not found or access denied.',exact=False).count()>0
 assert context.request.get(fixture['photo_url']).status==404
 print('PASS: another customer cannot retrieve the return or private photo')
 browser.close()
(pathlib.Path.home()/'.cache/syzerma-order-return-tests'/os.environ.get('SYZERMA_BROWSER_FIXTURE','browser.json')).write_text(json.dumps(fixture))
