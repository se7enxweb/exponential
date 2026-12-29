#!/usr/bin/env python3
"""
fixup_ndjson.py — post-process NDJSON files before MongoDB import.

What this does:
  1. Omits a field that is null (JSON null, or the text NULL in an integer field). mysql2ndjson.py writes no field for
     a null, so the text "NULL" in any other field is what somebody typed and stays
  2. Casts known integer fields to int (handles string numbers from MySQL tab-export); a text column of the same
     name stays a text (TEXT_FIELDS), and so does a text that is not an integer ("1.10", "007")

Usage:
    python3 fixup_ndjson.py [indir] [outdir]

Defaults:  indir=./json_export   outdir=./json_fixed
"""
import json, os, re, sys

INT_FIELDS = {
    'id', 'contentobject_id', 'contentclass_id', 'node_id', 'parent_node_id',
    'main_node_id', 'owner_id', 'version', 'status', 'language_mask',
    'language_id', 'published', 'modified', 'created', 'section_id',
    'current_version', 'creator_id', 'modifier_id', 'depth', 'sort_field',
    'sort_order', 'priority', 'is_hidden', 'is_invisible',
    'content_version', 'contentclassattribute_id',
    'role_id', 'policy_id', 'group_id', 'remote_id_hash',
}

# Text columns of the kernel that have the name of an integer field: the version "1.10" of a package is not the number 1
TEXT_FIELDS = {
    'expaudit_event': {'id'},
    'exp_encryption_key': {'status'},
    'exp_migration': {'version'},
    'ezpackage': {'version'},
    'ezprest_authcode': {'id'},
    'ezprest_token': {'id'},
    'ezprest_token_rotated': {'id'},
}

INTEGER = re.compile(r'-?(0|[1-9][0-9]*)')

def fixup(doc, table=''):
    out = {}
    texts = TEXT_FIELDS.get(table, ())
    for k, v in doc.items():
        integer = k in INT_FIELDS and k not in texts
        if v is None or (integer and v == 'NULL'):
            continue
        if integer and isinstance(v, str) and INTEGER.fullmatch(v):
            v = int(v)
        out[k] = v
    return out

def process(inpath, outpath):
    count = 0
    table = os.path.basename(inpath)[:-len('.ndjson')]
    with open(inpath) as fin, open(outpath, 'w') as fout:
        for line in fin:
            line = line.strip()
            if not line:
                continue
            doc = fixup(json.loads(line), table)
            fout.write(json.dumps(doc) + '\n')
            count += 1
    return count

def main():
    indir  = sys.argv[1] if len(sys.argv) > 1 else './json_export'
    outdir = sys.argv[2] if len(sys.argv) > 2 else './json_fixed'
    os.makedirs(outdir, exist_ok=True)

    for fname in sorted(os.listdir(indir)):
        if fname.endswith('.ndjson'):
            n = process(os.path.join(indir, fname), os.path.join(outdir, fname))
            print(f"  {fname}: {n} docs")

if __name__ == '__main__':
    main()
