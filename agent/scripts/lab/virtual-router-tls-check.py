"""Server HTTPS sekali pakai pada loopback; hanya diagnosis TLS lab CHR6."""
from pathlib import Path
import json
import socket
import ssl

root=Path(__file__).resolve().parents[3]
folder=root/'storage/app/private/virtual-router-lab/TASK-NN-LAB-004/certificates'
chain=folder/'gateway-fullchain.crt'
chain.write_bytes((folder/'gateway.crt').read_bytes()+(folder/'ca.crt').read_bytes())
context=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
context.minimum_version=ssl.TLSVersion.TLSv1_2
context.load_cert_chain(chain,folder/'gateway.key')
server=socket.socket();server.setsockopt(socket.SOL_SOCKET,socket.SO_REUSEADDR,1);server.bind(('127.0.0.1',24446));server.listen(1);server.settimeout(25)
print(json.dumps(dict(status='LISTENING',scope='LOOPBACK_ONLY',minimum_tls='1.2')),flush=True)
try:
    conn,address=server.accept();conn.settimeout(8)
    with context.wrap_socket(conn,server_side=True) as stream:
        result=dict(status='PASS',version=stream.version(),cipher=stream.cipher()[0])
        stream.recv(2048)
        stream.sendall(b'HTTP/1.1 200 OK\r\nContent-Length: 2\r\nConnection: close\r\n\r\nOK')
except ssl.SSLError as error:
    result=dict(status='FAIL',tls_reason=error.reason)
except Exception as error:
    result=dict(status='FAIL',error_type=type(error).__name__)
finally:
    server.close()
print(json.dumps(result),flush=True)
(root/'tasks/plans/TASK-NN-LAB-004/evidence/chr6-tls-diagnostic.json').write_text(json.dumps(result,indent=2)+'\n',encoding='utf-8')
