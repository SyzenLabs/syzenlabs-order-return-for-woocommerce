"""Real installed themes; account shortcode, RTL, checkout coexistence and axe checks."""
import json,pathlib,subprocess
from playwright.sync_api import sync_playwright
repo=pathlib.Path(__file__).resolve().parents[2];cache=pathlib.Path.home()/'.cache/syzerma-order-return-tests';f=json.loads((cache/'browser.json').read_text());base=f['base'];rows=[]
def wp(*args):return subprocess.run([str(repo/'scripts/local-run'),'wp','--path='+str(cache/'wordpress'),*args],check=True,capture_output=True,text=True).stdout
with sync_playwright() as p:
 browser=p.chromium.launch(headless=True,args=['--no-sandbox']);context=browser.new_context();page=context.new_page();page.goto(base+'/wp-login.php');page.locator('#user_login').fill('alex-browser');page.locator('#user_pass').fill(f['alex-browser']['password']);page.locator('#wp-submit').click();page.wait_for_load_state('domcontentloaded')
 for theme in ['storefront','astra','kadence','blocksy','generatepress','twentytwentyfive']:
  wp('theme','activate',theme)
  for width in [390,1440]:
   page.set_viewport_size({'width':width,'height':900});page.goto(f['return_url']);page.wait_for_load_state('domcontentloaded');assert page.locator('.syzerma').count()>0
   assert page.evaluate('document.documentElement.scrollWidth<=innerWidth'),(theme,width)
   page.add_script_tag(path=str(cache/'axe.min.js'));result=page.evaluate("async()=>await axe.run(document.querySelector('.syzerma'),{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa']}})")
   rows.append({'theme':theme,'width':width,'overflow':False,'axe_violations':[{'id':v['id'],'impact':v['impact'],'nodes':len(v['nodes'])} for v in result['violations']]})
   assert not result['violations'],rows[-1]
  page.evaluate("document.documentElement.dir='rtl'");assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
  page.screenshot(path=str(repo/'docs/evidence/browser'/('theme-'+theme+'-rtl.png')),full_page=True)
 # Both checkout rendering paths coexist with the registered account endpoint.
 for content in ['[woocommerce_checkout]','<!-- wp:woocommerce/checkout /-->']:
  pid=wp('post','create','--post_type=page','--post_status=publish','--post_title=Isolated checkout fixture','--post_content='+content,'--porcelain').strip();page.goto(base+'/?page_id='+pid);assert page.locator('.wp-die-message').count()==0;wp('post','delete',pid,'--force')
 wp('theme','activate','twentytwentyfive');browser.close()
(repo/'docs/evidence/theme-accessibility.json').write_text(json.dumps(rows,indent=2)+'\n');print('PASS: six themes at 390/1440, RTL, scoped axe WCAG checks and classic/block checkout rendering')
