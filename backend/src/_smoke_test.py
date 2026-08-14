"""Temporärer Smoke-Test — läuft im Backend-Container (backend/src ist gemountet)."""
import urllib.request, urllib.error, json, os, socket

BASE = "http://localhost:5000"
secret = os.environ.get("BACKEND_SECRET", "")

# 1. Health
r = urllib.request.urlopen(BASE + "/health", timeout=10)
print("health:", r.status, r.read().decode()[:50])

# 2. execute mit Secret
req = urllib.request.Request(BASE + "/execute",
    data=json.dumps({"function": "list_tools", "arguments": {}}).encode(),
    headers={"Content-Type": "application/json", "X-Backend-Secret": secret}, method="POST")
r = urllib.request.urlopen(req, timeout=15)
print("execute_mit_secret:", r.status, "| tools:", len(json.loads(r.read())["data"]))

# 3. execute ohne Secret -> 403
req = urllib.request.Request(BASE + "/execute",
    data=json.dumps({"function": "list_tools", "arguments": {}}).encode(),
    headers={"Content-Type": "application/json"}, method="POST")
try:
    urllib.request.urlopen(req, timeout=15)
    print("execute_ohne_secret: 200 (unerwartet!)")
except urllib.error.HTTPError as e:
    print("execute_ohne_secret:", e.code, "(erwartet 403)")

# 4. OPTIONS-Preflight mit x-backend-secret -> 200
s = socket.create_connection(("localhost", 5000), timeout=10)
s.sendall(b"OPTIONS /execute HTTP/1.1\r\nHost: localhost\r\nOrigin: https://sdg-campus.de\r\n"
          b"Access-Control-Request-Method: POST\r\nAccess-Control-Request-Headers: content-type,x-backend-secret\r\n"
          b"Connection: close\r\n\r\n")
d = b""
while True:
    c = s.recv(4096)
    if not c:
        break
    d += c
s.close()
print("preflight:", d.split(b"\r\n")[0].decode())

# 5. Header-Check
s = socket.create_connection(("localhost", 5000), timeout=10)
s.sendall(b"GET /health HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n")
d = b""
while True:
    c = s.recv(4096)
    if not c:
        break
    d += c
s.close()
head = d.decode().split("\r\n\r\n")[0]
hsts = [l for l in head.split("\r\n") if "strict-transport" in l.lower()]
print("HSTS ueber HTTP:", hsts if hsts else "(korrekt fehlend)")
for h in ["x-content-type-options", "referrer-policy", "permissions-policy", "x-frame-options"]:
    print(h + ":", "JA" if any(l.lower().startswith(h) for l in head.split("\r\n")) else "FEHLT")
