"""Tools zum Speichern und Verwalten von Lernpfaden (persistent in PostgreSQL)."""

import json
import logging
from datetime import datetime, timezone

logger = logging.getLogger(__name__)


def _ensure_table():
    """Stellt sicher, dass die Tabelle existiert (CREATE IF NOT EXISTS)."""
    from db_manager import get_db_cursor
    try:
        with get_db_cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS saved_learning_paths (
                    id SERIAL PRIMARY KEY,
                    session_id VARCHAR(255) NOT NULL DEFAULT '',
                    cert_id INTEGER NOT NULL,
                    cert_name VARCHAR(500) NOT NULL DEFAULT '',
                    plan_module_codes TEXT[] NOT NULL DEFAULT '{}',
                    completed_module_codes TEXT[] NOT NULL DEFAULT '{}',
                    label VARCHAR(255) NOT NULL DEFAULT '',
                    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
                );
            """)
            cur.execute("""
                CREATE INDEX IF NOT EXISTS idx_saved_paths_session
                ON saved_learning_paths(session_id);
            """)
        logger.info("Tabelle saved_learning_paths bereit")
    except Exception as e:
        logger.error(f"Konnte Tabelle nicht erstellen: {e}")
        raise


def save_learning_path(session_id: str = "", cert_id: int = 0, cert_name: str = "",
                       plan_module_codes: list = None, completed_module_codes: list = None,
                       label: str = "", path_id: int = None) -> dict:
    """Speichert oder aktualisiert einen Lernpfad."""
    from tools.module_tools import resolve_module_identifiers
    _ensure_table()
    plan = resolve_module_identifiers(plan_module_codes or [])
    completed = resolve_module_identifiers(completed_module_codes or [])
    now = datetime.now(timezone.utc)

    from db_manager import get_db_cursor
    with get_db_cursor() as cur:
        if path_id:
            # Update
            cur.execute("""
                UPDATE saved_learning_paths
                SET cert_id = %s, cert_name = %s, plan_module_codes = %s,
                    completed_module_codes = %s, label = %s, updated_at = %s
                WHERE id = %s
                RETURNING id
            """, (cert_id, cert_name, plan, completed, label, now, path_id))
            row = cur.fetchone()
            if not row:
                return {"error": f"Lernpfad {path_id} nicht gefunden"}
            new_id = row["id"]
        else:
            # Insert
            cur.execute("""
                INSERT INTO saved_learning_paths
                    (session_id, cert_id, cert_name, plan_module_codes, completed_module_codes, label)
                VALUES (%s, %s, %s, %s, %s, %s)
                RETURNING id
            """, (session_id, cert_id, cert_name, plan, completed, label))
            new_id = cur.fetchone()["id"]

    return {
        "id": new_id,
        "session_id": session_id,
        "cert_id": cert_id,
        "cert_name": cert_name or "",
        "plan_module_codes": plan,
        "completed_module_codes": completed,
        "label": label or "",
    }


def get_saved_learning_paths(session_id: str = "") -> list:
    """Listet gespeicherte Lernpfade auf."""
    _ensure_table()
    from db_manager import get_db_cursor
    with get_db_cursor() as cur:
        if session_id:
            cur.execute("""
                SELECT id, session_id, cert_id, cert_name,
                       plan_module_codes, completed_module_codes, label,
                       created_at, updated_at
                FROM saved_learning_paths
                WHERE session_id = %s
                ORDER BY updated_at DESC
            """, (session_id,))
        else:
            cur.execute("""
                SELECT id, session_id, cert_id, cert_name,
                       plan_module_codes, completed_module_codes, label,
                       created_at, updated_at
                FROM saved_learning_paths
                ORDER BY updated_at DESC
                LIMIT 50
            """)

        rows = cur.fetchall()
        return [
            {
                "id": r["id"], "session_id": r["session_id"], "cert_id": r["cert_id"], "cert_name": r["cert_name"],
                "plan_module_codes": list(r["plan_module_codes"]) if r["plan_module_codes"] else [],
                "completed_module_codes": list(r["completed_module_codes"]) if r["completed_module_codes"] else [],
                "label": r["label"] or "",
                "created_at": r["created_at"].isoformat() if r["created_at"] else "",
                "updated_at": r["updated_at"].isoformat() if r["updated_at"] else "",
            }
            for r in rows
        ]


def delete_learning_path(path_id: int) -> dict:
    """Löscht einen gespeicherten Lernpfad."""
    _ensure_table()
    from db_manager import get_db_cursor
    with get_db_cursor() as cur:
        cur.execute("DELETE FROM saved_learning_paths WHERE id = %s", (path_id,))
        if cur.rowcount == 0:
            return {"error": f"Lernpfad {path_id} nicht gefunden"}
    return {"status": "deleted", "id": path_id}
