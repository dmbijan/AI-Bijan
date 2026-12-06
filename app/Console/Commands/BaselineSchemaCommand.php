<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

/**
 * `schema:baseline` — jana SATU migration baseline daripada skema DB sebenar.
 *
 * Masalah: DB live ada ratusan jadual, tetapi fail migration tidak mencerminkan
 * semuanya. `migrate:fresh` pada persekitaran baharu boleh membina skema yang
 * rosak. Arahan ini membaca DB (LINTAS baca sahaja), membandingkannya dengan
 * skema yang dihasilkan oleh migration sedia ada (dibina dalam fail SQLite
 * sementara, BUKAN DB sumber), lalu menulis satu fail migration draf.
 *
 * ⚠️ DRAF UNTUK SEMAKAN MANUSIA. Jangan jalankan hasilnya pada DB live.
 * Baca ringkasan yang dicetak; apa-apa yang tidak dapat diekspresikan akan
 * disenaraikan secara jujur dan TIDAK ditulis sebagai kod rosak.
 *
 * Guna:
 *   php artisan schema:baseline --dry-run
 *   php artisan schema:baseline
 */
class BaselineSchemaCommand extends Command
{
    protected $signature = 'schema:baseline
        {--dry-run : Analisis dan cetak ringkasan sahaja, tiada fail ditulis}
        {--source= : Fail SQLite untuk diperiksa (lalai: sambungan DB semasa)}
        {--shadow= : Fail SQLite sementara untuk membina skema migration sedia ada}
        {--use-shadow= : Guna fail SQLite ini sebagai skema migration sedia ada (jangan bina semula)}
        {--out-dir= : Folder sasaran fail migration (lalai: database/migrations)}';

    protected $description = 'Jana satu migration baseline daripada skema SQLite sebenar (baca sahaja, draf untuk semakan)';

    private const LALUAN_SHADOW_CONNECTION = 'schema_baseline_shadow';

    /** @var array<int,string> */
    private array $tidakDapat = [];

    public function handle(): int
    {
        $sumber = $this->sumberDb();
        if ($sumber === null) {
            $this->error('Sumber DB bukan SQLite. Arahan ini hanya menyokong SQLite.');

            return self::FAILURE;
        }

        $this->line('Sumber  : '.$sumber);

        $skemaSumber = $this->bacaSkema($sumber);
        if ($skemaSumber === null) {
            $this->error('Tidak dapat membuka fail SQLite sumber: '.$sumber);

            return self::FAILURE;
        }

        $shadow = $this->binaSkemaMigration();
        if ($shadow === null) {
            return self::FAILURE;
        }

        $skemaMigrasi = $this->bacaSkema($shadow);
        if ($skemaMigrasi === null) {
            $this->error('Tidak dapat membaca skema shadow: '.$shadow);

            return self::FAILURE;
        }

        if ((string) ($this->option('use-shadow') ?? '') === '') {
            $this->bersihkanShadow($shadow);
        }

        $hasil = $this->banding($skemaSumber, $skemaMigrasi);
        $this->cetakRingkasan($skemaSumber, $skemaMigrasi, $hasil);

        if ($this->option('dry-run')) {
            $this->line('Mode dry-run: tiada fail migration ditulis.');

            return self::SUCCESS;
        }

        $fail = $this->tulisMigration($hasil);

        return $fail ? self::SUCCESS : self::FAILURE;
    }

    // ─────────────────────────────────────────────────────── sumber & shadow

    private function sumberDb(): ?string
    {
        $pilihan = (string) ($this->option('source') ?? '');
        if ($pilihan !== '') {
            return $pilihan;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            return null;
        }

        return (string) $connection->getDatabaseName();
    }

    /** Bina DB sementara dengan menjalankan SEMUA migration sedia ada (modul termasuk). */
    private function binaSkemaMigration(): ?string
    {
        // Ujian menyuntik skema "migration sedia ada" yang sudah dibina supaya
        // arahan tidak perlu memanggil `migrate` (lambat & bergantung modul).
        $sedia = (string) ($this->option('use-shadow') ?? '');
        if ($sedia !== '' && is_file($sedia)) {
            return $sedia;
        }

        $shadow = (string) ($this->option('shadow') ?? sys_get_temp_dir().'/aibijan-baseline-'.getmypid().'.sqlite');

        try {
            if (is_file($shadow)) {
                File::delete($shadow);
            }
            File::ensureDirectoryExists(dirname($shadow));
            touch($shadow);

            config(['database.connections.'.self::LALUAN_SHADOW_CONNECTION => [
                'driver' => 'sqlite',
                'database' => $shadow,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]]);
            DB::purge(self::LALUAN_SHADOW_CONNECTION);

            $kod = Artisan::call('migrate', ['--database' => self::LALUAN_SHADOW_CONNECTION, '--force' => true]);

            if ($kod !== 0) {
                $this->error('Gagal membina skema shadow (migrate keluar '.$kod.').');
                $this->tidakDapat[] = 'skema shadow tidak lengkap — hasil dibandingkan dengan skema separa';

                return null;
            }
        } catch (Throwable $e) {
            $this->error('Gagal membina skema shadow: '.$e->getMessage());

            return null;
        }

        return $shadow;
    }

    private function bersihkanShadow(string $shadow): void
    {
        try {
            DB::purge(self::LALUAN_SHADOW_CONNECTION);
            if (is_file($shadow)) {
                File::delete($shadow);
            }
        } catch (Throwable $e) {
            // Bukan kritikal — fail sementara.
        }
    }

    // ─────────────────────────────────────────────────────── intro1speksi

    /** @return array{tables: array<string,array{columns: array<string,array>, indexes: array<int,array>, fks: array<int,array>}>, views: array, triggers: array}|null */
    private function bacaSkema(string $fail): ?array
    {
        try {
            $pdo = new PDO('sqlite:'.$fail);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Throwable $e) {
            return null;
        }

        $namaJadual = [];
        foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN) as $n) {
            $namaJadual[] = (string) $n;
        }
        sort($namaJadual);

        $jadual = [];
        foreach ($namaJadual as $t) {
            $jadual[$t] = [
                'columns' => $this->lajur($pdo, $t),
                'indexes' => $this->indeks($pdo, $t),
                'fks' => $this->kunciAsing($pdo, $t),
            ];
        }

        $views = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'view'")->fetchAll(PDO::FETCH_COLUMN);
        $triggers = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'trigger'")->fetchAll(PDO::FETCH_COLUMN);

        return ['tables' => $jadual, 'views' => $views, 'triggers' => $triggers];
    }

    private function lajur(PDO $pdo, string $t): array
    {
        $lajur = [];
        foreach ($pdo->query('PRAGMA table_info('.self::nama($t).')')->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $lajur[(string) $c['name']] = [
                'type' => strtolower((string) $c['type']),
                'notnull' => (int) $c['notnull'],
                'default' => $c['dflt_value'],
                'pk' => (int) $c['pk'],
            ];
        }

        return $lajur;
    }

    private function indeks(PDO $pdo, string $t): array
    {
        $indeks = [];
        foreach ($pdo->query('PRAGMA index_list('.self::nama($t).')')->fetchAll(PDO::FETCH_ASSOC) as $i) {
            if ($i['origin'] === 'pk') {
                continue;
            }
            $cols = [];
            foreach ($pdo->query('PRAGMA index_info('.self::nama((string) $i['name']).')')->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $cols[] = (string) $c['name'];
            }
            sort($cols);
            $indeks[] = [
                'name' => (string) $i['name'],
                'unique' => (int) $i['unique'] === 1,
                'columns' => $cols,
                'origin' => (string) $i['origin'],
            ];
        }

        return $indeks;
    }

    private function kunciAsing(PDO $pdo, string $t): array
    {
        $fk = [];
        foreach ($pdo->query('PRAGMA foreign_key_list('.self::nama($t).')')->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $fk[] = [
                'column' => (string) $f['from'],
                'ref_table' => (string) $f['table'],
                'ref_column' => (string) $f['to'],
                'on_delete' => strtoupper((string) $f['on_delete']),
                'on_update' => strtoupper((string) $f['on_update']),
            ];
        }

        return $fk;
    }

    // ─────────────────────────────────────────────────────── perbandingan

    private function banding(array $sumber, array $migrasi): array
    {
        $hasil = [
            'create' => [],     // jadual baharu: [{table, columns, indexes, fks}]
            'alter' => [],      // jadual sedia ada: [{table, columns:[], indexes:[]}]
            'skipped' => 0,
            'columns' => 0,
            'indexes' => 0,
            'fks' => 0,
        ];

        foreach ($sumber['tables'] as $nama => $def) {
            if (isset($migrasi['tables'][$nama])) {
                $hasil['skipped']++;
                $sedia = $migrasi['tables'][$nama];

                $lajurBaru = array_diff_key($def['columns'], $sedia['columns']);
                $indeksBaru = array_values(array_filter(
                    $def['indexes'],
                    fn ($i) => ! $this->indeksAda($sedia['indexes'], $i)
                ));

                if ($lajurBaru !== [] || $indeksBaru !== []) {
                    $hasil['alter'][] = ['table' => $nama, 'columns' => $lajurBaru, 'indexes' => $indeksBaru];
                    $hasil['columns'] += count($lajurBaru);
                    $hasil['indexes'] += count($indeksBaru);
                }

                continue;
            }

            $dapat = $this->bolehEkspres($nama, $def);
            if (! $dapat) {
                continue;
            }

            $hasil['create'][] = ['table' => $nama] + $def;
            $hasil['columns'] += count($def['columns']);
            $hasil['indexes'] += count($def['indexes']);
            $hasil['fks'] += count($def['fks']);
        }

        foreach ($sumber['views'] as $v) {
            $this->tidakDapat[] = 'view `'.$v.'` — jana SQL secara manual';
        }
        foreach ($sumber['triggers'] as $tr) {
            $this->tidakDapat[] = 'trigger `'.$tr.'` — jana SQL secara manual';
        }

        return $hasil;
    }

    private function indeksAda(array $sedia, array $baru): bool
    {
        foreach ($sedia as $s) {
            if ($s['unique'] === $baru['unique'] && $s['columns'] === $baru['columns']) {
                return true;
            }
        }

        return false;
    }

    /** Semak sama ada jadual boleh diekspresikan dengan Blueprint. */
    private function bolehEkspres(string $nama, array $def): bool
    {
        $pk = array_filter($def['columns'], fn ($c) => $c['pk'] > 0);
        if (count($pk) > 1) {
            // PK komposit boleh ditulis dengan `$table->primary([...])`, tetapi
            // jenis lajur SQLite (`integer`, `varchar(10)`) selalunya tidak tepat
            // dan nilai lalai tiada. Laporkan untuk tangan manusia — lebih baik
            // daripada kod yang kelihatan betul tetapi salah.
            $this->tidakDapat[] = 'jadual `'.$nama.'` — PK komposit ('.implode(', ', array_keys($pk)).') — tulis manual';

            return false;
        }

        foreach ($def['columns'] as $lajur => $c) {
            if ($this->jenisBlueprint($c['type']) === null) {
                $this->tidakDapat[] = "jadual `{$nama}` — lajur `{$lajur}` jenis `{$c['type']}` tidak dapat diekspresikan";

                return false;
            }
        }

        foreach ($def['fks'] as $f) {
            if (str_contains($f['ref_table'], "'") || $f['ref_column'] === '') {
                $this->tidakDapat[] = "jadual `{$nama}` — FK tidak jelas: {$f['column']} → {$f['ref_table']}";

                return false;
            }
        }

        return true;
    }

    /** @return string|null nama kaedah Blueprint, atau null jika tidak dikenali */
    private function jenisBlueprint(string $jenis): ?string
    {
        $jenis = trim($jenis);

        return match (true) {
            $jenis === 'integer', $jenis === 'int', $jenis === 'bigint' => 'integer',
            str_starts_with($jenis, 'varchar') => 'string',
            str_starts_with($jenis, 'char') => 'string',
            $jenis === 'text' => 'text',
            $jenis === 'datetime', $jenis === 'timestamp' => 'dateTime',
            $jenis === 'date' => 'date',
            $jenis === 'time' => 'time',
            $jenis === 'numeric' => 'decimal',
            $jenis === 'tinyint(1)', $jenis === 'boolean', $jenis === 'bool' => 'boolean',
            $jenis === 'double', $jenis === 'real' => 'double',
            $jenis === 'float' => 'float',
            $jenis === 'blob' => 'binary',
            $jenis === 'json', $jenis === 'jsonb' => 'json',
            default => null,
        };
    }

    // ─────────────────────────────────────────────────────── ringkasan

    private function cetakRingkasan(array $sumber, array $migrasi, array $hasil): void
    {
        $this->newLine();
        $this->info('Ringkasan skema:baseline');
        $this->table(['Metrik', 'Nilai'], [
            ['Jadual dalam DB sumber', count($sumber['tables'])],
            ['Jadual diliputi migration sedia ada', $hasil['skipped']],
            ['Jadual baharu dijana (Schema::create)', count($hasil['create'])],
            ['Jadual sedia ada ditambah (Schema::table)', count($hasil['alter'])],
            ['Lajur dijana', $hasil['columns']],
            ['Indeks dijana', $hasil['indexes']],
            ['Kunci asing dijana', $hasil['fks']],
            ['Jadual tidak dapat diekspresikan', count(array_filter($this->tidakDapat, fn ($x) => str_starts_with($x, 'jadual')))],
            ['View/trigger tidak dapat diekspresikan', count($sumber['views']) + count($sumber['triggers'])],
        ]);

        if ($this->tidakDapat !== []) {
            $this->newLine();
            $this->warn('Tidak dapat diekspresikan (semak secara manual):');
            foreach (array_slice($this->tidakDapat, 0, 100) as $x) {
                $this->line('  - '.$x);
            }
            if (count($this->tidakDapat) > 100) {
                $this->line('  … dan '.(count($this->tidakDapat) - 100).' lagi');
            }
        }
    }

    // ─────────────────────────────────────────────────────── penulisan fail

    private function tulisMigration(array $hasil): bool
    {
        $dir = (string) ($this->option('out-dir') ?? database_path('migrations'));
        File::ensureDirectoryExists($dir);

        $nama = date('Y_m_d_His').'_000000_baseline_live_schema.php';
        $fail = rtrim($dir, '/').'/'.$nama;

        try {
            File::put($fail, $this->rangka($hasil));
        } catch (Throwable $e) {
            $this->error('Gagal menulis fail: '.$e->getMessage());

            return false;
        }

        $this->newLine();
        $this->info('Ditulis: '.$fail);
        $this->line('⚠️  DRAF. Semak secara manual. JANGAN jalankan pada DB live.');

        return true;
    }

    private function rangka(array $hasil): string
    {
        $baris = [];
        $baris[] = '<?php';
        $baris[] = '';
        $baris[] = 'use Illuminate\Database\Migrations\Migration;';
        $baris[] = 'use Illuminate\Database\Schema\Blueprint;';
        $baris[] = 'use Illuminate\Support\Facades\Schema;';
        $baris[] = '';
        $baris[] = '/**';
        $baris[] = ' * Migration baseline dijana automatik oleh `php artisan schema:baseline`.';
        $baris[] = ' *';
        $baris[] = ' * ⚠️ DRAF UNTUK SEMAKAN MANUSIA. JANGAN jalankan pada DB live.';
        $baris[] = ' *';
        $baris[] = ' * Jadual yang disertakan: '.count($hasil['create']).' baharu, '.count($hasil['alter']).' ditambah.';
        $baris[] = ' * Jadual yang diliputi migration sedia ada: '.$hasil['skipped'].'.';
        $baris[] = ' * Lajur/indeks/FK dijana: '.$hasil['columns'].'/'.$hasil['indexes'].'/'.$hasil['fks'].'.';
        $baris[] = ' * Nilai lalai lajur TIDAK dijana — semak sendiri sebelum migrate:fresh.';
        $baris[] = ' */';
        $baris[] = 'return new class extends Migration';
        $baris[] = '{';
        $baris[] = '    public function up(): void';
        $baris[] = '    {';

        if ($hasil['create'] === [] && $hasil['alter'] === []) {
            $baris[] = '        // Tiada drift: semua jadual dalam DB sumber sudah diliputi migration sedia ada.';
        }

        foreach ($hasil['create'] as $t) {
            $baris[] = '        if (! Schema::hasTable('.self::teks($t['table']).')) {';
            $baris[] = '            Schema::create('.self::teks($t['table']).', function (Blueprint $table) {';
            $baris = array_merge($baris, $this->lajurBlueprint($t['columns']));
            $baris = array_merge($baris, $this->indeksBlueprint($t['indexes']));
            $baris[] = '            });';
            $baris[] = '        }';
            $baris[] = '';
        }

        foreach ($hasil['create'] as $t) {
            if ($t['fks'] === []) {
                continue;
            }
            $baris[] = '        if (Schema::hasTable('.self::teks($t['table']).')) {';
            $baris[] = '            Schema::table('.self::teks($t['table']).', function (Blueprint $table) {';
            foreach ($t['fks'] as $f) {
                $baris[] = '                $table->foreign('.self::teks($f['column']).')->references('.self::teks($f['ref_column']).')->on('.self::teks($f['ref_table']).')'.$this->fkAksi($f).';';
            }
            $baris[] = '            });';
            $baris[] = '        }';
            $baris[] = '';
        }

        foreach ($hasil['alter'] as $t) {
            $baris[] = '        if (Schema::hasTable('.self::teks($t['table']).')) {';
            $baris[] = '            Schema::table('.self::teks($t['table']).', function (Blueprint $table) {';
            foreach ($t['columns'] as $nama => $c) {
                $baris[] = '                if (! Schema::hasColumn('.self::teks($t['table']).', '.self::teks($nama).')) {';
                $baris[] = '                    '.$this->lajurSatuBaris($nama, $c);
                $baris[] = '                }';
            }
            $baris = array_merge($baris, $this->indeksBlueprint($t['indexes'], '                '));
            $baris[] = '            });';
            $baris[] = '        }';
            $baris[] = '';
        }

        $baris[] = '    }';
        $baris[] = '';
        $baris[] = '    public function down(): void';
        $baris[] = '    {';
        if ($hasil['create'] === []) {
            $baris[] = '        // Tiada jadual baharu — tiada apa untuk digugurkan.';
        }
        foreach (array_reverse($hasil['create']) as $t) {
            $baris[] = '        Schema::dropIfExists('.self::teks($t['table']).');';
        }
        $baris[] = '    }';
        $baris[] = '};';
        $baris[] = '';

        return implode("\n", $baris);
    }

    private function lajurBlueprint(array $columns): array
    {
        $baris = [];
        $pk = array_filter($columns, fn ($c) => $c['pk'] > 0);

        foreach ($columns as $nama => $c) {
            if (count($pk) === 1 && $c['pk'] > 0 && in_array($this->jenisBlueprint($c['type']), ['integer'], true)) {
                $baris[] = $nama === 'id'
                    ? '                $table->id();'
                    : '                $table->integer('.self::teks($nama).')->autoIncrement();';

                continue;
            }
            if (count($pk) > 1 && $c['pk'] > 0) {
                // Lajur PK komposit: jana lajur biasa, primary() dikendalikan di bawah.
                $baris[] = '                '.$this->lajurSatuBaris($nama, $c).' // PK komposit';
            } else {
                $baris[] = '                '.$this->lajurSatuBaris($nama, $c);
            }
        }

        if (count($pk) > 1) {
            $kunci = array_keys($pk);
            $baris[] = '                $table->primary(['.implode(', ', array_map([self::class, 'teks'], $kunci)).']);';
        }

        return $baris;
    }

    private function lajurSatuBaris(string $nama, array $c): string
    {
        $kaedah = $this->jenisBlueprint($c['type']) ?? 'string';
        $arg = self::teks($nama);
        if ($kaedah === 'string') {
            $arg .= ', 255';
        }
        $kod = '$table->'.$kaedah.'('.$arg.')';
        if ($c['notnull'] === 0) {
            $kod .= '->nullable()';
        }

        return $kod.';';
    }

    private function indeksBlueprint(array $indexes, string $indent = '                '): array
    {
        $baris = [];
        foreach ($indexes as $i) {
            if ($i['columns'] === []) {
                continue;
            }
            $cols = '['.implode(', ', array_map([self::class, 'teks'], $i['columns'])).']';
            $baris[] = $indent.'$table->'.($i['unique'] ? 'unique' : 'index').'('.$cols.');';
        }

        return $baris;
    }

    private function fkAksi(array $f): string
    {
        $kod = '';
        if ($f['on_delete'] === 'CASCADE') {
            $kod .= '->cascadeOnDelete()';
        } elseif ($f['on_delete'] === 'SET NULL') {
            $kod .= '->nullOnDelete()';
        }

        return $kod;
    }

    /** Kutip rentetan PHP untuk kod yang dijana. */
    private static function teks(string $nilai): string
    {
        return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $nilai)."'";
    }

    /** Kutip pengenal SQL (PRAGMA) — nama jadual/indeks. */
    private static function nama(string $nilai): string
    {
        return '"'.str_replace('"', '""', $nilai).'"';
    }
}
