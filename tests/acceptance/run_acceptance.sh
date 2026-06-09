#!/usr/bin/env bash
# Smoke acceptance (mode mock, tanpa DB). Membuktikan guardrail server-side.
set -u
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PORT=8123
PASS=0; FAIL=0
chk(){ if [ "$2" = "$3" ]; then echo "  PASS $1 ($2)"; PASS=$((PASS+1)); else echo "  FAIL $1 (got [$2], want [$3])"; FAIL=$((FAIL+1)); fi; }

php -d display_errors=1 -d error_reporting=E_ALL -S 127.0.0.1:$PORT -t "$ROOT/public" >/tmp/dbx_acc.log 2>&1 & SRV=$!
sleep 1.5
B="http://127.0.0.1:$PORT"
J="$(mktemp)"
AUDIT="$ROOT/storage/audit/audit.jsonl"
rm -f "$AUDIT"

noerr(){ if echo "$2" | grep -qiE "Warning:|Notice:|Deprecated:|Fatal error|Parse error"; then echo "  FAIL $1 (PHP error/notice terdeteksi)"; FAIL=$((FAIL+1)); else echo "  PASS $1 (tanpa Warning/Notice/Fatal)"; PASS=$((PASS+1)); fi; }
code(){ curl -s -b "$J" -o /dev/null -w "%{http_code}" "$@"; }

echo "[4A] Render mock - tanpa PHP error/notice"
P_BR=$(curl -s -c "$J" "$B/?db=rspad23&table=pasien&tab=browse")
noerr "Browse no-error" "$P_BR"
P_CA=$(curl -s -b "$J" "$B/?db=rspad23&table=transaksi&tab=cari")
noerr "Cari no-error" "$P_CA"

echo "[T6/T7] Browse pasien"
chk "T6 password_portal absent" "$(echo "$P_BR" | grep -c password_portal)" "0"
chk "T7 alamat masked"          "$([ "$(echo "$P_BR" | grep -c '••••••')" -ge 1 ] && echo ok || echo no)" "ok"
chk "id NIK visible"            "$(echo "$P_BR" | grep -c 3273010101900001)" "1"

echo "[P2] Filter ke kolom blocked -> 422"
chk "browse filter password_portal 422" "$(code "$B/?db=rspad23&table=pasien&tab=browse&cond_col%5B%5D=password_portal&cond_op%5B%5D=%3D&cond_val%5B%5D=x")" "422"
chk "browse filter token_sync 422"      "$(code "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=token_sync&cond_op%5B%5D=%3D&cond_val%5B%5D=x")" "422"

echo "[P5] Big table + LIKE wildcard"
chk "big %agus% ditolak 422" "$(code "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=nama_pasien&cond_op%5B%5D=LIKE&cond_val%5B%5D=%25agus%25")" "422"
chk "big agus% diterima 200" "$(code "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=nama_pasien&cond_op%5B%5D=LIKE&cond_val%5B%5D=agus%25")" "200"

echo "[#1] Operator invalid TIDAK silent-ignore -> 422"
chk "browse op invalid (RAW) 422" "$(code "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=NIK&cond_op%5B%5D=RAW&cond_val%5B%5D=1")" "422"

echo "[#2] Dropdown Search tidak menampilkan kolom blocked"
SEARCH_PASIEN=$(curl -s -b "$J" "$B/?db=rspad23&table=pasien&tab=cari")
SEARCH_TRX=$(curl -s -b "$J" "$B/?db=rspad23&table=transaksi&tab=cari")
chk "search pasien tanpa <option>password_portal" "$(echo "$SEARCH_PASIEN" | grep -cE '<option>password_portal')" "0"
chk "search transaksi tanpa <option>token_sync"    "$(echo "$SEARCH_TRX"    | grep -cE '<option>token_sync')" "0"

echo "[T11/T12] Export guardrail (transaksi)"
PG=$(curl -s -b "$J" "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=status&cond_op%5B%5D=%3D&cond_val%5B%5D=open")
CSRF=$(echo "$PG" | grep -oE 'name="csrf" value="[a-f0-9]+"' | head -1 | sed -E 's/.*value="([a-f0-9]+)".*/\1/')
chk "export OK 200" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=audit sampling" --data-urlencode "cond_col[]=status" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=open")" "200"
chk "export reason kosong 422" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=" --data-urlencode "cond_col[]=status" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=open")" "422"
chk "export CSRF salah 400" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=WRONG" --data-urlencode rows=100 --data-urlencode "reason=x")" "400"
chk "export big tanpa filter 422" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF" --data-urlencode rows=1000 --data-urlencode "reason=x")" "422"
chk "export op invalid (RAW) 422" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=x" --data-urlencode "cond_col[]=NIK" --data-urlencode "cond_op[]=RAW" --data-urlencode "cond_val[]=1")" "422"

echo "[#3] Tabel kecil boleh export tanpa filter; tabel besar wajib filter"
chk "export SMALL tanpa filter 200" "$(code "$B/?action=export&db=rspad23&table=pasien" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=export tabel kecil")" "200"
chk "export BIG dgn filter valid 200" "$(code "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF" --data-urlencode rows=500 --data-urlencode "reason=audit" --data-urlencode "cond_col[]=status" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=open")" "200"
chk "export SMALL tanpa reason tetap 422" "$(code "$B/?action=export&db=rspad23&table=pasien" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=")" "422"

echo "[P2] Export kondisi kolom blocked -> 422"
chk "export blocked col 422" "$(code "$B/?action=export&db=rspad23&table=pasien" --data-urlencode "csrf=$CSRF" --data-urlencode rows=100 --data-urlencode "reason=coba" --data-urlencode "cond_col[]=password_portal" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=x")" "422"

echo "[P4] Audit tidak menyimpan NIK mentah"
curl -s -b "$J" -o /dev/null "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=NIK&cond_op%5B%5D=%3D&cond_val%5B%5D=3273010101900001"
RAW_NIK=$(grep -F -c '3273010101900001' "$AUDIT" 2>/dev/null); RAW_NIK=${RAW_NIK:-0}
chk "NIK penuh tidak di audit" "$RAW_NIK" "0"
chk "audit NIK termask 3273***" "$(grep -q '3273\*\*\*' "$AUDIT" 2>/dev/null && echo ok || echo no)" "ok"

echo "[P7] Audit fail-closed: audit gagal tulis -> 503, tanpa CSV, tanpa warning"
PG2=$(curl -s -b "$J" "$B/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=status&cond_op%5B%5D=%3D&cond_val%5B%5D=open")
CSRF2=$(echo "$PG2" | grep -oE 'name="csrf" value="[a-f0-9]+"' | head -1 | sed -E 's/.*value="([a-f0-9]+)".*/\1/')
rm -rf "$AUDIT"; mkdir -p "$AUDIT"   # sabotase: path audit jadi direktori -> file_put_contents gagal
FC=$(curl -s -b "$J" -o /tmp/dbx_fc_body -w "%{http_code}" "$B/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRF2" --data-urlencode rows=100 --data-urlencode "reason=audit" --data-urlencode "cond_col[]=status" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=open")
chk "fail-closed HTTP 503" "$FC" "503"
chk "fail-closed tanpa CSV" "$(grep -c 'RegID,NoReg' /tmp/dbx_fc_body 2>/dev/null | head -1)" "0"
chk "fail-closed tanpa warning bocor" "$(grep -ciE 'Warning:|Notice:|Fatal error|Deprecated:' /tmp/dbx_fc_body 2>/dev/null | head -1)" "0"
rmdir "$AUDIT" 2>/dev/null; rm -f /tmp/dbx_fc_body

echo "[#4] Driver audit non-file (mysqli) -> write() throw (bukan no-op)"
DRV=$(php -r '
require "'"$ROOT"'/src/Support/H.php"; require "'"$ROOT"'/src/Audit/AuditLogger.php";
$a = new App\Audit\AuditLogger(["driver"=>"mysqli","file"=>"/tmp/x.jsonl"]);
try { $a->exportAttempt(["username"=>"x"],[]); echo "NOTHROW"; }
catch (\Throwable $e) { echo "THROW"; }
')
chk "audit driver mysqli fail-closed" "$DRV" "THROW"

echo "[#4b] Defense-in-depth: layer bawah throw pada operator invalid"
SB=$(php -r '
require "'"$ROOT"'/src/Query/OperatorAllowlist.php"; require "'"$ROOT"'/src/Query/IdentifierWhitelist.php"; require "'"$ROOT"'/src/Query/SelectBuilder.php";
$b = new App\Query\SelectBuilder();
try { $b->build("rspad23","pasien",["NIK"],[["col"=>"NIK","op"=>"RAW","val"=>"1"]],10); echo "NOTHROW"; }
catch (\InvalidArgumentException $e){ echo "THROW"; } catch (\Throwable $e){ echo "OTHER"; }
')
chk "SelectBuilder op invalid -> throw" "$SB" "THROW"
MD=$(php -r '
require "'"$ROOT"'/src/Query/OperatorAllowlist.php"; require "'"$ROOT"'/src/Datasource/DataSource.php"; require "'"$ROOT"'/src/Datasource/MockDataSource.php";
$schema = require "'"$ROOT"'/data/dummy/schema.php"; $wl = require "'"$ROOT"'/config/whitelist.php";
$m = new App\Datasource\MockDataSource($schema,$wl);
try { $m->browseColumns("rspad23","pasien",["NIK"],[["col"=>"NIK","op"=>"RAW","val"=>"1"]],10); echo "NOTHROW"; }
catch (\InvalidArgumentException $e){ echo "THROW"; } catch (\Throwable $e){ echo "OTHER"; }
')
chk "MockDataSource op invalid -> throw" "$MD" "THROW"

echo "[ENV] Banner environment & audit site fields (dummy)"
PG_HOME=$(curl -s -b "$J" "$B/?db=rspad23&table=pasien&tab=browse")
chk "banner dummy tampil"        "$(echo "$PG_HOME" | grep -qE 'env-dummy' && echo ok || echo no)" "ok"
chk "banner site_name tampil"    "$(echo "$PG_HOME" | grep -qE 'RSPAD HIS Bermis|RSPAD Gatot Soebroto' && echo ok || echo no)" "ok"
# audit memuat site_code/environment_type/connection_label
curl -s -b "$J" -o /dev/null "$B/?db=rspad23&table=pasien&tab=struktur"
chk "audit punya site_code"        "$(grep -q 'RSPAD_BERMIS' "$AUDIT" 2>/dev/null && echo ok || echo no)" "ok"
chk "audit punya environment_type" "$(grep -q '"environment_type":"dummy"' "$AUDIT" 2>/dev/null && echo ok || echo no)" "ok"
chk "audit punya connection_label" "$(grep -q 'connection_label' "$AUDIT" 2>/dev/null && echo ok || echo no)" "ok"

kill $SRV 2>/dev/null; rm -f "$J"

echo "[ENV-OPERATIONAL] Policy lebih ketat (mock data, TANPA koneksi nyata; env=operational)"
PORT2=8124
DBX_ENV_TYPE=operational php -d display_errors=1 -S 127.0.0.1:$PORT2 -t "$ROOT/public" >/tmp/dbx_acc_op.log 2>&1 & SRV2=$!
sleep 1.5
B2="http://127.0.0.1:$PORT2"; J2="$(mktemp)"
codeop(){ curl -s -b "$J2" -o /dev/null -w "%{http_code}" "$@"; }
PGOP=$(curl -s -c "$J2" -b "$J2" "$B2/?db=rspad23&table=transaksi&tab=browse&cond_col%5B%5D=status&cond_op%5B%5D=%3D&cond_val%5B%5D=open")
CSRFOP=$(echo "$PGOP" | grep -oE 'name="csrf" value="[a-f0-9]+"' | head -1 | sed -E 's/.*value="([a-f0-9]+)".*/\1/')
chk "banner OPERATIONAL merah tampil" "$(curl -s -b "$J2" "$B2/?db=rspad23&table=pasien&tab=browse" | grep -qE 'env-oper|LINGKUNGAN OPERASIONAL' && echo ok || echo no)" "ok"
chk "OP small tanpa filter 422" "$(codeop "$B2/?action=export&db=rspad23&table=pasien" --data-urlencode "csrf=$CSRFOP" --data-urlencode rows=100 --data-urlencode "reason=coba")" "422"
chk "OP big tanpa filter 422"   "$(codeop "$B2/?action=export&db=rspad23&table=transaksi" --data-urlencode "csrf=$CSRFOP" --data-urlencode rows=100 --data-urlencode "reason=coba")" "422"
chk "OP dgn filter valid 200"   "$(codeop "$B2/?action=export&db=rspad23&table=pasien" --data-urlencode "csrf=$CSRFOP" --data-urlencode rows=100 --data-urlencode "reason=audit" --data-urlencode "cond_col[]=MEDRECID" --data-urlencode "cond_op[]==" --data-urlencode "cond_val[]=RM-000123")" "200"
kill $SRV2 2>/dev/null; rm -f "$J2"
echo "----"; echo "PASS=$PASS FAIL=$FAIL"
[ $FAIL -eq 0 ] && exit 0 || exit 1
