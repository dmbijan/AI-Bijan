<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `schema:baseline` — penjana migration baseline DRAF (baca sahaja).
 *
 * Ujian membina dua DB SQLite sementara:
 *  - "sumber": skema sebenar (yang kita mahu rekod),
 *  - "shadow": skema yang migration sedia ada sudah hasilkan.
 * Perbezaan antara keduanya = kod yang dijana.
 */
class BaselineSchemaCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $sumber;

    private string $shadow;

    private string $out;

    protected function setUp(): void
    {
        parent::setUp();

        $asas = storage_path('framework/testing/baseline-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($asas);
        $this->sumber = $asas.'/sumber.sqlite';
        $this->shadow = $asas.'/shadow.sqlite';
        $this->out = $asas.'/migrations';
        File::ensureDirectoryExists($this->out);

        // Shadow = apa yang migration sedia ada hasilkan (hanya dua jadual kecil).
        $this->binaDb($this->shadow, function (PDO $p) {
            $p->exec('CREATE TABLE users (id integer primary key autoincrement, email varchar(255) not null, created_at datetime null)');
            $p->exec('CREATE TABLE tenants (id integer primary key autoincrement, name varchar(255) not null)');
        });

        // Sumber = DB "live" yang ada drift: satu jadual baharu + lajur + indeks.
        $this->binaDb($this->sumber, function (PDO $p) {
            $p->exec('CREATE TABLE users (id integer primary key autoincrement, email varchar(255) not null, created_at datetime null)');
            $p->exec('CREATE TABLE tenants (id integer primary key autoincrement, name varchar(255) not null)');
            $p->exec('CREATE TABLE warranty_claims (
                id integer primary key autoincrement,
                tenant_id integer not null,
                reference varchar(40) not null,
                notes text null,
                amount numeric null,
                created_at datetime null
            )');
            $p->exec('CREATE UNIQUE INDEX warranty_claims_reference_unique ON warranty_claims (reference)');
            // Drift pada jadual sedia ada: lajur + indeks yang tiada dalam migration.
            $p->exec('ALTER TABLE tenants ADD COLUMN phone varchar(30) null');
            $p->exec('CREATE INDEX tenants_phone_index ON tenants (phone)');
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->sumber));
        parent::tearDown();
    }

    private function binaDb(string $fail, callable $isi): void
    {
        touch($fail);
        $p = new PDO('sqlite:'.$fail);
        $isi($p);
        $p = null;
    }

    private function jalankan(array $pilihan = [])
    {
        return $this->artisan('schema:baseline', array_merge([
            '--source' => $this->sumber,
            '--use-shadow' => $this->shadow,
            '--out-dir' => $this->out,
        ], $pilihan));
    }

    #[Test]
    public function dry_run_keluar_sifar_tiada_fail_ditulis(): void
    {
        $this->jalankan(['--dry-run' => true])
            ->expectsOutputToContain('Jadual baharu dijana (Schema::create)')
            ->assertExitCode(0);

        $this->assertSame([], File::files($this->out), 'Dry-run tidak boleh menulis fail.');
    }

    #[Test]
    public function menjana_jadual_lajur_dan_indeks_yang_hilang(): void
    {
        $this->jalankan()
            ->expectsOutputToContain('Jadual baharu dijana (Schema::create)')
            ->assertExitCode(0);

        $fail = File::files($this->out);
        $this->assertCount(1, $fail, 'Satu fail migration baseline dijangka.');

        $teks = File::get($fail[0]->getPathname());
        $this->assertStringContainsString('warranty_claims', $teks);
        $this->assertStringContainsString("->unique(['reference'])", $teks);
        $this->assertStringContainsString('Schema::table(\'tenants\'', $teks);
        $this->assertStringContainsString("Schema::hasColumn('tenants', 'phone')", $teks);
        $this->assertStringContainsString("->index(['phone'])", $teks);
        // Jadual yang sudah diliputi migration TIDAK dicipta semula.
        $this->assertStringNotContainsString("Schema::create('users'", $teks);
        $this->assertStringNotContainsString("Schema::create('tenants'", $teks);
        // Draf mesti berhati-hati.
        $this->assertStringContainsString('DRAF UNTUK SEMAKAN MANUSIA', $teks);
    }

    #[Test]
    public function fail_yang_dijana_adalah_php_sah(): void
    {
        $this->jalankan()->assertExitCode(0);
        $fail = File::files($this->out)[0]->getPathname();

        // `require` ialah semakan parse paling keras: sintaks salah = fatal.
        $migration = require $fail;

        $this->assertInstanceOf(\Illuminate\Database\Migrations\Migration::class, $migration);
    }

    #[Test]
    public function jadual_tanpa_padanan_tidak_dinamakan_sebagai_rusak(): void
    {
        // Jadual dengan PK komposit + jenis tidak dikenali: mesti DILAPORKAN,
        // bukan dijana sebagai kod rosak.
        $p = new PDO('sqlite:'.$this->sumber);
        $p->exec('CREATE TABLE odd_join (a integer not null, b varchar(10) not null, blobby blob not null, primary key (a, b))');
        $p = null;

        $this->jalankan()
            ->expectsOutputToContain('Tidak dapat diekspresikan')
            ->assertExitCode(0);
    }

    #[Test]
    public function skema_yang_sama_melahirkan_baseline_kosong(): void
    {
        $this->jalankan(['--source' => $this->shadow])
            ->expectsOutputToContain('Jadual diliputi migration sedia ada')
            ->assertExitCode(0);

        $teks = File::get(File::files($this->out)[0]->getPathname());
        $this->assertStringContainsString('Tiada drift', $teks);
    }
}
