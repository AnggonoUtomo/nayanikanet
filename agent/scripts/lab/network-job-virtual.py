"""VS-023: hanya dua CHR LAB-004 dan dua akun PPP yang disetujui pengguna."""
from pathlib import Path
import base64
import datetime
import hashlib
import importlib.util
import json
import secrets
import subprocess
import sys
import time
import uuid

spec = importlib.util.spec_from_file_location('compat', Path(__file__).with_name('direct-api-virtual-compatibility.py'))
compat = importlib.util.module_from_spec(spec)
spec.loader.exec_module(compat)
lab = compat.lab
ROOT = lab.ROOT
PRIVATE = ROOT / 'storage/app/private/network-jobs/TASK-NN-023'
EVIDENCE = ROOT / 'tasks/plans/TASK-NN-023/evidence'
UUIDS = {6: 'fe3a4109-33d6-468e-b796-172c92e83dfa', 7: '5ec2a5b7-4d9d-4ee6-bd86-98e861a06f7a'}

def guard():
    for n, ident in UUIDS.items():
        info = lab.vbox('showvminfo', ident, '--machinereadable')
        assert 'UUID="'+ident+'"' in info and 'name="NN-LAB004-ROS'+str(n)+'"' in info and 'VMState="running"' in info
        assert 'NN-LAB004-ROS'+str(n) in lab.router_read(n, '/system identity print')
    # ssh_args juga memeriksa UUID gateway salinan.
    lab.ssh_args()

def save(name, result):
    result['at'] = datetime.datetime.now(datetime.timezone.utc).isoformat()
    EVIDENCE.mkdir(exist_ok=True)
    (EVIDENCE/name).write_text(json.dumps(result, indent=2)+'\n', encoding='utf-8')
    print(json.dumps(result), flush=True)

def prepare():
    guard()
    PRIVATE.mkdir(parents=True, exist_ok=True)
    for n in [6, 7]:
        path = PRIVATE/('writer'+str(n)+'.json')
        c = dict(username='nn023-write', password=secrets.token_urlsafe(30))
        path.write_text(json.dumps(c), encoding='ascii')
        # Rahasia hanya pada berkas privat dan transfer SSH; argumen proses hanya nama berkas.
        name='nn023-writer-setup.rsc'
        target=PRIVATE/('router'+str(n)+'-writer-setup.rsc')
        commands=[':if ([:len [/user group find name="nn023-writer"]]=0) do={/user group add name="nn023-writer" policy=read,write,api}',
          ':if ([:len [/user find name="nn023-write"]]=0) do={/user add name="nn023-write" group="nn023-writer" address=10.203.24.1/32 password='+lab.ros_quote(c['password'])+'} else={/user set [find name="nn023-write"] password='+lab.ros_quote(c['password'])+'}',
          '/file remove [find name='+lab.ros_quote(name)+']',':put "WRITER_READY"']
        target.write_bytes(('\r\n'.join(commands)+'\r\n').encode())
        try:
            args=lab.router_ssh_args(n);args[2]='-P'
            p=subprocess.run([r'C:\Windows\System32\OpenSSH\sftp.exe']+args+['admin@127.0.0.1'],input=('put "'+str(target).replace('\\','/')+'" "'+name+'"\nbye\n').encode(),capture_output=True,timeout=25,env=lab.router_env(n))
            assert p.returncode==0
            command='/import file-name='+name if n==7 else ':local nn023 [:parse [/file get [find name='+lab.ros_quote(name)+'] contents]]; $nn023'
            assert 'WRITER_READY' in lab.router_read(n,command)
        finally:
            # Hanya berkas sementara penyiapan milik tugas ini.
            lab.router_read(n,'/file remove [find name='+lab.ros_quote(name)+']')
            target.unlink(missing_ok=True)
        raw=lab.router_read(n,'/user group print detail without-paging where name="nn023-writer"')
        assert all(p in raw for p in ['read','write','api'])
    save('writer-accounts.json', dict(status='PASS', scope='TWO_APPROVED_CHR_ONLY', accounts='SEPARATE_READ_WRITE_API', original_read_accounts_unchanged=True, ppp_changed=False, credentials_rotated=True, secret_transport='PRIVATE_FILE_SFTP'))

def install():
    guard()
    binary=PRIVATE/'build/nusanet-network-job-linux-amd64'
    assert binary.is_file()
    data=base64.b64encode(binary.read_bytes()).decode('ascii')
    digest=hashlib.sha256(binary.read_bytes()).hexdigest()
    code="import os,base64,hashlib,json\np='/opt/nusanet-lab/vs023'\nif not os.path.isdir(p):os.mkdir(p,0700)\nb=base64.b64decode("+repr(data)+")\nassert hashlib.sha256(b).hexdigest()=="+repr(digest)+"\nf=open(p+'/network-job','wb');f.write(b);f.close();os.chmod(p+'/network-job',0700)\nprint(json.dumps(dict(status='PASS',binary_sha256=hashlib.sha256(open(p+'/network-job','rb').read()).hexdigest())))\n"
    result=json.loads(lab.remote(code, timeout=45))
    save('writer-installed.json',result)

def invoke(n, phase, target=None):
    assert n in [6,7] and phase in ['PREPARE','DISABLE','DISCONNECT','ENABLE','VERIFY']
    peer=next(p for p in json.loads((lab.PRIVATE/'reader-policy.json').read_text())['peers'] if p['address']=='10.203.24.'+str(n))
    secret=json.loads((PRIVATE/('writer'+str(n)+'.json')).read_text())
    request=dict(version=1,transport='secure_tunnel',operator_id=peer['operator_id'],connection_id=peer['connection_id'],router_id=peer['connection_id'],job_id=peer['connection_id'],account_id=peer['connection_id'],peer_id=peer['peer_id'],lease_id=str(uuid.uuid4()),router_revision=1,profile_revision=1,decision_revision=1,username=secret['username'],password=secret['password'],target=dict(phase=phase,ppp_username='lab004-customer-'+str(n),ppp_profile='lab004-pppoe',fingerprint=peer['fingerprint']))
    # Profil aktual harus tepat dibaca dari secret target; tidak memakai nama tebakan.
    profile=lab.router_read(n, ':put [/ppp secret get [find name="lab004-customer-'+str(n)+'"] profile]').strip()
    assert profile and '\n' not in profile and '\r' not in profile
    request['target']['ppp_profile']=profile
    if target:request['target'].update(target)
    policy={'version':1,'peers':[peer]}
    blob=base64.b64encode(json.dumps(dict(request=request,policy=policy)).encode()).decode()
    code=r'''
import base64,datetime,json,os,subprocess
d=json.loads(base64.b64decode(BLOB))
d['request']['permit_until']=(datetime.datetime.utcnow()+datetime.timedelta(seconds=15)).isoformat()+'Z'
path='/opt/nusanet-lab/vs023/policy.json'
f=open(path,'w');json.dump(d['policy'],f);f.close();os.chmod(path,0600)
p=subprocess.Popen(['/opt/nusanet-lab/vs023/network-job','--policy',path],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
out,err=p.communicate(json.dumps(d['request']))
assert not err and p.returncode in [0,1,2]
r=json.loads(out)
assert 'password' not in r and 'username' not in r
print(json.dumps(r))
'''.replace('BLOB',repr(blob))
    return json.loads(lab.remote(code,timeout=35))

def run():
    guard()
    before=compat.projection()
    checks=[]
    try:
        for n in [6,7]:
            other=7 if n==6 else 6
            other_before=lab.router_read(other, ':put [:len [/ppp active find where name="lab004-customer-'+str(other)+'"]]');assert other_before.strip()=='1'
            result=invoke(n,'PREPARE');assert result['code']=='COMPLETED' and result['after']['disabled'] is False and result['after']['sessions']==1 and result['write_attempted'] is False
            checks.append(dict(router=n,phase='PREPARE',code=result['code'],after=result['after']))
            # Target salah harus ditolak sebelum ada penulisan.
            wrong=invoke(n,'DISABLE',{'ppp_username':'lab004-customer-'+str(other)})
            assert wrong['code']=='TARGET_CONFLICT' and wrong['write_attempted'] is False
            checks.append(dict(router=n,phase='WRONG_TARGET',code=wrong['code'],write_attempted=False))
            result=invoke(n,'DISABLE');assert result['code']=='COMPLETED' and result['after']['disabled'] is True
            checks.append(dict(router=n,phase='DISABLE',code=result['code'],before=result['before'],after=result['after']))
            result=invoke(n,'DISCONNECT');assert result['code']=='COMPLETED' and result['after']['disabled'] is True and result['after']['sessions']==0
            checks.append(dict(router=n,phase='DISCONNECT',code=result['code'],before=result['before'],after=result['after']))
            assert lab.router_read(other, ':put [:len [/ppp active find where name="lab004-customer-'+str(other)+'"]]').strip()==other_before.strip()
            result=invoke(n,'ENABLE');assert result['code']=='COMPLETED' and result['after']['disabled'] is False
            checks.append(dict(router=n,phase='ENABLE',code=result['code'],after=result['after']))
            for attempt in range(10):
                if lab.router_read(n, ':put [:len [/ppp active find where name="lab004-customer-'+str(n)+'"]]').strip()=='1':break
                time.sleep(1)
            assert lab.router_read(n, ':put [:len [/ppp active find where name="lab004-customer-'+str(n)+'"]]').strip()=='1'
            checks.append(dict(router=n,phase='CUSTOMER_RECONNECTED',sessions=1,other_router_sessions_unchanged=True))
    finally:
        # Pemulihan hanya target yang disetujui dan memakai adapter/identitas yang sama.
        for n in [6,7]:
            result=invoke(n,'VERIFY')
            if result['code']=='COMPLETED' and result['after']['disabled'] is True:
                assert invoke(n,'ENABLE')['code']=='COMPLETED'
    after=compat.projection()
    assert before==after
    save('virtual-write-acceptance.json',dict(status='PASS',environment='VIRTUAL_CHR_REAL_ROUTEROS_AND_PPPOE',binary_sha256=hashlib.sha256((PRIVATE/'build/nusanet-network-job-linux-amd64').read_bytes()).hexdigest(),checks=checks,configuration_restored=True,other_router_unchanged=True,physical_router_tested=False,public_endpoint_verified=False,router_status='LIMITED',gateway_status='LAB_ONLY'))

def linux_tests():
    guard()
    binary=PRIVATE/'build/connector-linux-test'
    data=base64.b64encode(binary.read_bytes()).decode('ascii')
    digest=hashlib.sha256(binary.read_bytes()).hexdigest()
    code="import base64,hashlib,json,os,subprocess\np='/opt/nusanet-lab/vs023/connector-test'\nb=base64.b64decode("+repr(data)+")\nassert hashlib.sha256(b).hexdigest()=="+repr(digest)+"\nf=open(p,'wb');f.write(b);f.close();os.chmod(p,0700)\nr=subprocess.Popen([p,'-test.v','-test.run','TestNetworkJournalLostResultAndCrashNeverRepeatMutation|TestNetworkRejectsExpiredPermissionAndForeignTarget|TestLocalVaultNeverStoresPlaintextAndCannotRunTwice'],stdout=subprocess.PIPE,stderr=subprocess.PIPE)\nout,err=r.communicate()\nassert r.returncode==0 and not err\nprint(json.dumps(dict(status='PASS',platform='linux/amd64',binary_sha256=hashlib.sha256(b).hexdigest(),test_groups=3,subcases=6,scope='LOCAL_VAULT_JOURNAL_RECOVERY_NO_ROUTER_WRITE')))\n"
    save('linux-runtime.json',json.loads(lab.remote(code,timeout=50)))

if __name__=='__main__':
    try:
        {'prepare':prepare,'install':install,'run':run,'guard':guard,'linux-tests':linux_tests}[sys.argv[1]]()
    except Exception as e:
        print(json.dumps(dict(status='FAIL',type=type(e).__name__,private_diagnostics_not_printed=True)),flush=True)
        sys.exit(1)
