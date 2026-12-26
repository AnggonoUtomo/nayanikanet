# Penyiapan file verifier lab; tidak menjalankan atau mengubah layanan jaringan.
import base64
import ConfigParser
import hashlib
import json
import os
import socket
import subprocess

EXPECTED_FIREWALL_SHA256 = 'fa37f4f8f12fcb38697365dbbfbf6a94758e98d01094b791133b89e44eba2791'


def install(encoded):
    os.umask(0o077)
    assert subprocess.check_output(['hostname']).strip() == 'DFIR-RTR2-01'
    data = json.loads(base64.b64decode(encoded))
    peer = data['policy']['peers'][0]
    assert peer['address'] == '10.203.21.3' and peer['port'] == 8729
    rules = subprocess.check_output(['/sbin/iptables-save', '-t', 'filter']).splitlines()
    restricted = '\n'.join(r for r in rules if r.startswith(('-A NN_VS021_IN ', '-A NN_VS021_OUT ', '-A NN_VS021_FWD ')))
    # Hash aturan utuh yang telah ditinjau pada 25 Desember, bukan pin otomatis aturan baru.
    assert hashlib.sha256(restricted).hexdigest() == EXPECTED_FIREWALL_SHA256
    daemon = '/opt/nusanet-lab/vs021/candidate/private/active.conf'
    c = ConfigParser.RawConfigParser(allow_no_value=True)
    c.read(daemon)
    password = c.get('cli', 'password')
    host, port = c.get('cli', 'tcp').rsplit(':', 1)
    assert host == '127.0.0.1'
    conn = socket.create_connection((host, int(port)), 3)
    conn.settimeout(3)
    conn.sendall(password + '\nshow sessions ifname,username,ip,type,state\nexit\n')
    out = ''
    while len(out) < 8192:
        part = conn.recv(4096)
        if not part:
            break
        out += part
    conn.close()
    rows = [[v.strip() for v in line.split('|')] for line in out.splitlines() if '|' in line]
    matches = [r for r in rows if len(r) == 5 and r[0] == 'nnstp0' and r[2:] == ['10.203.21.3', 'sstp', 'active']]
    assert len(matches) == 1
    root = '/opt/nusanet-lab/vs021/application'
    if not os.path.isdir(root):
        os.mkdir(root, 0o700)
    assert not os.path.islink(root)
    files = {
        'probe.py': base64.b64decode(data['probe']),
        'peer-policy.json': json.dumps(data['policy']),
        'probe-config.json': json.dumps(dict(policy=root + '/peer-policy.json', daemon_config=daemon, firewall_sha256=EXPECTED_FIREWALL_SHA256, peers={peer['peer_id']: dict(session_user=matches[0][1], local_address='10.203.21.1')})),
    }
    reader = base64.b64decode(data['reader'])
    assert hashlib.sha256(reader).hexdigest() == data['reader_sha256']
    files['nusanet-router-read'] = reader
    for name, content in files.items():
        path = root + '/' + name
        assert not os.path.islink(path)
        with open(path, 'w') as stream:
            stream.write(content)
        os.chmod(path, 0o600)
    os.chmod(root + '/nusanet-router-read', 0o700)
    print('PROBE_READY')
