from db_manager import get_db_cursor
with get_db_cursor() as cur:
    cur.execute("SELECT column_name, data_type FROM information_schema.columns WHERE table_name='modules'")
    for r in cur.fetchall():
        print(r['column_name'], r['data_type'])
