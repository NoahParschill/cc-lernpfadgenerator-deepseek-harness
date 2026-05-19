import os
import time
import logging
from contextlib import contextmanager
from psycopg_pool import ConnectionPool
from psycopg.errors import OperationalError, InterfaceError
from dotenv import load_dotenv

logger = logging.getLogger(__name__)

# Lädt lokale .env Variablen, falls wir nicht in Docker sind
load_dotenv()

# Database configuration from environment
DATABASE_URL = os.getenv("DATABASE_URL")
if not DATABASE_URL:
    raise RuntimeError("DATABASE_URL environment variable is required")

POOL_MIN_SIZE = int(os.getenv("DB_POOL_MIN_SIZE", "1"))
POOL_MAX_SIZE = int(os.getenv("DB_POOL_MAX_SIZE", "10"))
DB_CONNECT_TIMEOUT = int(os.getenv("DB_CONNECT_TIMEOUT", "5"))
DB_CONNECTION_RETRIES = int(os.getenv("DB_CONNECTION_RETRIES", "3"))

# Initialize pool with retry logic for Docker startup ordering
def _create_pool():
    last_error = None
    for attempt in range(1, DB_CONNECTION_RETRIES + 1):
        try:
            pool = ConnectionPool(
                conninfo=DATABASE_URL,
                min_size=POOL_MIN_SIZE,
                max_size=POOL_MAX_SIZE,
                kwargs={
                    "connect_timeout": DB_CONNECT_TIMEOUT,
                    "application_name": "sdg_campus_api"
                }
            )
            # Validate the pool works
            with pool.connection() as conn:
                with conn.cursor() as cur:
                    cur.execute("SELECT 1")
            logger.info(f"Connection pool created (min={POOL_MIN_SIZE}, max={POOL_MAX_SIZE})")
            return pool
        except (OperationalError, InterfaceError) as e:
            last_error = e
            logger.warning(f"DB connection attempt {attempt}/{DB_CONNECTION_RETRIES} failed: {e}")
            if attempt < DB_CONNECTION_RETRIES:
                time.sleep(2 ** attempt)  # Exponential backoff: 2s, 4s, 8s
    raise RuntimeError(f"Failed to create connection pool after {DB_CONNECTION_RETRIES} attempts: {last_error}")

pool = _create_pool()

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
        from psycopg.rows import dict_row
        with conn.cursor(row_factory=dict_row) as cur:
            yield cur