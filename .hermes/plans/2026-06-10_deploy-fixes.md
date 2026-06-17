# deploy.bat + docker-compose.yml Fixes

> **For Hermes:** Implement directly — small targeted changes, verify, commit, push.

**Goal:** Fix `deploy.bat` failing on `where docker`, and remove `container_name:` directives so project + test-clone can coexist.

**Architecture:** Three single-line changes in `deploy.bat` (replace `where` with `--version`), four line removals in `docker-compose.yml`. No new files. No logic changes.

**Tech Stack:** Windows Batch, Docker Compose

---

## Task 1: Fix `where docker` in deploy.bat (line 33)

**Objective:** `where docker` fails in some CMD/Git-Bash contexts. Replace with `docker --version`.

**File:** `deploy.bat:33`

**Change:**
```diff
-where docker >nul 2>&1
+docker --version >nul 2>&1
```

**Verification:** Run from git-bash: `cmd.exe //c "cd /d C:\Users\Noah\Desktop\cc-lernpfadgenerator && deploy.bat"` — should pass step 1/4.

---

## Task 2: Fix `where docker-compose` in deploy.bat (line 65)

**Objective:** Same issue — `where docker-compose` fails. Replace with `docker-compose --version`.

**File:** `deploy.bat:65`

**Change:**
```diff
-    where docker-compose >nul 2>&1
+    docker-compose --version >nul 2>&1
```

**Verification:** Same as Task 1 — compose variant detection still works.

---

## Task 3: Remove `container_name:` from docker-compose.yml

**Objective:** Remove all 4 `container_name:` directives so Docker Compose uses auto-generated names (`<project>_<service>_<replica>`), allowing original and test clones to run simultaneously.

**File:** `docker-compose.yml`

**Lines to delete:** 5, 27, 48, 66 — each exactly `    container_name: <name>`

### Line 5 — sdg_database
```diff
     image: postgres:15-alpine
-    container_name: sdg_database
     environment:
```

### Line 27 — mcp_backend
```diff
       dockerfile: Dockerfile
-    container_name: mcp_backend
     environment:
```

### Line 48 — moodle_db
```diff
     image: 'mariadb:10.6'
-    container_name: moodle_db
     environment:
```

### Line 66 — moodle_app
```diff
     build: .
-    container_name: moodle_app
     ports:
```

**Verification:** Start original project, then start test-clone in parallel — no name conflict.

---

## Task 4: Commit & push

```bash
git add deploy.bat docker-compose.yml
git commit -m "fix: replace 'where' with '--version' in deploy.bat, remove container_name from compose"
git push
```

---

## Validation Plan

After all changes:
1. `docker compose up -d` in original project → all 4 containers start
2. Clone fresh into `cc-lernpfadgenerator-test2` → `docker compose up -d` → all 4 start WITHOUT name conflict
3. `docker ps` shows 8 containers (original + test) with project-prefixed names
4. Both backends respond on different ports? No — same ports, but both networks isolated. Container naming conflict is the only fix.
