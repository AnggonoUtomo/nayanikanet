"""Bukti tambahan dua CHR hidup; tujuan tetap, rahasia hanya lewat stdin SSH."""
import base64
import concurrent.futures
import importlib.util
import json
import hashlib
import re
import sys
import time
import subprocess
from pathlib import Path

spec = importlib.util.spec_from_file_location('lab', Path(__file__).with_name('virtual-router-lab.py'))
lab = importlib.util.module_from_spec(spec)
spec.loader.exec_module(lab)


def save(name, result):
    result['at'] = lab.datetime.datetime.utcnow().isoformat() + 'Z'
    (lab.EVIDENCE / name).write_text(json.dumps(result, indent=2) + '\n', encoding='utf-8')
    lab.emit(result)
    if result.get('status') == 'FAIL':
        raise SystemExit(1)


def projection():
    queries = {
        'accounts': ':foreach i in=[/ppp secret find] do={:put ([/ppp secret get $i name]."|".[/ppp secret get $i profile]."|".[/ppp secret get $i service]."|".[/ppp secret get $i disabled])}',
        'profiles': '/ppp profile print detail without-paging',
        'api': '/ip service print detail without-paging where name="api-ssl"',
        'firewall': '/ip firewall filter print detail without-paging',
        'static_routes': '/ip route print detail without-paging where dynamic=no',
    }
    values = {str(n): {k: lab.router_read(n, cmd).strip() for k, cmd in queries.items()} for n in [6, 7]}
    return values


def snapshot():
    path = lab.EVIDENCE / 'configuration-before.json'
    assert not path.exists(), 'Pembanding sudah ada; jangan timpa.'
    path.write_text(json.dumps(projection(), indent=2) + '\n', encoding='utf-8')
    lab.emit(dict(snapshot='SAVED', secrets_included=False))


def compare():
    before = json.loads((lab.EVIDENCE / 'configuration-before.json').read_text())
    after = projection()
    same = {n: {k: before[n][k] == after[n][k] for k in before[n]} for n in before}
    save('configuration-comparison.json', dict(status='PASS' if all(all(v.values()) for v in same.values()) else 'FAIL', comparisons=same, passwords_read=False, physical_router_changed=False))


def negative_reader():
    policy = json.loads((lab.PRIVATE / 'reader-policy.json').read_text())
    rows = []
    for p in policy['peers']:
        n = int(p['address'].rsplit('.', 1)[1])
        other = next(x for x in policy['peers'] if x['peer_id'] != p['peer_id'])
        request = dict(version=1, operator_id=p['operator_id'], connection_id=p['connection_id'], peer_id=p['peer_id'], profile_revision=1, router_id=f'{300+n:026d}', job_id=f'{400+n:026d}', router_revision=1, operation='PPP_DISCOVER', username='lab004-read', password=json.loads((lab.PRIVATE / ('router'+str(n)+'-credentials.json')).read_text())['reader'])
        for scenario in ['operator', 'connection', 'peer', 'ca', 'server_name', 'fingerprint']:
            q = dict(request)
            peers = [dict(x) for x in policy['peers']]
            target = next(x for x in peers if x['peer_id'] == p['peer_id'])
            if scenario in ['operator', 'connection', 'peer']:
                key = scenario + '_id'
                q[key] = other[key]
            elif scenario == 'ca':
                target['ca_pem'] = (lab.PRIVATE / 'certificates/gateway.crt').read_text()
            elif scenario == 'server_name':
                target['server_name'] = 'different.lab004.test'
            else:
                target['fingerprint'] = other['fingerprint']
            payload = base64.b64encode(json.dumps(dict(policy=dict(version=1, peers=peers), request=q)).encode()).decode()
            code = """import json,base64,os,subprocess
d=json.loads(base64.b64decode(PAYLOAD))
p='/opt/nusanet-lab/lab004/negative-policy.json'
os.umask(0o077)
try:
 open(p,'w').write(json.dumps(d['policy']))
 proc=subprocess.Popen(['/opt/nusanet-lab/lab004/nusanet-router-read','--policy',p],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
 out,err=proc.communicate(json.dumps(d['request']));assert not err
 r=json.loads(out)
 print(json.dumps(dict(code=r['code'],observation_present=r.get('observation') is not None)))
finally:
 if os.path.exists(p):os.unlink(p)
""".replace('PAYLOAD', repr(payload))
            result = json.loads(lab.remote(code, timeout=40))
            expected = 'TARGET_NOT_ALLOWED' if scenario in ['operator', 'connection', 'peer'] else ('TLS_FAILED' if scenario in ['ca', 'server_name'] else 'IDENTITY_CONFLICT')
            rows.append(dict(router=n, scenario=scenario, expected=expected, **result))
            lab.emit(rows[-1])
    save('reader-negative.json', dict(status='PASS' if all(r['code'] == r['expected'] and not r['observation_present'] for r in rows) else 'FAIL', checks=rows))


def isolation():
    results = []
    def capture():
        code = """import subprocess,json
flt='((src host 10.203.24.6 and dst host 10.203.24.7) or (src host 10.203.24.7 and dst host 10.203.24.6)) and (icmp or (tcp and tcp[13] & 2 != 0))'
p=subprocess.Popen(['timeout','28','tcpdump','-i','any','-nn','-l',flt],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
out,err=p.communicate()
assert p.returncode in [0,124]
print(json.dumps(dict(packets=out.splitlines(),forwarding=open('/proc/sys/net/ipv4/ip_forward').read().strip(),firewall=subprocess.check_output(['/sbin/iptables-save','-t','filter']).splitlines())))
"""
        return json.loads(lab.remote(code, timeout=35))
    def probe(n):
        target = '10.203.24.'+str(7 if n == 6 else 6)
        ping = lab.router_read(n, '/ping address='+target+' src-address=10.203.24.'+str(n)+' count=2')
        command = '/tool fetch url="https://'+target+':8729/" check-certificate=yes keep-result=no'+(' idle-timeout=3s' if n == 7 else '')
        args = [r'C:\Windows\System32\OpenSSH\ssh.exe']+lab.router_ssh_args(n)+['admin@127.0.0.1', command]
        try:
            p = subprocess.run(args, input=b'', capture_output=True, timeout=18, env=lab.router_env(n))
            fetch = (p.stdout+p.stderr).decode('utf-8', 'replace')[-600:]
        except subprocess.TimeoutExpired:
            fetch = 'Probe timeout 18s; tidak menerima koneksi API.'
        return dict(router=n, destination=target, ping=ping.strip(), api_probe=fetch.strip())
    try:
        for n in [6, 7]:
            assert 'NN-LAB004-ROS'+str(n) in lab.router_read(n, '/system identity print')
            target = '10.203.24.'+str(7 if n == 6 else 6)
            lab.apply_lab_script(n, ['/ip route add dst-address='+target+'/32 gateway=lab004-sstp comment="lab004-cross-proof"'], 'cross-route')
        with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
            recording = pool.submit(capture)
            time.sleep(1)
            jobs = [pool.submit(probe, n) for n in [6, 7]]
            results = [j.result() for j in jobs]
            recorded = recording.result()
        for r in results:
            r['ping_denied'] = 'received=0' in r['ping'] or '0% packet-loss' not in r['ping'] and '100% packet-loss' in r['ping']
            r['api_denied'] = bool(re.search(r'timed? ?out|timeout', r['api_probe'], re.I))
            r['syn_seen_on_gateway'] = any('10.203.24.'+str(r['router'])+'.' in line and r['destination']+'.8729:' in line and 'Flags [S]' in line for line in recorded['packets'])
        rules = recorded.pop('firewall')
        subset = [r for r in rules if r.startswith(('-A NN_VS021_IN ', '-A NN_VS021_OUT ', '-A NN_VS021_FWD '))]
        recorded['firewall_sha256'] = hashlib.sha256('\n'.join(subset).encode()).hexdigest()
        recorded['forward_drops_both_ways'] = '-A NN_VS021_FWD -i nnstp+ -j DROP' in rules and '-A NN_VS021_FWD -o nnstp+ -j DROP' in rules
        assert recorded['forwarding'] == '0'
        status = 'PASS' if all(r['ping_denied'] and r['api_denied'] and r['syn_seen_on_gateway'] for r in results) and recorded['forward_drops_both_ways'] else 'FAIL'
    finally:
        for n in [6, 7]:
            lab.apply_lab_script(n, ['/ip route remove [find comment="lab004-cross-proof"]'], 'cross-route-remove')
    save('network-isolation.json', dict(status=status, probes=results, gateway=recorded, temporary_routes_removed=True))


def destinations():
    code = """import socket,subprocess,json
rows=[]
for n in [6,7]:
 s=socket.socket();s.settimeout(2)
 try:
  s.connect(('10.203.24.'+str(n),8291));state='CONNECTED'
 except socket.timeout:state='TIMEOUT'
 except socket.error:state='REJECTED'
 finally:s.close()
 rows.append(dict(router=n,port=8291,result=state))
print(json.dumps(dict(probes=rows,routes=subprocess.check_output(['ip','-4','route','show']).splitlines(),forwarding=open('/proc/sys/net/ipv4/ip_forward').read().strip())))
"""
    result = json.loads(lab.remote(code))
    result['router_default_routes'] = {str(n): lab.router_read(n, '/ip route print detail without-paging where dst-address="0.0.0.0/0"').strip() for n in [6, 7]}
    result['tunnel_default_route_absent'] = all('lab004-sstp' not in r and '10.0.2.2' in r for r in result['router_default_routes'].values())
    result['status'] = 'PASS' if all(r['result'] == 'TIMEOUT' for r in result['probes']) and result['forwarding'] == '0' and result['tunnel_default_route_absent'] else 'FAIL'
    result['lan_scope'] = 'Tidak mengirim probe ke LAN fisik; penerusan IP mati dan rantai FWD menolak seluruh trafik tunnel dua arah.'
    save('destination-boundaries.json', result)


if __name__ == '__main__':
    {'snapshot': snapshot, 'compare': compare, 'negative-reader': negative_reader, 'isolation': isolation, 'destinations': destinations}[sys.argv[1]]()
