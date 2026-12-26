"""Dijalankan hanya pada salinan gateway TASK-NN-LAB-004, melalui stdin SSH."""
from __future__ import print_function
import base64
import ConfigParser
import hashlib
import json
import os
import signal
import subprocess
import sys
import time


def install(data):
    assert subprocess.check_output(['hostname']).strip() == 'DFIR-RTR2-01'
    assert open('/proc/sys/net/ipv4/ip_forward').read().strip() == '0'
    os.umask(0o077)
    root = '/opt/nusanet-lab/lab004'
    assert not os.path.exists(root), 'Sudah dipasang; jangan timpa.'
    os.mkdir(root, 0o700)
    rules = subprocess.check_output(['/sbin/iptables-save', '-t', 'filter']).splitlines()
    subset = [r for r in rules if r.startswith(('-A NN_VS021_IN ', '-A NN_VS021_OUT ', '-A NN_VS021_FWD '))]
    assert hashlib.sha256('\n'.join(subset)).hexdigest() == 'fa37f4f8f12fcb38697365dbbfbf6a94758e98d01094b791133b89e44eba2791'
    open(root + '/before-iptables.txt', 'w').write('\n'.join(rules))
    for name, encoded in data['files'].items():
        assert name in ['ca.crt', 'gateway.crt', 'gateway.key', 'nusanet-router-read', 'probe.py']
        path = root + '/' + name
        open(path, 'wb').write(base64.b64decode(encoded))
        os.chmod(path, 0o700 if name == 'nusanet-router-read' else 0o600)
    with open(root + '/gateway.crt', 'a') as stream:
        stream.write(open(root + '/ca.crt').read())
    old = '/opt/nusanet-lab/vs021/candidate/private/active.conf'
    c = ConfigParser.RawConfigParser(allow_no_value=True)
    c.read(old)
    c.set('sstp', 'ssl-keyfile', root + '/gateway.key')
    c.set('sstp', 'ssl-pemfile', root + '/gateway.crt')
    c.set('chap-secrets', 'chap-secrets', root + '/chap-secrets')
    c.set('chap-secrets', 'gw-ip-address', '10.203.24.1')
    c.set('common', 'max-sessions', '2')
    c.set('core', 'log-error', root + '/core.log')
    for key, value in c.items('client-ip-range'):
        c.remove_option('client-ip-range', key)
    c.set('client-ip-range', '10.0.2.2/32', None)
    c.set('cli', 'tcp', '127.0.0.1:22024')
    c.set('cli', 'password', data['cli_password'])
    c.set('log', 'log-file', root + '/gateway.log')
    with open(root + '/gateway.conf', 'w') as stream:
        c.write(stream)
    with open(root + '/chap-secrets', 'w') as stream:
        for number in [6, 7]:
            stream.write('"lab004-peer%d" * "%s" 10.203.24.%d\n' % (number, data['sstp'][str(number)], number))
    old_rule = '-A NN_VS021_OUT -d 10.203.21.3/32 -o nnstp+ -p tcp -m tcp --dport 8729 -j RETURN'
    assert old_rule in subset
    at = subset.index(old_rule)
    additions = ['-A NN_VS021_OUT -d 10.203.24.%d/32 -o nnstp+ -p tcp -m tcp --dport 8729 -j RETURN' % n for n in [6,7]]
    expected = subset[:at] + additions + subset[at+1:]
    subprocess.check_call(['/sbin/iptables', '-D', 'NN_VS021_OUT', '-d', '10.203.21.3/32', '-o', 'nnstp+', '-p', 'tcp', '-m', 'tcp', '--dport', '8729', '-j', 'RETURN'])
    chain = [r for r in subset if r.startswith('-A NN_VS021_OUT ')]
    index = chain.index(old_rule) + 1
    for offset, number in enumerate([6,7]):
        subprocess.check_call(['/sbin/iptables', '-I', 'NN_VS021_OUT', str(index+offset), '-d', '10.203.24.%d/32' % number, '-o', 'nnstp+', '-p', 'tcp', '-m', 'tcp', '--dport', '8729', '-j', 'RETURN'])
    actual = subprocess.check_output(['/sbin/iptables-save', '-t', 'filter']).splitlines()
    actual = [r for r in actual if r.startswith(('-A NN_VS021_IN ', '-A NN_VS021_OUT ', '-A NN_VS021_FWD '))]
    assert actual == expected
    old_pid = int(open('/opt/nusanet-lab/vs021/candidate/private/active.pid').read())
    args = open('/proc/%d/cmdline' % old_pid, 'rb').read().split('\0')
    binary = '/opt/nusanet-lab/vs021/candidate/runtime/sbin/accel-pppd'
    assert args[0] == binary and old in args
    os.kill(old_pid, signal.SIGTERM)
    for i in range(50):
        if not os.path.exists('/proc/%d' % old_pid):
            break
        time.sleep(.1)
    result = subprocess.call([binary, '-d', '-c', root + '/gateway.conf', '-p', root + '/gateway.pid'], stdout=open(root+'/launcher.log','a'), stderr=subprocess.STDOUT)
    assert result == 0
    print(json.dumps(dict(status='READY', scope='CLONED_GATEWAY_ONLY', forwarding=False, expected_peers=2, firewall_sha256=hashlib.sha256('\n'.join(actual)).hexdigest())))


if __name__ == '__main__':
    try:
        install(json.load(sys.stdin))
    except Exception as error:
        print(json.dumps(dict(status='FAIL', error_type=type(error).__name__)))
        sys.exit(1)
