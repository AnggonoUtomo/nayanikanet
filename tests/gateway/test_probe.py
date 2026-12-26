import hashlib
import importlib.util
import json
from pathlib import Path
import unittest

source = Path(__file__).resolve().parents[2] / 'scripts/gateway/probe.py'
spec = importlib.util.spec_from_file_location('probe', source)
probe = importlib.util.module_from_spec(spec)
spec.loader.exec_module(probe)


class GatewayProbeTest(unittest.TestCase):
    def test_binding_session_firewall_routes_and_forwarding_are_all_required(self):
        peer = dict(operator_id='operator-test', connection_id='profile-test', peer_id='peer-test', address='10.203.21.3', port=8729, server_name='router.test', ca_pem='', fingerprint='a' * 64)
        digest = hashlib.sha256(json.dumps(peer, sort_keys=True, separators=(',', ':')).encode()).hexdigest()
        request = dict(peer, target_hash=digest, nonce='nonce-test', profile_revision=1)
        rules = [
            '-A INPUT -j NN_VS021_IN', '-A OUTPUT -j NN_VS021_OUT', '-A FORWARD -j NN_VS021_FWD',
            '-A NN_VS021_IN -i nnstp+ -j DROP',
            '-A NN_VS021_OUT -d 10.203.21.3/32 -o nnstp+ -p tcp -m tcp --dport 8729 -j RETURN',
            '-A NN_VS021_OUT -o nnstp+ -j DROP', '-A NN_VS021_FWD -i nnstp+ -j DROP', '-A NN_VS021_FWD -o nnstp+ -j DROP',
        ]
        config = dict(policy='fixture', peers={'peer-test': dict(session_user='lab-test', local_address='10.203.21.1')}, firewall_sha256=hashlib.sha256('\n'.join(rules[3:]).encode()).hexdigest())
        probe.read_json = lambda path: dict(version=1, peers=[peer])
        for fault in ['none', 'forward', 'route', 'firewall', 'session', 'hash', 'parent']:
            with self.subTest(fault=fault):
                def run(command):
                    if command[0] == '/sbin/iptables-save':
                        rows = list(rules)
                        if fault == 'firewall': rows.pop()
                        if fault == 'parent': rows.insert(0, '-A OUTPUT -j ACCEPT')
                        return '\n'.join(rows)
                    if 'route' in command:
                        return 'default dev nnstp0' if fault == 'route' else '10.203.21.3 proto kernel scope link src 10.203.21.1'
                    return '3: nnstp0 inet 10.203.21.1 peer 10.203.21.3/32 scope global'
                def session_reader(config):
                    return 'nnstp0 | lab-test | 10.203.21.3 | sstp | ' + ('finish' if fault == 'session' else 'active')
                data = dict(request)
                if fault == 'hash': data['target_hash'] = 'b' * 64
                if fault == 'none':
                    result = probe.inspect(data, config, run, '0', session_reader)
                    self.assertTrue(all(result['checks'].values()))
                    self.assertNotIn('lab-test', json.dumps(result))
                else:
                    with self.assertRaises(AssertionError):
                        probe.inspect(data, config, run, '1' if fault == 'forward' else '0', session_reader)


if __name__ == '__main__':
    unittest.main()
