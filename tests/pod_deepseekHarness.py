# pod_deepseekHarness.py — Remote-Exec-Helper für den RunPod (deepseekHarness) v2
import paramiko, time, re

HOST = 'ssh.runpod.io'
PORT = 22
USER = 'bpsepnx9uzdewo-6441206b'
KEY = r'C:\Users\parno\.ssh\id_runpod'

_client = None


def _conn():
    global _client
    if _client is None or not _client.get_transport() or not _client.get_transport().is_active():
        k = paramiko.Ed25519Key.from_private_key_file(KEY)
        _client = paramiko.SSHClient()
        _client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
        _client.connect(HOST, port=PORT, username=USER, pkey=k, timeout=30, banner_timeout=30, auth_timeout=30)
    return _client


_ANSI = re.compile(r'\x1b\[[0-9;?]*[a-zA-Z]|\x1b\][0-9;?]*[^\x07]*\x07|\x1b[=>]')


def _clean(text):
    text = text.replace('\r\n', '\n').replace('\r', '\n')
    text = _ANSI.sub('', text)
    lines = [l.rstrip() for l in text.split('\n')]
    while lines and (lines[-1].strip() in ('', 'exit') or lines[-1].strip().startswith('root@')):
        lines.pop()
    return '\n'.join(lines).strip()


def pod_exec(cmd, timeout=120):
    """Führt einen Befehl auf dem Pod aus (PTY-Shell, Marker x2 für Echo-Sicherheit)."""
    c = _conn()
    chan = c.get_transport().open_session()
    chan.get_pty()
    chan.invoke_shell()
    time.sleep(1.5)
    tag = '__DSH%d__' % int(time.time() * 1000)
    marker = tag.encode()
    chan.send(cmd + '; echo ' + tag + '; exit\n')
    buf = b''
    t0 = time.time()
    while time.time() - t0 < timeout:
        if chan.recv_ready():
            buf += chan.recv(65536)
            if buf.count(marker) >= 2:  # 1x Echo der Eingabezeile, 1x echte Ausgabe
                break
        time.sleep(0.3)
    time.sleep(0.4)
    if chan.recv_ready():
        buf += chan.recv(65536)
    chan.close()
    text = buf.decode('utf-8', 'replace')
    if tag in text:
        text = text.split(tag, 2)[-1]
    return _clean(text)


def pod_put(local_path, remote_path):
    c = _conn()
    sftp = c.open_sftp()
    sftp.put(local_path, remote_path)
    sftp.close()
    return remote_path


def pod_get(remote_path, local_path):
    c = _conn()
    sftp = c.open_sftp()
    sftp.get(remote_path, local_path)
    sftp.close()
    return local_path