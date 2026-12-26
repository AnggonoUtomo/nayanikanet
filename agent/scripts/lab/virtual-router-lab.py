"""Penyiapan lab TASK-NN-LAB-004; hanya VM baru dengan nama yang ditetapkan."""
from pathlib import Path
import hashlib
import importlib.util
import json
import os
import subprocess
import sys
import time
import zipfile
import shutil
import base64
import urllib.request
import secrets
import datetime
import re

ROOT = Path(__file__).resolve().parents[3]
PRIVATE = ROOT / 'storage/app/private/virtual-router-lab/TASK-NN-LAB-004'
EVIDENCE = ROOT / 'tasks/plans/TASK-NN-LAB-004/evidence'
VBOX = r'C:\Program Files\Oracle\VirtualBox\VBoxManage.exe'


def emit(value):
    print(json.dumps(value), flush=True)


def vbox(*args, timeout=40):
    result = subprocess.run([VBOX] + list(args), capture_output=True, text=True, timeout=timeout)
    if result.returncode:
        raise RuntimeError('VirtualBox gagal: ' + str(args[0]) + ' ' + result.stderr[-400:])
    return result.stdout


def download():
    folder = PRIVATE / 'downloads'
    folder.mkdir(parents=True, exist_ok=True)
    rows = []
    for version in ['6.49.24', '7.25.3']:
        name = 'chr-' + version + '.vdi.zip'
        url = 'https://download.mikrotik.com/routeros/' + version + '/' + name
        target = folder / name
        if not target.exists() or not zipfile.is_zipfile(target):
            partial = folder / (name + '.part')
            subprocess.run(['curl.exe', '--fail', '--location', '--silent', '--show-error', '--connect-timeout', '15', '--max-time', '120', '--output', str(partial), url], check=True, timeout=130)
            assert zipfile.is_zipfile(partial)
            os.replace(partial, target)
        with zipfile.ZipFile(target) as archive:
            assert all(Path(n).name == n and n.endswith('.vdi') for n in archive.namelist())
            for item in archive.infolist():
                disk = folder / item.filename
                if not disk.exists():
                    archive.extract(item, folder)
        rows.append(dict(version=version, url=url, bytes=target.stat().st_size, sha256=hashlib.sha256(target.read_bytes()).hexdigest(), disk=item.filename, disk_sha256=hashlib.sha256(disk.read_bytes()).hexdigest(), publisher_checksum_verified=False))
        emit(dict(download=version, status='READY', bytes=target.stat().st_size))
    (EVIDENCE / 'downloads.json').write_text(json.dumps(rows, indent=2) + '\n', encoding='utf-8')


def status():
    emit(dict(modules={x: bool(importlib.util.find_spec(x)) for x in ['paramiko', 'cryptography', 'psutil']}))
    emit(dict(files=[dict(name=p.name, bytes=p.stat().st_size) for p in (PRIVATE / 'downloads').glob('*')]))
    emit(dict(vms=vbox('list', 'vms', timeout=10).splitlines()))


def create_routers():
    current = vbox('list', 'vms')
    for number, version in [(6, '6.49.24'), (7, '7.25.3')]:
        name = 'NN-LAB004-ROS' + str(number)
        assert name not in current, 'VM sudah ada; lanjutkan dari status, jangan timpa.'
        vbox('createvm', '--name', name, '--ostype', 'Other_64', '--basefolder', str(PRIVATE / 'vms'), '--register')
        disk = PRIVATE / 'vms' / name / 'router.vdi'
        shutil.copyfile(PRIVATE / 'downloads' / ('chr-' + version + '.vdi'), disk)
        vbox('modifyvm', name, '--memory', '512', '--cpus', '1', '--ioapic', 'on', '--boot1', 'disk', '--boot2', 'none', '--boot3', 'none', '--boot4', 'none', '--nic1', 'nat', '--nictype1', '82540EM', '--nat-localhostreachable1', 'on', '--nic2', 'intnet', '--nictype2', '82540EM', '--intnet2', 'NN-LAB004-' + ('A' if number == 6 else 'B'), '--nic3', 'intnet', '--nictype3', '82540EM', '--intnet3', 'NN-LAB004-' + ('B' if number == 6 else 'A'), '--nic4', 'none', '--uart1', '0x3F8', '4', '--uartmode1', 'server', '\\\\.\\pipe\\nn-lab004-ros' + str(number), '--audio-enabled', 'off')
        vbox('storagectl', name, '--name', 'SATA', '--add', 'sata', '--controller', 'IntelAhci')
        vbox('storageattach', name, '--storagectl', 'SATA', '--port', '0', '--device', '0', '--type', 'hdd', '--medium', str(disk))
        emit(dict(vm=name, version=version, status='CREATED', console='PRIVATE_NAMED_PIPE'))
        vbox('startvm', name, '--type', 'headless')
        emit(dict(vm=name, status='STARTED'))


def verify_downloads():
    path = EVIDENCE / 'downloads.json'
    rows = json.loads(path.read_text())
    for row in rows:
        url = row['url'] + '.sha256'
        with urllib.request.urlopen(url, timeout=20) as stream:
            checksum = stream.read(1024).decode('ascii').strip()
        assert checksum.split()[0] == row['sha256']
        row.update(publisher_checksum_verified=True, checksum_url=url)
    path.write_text(json.dumps(rows, indent=2) + '\n', encoding='utf-8')
    emit(dict(official_checksums='PASS', images=len(rows)))


def certificates():
    candidates = [r'C:\Program Files\Git\usr\bin\openssl.exe', r'C:\laragon\bin\openssl\openssl-3.0.15\openssl.exe']
    exe = next((p for p in candidates if Path(p).is_file()), None) or shutil.which('openssl')
    assert exe, 'OpenSSL terpasang belum ditemukan.'
    folder = PRIVATE / 'certificates'
    folder.mkdir(exist_ok=True)
    assert not (folder / 'ca.crt').exists(), 'Sertifikat sudah ada; jangan rotasi.'
    config = folder / 'openssl.cnf'
    config.write_text('[req]\ndistinguished_name=dn\n[dn]\n', encoding='ascii')
    def run(args):
        if args[0] == 'req':
            args = [args[0], '-config', str(config)] + args[1:]
        subprocess.run([exe] + args, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, check=True, timeout=40)
    run(['req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '14', '-keyout', str(folder/'ca.key'), '-out', str(folder/'ca.crt'), '-subj', '/CN=NusaNet LAB004 CA', '-addext', 'basicConstraints=critical,CA:TRUE', '-addext', 'keyUsage=critical,keyCertSign,cRLSign'])
    for name, common, san in [('gateway', '10.0.2.2', 'IP:10.0.2.2'), ('router6', 'lab004-router6.test', 'DNS:lab004-router6.test,IP:10.203.24.6'), ('router7', 'lab004-router7.test', 'DNS:lab004-router7.test,IP:10.203.24.7')]:
        key, csr, cert, ext = [folder / (name + suffix) for suffix in ['.key','.csr','.crt','.ext']]
        ext.write_text('basicConstraints=CA:FALSE\nkeyUsage=digitalSignature,keyEncipherment\nextendedKeyUsage=serverAuth\nsubjectAltName='+san+'\n', encoding='ascii')
        run(['req', '-new', '-newkey', 'rsa:2048', '-nodes', '-keyout', str(key), '-out', str(csr), '-subj', '/CN='+common])
        run(['x509', '-req', '-in', str(csr), '-CA', str(folder/'ca.crt'), '-CAkey', str(folder/'ca.key'), '-CAcreateserial', '-out', str(cert), '-days', '14', '-sha256', '-extfile', str(ext)])
    emit(dict(certificates='READY', ca_private='PRIVATE_ONLY', targets=3))


def ssh_args():
    info = vbox('showvminfo', 'NN-LAB004-GATEWAY', '--machinereadable')
    assert 'UUID="e79a7d15-5965-4f41-b83c-7b0bf3da179a"' in info
    assert 'VMState="running"' in info
    assert 'nn-lab004-ssh,tcp,127.0.0.1,22224,,22' in info
    known = PRIVATE / 'gateway-known-hosts'
    if not known.exists():
        fields = (ROOT / 'storage/app/private/secure-tunnel/TASK-NN-021/lab/known_hosts').read_text().splitlines()[0].split()
        known.write_text('[127.0.0.1]:22224 ' + ' '.join(fields[1:]) + '\n', encoding='ascii')
    return [r'C:\Windows\System32\OpenSSH\ssh.exe', '-F', 'NUL', '-p', '22224', '-i', str(ROOT/'storage/app/private/secure-tunnel/TASK-NN-021/lab/ubuntu_id_ecdsa'), '-o', 'BatchMode=yes', '-o', 'IdentitiesOnly=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'UserKnownHostsFile='+str(known), '-o', 'ConnectTimeout=5', 'root@127.0.0.1']


def remote(script, timeout=30):
    result = subprocess.run(ssh_args() + ['python -'], input=script.encode(), capture_output=True, timeout=timeout)
    if result.returncode or result.stderr:
        raise RuntimeError('SSH gateway lab gagal; keluaran mentah tidak dicetak')
    return result.stdout.decode()


def gateway_status():
    script = "import json,subprocess,ConfigParser\nc=ConfigParser.RawConfigParser(allow_no_value=True)\nc.read('/opt/nusanet-lab/lab004/gateway.conf')\nprint(json.dumps(dict(host=subprocess.check_output(['hostname']).strip(),sections=c.sections(),settings={s:{k:v for k,v in c.items(s) if k not in ['password','key','cert','chap-secrets','secret']} for s in c.sections() if s in ['core','common','modules','sstp','ppp','chap-secrets','client-ip-range']})))\n"
    emit(json.loads(remote(script)))


def router_ssh_args(number):
    assert number in [6, 7]
    legacy = ['-o', 'MACs=+hmac-sha1'] if number == 6 else []
    return ['-F', 'NUL', '-p', '2223'+str(number), '-o', 'StrictHostKeyChecking=yes', '-o', 'UserKnownHostsFile='+str(PRIVATE/('router'+str(number)+'-known-hosts')), '-o', 'IdentitiesOnly=yes', '-o', 'NumberOfPasswordPrompts=1', '-o', 'ConnectTimeout=8', '-o', 'HostKeyAlgorithms=+ssh-rsa', '-o', 'PubkeyAcceptedAlgorithms=+ssh-rsa', '-o', 'KexAlgorithms=+diffie-hellman-group14-sha1', '-i', str(PRIVATE/'router_id_rsa')] + legacy


def router_env(number):
    assert number in [6, 7]
    env = dict(os.environ)
    env.update(SSH_ASKPASS=str(PRIVATE/'askpass.exe'), SSH_ASKPASS_REQUIRE='force', DISPLAY='lab004', NN_LAB_ROUTER=str(number))
    return env


def router_read(number, command):
    args = [r'C:\Windows\System32\OpenSSH\ssh.exe']+router_ssh_args(number)+['admin@127.0.0.1', command]
    result = subprocess.run(args, input=b'', capture_output=True, timeout=45, env=router_env(number))
    if result.returncode:
        raise RuntimeError('Perintah SSH CHR lab gagal; keluaran privat tidak dicetak.')
    return result.stdout.decode('utf-8', 'replace')


def ros_quote(value):
    return '"'+value.replace('\\', '\\\\').replace('"', '\\"').replace('$', '\\$').replace('\r', '').replace('\n', '\\n')+'"'


def apply_lab_script(number, commands, label):
    assert number in [6, 7] and label in ['cross-route', 'cross-route-remove']
    assert 'NN-LAB004-ROS'+str(number) in router_read(number, '/system identity print')
    name = 'lab004-'+label+'.rsc'
    target = PRIVATE/('router'+str(number)+'-'+label+'.rsc')
    commands = commands+['/file remove [find name='+ros_quote(name)+']', ':put "LAB004_ACTION_COMPLETE"']
    target.write_bytes(('\r\n'.join(commands)+'\r\n').encode())
    args = router_ssh_args(number)
    args[2] = '-P'
    p = subprocess.run([r'C:\Windows\System32\OpenSSH\sftp.exe']+args+['admin@127.0.0.1'], input=('put "'+str(target).replace('\\', '/')+'" "'+name+'"\nbye\n').encode(), capture_output=True, timeout=25, env=router_env(number))
    assert p.returncode == 0, 'Pengiriman skrip lab gagal.'
    cmd = '/import file-name='+name if number == 7 else ':local lab004 [:parse [/file get [find name='+ros_quote(name)+'] contents]]; $lab004'
    assert 'LAB004_ACTION_COMPLETE' in router_read(number, cmd), 'Aksi lab belum selesai.'


def check_tunnels():
    code = """import json,subprocess,imp,ConfigParser
p=imp.load_source('labprobe','/opt/nusanet-lab/lab004/probe.py')
c=ConfigParser.RawConfigParser(allow_no_value=True);c.read('/opt/nusanet-lab/lab004/gateway.conf')
s=p.sessions(dict(daemon_config='/opt/nusanet-lab/lab004/gateway.conf'))
print(json.dumps(dict(clock=subprocess.check_output(['date','-u','+%FT%TZ']).strip(),sessions=s,max_sessions=c.get('common','max-sessions'),client_source=c.options('client-ip-range'),forwarding=open('/proc/sys/net/ipv4/ip_forward').read().strip())))
"""
    result = json.loads(remote(code))
    (EVIDENCE/'gateway-final.json').write_text(json.dumps(result, indent=2)+'\n', encoding='utf-8')
    emit(result)


def live_summary():
    rows = []
    for n in [6, 7]:
        for key, cmd in [('sstp', '/interface sstp-client monitor lab004-sstp once'), ('pppoe', '/ppp active print without-paging where service="pppoe"'), ('ping', '/ping address=10.226.'+str(7 if n == 6 else 6)+'.1 count=2')]:
            rows.append(dict(router=n, section=key, result=router_read(n, cmd).strip()))
    (EVIDENCE/'sessions-final.json').write_text(json.dumps(rows, indent=2)+'\n', encoding='utf-8')
    emit(rows)


def reader_bindings():
    provided = sys.stdin.read(131073)
    policy = json.loads(provided) if provided.strip() else json.loads((PRIVATE/'reader-policy.json').read_text())
    assert policy['version'] == 1 and len(policy['peers']) == 2
    assert {p['peer_id'] for p in policy['peers']} == {'lab004-peer6', 'lab004-peer7'}
    for p in policy['peers']:
        n = int(p['peer_id'][-1])
        assert p['address'] == '10.203.24.'+str(n) and p['port'] == 8729
        assert p['server_name'] == 'lab004-router'+str(n)+'.test'
        assert p['ca_pem'] == (PRIVATE/'certificates/ca.crt').read_text()
        assert re.fullmatch('[a-f0-9]{64}', p['fingerprint'])
        assert all(re.fullmatch('[0-7][0-9a-hjkmnp-tv-zA-HJKMNP-TV-Z]{25}', p[k]) for k in ['operator_id', 'connection_id'])
    (PRIVATE/'reader-policy.json').write_text(json.dumps(policy), encoding='utf-8')
    fw = json.loads((EVIDENCE/'gateway-setup.json').read_text())['firewall_sha256']
    config = dict(policy='/opt/nusanet-lab/lab004/peer-policy.json', daemon_config='/opt/nusanet-lab/lab004/gateway.conf', firewall_sha256=fw, peers={p['peer_id']: dict(session_user=p['peer_id'], local_address='10.203.24.1') for p in policy['peers']})
    data = dict(policy=policy, config=config, reader=base64.b64encode((PRIVATE/'nusanet-router-read-linux-amd64').read_bytes()).decode())
    payload = base64.b64encode(json.dumps(data).encode()).decode()
    code = """import json,base64,os,hashlib
d=json.loads(base64.b64decode(PAYLOAD));r='/opt/nusanet-lab/lab004';os.umask(0o077)
open(r+'/peer-policy.json','w').write(json.dumps(d['policy']))
open(r+'/probe-config.json','w').write(json.dumps(d['config']))
b=base64.b64decode(d['reader']);open(r+'/nusanet-router-read','wb').write(b);os.chmod(r+'/nusanet-router-read',0o700)
print(json.dumps(dict(status='READY',reader_sha256=hashlib.sha256(b).hexdigest(),peers=len(d['policy']['peers']))))
""".replace('PAYLOAD', repr(payload))
    emit(json.loads(remote(code, timeout=45)))


def reader_live():
    rows = []
    for p in json.loads((PRIVATE/'reader-policy.json').read_text())['peers']:
        n = int(p['address'].rsplit('.', 1)[1])
        d = json.loads((PRIVATE/('router'+str(n)+'-credentials.json')).read_text())
        request = dict(version=1, operator_id=p['operator_id'], connection_id=p['connection_id'], peer_id=p['peer_id'], profile_revision=1, router_id=f'{300+n:026d}', job_id=f'{400+n:026d}', router_revision=1, operation='PPP_DISCOVER', username='lab004-read', password=d['reader'])
        payload = base64.b64encode(json.dumps(request).encode()).decode()
        code = """import subprocess,base64,sys
p=subprocess.Popen(['/opt/nusanet-lab/lab004/nusanet-router-read','--policy','/opt/nusanet-lab/lab004/peer-policy.json'],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
out,err=p.communicate(base64.b64decode(PAYLOAD));assert not err;sys.stdout.write(out)
""".replace('PAYLOAD', repr(payload))
        result = json.loads(remote(code, timeout=40))
        o = result.get('observation') or {}
        rows.append(dict(router=n, code=result['code'], version=o.get('version'), model=o.get('model'), fingerprint=o.get('fingerprint'), secret_count=len(o.get('secrets', [])), active_count=len(o.get('active', [])), permissions=o.get('permissions'), profiles=o.get('profiles'), secrets=o.get('secrets'), active=o.get('active')))
        assert result['code'] == 'COMPLETED'
    (EVIDENCE/'reader-live.json').write_text(json.dumps(rows, indent=2)+'\n', encoding='utf-8')
    emit(rows)


def pppoe_control(enabled):
    assert 'NN-LAB004-ROS7' in router_read(7, '/system identity print')
    router_read(7, '/interface pppoe-client set [find name="lab004-pppoe-client"] disabled='+('no' if enabled else 'yes'))
    for _ in range(35):
        count = int(router_read(6, ':put [:len [/ppp active find name="lab004-customer-6"]]').strip())
        if count == (1 if enabled else 0):
            emit(dict(status='PASS', client_router=7, server_router=6, active_count=count))
            return
        time.sleep(.2)
    raise RuntimeError('Perubahan sesi PPPoE belum teramati.')


def app_test():
    targets = {}
    for peer in json.loads((PRIVATE/'reader-policy.json').read_text())['peers']:
        n = int(peer['address'].rsplit('.', 1)[1])
        targets[n] = dict(peer=peer, password=json.loads((PRIVATE/('router'+str(n)+'-credentials.json')).read_text())['reader'])
    run = subprocess.run([r'C:\laragon\bin\php\php-8.4.16-Win32-vs17-x64\php.exe', str(ROOT/'agent/scripts/lab/virtual-router-acceptance.php')], input=json.dumps(dict(targets=targets)).encode(), capture_output=True, timeout=240)
    assert not run.stderr, 'Penerimaan PHP menghasilkan stderr; keluaran privat tidak dicetak.'
    emit(json.loads(run.stdout))
    if run.returncode:
        raise SystemExit(1)


if __name__ == '__main__':
    actions = {'status': status, 'download': download, 'verify-downloads': verify_downloads, 'create-routers': create_routers, 'certificates': certificates, 'gateway-status': gateway_status, 'check-tunnels': check_tunnels, 'live-summary': live_summary, 'reader-bindings': reader_bindings, 'reader-live': reader_live, 'pppoe-stop': lambda: pppoe_control(False), 'pppoe-start': lambda: pppoe_control(True), 'app-test': app_test}
    actions[sys.argv[1]]()
