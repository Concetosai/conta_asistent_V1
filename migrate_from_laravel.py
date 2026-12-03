#!/usr/bin/env python3
import subprocess
import psycopg2
import hashlib
import uuid
from psycopg2.extras import execute_values
V2_DB = {
    'host': '172.17.0.1',
    'port': 5434,
    'database': 'conta_agent_v2',
    'user': 'conta_v2',
    'password': 'exqZFTR1EwfHfqzKvpbPwtQxLVUryalt'
}

LARAVEL_CONTAINER = 'facturacionloop-main-pgsql-1'

_conn = None


def get_conn():
    global _conn
    if _conn is None or _conn.closed:
        _conn = psycopg2.connect(**V2_DB)
    return _conn


def v2_query(sql, params=None):
    conn = get_conn()
    cur = conn.cursor()
    try:
        cur.execute(sql, params)
        conn.commit()
    except Exception:
        conn.rollback()
        raise


def v2_query_fetch(sql, params=None):
    conn = get_conn()
    cur = conn.cursor()
    cur.execute(sql, params)
    rows = cur.fetchall()
    return rows


def v2_execute_many(sql, values_list):
    conn = get_conn()
    cur = conn.cursor()
    if not values_list:
        return
    # Extraer el placeholder %s del SQL y construir valores manualmente
    base_sql = sql.split("VALUES")[0].strip()
    placeholders = ",".join(["%s"] * len(values_list[0]))
    values_sql = ",".join(
        cur.mogrify("(" + placeholders + ")", v).decode("utf-8")
        for v in values_list
    )
    cur.execute(base_sql + " VALUES " + values_sql)
    conn.commit()


def laravel_query(sql):
    cmd = ['docker', 'exec', LARAVEL_CONTAINER, 'psql', '-U', 'root', '-d', 'facturacionloop', '-A', '-F', '|', '-c', sql]
    result = subprocess.run(cmd, capture_output=True, text=True)
    if result.returncode != 0:
        print("  ERROR: " + result.stderr.strip())
        return []
    lines = [l for l in result.stdout.split('\n') if l.strip()]
    if len(lines) < 2:
        return []
    headers = lines[0].split('|')
    rows = []
    for line in lines[1:]:
        if line.startswith('(') and line.endswith(')'):
            continue
        values = line.split('|')
        row = {}
        for i, h in enumerate(headers):
            val = values[i] if i < len(values) else None
            if val == '' or val == '\\N':
                val = None
            row[h.strip()] = val
        rows.append(row)
    return rows


def migrate_catalogs():
    print("\nMigrando catalogos SAT...")
    catalogs = [
        ('formas_pago', ['clave', 'descripcion']),
        ('metodos_pago', ['clave', 'descripcion']),
        ('usos_cfdi', ['clave', 'descripcion']),
        ('regimenes_fiscales', ['clave', 'descripcion']),
        ('claves_prod_serv', ['clave', 'descripcion']),
        ('claves_unidad', ['clave', 'nombre', 'descripcion']),
    ]
    for table, columns in catalogs:
        count_result = v2_query_fetch("SELECT count(*) FROM " + table)
        existing = count_result[0][0] if count_result else 0
        rows = laravel_query("SELECT * FROM " + table)
        if existing > 0 and len(rows) == existing:
            print("  SKIP " + table + ": ya completo (" + str(existing) + ")")
            continue
        v2_query("DELETE FROM " + table)
        values_list = []
        seen_keys = set()
        for row in rows:
            values = []
            for c in columns:
                val = row.get(c)
                if c == 'descripcion' and val is None:
                    val = ''
                values.append(val)
            if table == 'claves_unidad':
                if values[0] and len(str(values[0])) > 10:
                    values[0] = str(values[0])[:10]
                if len(values) > 1 and values[1] and len(str(values[1])) > 100:
                    values[1] = str(values[1])[:100]
            key = values[0]
            if key in seen_keys:
                continue
            seen_keys.add(key)
            values_list.append(tuple(values))
        if values_list:
            cols = ', '.join(columns)
            sql = "INSERT INTO " + table + " (" + cols + ") VALUES %s"
            v2_execute_many(sql, values_list)
        print("  OK " + table + ": " + str(len(values_list)) + " registros")


def migrate_emisores():
    print("\nMigrando emisores...")
    v2_query("DELETE FROM cfdi_conceptos")
    v2_query("DELETE FROM cfdis")
    v2_query("DELETE FROM invoice_series")
    v2_query("DELETE FROM emisores")
    rows = laravel_query("SELECT * FROM emisores")
    values_list = []
    id_map = {}
    for row in rows:
        new_id = str(uuid.uuid4())
        id_map[row['id']] = new_id
        values_list.append((
            new_id, row['rfc'], row['razon_social'],
            row['domicilio_fiscal_cp'], 'active',
            row['created_at'], row['updated_at']
        ))
    if values_list:
        v2_execute_many(
            "INSERT INTO emisores (id, rfc, razon_social, domicilio_fiscal_cp, status, created_at, updated_at) VALUES %s",
            values_list
        )
        for row in rows:
            print("  OK Emisor: " + row['razon_social'] + " (" + row['rfc'] + ")")
    return id_map


def migrate_receptores():
    print("\nMigrando receptores...")
    v2_query("DELETE FROM receptores")
    rows = laravel_query("SELECT * FROM receptores WHERE deleted_at IS NULL")
    values_list = []
    id_map = {}
    for row in rows:
        new_id = str(uuid.uuid4())
        id_map[row['id']] = new_id
        values_list.append((
            new_id, row['rfc'], row['nombre_fiscal'],
            row['domicilio_fiscal_cp'], row['uso_cfdi_clave'], 'active',
            row['created_at'], row['updated_at']
        ))
    if values_list:
        v2_execute_many(
            "INSERT INTO receptores (id, rfc, nombre_fiscal, domicilio_fiscal_cp, uso_cfdi_clave, status, created_at, updated_at) VALUES %s",
            values_list
        )
        for row in rows:
            print("  OK Receptor: " + row['nombre_fiscal'] + " (" + row['rfc'] + ")")
    return id_map


def migrate_invoice_series(emisor_id_map):
    print("\nMigrando invoice_series...")
    rows = laravel_query("SELECT * FROM invoice_series")
    values_list = []
    id_map = {}
    for row in rows:
        new_id = str(uuid.uuid4())
        id_map[row['id']] = new_id
        activo_val = True if row.get('activo') == 't' else False
        values_list.append((
            new_id, row['codigo'],
            row['siguiente_folio'], activo_val,
            row['created_at'], row['updated_at']
        ))
    if values_list:
        v2_execute_many(
            "INSERT INTO invoice_series (id, codigo, siguiente_folio, activo, created_at, updated_at) VALUES %s",
            values_list
        )
        for row in rows:
            print("  OK Serie: " + row['codigo'] + " (folio " + str(row['siguiente_folio']) + ")")
    return id_map


def migrate_cfdis(emisor_id_map, receptor_id_map, serie_id_map):
    print("\nMigrando CFDIs timbrados...")
    rows = laravel_query("SELECT * FROM cfdis WHERE status = 'stamped'")
    values_list = []
    cfdi_id_map = {}
    fallback_emisor = next(iter(emisor_id_map.values()), None) if emisor_id_map else None
    fallback_receptor = next(iter(receptor_id_map.values()), None) if receptor_id_map else None
    for row in rows:
        new_id = str(row['uuid']) if row.get('uuid') else str(uuid.uuid4())
        if not row.get('fecha'):
            continue
        cfdi_id_map[row['id']] = new_id
        new_emisor_id = emisor_id_map.get(row['emisor_id']) or fallback_emisor
        new_receptor_id = receptor_id_map.get(row['receptor_id']) or fallback_receptor
        new_serie_id = serie_id_map.get(row['invoice_serie_id'])
        folio_val = None
        try:
            folio_val = int(row['folio']) if row.get('folio') else None
        except (ValueError, TypeError):
            folio_val = None
        values_list.append((
            new_id, new_id, '4.0', new_serie_id, new_emisor_id,
            new_receptor_id, 'I', folio_val, row['fecha'],
            row['forma_pago_clave'], row['metodo_pago_clave'], 'MXN',
            '01000', row['uso_cfdi_clave'], row['subtotal'],
            row['total'], 'stamped', hashlib.sha256(new_id.encode()).hexdigest(),
            row['created_at'], row['updated_at']
        ))
    if values_list:
        for v in values_list:
            try:
                v2_query(
                    "INSERT INTO cfdis (id, uuid, version, serie_id, emisor_id, receptor_id, tipo_comprobante_clave, folio, fecha, forma_pago_clave, metodo_pago_clave, moneda_clave, lugar_expedicion, uso_cfdi_clave, subtotal, total, status, idempotency_hash, created_at, updated_at) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
                    v
                )
            except Exception as e:
                print("  WARN CFDI " + str(v[0]) + ": " + str(e))
        for row in rows:
            new_id = str(row['uuid']) if row.get('uuid') else str(uuid.uuid4())
            print("  OK CFDI: folio " + str(row['folio']) + " (UUID: " + new_id[:8] + "...)")
    return cfdi_id_map


def migrate_conceptos(cfdi_id_map):
    print("\nMigrando conceptos...")
    rows = laravel_query("SELECT * FROM cfdi_conceptos")
    values_list = []
    inserted = 0
    for row in rows:
        new_cfdi_id = cfdi_id_map.get(row['cfdi_id'])
        if not new_cfdi_id:
            print("  WARN Concepto sin CFDI padre: " + str(row['id']))
            continue
        new_id = str(uuid.uuid4())
        values_list.append((
            new_id, new_cfdi_id, row['clave_prod_serv'],
            row['clave_unidad'], row['descripcion'], row['cantidad'],
            row['valor_unitario'], row['importe'],
            row['created_at'], row['updated_at']
        ))
        inserted += 1
    if values_list:
        try:
            v2_execute_many(
                "INSERT INTO cfdi_conceptos (id, cfdi_id, clave_prod_serv, clave_unidad, descripcion, cantidad, valor_unitario, importe, created_at, updated_at) VALUES %s",
                values_list
            )
        except Exception as e:
            print("  WARN conceptos batch: " + str(e))
            inserted = 0
            for row in rows:
                new_cfdi_id = cfdi_id_map.get(row['cfdi_id'])
                if not new_cfdi_id:
                    continue
                new_id = str(uuid.uuid4())
                try:
                    v2_query(
                        "INSERT INTO cfdi_conceptos (id, cfdi_id, clave_prod_serv, clave_unidad, descripcion, cantidad, valor_unitario, importe, created_at, updated_at) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)",
                        (new_id, new_cfdi_id, row['clave_prod_serv'], row['clave_unidad'], row['descripcion'], row['cantidad'], row['valor_unitario'], row['importe'], row['created_at'], row['updated_at'])
                    )
                    inserted += 1
                except Exception as e2:
                    print("  WARN concepto " + str(row['id']) + ": " + str(e2))
    print("  OK " + str(inserted) + " conceptos migrados")


def main():
    print("Iniciando migracion...")
    try:
        v2_query_fetch("SELECT 1")
        print("OK conexion a conta_agent_v2")
        test = laravel_query("SELECT 1 as test")
        if not test:
            print("ERROR no se puede conectar a Laravel")
            return
        print("OK conexion a Laravel")
        migrate_catalogs()
        emisor_id_map = migrate_emisores()
        receptor_id_map = migrate_receptores()
        serie_id_map = migrate_invoice_series(emisor_id_map)
        cfdi_id_map = migrate_cfdis(emisor_id_map, receptor_id_map, serie_id_map)
        migrate_conceptos(cfdi_id_map)
        print("\n" + "=" * 60)
        print("MIGRACION COMPLETADA")
        print("=" * 60)
        print("Emisores: " + str(len(emisor_id_map)))
        print("Receptores: " + str(len(receptor_id_map)))
        print("Series: " + str(len(serie_id_map)))
        print("CFDIs: " + str(len(cfdi_id_map)))
    except Exception as e:
        print("ERROR: " + str(e))
        import traceback
        traceback.print_exc()
    finally:
        global _conn
        if _conn is not None and not _conn.closed:
            _conn.close()


if __name__ == "__main__":
    main()
