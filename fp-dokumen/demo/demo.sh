#!/usr/bin/env bash
# Alat bantu demo FP EPL (Kelompok 8): membandingkan sistem LAMA dan BARU.
#   Cara pakai: buka PowerShell di folder FP EPL\demo, lalu ketik  .\demo <perintah>
#   (dari Git Bash: bash demo.sh <perintah>)
#
# LAMA = folder freescout     (FreeScout 1.8.240 + Tugas 3)  buka http://127.0.0.1:8000
# BARU = folder freescout-fp  (FreeScout 1.8.254 + fitur FP) buka http://127.0.0.1:8001
# Login di keduanya: admin@demo.test / demo12345  (akun demo)
#
# SEBELUM DEMO
#   siap            WAJIB sebelum demo: cek MySQL, lalu isi data demo yang sama di kedua sistem
#   seed            isi ulang data demo saja
#   sebelum         nyalakan sistem LAMA di :8000 (jangan tutup terminalnya)
#   sesudah         nyalakan sistem BARU di :8001 (di terminal lain)
#
# DEMO LUAR (yang dilihat pengguna)
#   kirim           kirim 1 email yang sama ke kedua sistem, lalu lihat bedanya
#                   bisa pakai kalimat sendiri: .\demo kirim "Judul" "Isi email"
#   sla             daftar tiket yang sudah/hampir lewat batas waktu balas (simulasi)
#
# DEMO DALAM (kode dan test)
#   versi           versi FreeScout di kedua sistem
#   log             riwayat perubahan kami (dibaca dari bawah)
#   merge           bagian kode yang bentrok saat menggabungkan versi baru (tekan q untuk keluar)
#   golden          cek: hasil sistem kita sama persis dengan FreeScout asli
#   ssrf            celah keamanan: LAMA gagal (127.0.1 lolos), BARU lulus (±40 detik)
#   metrik          angka kerumitan kode (CC) dan ukuran file, lama vs baru
#   unit            test untuk fitur baru
#   semua           semua test (103 test, ±1,5 menit; jangan saat demo)
#   mutan           pasang bug kecil dengan sengaja, test harus GAGAL, lalu bug dicabut lagi
#   evaluasi        seberapa tepat auto-prioritas dan tag: precision, recall, F1 (36 email berlabel)
#   gonogo          syarat sebelum sistem BARU boleh dipakai, hasilnya GO atau NO-GO
#   rollback        latihan rollback: backup DB BARU, pulihkan ke DB sementara, cocokkan isinya
#
# Test memakai database terpisah, jadi data demo di browser tidak ikut terhapus.

set -e
CMD="${1:-}"
HERE="$(cygpath -m "$(cd "$(dirname "$0")" && pwd)")"
BEFORE=C:/Users/DURIAN/freescout
AFTER=C:/Users/DURIAN/freescout-fp
BEFORE_DB=freescout_fp_before
MYSQLADMIN=/c/dgszdrhat/mysql/bin/mysqladmin.exe
export MSYS_NO_PATHCONV=1

judul() { printf '\n\033[1;33m== %s ==\033[0m\n' "$*"; }

cek_mysql() {
  if [ ! -x "$MYSQLADMIN" ]; then
    echo "Jalankan dari Git Bash / PowerShell (.\\demo $CMD), bukan WSL."; exit 1
  fi
  if ! "$MYSQLADMIN" -u root ping >/dev/null 2>&1; then
    echo "MySQL belum menyala. Buka XAMPP Control Panel, klik Start pada MySQL, lalu ulangi."; exit 1
  fi
}

# Sistem SEBELUM memakai DB khusus demo lewat environment, .env lamanya tidak diubah.
# SESSION_COOKIE berbeda supaya login di :8000 dan :8001 tidak saling menimpa.
di_sebelum() { (cd "$BEFORE" && DB_DATABASE=$BEFORE_DB SESSION_COOKIE=fs_before_session "$@"); }
di_sesudah() { (cd "$AFTER" && "$@"); }

seed() {
  judul "Data demo SEBELUM"; di_sebelum php "$HERE/seed_demo.php" "$BEFORE"
  judul "Data demo SESUDAH"; di_sesudah php "$HERE/seed_demo.php" "$AFTER"
}

phpunit_fp() { di_sesudah php vendor/bin/phpunit "$@" || true; }

case "$CMD" in
  siap)
    cek_mysql
    di_sebelum php artisan config:clear >/dev/null
    di_sesudah php artisan config:clear >/dev/null
    di_sebelum php artisan migrate --force >/dev/null
    di_sesudah php artisan migrate --force >/dev/null
    seed
    judul "Siap. Terminal 2: .\\demo sebelum    Terminal 3: .\\demo sesudah"
    ;;
  seed) cek_mysql; seed ;;
  sebelum)
    cek_mysql
    judul "SEBELUM (1.8.240): http://127.0.0.1:8000/login  Ctrl+C untuk berhenti"
    di_sebelum php -S 127.0.0.1:8000 -t public server.php
    ;;
  sesudah)
    cek_mysql
    judul "SESUDAH (1.8.254 + FP): http://127.0.0.1:8001/login  Ctrl+C untuk berhenti"
    di_sesudah php -S 127.0.0.1:8001 -t public server.php
    ;;
  kirim)
    cek_mysql
    S="${2:-Tidak bisa login, mohon segera}"
    B="${3:-Halo, sejak pagi saya tidak bisa login ke akun. Padahal harus bayar tagihan hari ini. Mohon segera dibantu.}"
    judul "Email: \"$S\""
    judul "SEBELUM"; di_sebelum php "$HERE/kirim_email.php" "$BEFORE" "$S" "$B"
    judul "SESUDAH"; di_sesudah php "$HERE/kirim_email.php" "$AFTER" "$S" "$B"
    ;;
  sla)
    cek_mysql
    judul "Pengingat SLA (dry run, tidak mengirim email). Terjadwal tiap 15 menit lewat scheduler."
    di_sesudah php artisan fp:sla-remind --dry-run
    ;;
  ssrf)
    cek_mysql
    judul "SEBELUM: alamat pendek 127.0.1 (= 127.0.0.1, localhost) harusnya diblokir"
    (cd "$BEFORE" && DB_DATABASE=freescout-test DB_USERNAME=freescout-test DB_PASSWORD=freescout-test       php vendor/bin/phpunit --filter Ssrf | grep -E "^127|^-|^\+'|FAILURES|^OK|^Tests:") || true
    judul "SESUDAH: Helper::normalizeIpv4() + kasus baru 127.1, 0x7f.1, 10.1"
    phpunit_fp --filter Ssrf
    ;;
  versi)
    judul "SEBELUM"; di_sebelum sh -c "grep \"'version'\" config/app.php; git --no-pager log --oneline -1"
    judul "SESUDAH"; di_sesudah sh -c "grep \"'version'\" config/app.php; git --no-pager log --oneline -1"
    ;;
  log)
    judul "Commit FP (branch fp-evolusi) di atas Tugas 3 (tugas3-refactoring)"
    di_sesudah git --no-pager log --oneline --first-parent tugas3-refactoring..HEAD
    ;;
  merge)
    judul "FetchEmails.php: Tugas 3 -> FP (merge 1.8.254 + Extract Class)"
    di_sesudah git --no-pager diff --stat tugas3-refactoring HEAD -- app/Console/Commands/FetchEmails.php app/Misc/Fetch
    di_sesudah git diff --color=always tugas3-refactoring HEAD -- app/Console/Commands/FetchEmails.php | less -R
    ;;
  metrik)
    hitung() { # $1 = label, $2 = repo, $3.. = file
      local label="$1" repo="$2"; shift 2
      for f in "$@"; do
        [ -f "$repo/$f" ] || continue
        printf '%-9s %-48s %5s baris %3s method\n' "$label" "$f" "$(wc -l < "$repo/$f")" "$(grep -cE '^\s*(public|protected|private)( static)? function' "$repo/$f")"
      done
    }
    cc() { php "$HERE/cc.php" - processMessage | { read c l; printf '%-34s CC %4s  %4s baris
' "$1" "$c" "$l"; }; }
    judul "FetchEmails::processMessage() - cyclomatic complexity (alat: cc.php)"
    (cd "$BEFORE" && git show pre-refactoring:app/Console/Commands/FetchEmails.php) | cc "1.8.240 asli"
    (cd "$BEFORE" && git show post-refactoring:app/Console/Commands/FetchEmails.php) | cc "Tugas 3 (refactor)"
    (cd "$AFTER" && git show 136d9f07^2:app/Console/Commands/FetchEmails.php) | cc "1.8.254 upstream asli"
    cat "$AFTER/app/Console/Commands/FetchEmails.php" | cc "FP (merge + refactor)"
    judul "Ukuran kode"
    hitung SEBELUM "$BEFORE" app/Console/Commands/FetchEmails.php
    hitung SESUDAH "$AFTER" app/Console/Commands/FetchEmails.php app/Misc/Fetch/MessageIdResolver.php app/Misc/Fetch/BounceDetector.php \
      app/Fp/Triage/TriageService.php app/Fp/Sla/SlaService.php app/Fp/Insights/StatsService.php app/Providers/FpServiceProvider.php
    judul "Jumlah test"
    printf 'SEBELUM %s file test\nSESUDAH %s file test\n' "$(ls "$BEFORE"/tests/*/*Test.php | wc -l)" "$(ls "$AFTER"/tests/*/*Test.php | wc -l)"
    judul "File inti FreeScout yang diubah untuk fitur FP (sisanya lewat hook/event)"
    di_sesudah git --no-pager diff --stat 136d9f07 HEAD -- app resources config routes database public/css | tail -40
    ;;
  golden)
    cek_mysql
    judul "Golden master: perilaku processMessage() = FreeScout 1.8.254 asli"
    phpunit_fp tests/Feature/FetchEmailsCharacterizationTest.php
    ;;
  unit)
    cek_mysql
    judul "Unit + feature test FP"
    phpunit_fp --filter 'TriageServiceTest|SlaServiceTest|AutoTriageFetchTest|MessageIdResolverTest|SsrfProtectionTest|FetchEmailsExtractedMethodsTest'
    ;;
  semua)
    cek_mysql
    judul "Seluruh test suite SESUDAH"
    phpunit_fp
    ;;
  mutan)
    cek_mysql
    F=app/Fp/Sla/SlaService.php
    if ! (cd "$AFTER" && git diff --quiet -- "$F"); then echo "$F sedang diubah, batalkan dulu."; exit 1; fi
    trap '(cd "$AFTER" && git checkout -- "$F"); judul "Mutan dicabut, SlaService.php kembali asli"' EXIT
    sed -i 's/if (\$minutes < 0) {/if ($minutes <= 0) {/' "$AFTER/$F"
    judul "Mutan: tiket yang tepat di batas SLA dianggap sudah lewat"
    (cd "$AFTER" && git --no-pager diff --color=always -U1 -- "$F" 2>/dev/null)
    judul "SlaServiceTest dengan mutan (harusnya GAGAL di nilai batas 480 menit)"
    (cd "$AFTER" && php vendor/bin/phpunit tests/Unit/SlaServiceTest.php | grep -E "Failed asserting|FAILURES|^OK|^Tests:|SlaServiceTest.php:" ) || true
    ;;
  evaluasi)
    judul "Evaluasi auto triage (Materi 4: precision, recall, F1)"
    di_sesudah php "$HERE/eval_triage.php" "$AFTER"
    ;;
  gonogo)
    cek_mysql
    hasil=0
    cek() { # $1 = nama kriteria, sisanya = perintah
      local nama="$1" out; shift
      if out=$("$@" 2>&1); then printf '  \033[32mLULUS\033[0m  %s\n' "$nama"
      else printf '  \033[31mGAGAL\033[0m  %s\n' "$nama"; echo "$out" | tail -5; hasil=1; fi
    }
    judul "Kriteria go/no-go sebelum sistem BARU dipakai"
    cek "1. Golden master: perilaku = FreeScout 1.8.254 asli" di_sesudah php vendor/bin/phpunit tests/Feature/FetchEmailsCharacterizationTest.php
    cek "2. Test fitur baru, Extract Class, SSRF" di_sesudah php vendor/bin/phpunit --filter 'TriageServiceTest|SlaServiceTest|AutoTriageFetchTest|MessageIdResolverTest|SsrfProtectionTest|FetchEmailsExtractedMethodsTest'
    cek "3. Tidak ada migrasi database yang tertunda" sh -c "cd '$AFTER' && ! php artisan migrate:status | grep -q '| N '"
    cek "4. Jalur rollback: sistem LAMA (tugas3-refactoring) masih bisa dijalankan" sh -c "cd '$BEFORE' && git rev-parse --verify -q tugas3-refactoring >/dev/null && php artisan --version >/dev/null"
    if [ $hasil = 0 ]; then judul "GO"; else judul "NO-GO: perbaiki yang GAGAL dulu"; fi
    ;;
  rollback)
    cek_mysql
    MYSQL_BIN=$(dirname "$MYSQLADMIN")
    DB=$(grep -E '^DB_DATABASE=' "$AFTER/.env" | cut -d= -f2- | tr -d '" ')
    TMP_DB=freescout_fp_rollback
    mkdir -p "$HERE/backup"
    DUMP="$HERE/backup/${DB}_$(date +%Y%m%d_%H%M%S).sql"
    hitung_baris() { "$MYSQL_BIN/mysql.exe" -u root -N -e "SELECT (SELECT COUNT(*) FROM \`$1\`.conversations), (SELECT COUNT(*) FROM \`$1\`.threads), (SELECT COUNT(*) FROM \`$1\`.customers), (SELECT COUNT(*) FROM \`$1\`.conversation_tags)" | tr '\t' ' '; }

    judul "1. Migrasi upstream yang TIDAK bisa dibalik dengan migrate:rollback"
    (cd "$AFTER" && for f in $(git diff --name-only --diff-filter=A tugas3-refactoring HEAD -- database/migrations); do
      if grep -qE 'can not be restored|Not reverted' "$f"; then printf '  %s\n    %s\n' "$(basename "$f")" "$(grep -hE 'can not be restored|Not reverted' "$f" | sed 's/^ *//')"; fi
    done)
    echo "  -> Jadi rollback data memakai BACKUP (mysqldump) yang dibuat sebelum migrasi."

    judul "2. Backup database BARU ($DB)"
    "$MYSQL_BIN/mysqldump.exe" -u root --single-transaction "$DB" > "$DUMP"
    printf '  %s  (%s KB)\n' "$(cygpath -w "$DUMP")" "$(( $(wc -c < "$DUMP") / 1024 ))"

    judul "3. Pulihkan ke database sementara $TMP_DB, lalu cocokkan jumlah baris"
    "$MYSQL_BIN/mysql.exe" -u root -e "DROP DATABASE IF EXISTS $TMP_DB; CREATE DATABASE $TMP_DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    "$MYSQL_BIN/mysql.exe" -u root "$TMP_DB" < "$DUMP"
    ASLI=$(hitung_baris "$DB"); PULIH=$(hitung_baris "$TMP_DB")
    printf '  %-11s conversations threads customers conversation_tags\n' ''
    printf '  %-11s %s\n' asli "$ASLI" dipulihkan "$PULIH"
    "$MYSQL_BIN/mysql.exe" -u root -e "DROP DATABASE $TMP_DB"
    if [ "$ASLI" = "$PULIH" ]; then echo "  Cocok. Database sementara sudah dihapus lagi."; else echo "  TIDAK COCOK: backup tidak bisa diandalkan."; exit 1; fi

    judul "4. Rollback kode = sistem LAMA (branch tugas3-refactoring, :8000)"
    di_sebelum sh -c "grep \"'version'\" config/app.php; git --no-pager log --oneline -1 tugas3-refactoring"
    echo "  Urutan rollback: matikan :8001 -> pulihkan backup DB -> jalankan kode LAMA."
    ;;
  *)
    sed -n '2,35p' "$0"
    ;;
esac
