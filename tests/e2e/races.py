import pathlib,json,subprocess,time,concurrent.futures,uuid
r=pathlib.Path(__file__).resolve().parents[2];c=pathlib.Path.home()/'.cache/syzerma-order-return-tests';rows=json.loads((c/'extended.json').read_text());out={}
def race(kind,actors,args):
 start=time.time()+3
 def run(pair):
  actor,arg=pair;p=subprocess.run([str(r/'scripts/local-run'),'php',str(r/'scripts/race-worker.php'),kind,str(actor),str(start),arg],check=True,capture_output=True,text=True);return json.loads(p.stdout.strip().splitlines()[-1])
 with concurrent.futures.ThreadPoolExecutor(max_workers=2) as ex:return list(ex.map(run,zip(actors,args)))
for kind in ['race_submit','race_staff','race_refund']:
 row=rows[kind];actors=[row['customer_id']]*2 if kind=='race_submit' else [row['staff1'],row['staff2']];args=['approved','rejected'] if kind=='race_staff' else [str(uuid.uuid4()),str(uuid.uuid4())];results=race(kind,actors,args);assert sum(bool(x.get('success')) for x in results)==1,(kind,results);out[kind]=results
row=rows['race_submit'];results=race('race_submit',[row['customer_id'],row['foreign']],[str(uuid.uuid4()),str(uuid.uuid4())]);assert all('error' in x for x in results);out['foreign_customer_and_already_reserved']=results
(r/'docs/evidence/parallel-workers.json').write_text(json.dumps(out,indent=2)+'\n');print('PASS: separate concurrent PHP processes; one reservation, one staff transition and one manual WC refund; foreign customer denied')
