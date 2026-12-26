"""Pembuktian adapter API-SSL pada dua CHR LAB-004, tanpa penulisan router."""
from pathlib import Path
import base64
import datetime
import hashlib
import importlib.util
import json
import subprocess
import sys

spec = importlib.util.spec_from_file_location('lab004', Path(__file__).with_name('virtual-router-lab.py'))
lab = importlib.util.module_from_spec(spec)
spec.loader.exec_module(lab)
EVIDENCE = lab.ROOT / 'tasks/plans/TASK-NN-022/evidence'
BUILD = lab.ROOT / 'storage/app/private/direct-api-ssl/TASK-NN-022/build'


def save(name, result):
    result['at'] = datetime.datetime.now(datetime.timezone.utc).isoformat()
    EVIDENCE.mkdir(exist_ok=True)
    (EVIDENCE / name).write_text(json.dumps(result, indent=2) + '\n', encoding='utf-8')
    print(json.dumps(result), flush=True)


def resume():
    # Pulihkan hanya daemon dan aturan sempit yang sudah disetujui pada LAB-004.
    code = r'''
import glob,hashlib,json,os,signal,subprocess,time
assert subprocess.check_output(['hostname']).strip() == 'DFIR-RTR2-01'
assert open('/proc/sys/net/ipv4/ip_forward').read().strip() == '0'
def rules():
 return [r for r in subprocess.check_output(['/sbin/iptables-save','-t','filter']).splitlines() if r.startswith(('-A NN_VS021_IN ','-A NN_VS021_OUT ','-A NN_VS021_FWD '))]
before=hashlib.sha256('\n'.join(rules())).hexdigest()
assert before in ['fa37f4f8f12fcb38697365dbbfbf6a94758e98d01094b791133b89e44eba2791','80415578474fcf25caf07331da41b9ed19c43496d36e17e32d91ae9c5ede1104']
binary='/opt/nusanet-lab/vs021/candidate/runtime/sbin/accel-pppd'
old='/opt/nusanet-lab/vs021/candidate/private/active.conf'
root='/opt/nusanet-lab/lab004'
daemons=[]
for path in glob.glob('/proc/[0-9]*/cmdline'):
 try:
  args=open(path,'rb').read().split('\0')
  if args and args[0].endswith('/accel-pppd'):
   assert args[0] == binary and (old in args or root+'/gateway.conf' in args)
   daemons.append((int(path.split('/')[2]),args))
 except IOError:pass
assert len(daemons)<=1
if before=='fa37f4f8f12fcb38697365dbbfbf6a94758e98d01094b791133b89e44eba2791':
 oldrule='-A NN_VS021_OUT -d 10.203.21.3/32 -o nnstp+ -p tcp -m tcp --dport 8729 -j RETURN'
 chain=[r for r in rules() if r.startswith('-A NN_VS021_OUT ')]
 index=chain.index(oldrule)+1
 subprocess.check_call(['/sbin/iptables','-D','NN_VS021_OUT','-d','10.203.21.3/32','-o','nnstp+','-p','tcp','-m','tcp','--dport','8729','-j','RETURN'])
 for offset,number in enumerate([6,7]):
  subprocess.check_call(['/sbin/iptables','-I','NN_VS021_OUT',str(index+offset),'-d','10.203.24.%d/32'%number,'-o','nnstp+','-p','tcp','-m','tcp','--dport','8729','-j','RETURN'])
after=hashlib.sha256('\n'.join(rules())).hexdigest()
assert after=='80415578474fcf25caf07331da41b9ed19c43496d36e17e32d91ae9c5ede1104'
for pid,args in daemons:
 if old in args:
  os.kill(pid,signal.SIGTERM)
  for i in range(50):
   if not os.path.exists('/proc/%d'%pid):break
   time.sleep(.1)
if not any(root+'/gateway.conf' in args for pid,args in daemons):
 log=open(root+'/vs022-launcher.log','a')
 result=subprocess.call([binary,'-d','-c',root+'/gateway.conf','-p',root+'/gateway.pid'],stdout=log,stderr=subprocess.STDOUT)
 assert result==0
print(json.dumps(dict(status='PASS',scope='EXISTING_LAB004_GATEWAY_ONLY',firewall_before=before,firewall_after=after,forwarding=False,boot_persistence_verified=False)))
'''
    save('virtual-gateway-resumed.json', json.loads(lab.remote(code, timeout=35)))


def projection():
    commands = {
        'accounts': ':foreach i in=[/ppp secret find] do={:put ([/ppp secret get $i name]."|".[/ppp secret get $i profile]."|".[/ppp secret get $i service]."|".[/ppp secret get $i disabled])}',
        'profiles': '/ppp profile print detail without-paging',
        'api': '/ip service print detail without-paging where name="api-ssl"',
        'firewall': '/ip firewall filter print detail without-paging',
        'static_routes': '/ip route print detail without-paging where dynamic=no',
    }
    result = {}
    for n in [6, 7]:
        expected_uuid = {6: 'fe3a4109-33d6-468e-b796-172c92e83dfa', 7: '5ec2a5b7-4d9d-4ee6-bd86-98e861a06f7a'}[n]
        info = lab.vbox('showvminfo', expected_uuid, '--machinereadable')
        assert 'UUID="'+expected_uuid+'"' in info and 'name="NN-LAB004-ROS'+str(n)+'"' in info and 'VMState="running"' in info
        assert 'NN-LAB004-ROS' + str(n) in lab.router_read(n, '/system identity print')
        result[str(n)] = {k: lab.router_read(n, command).strip() for k, command in commands.items()}
    return result


def run(adapter_only=False):
    binary = BUILD / 'routeros-lab-test'
    reader = BUILD / 'nusanet-router-read-linux-amd64'
    assert binary.is_file() and reader.is_file()
    before = None if adapter_only else projection()
    policy = json.loads((lab.PRIVATE / 'reader-policy.json').read_text())
    config = dict(ca=(lab.PRIVATE / 'certificates/ca.crt').read_text(), targets=[])
    for n in [6, 7]:
        peer = next(p for p in policy['peers'] if p['peer_id'] == 'lab004-peer' + str(n))
        config['targets'].append(dict(host=peer['address'], server_name=peer['server_name'], fingerprint=peer['fingerprint'], password=json.loads((lab.PRIVATE / ('router'+str(n)+'-credentials.json')).read_text())['reader']))
    payload = base64.b64encode(json.dumps(dict(config=config, binary=base64.b64encode(binary.read_bytes()).decode(), reader='' if adapter_only else base64.b64encode(reader.read_bytes()).decode(), policy=policy, adapter_only=adapter_only)).encode()).decode()
    code = r'''
import base64,json,os,subprocess
d=json.loads(base64.b64decode(PAYLOAD))
root='/opt/nusanet-lab/vs022'
os.umask(0o077)
if not os.path.isdir(root):os.mkdir(root,0o700)
config=root+'/compatibility-private.json'
try:
 for name,key in [('routeros-lab-test','binary'),('nusanet-router-read','reader')]:
  if key=='reader' and d['adapter_only']:continue
  open(root+'/'+name,'wb').write(base64.b64decode(d[key]));os.chmod(root+'/'+name,0o700)
 open(config,'w').write(json.dumps(d['config']))
 open(root+'/policy.json','w').write(json.dumps(d['policy']))
 env=dict(os.environ);env['NUSANET_LAB_COMPATIBILITY_FILE']=config
 p=subprocess.Popen([root+'/routeros-lab-test','-test.run','^TestLiveLabCompatibility$','-test.v'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,env=env)
 out,err=p.communicate()
 open(root+'/compatibility-private.log','w').write(out+err)
 assert not err
 rows=[]
 for line in out.splitlines():
  if 'LAB_COMPAT_RESULT ' in line:rows.append(json.loads(line.split('LAB_COMPAT_RESULT ',1)[1]))
 reads=[]
 for index,peer in enumerate([] if d['adapter_only'] else d['policy']['peers']):
  target=next(t for t in d['config']['targets'] if t['host']==peer['address'])
  request=dict(version=1,operator_id=peer['operator_id'],connection_id=peer['connection_id'],peer_id=peer['peer_id'],profile_revision=1,router_id='%026d'%(306+index),job_id='%026d'%(406+index),router_revision=1,operation='PPP_DISCOVER',username='lab004-read',password=target['password'])
  q=subprocess.Popen([root+'/nusanet-router-read','--policy',root+'/policy.json'],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  raw,errors=q.communicate(json.dumps(request));assert not errors
  result=json.loads(raw);o=result.get('observation') or {}
  reads.append(dict(code=result['code'],fingerprint_match=o.get('fingerprint')==peer['fingerprint'],version=o.get('version'),accounts=len(o.get('secrets',[])),sessions=len(o.get('active',[]))))
 diagnostics=[line.strip() for line in out.splitlines() if 'LAB_BASE ' in line or 'LAB_SOURCE ' in line or ('live_lab_test.go:' in line and 'LAB_COMPAT_RESULT ' not in line)] if p.returncode else []
 reader_ok=d['adapter_only'] or (len(reads)==2 and all(r['code']=='COMPLETED' and r['fingerprint_match'] and r['accounts']==1 and r['sessions']==1 for r in reads))
 print(json.dumps(dict(status='PASS' if p.returncode==0 and len(rows)==2 and reader_ok else 'FAIL',adapter_only=d['adapter_only'],adapter_checks=rows,adapter_diagnostics=diagnostics,production_reader_on_virtual_private_transport=reads,public_endpoint_verified=False,raw_output_withheld=True)))
finally:
 if os.path.exists(config):os.unlink(config)
'''.replace('PAYLOAD', repr(payload))
    result = json.loads(lab.remote(code, timeout=180))
    if before is not None:
        after = projection()
        result['configuration_unchanged'] = {n: {k: before[n][k] == after[n][k] for k in before[n]} for n in before}
    result['production_reader_sha256'] = hashlib.sha256(reader.read_bytes()).hexdigest()
    result['test_binary_sha256'] = hashlib.sha256(binary.read_bytes()).hexdigest()
    result['scope'] = 'SHARED_ADAPTER_REAL_CHR_PRIVATE_LAB'
    if before is not None and not all(all(v.values()) for v in result['configuration_unchanged'].values()):
        result['status'] = 'FAIL'
    save('virtual-adapter-diagnostic.json' if adapter_only else 'virtual-compatibility.json', result)
    if result['status'] != 'PASS':
        raise SystemExit(1)


if __name__ == '__main__':
    assert len(sys.argv) == 2 and sys.argv[1] in ['resume', 'run', 'adapter']
    {'resume': resume, 'run': run, 'adapter': lambda: run(adapter_only=True)}[sys.argv[1]]()
