"""Pemeriksaan hanya baca gateway SSTP lab Accel-PPP. Tidak mengubah jaringan."""
from __future__ import print_function
import datetime
import hashlib
import json
import os
import re
import subprocess
import sys
import socket
try:
    import configparser
except ImportError:
    import ConfigParser as configparser


def read_json(path):
    info = os.lstat(path)
    assert os.path.isabs(path) and not os.path.islink(path) and info.st_size <= 131072
    assert info.st_mode & 0o022 == 0
    with open(path, 'r') as stream:
        return json.load(stream)


def output(command):
    process = subprocess.Popen(command, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    out, err = process.communicate()
    assert process.returncode == 0 and len(out) <= 131072 and not err
    return out.decode('utf-8')


def sessions(config):
    # Autentikasi CLI yang sudah ada hanya di loopback; rahasia tidak masuk argv/log.
    daemon = configparser.RawConfigParser(allow_no_value=True)
    daemon.read(config['daemon_config'])
    address = daemon.get('cli', 'tcp')
    host, port = address.rsplit(':', 1)
    assert host == '127.0.0.1'
    password = daemon.get('cli', 'password')
    assert password and '\n' not in password and '\r' not in password
    connection = socket.create_connection((host, int(port)), 3)
    connection.settimeout(3)
    try:
        connection.sendall((password + '\nshow sessions ifname,username,ip,type,state\nexit\n').encode('utf-8'))
        chunks = []
        size = 0
        while True:
            chunk = connection.recv(4096)
            if not chunk:
                break
            size += len(chunk)
            assert size <= 131072
            chunks.append(chunk)
        return b''.join(chunks).decode('utf-8')
    finally:
        connection.close()


def inspect(request, config, run=output, forwarding=None, session_reader=sessions):
    policy = read_json(config['policy'])
    peers = [p for p in policy['peers'] if all(p.get(k) == request.get(k) for k in ['operator_id', 'connection_id', 'peer_id'])]
    assert len(peers) == 1
    peer = peers[0]
    digest = hashlib.sha256(json.dumps(peer, sort_keys=True, separators=(',', ':'), ensure_ascii=False).encode('utf-8')).hexdigest()
    assert digest == request['target_hash']
    binding = config['peers'][peer['peer_id']]
    session_table = session_reader(config)
    rows = [[v.strip() for v in line.split('|')] for line in session_table.splitlines() if '|' in line]
    matches = [r for r in rows if len(r) == 5 and r[1:] == [binding['session_user'], peer['address'], 'sstp', 'active']]
    assert len(matches) == 1
    interface = matches[0][0]
    assert re.match(r'^nnstp[0-9]+$', interface)
    address = run(['/sbin/ip', '-o', '-4', 'address', 'show', 'dev', interface])
    assert ('inet ' + binding['local_address'] + ' peer ' + peer['address'] + '/32') in address
    if forwarding is None:
        forwarding = open('/proc/sys/net/ipv4/ip_forward').read().strip()
    assert forwarding == '0'
    routes = run(['/sbin/ip', '-4', 'route', 'show', 'dev', interface]).splitlines()
    assert routes and all(line.split()[0] in [peer['address'], peer['address'] + '/32'] for line in routes)
    rules = run(['/sbin/iptables-save', '-t', 'filter']).splitlines()
    # Rantai pembatas wajib menjadi lompatan pertama agar aturan lain tidak mendahuluinya.
    for parent, chain in [('INPUT', 'NN_VS021_IN'), ('OUTPUT', 'NN_VS021_OUT'), ('FORWARD', 'NN_VS021_FWD')]:
        parent_rules = [r for r in rules if r.startswith('-A ' + parent + ' ')]
        assert parent_rules and parent_rules[0] == '-A ' + parent + ' -j ' + chain
    expected = [
        '-A NN_VS021_IN -i nnstp+ -j DROP',
        '-A NN_VS021_OUT -d ' + peer['address'] + '/32 -o nnstp+ -p tcp -m tcp --dport ' + str(peer['port']) + ' -j RETURN',
        '-A NN_VS021_OUT -o nnstp+ -j DROP',
        '-A NN_VS021_FWD -i nnstp+ -j DROP',
        '-A NN_VS021_FWD -o nnstp+ -j DROP',
    ]
    assert all(rule in rules for rule in expected)
    # Aturan seluruh rantai harus cocok hash yang ditinjau pengelola, bukan hanya memuat lima aturan.
    restricted = '\n'.join(r for r in rules if r.startswith(('-A NN_VS021_IN ', '-A NN_VS021_OUT ', '-A NN_VS021_FWD ')))
    assert hashlib.sha256(restricted.encode('utf-8')).hexdigest() == config['firewall_sha256']
    result = dict((k, request[k]) for k in ['operator_id', 'connection_id', 'peer_id', 'profile_revision', 'nonce', 'target_hash'])
    result.update(protocol='gateway-proof/1', observed_at=datetime.datetime.utcnow().strftime('%Y-%m-%dT%H:%M:%SZ'), checks=dict(peer_authenticated=True, routes_restricted=True, source_restricted=True))
    return result


if __name__ == '__main__':
    try:
        assert len(sys.argv) == 3 and sys.argv[1] == '--config'
        raw = sys.stdin.read(4097)
        assert len(raw) <= 4096
        request = json.loads(raw)
        assert request['version'] == 1 and re.match(r'^[a-f0-9]{64}$', request['target_hash'])
        result = inspect(request, read_json(sys.argv[2]))
        print(json.dumps(result, separators=(',', ':')))
    except Exception:
        print('{"protocol":"gateway-proof/1","code":"GATEWAY_UNVERIFIED"}')
        sys.exit(1)
