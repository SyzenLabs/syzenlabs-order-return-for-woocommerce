import json,pathlib,subprocess
from playwright.sync_api import sync_playwright
r=pathlib.Path(__file__).resolve().parents[2];c=pathlib.Path.home()/'.cache/syzerma-order-return-tests';f=json.loads((c/'browser.json').read_text());cases=json.loads((c/'extended.json').read_text());base=f['base'];out=[]
def option(value):subprocess.run([str(r/'scripts/local-run'),'wp','--path='+str(c/'wordpress'),'option','update','syzerma_test_gateway_outcome',value],check=True,capture_output=True)
with sync_playwright() as p:
 b=p.chromium.launch(headless=True,args=['--no-sandbox']);context=b.new_context(viewport={'width':390,'height':844});page=context.new_page();page.on('dialog',lambda d:d.accept());page.goto(base+'/wp-login.php');page.locator('#user_login').fill('browser-admin');page.locator('#user_pass').fill(f['browser-admin']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('domcontentloaded')
 for kind in ['reject','manual','partial','no_refund','uncertain']:
  page.goto(base+'/wp-admin/admin.php?page=syzerma-returns&return='+str(cases[kind]['return_id']));page.wait_for_load_state('domcontentloaded')
  if kind=='reject':
   page.locator('#syzerma-public-rejected').fill('The merchant reviewed this request and cannot accept it.');page.get_by_role('button',name='Reject return',exact=True).click();page.wait_for_load_state('domcontentloaded');assert page.get_by_text('The merchant reviewed this request and cannot accept it.',exact=True).count()>0
  elif kind=='no_refund':
   page.locator('#syzerma-public-completed').fill('Product inspected and returned to customer; no refund agreed.');page.get_by_role('button',name='Close without refund',exact=True).click();page.wait_for_load_state('domcontentloaded');assert page.get_by_text('This return is resolved.',exact=False).count()>0
  else:
   if kind=='uncertain':option('timeout')
   if kind=='partial':page.locator('input[name^="amounts["]').fill('20')
   page.locator('input[name="mode"][value="'+('manual' if kind in ['manual','partial'] else 'gateway')+'"]').check();page.get_by_role('button',name='Preview refund',exact=True).click();page.wait_for_load_state('domcontentloaded')
   if kind in ['manual','partial']:page.locator('input[name="manual_confirmed"]').check()
   page.get_by_role('button',name='Record externally paid refund' if kind in ['manual','partial'] else 'Process gateway refund',exact=True).click();page.wait_for_load_state('domcontentloaded')
   if kind in ['manual','partial']:assert page.get_by_text('The externally paid refund was recorded in WooCommerce.',exact=False).count()>0
   else:
    assert page.get_by_role('heading',name='Reconcile uncertain refund',exact=True).count()==1;assert page.get_by_role('button',name='Process gateway refund',exact=True).count()==0
    page.locator('input[value="no-payment"]').check();page.locator('input[name="confirmed"]').check();page.get_by_role('button',name='Save reconciliation',exact=True).click();page.wait_for_load_state('domcontentloaded');assert page.get_by_text('Reconciliation saved.',exact=False).count()>0;option('success')
  assert page.evaluate('document.documentElement.scrollWidth<=innerWidth');page.screenshot(path=str(r/'docs/evidence/browser'/('resolution-'+kind+'.png')),full_page=True);out.append(kind)
 b.close()
(r/'docs/evidence/browser-resolutions.json').write_text(json.dumps({'passed':out,'gateway':'deterministic timeout fixture; no provider payment'},indent=2)+'\n');print('PASS: reject, manual record, no-refund completion, uncertain outcome blocking and explicitly verified no-payment reconciliation')
