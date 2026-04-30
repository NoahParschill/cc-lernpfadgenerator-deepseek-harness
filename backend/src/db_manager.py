import os
from contextlib import contextmanager
from psycopg_pool import ConnectionPool
from dotenv import load_dotenv

# Lädt lokale .env Variablen, falls wir nicht in Docker sind
load_dotenv()

# Hole die URL aus der Umgebung (gesetzt von Docker Compose oder der .env Datei)
# Fallback ist localhost für lokale Entwicklung ohne Docker-Backend
DATABASE_URL = os.getenv("DATABASE_URL", "postgresql://sdg_user:sdg_password@localhost:5432/sdg_campus")

# Der Pool hält mehrere Verbindungen offen, was viel schneller ist als ständiges Neu-Verbinden
pool = ConnectionPool(
    conninfo=DATABASE_URL,
    min_size=1,
    max_size=10
)

@contextmanager
def get_db_connection():
    """
    Gibt eine Datenbankverbindung aus dem Pool zurück.
    Nutzung:
        with get_db_connection() as conn:
            conn.execute("SELECT * FROM modules")
    """
    with pool.connection() as conn:
        yield conn

@contextmanager
def get_db_cursor():
    """
    Gibt direkt einen Cursor (mit Dict-Zugriff) zurück.
    Nutzung:
        with get_db_cursor() as cur:
            cur.execute("SELECT * FROM modules")
            results = cur.fetchall()
    """
    with pool.connection() as conn:
        # Wir geben Dictionaries statt reinen Tuples zurück (z.B. row['module_name'])
        from psycopg.rows import dict_row
        with conn.cursor(row_factory=dict_row) as cur:
            yield cur