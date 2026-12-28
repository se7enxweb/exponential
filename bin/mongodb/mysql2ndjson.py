#!/usr/bin/env python3
"""
mysql2ndjson.py — export all Exponential tables from MySQL/MariaDB to NDJSON files.

Usage:
    MYSQL_PASSWORD=... python3 mysql2ndjson.py --host localhost --user root --db exp --outdir ./json_export
    (--password also works, but shows the password in the process list)

Install dependency:
    pip install mysql-connector-python
"""
import argparse, datetime, decimal, json, os

def document_id(row, key):
    """The _id of a row: its primary key, so that a second import replaces the row and no other.

    A key of one number is that number, a key of several columns is their values joined with "-". The id alone is not
    the key of ezcontentobject_attribute, ezcontentclass (id and version) or ezurlalias_ml (parent and text_md5): with
    it, import_all.sh kept one version of a field and one language of an address.
    """
    if not key or any(row.get(column) is None for column in key):
        return None
    if len(key) == 1:
        value = row[key[0]]
        return value if isinstance(value, int) else str(value)
    return '-'.join(str(row[column]) for column in key)

def primary_key(cur, table):
    cur.execute(f"SHOW KEYS FROM `{table}` WHERE Key_name = 'PRIMARY'")
    names = [d[0] for d in cur.description]
    rows = [dict(zip(names, row)) for row in cur]
    return [row['Column_name'] for row in sorted(rows, key=lambda row: int(row['Seq_in_index']))]

def cast_row(row, key):
    doc = {}
    for k, v in row.items():
        if isinstance(v, (bytes, bytearray)):
            v = v.decode('utf-8', errors='replace')
        elif isinstance(v, decimal.Decimal):
            v = float(v)   # as the driver stores a decimal column (prices, currency rates)
        elif isinstance(v, (datetime.date, datetime.timedelta)):
            v = str(v)     # date columns of extensions
        elif v is None:
            continue   # omit null fields — keeps documents lean
        doc[k] = v
    _id = document_id(doc, key)
    if _id is not None:
        doc['_id'] = _id
    return doc

def export_table(cur, table, key, outdir):
    cur.execute(f"SELECT * FROM `{table}`")
    cols = [d[0] for d in cur.description]
    path = os.path.join(outdir, f"{table}.ndjson")
    count = 0
    with open(path, 'w') as f:
        for row_tuple in cur:
            row = dict(zip(cols, row_tuple))
            doc = cast_row(row, key)
            f.write(json.dumps(doc) + '\n')
            count += 1
    print(f"  {table}: {count} rows → {path}")

def main():
    import mysql.connector   # here, so that the functions above can be tested without it

    ap = argparse.ArgumentParser(description='Export MySQL/MariaDB Exponential tables to NDJSON')
    ap.add_argument('--host', default='localhost')
    ap.add_argument('--port', type=int, default=3306)
    ap.add_argument('--user', required=True)
    # the password: --password, else the environment variable MYSQL_PASSWORD (preferred: not in the process list)
    ap.add_argument('--password', default=None)
    ap.add_argument('--db', required=True)
    ap.add_argument('--outdir', default='./json_export')
    ap.add_argument('--tables', nargs='*', help='Specific tables (default: all)')
    args = ap.parse_args()
    if args.password is None:
        args.password = os.environ.get('MYSQL_PASSWORD')
    if not args.password:
        ap.error('no password: set MYSQL_PASSWORD in the environment (or pass --password)')

    os.makedirs(args.outdir, exist_ok=True)
    conn = mysql.connector.connect(
        host=args.host, port=args.port, user=args.user, password=args.password,
        database=args.db, charset='utf8mb4'
    )
    cur = conn.cursor(dictionary=False)

    if args.tables:
        tables = args.tables
    else:
        cur.execute("SHOW TABLES")
        tables = [r[0] for r in cur]

    for table in tables:
        export_table(cur, table, primary_key(cur, table), args.outdir)

    cur.close()
    conn.close()

if __name__ == '__main__':
    main()
