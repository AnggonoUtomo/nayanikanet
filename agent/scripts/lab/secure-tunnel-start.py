from __future__ import print_function
import os,socket,subprocess,time
r='/opt/nusanet-lab/vs021/candidate'
os.umask(0o077)
assert os.geteuid()==0
assert subprocess.check_output(['hostname']).strip()=='DFIR-RTR2-01'
assert open('/proc/sys/net/ipv4/ip_forward').read().strip()=='0'
base={
 'NN_VS021_IN':[['-i','lo','-j','RETURN'],['-m','conntrack','--ctstate','ESTABLISHED,RELATED','-j','RETURN'],['-i','eth0','-s','10.0.2.2','-p','tcp','--dport','22','-j','RETURN'],['-i','eth0','-p','udp','--sport','67','--dport','68','-j','RETURN'],['-i','eth0','-p','tcp','--dport','443','-j','RETURN'],['-i','eth0','-j','DROP'],['-i','tap_+','-j','DROP']],
 'NN_VS021_OUT':[['-o','lo','-j','RETURN'],['-m','conntrack','--ctstate','ESTABLISHED,RELATED','-j','RETURN'],['-d','10.0.2.2','-p','tcp','--dport','28022','-j','RETURN'],['-d','10.0.2.3','-p','udp','--dport','53','-j','RETURN'],['-o','eth0','-p','udp','--sport','68','--dport','67','-j','RETURN'],['-o','tap_nn001','-d','10.203.21.3','-p','tcp','--dport','8729','-j','RETURN'],['-o','tap_+','-j','DROP'],['-o','eth0','-m','owner','--uid-owner','0','-j','REJECT']],
 'NN_VS021_FWD':[['-i','tap_+','-j','DROP'],['-o','tap_+','-j','DROP']]}
extra={'NN_VS021_IN':[['-i','nnstp+','-j','DROP']],'NN_VS021_OUT':[['-o','nnstp+','-d','10.203.21.3','-p','tcp','--dport','8729','-j','RETURN'],['-o','nnstp+','-j','DROP']],'NN_VS021_FWD':[['-i','nnstp+','-j','DROP'],['-o','nnstp+','-j','DROP']]}
quiet=open(os.devnull,'w')
def check(args):return subprocess.call(['iptables']+args,stdout=quiet,stderr=quiet)==0
for chain,rules in base.items():
    if not check(['-S',chain]):subprocess.check_call(['iptables','-N',chain])
    for rule in rules+extra[chain]:
        if not check(['-C',chain]+rule):subprocess.check_call(['iptables','-A',chain]+rule)
    actual=subprocess.check_output(['iptables','-S',chain]).splitlines()
    assert sum(1 for line in actual if line.startswith('-A '))==len(rules)+len(extra[chain]),'Aturan tugas tidak sesuai.'
for parent,chain in [('INPUT','NN_VS021_IN'),('OUTPUT','NN_VS021_OUT'),('FORWARD','NN_VS021_FWD')]:
    if not check(['-C',parent,'-j',chain]):subprocess.check_call(['iptables','-I',parent,'1','-j',chain])
binary=r+'/runtime/sbin/accel-pppd';config=r+'/private/active.conf';pidfile=r+'/private/active.pid'
already=False
if os.path.exists(pidfile):
    pid=int(open(pidfile).read())
    if os.path.exists('/proc/%d/cmdline'%pid):
        cmd=open('/proc/%d/cmdline'%pid,'rb').read().split('\0')
        assert cmd[0]==binary and config in cmd
        already=True
if not already:
    proc=subprocess.Popen([binary,'-d','-c',config,'-p',pidfile],stdin=open(os.devnull),stdout=open(r+'/private/active-launcher.log','a'),stderr=subprocess.STDOUT,close_fds=True)
    deadline=time.time()+8
    while proc.poll() is None and time.time()<deadline:time.sleep(.1)
    assert proc.poll()==0,'Peluncur gateway gagal.'
print('Gateway SSTP lab siap dengan aturan akses terbatas.')
