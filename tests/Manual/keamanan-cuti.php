<?php

use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Services\Cuti\KonfirmasiCutiService;
use App\Services\Cuti\SkCutiService;
use App\Http\Controllers\Pegawai\CutiController;
use App\Http\Controllers\PersetujuanCutiController;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!app()->environment('local', 'testing')) {
    exit("Environment harus local atau testing.\n");
}

$pass = $fail = $skip = 0;
function cek(bool $ok): void {
    if (!$ok) throw new RuntimeException('Hasil tidak sesuai.');
}
function uji(string $nama, callable $fn): void {
    global $pass, $fail;
    try { $fn(); $pass++; echo "[PASS] $nama\n"; }
    catch (Throwable $e) { $fail++; echo "[FAIL] $nama: " . get_class($e) . ': ' . $e->getMessage() . "\n"; }
}
function tolak(callable $fn, string $class, ?string $key = null, ?int $code = null): void {
    try { $fn(); }
    catch (Throwable $e) {
        if (!$e instanceof $class) throw $e;
        if ($key !== null) cek(isset($e->errors()[$key]));
        if ($code !== null) cek($e->getStatusCode() === $code);
        return;
    }
    throw new RuntimeException('Operasi tidak ditolak.');
}
function snapshot(PengajuanCuti $p): array {
    return [
        $p->fresh()->getAttributes(),
        $p->details()->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
        $p->persetujuans()->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
        $p->mutasiKuotas()->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
        $p->skCuti()->get()->map(fn($x) => $x->getAttributes())->all(),
        $p->suratPermohonans()->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
        App\Models\KuotaCuti::where('pegawai_id', $p->pegawai_id)->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
        App\Models\Absensi::where('pegawai_id', $p->pegawai_id)->orderBy('id')->get()->map(fn($x) => $x->getAttributes())->all(),
    ];
}
$final = PengajuanCuti::findOrFail((int)($argv[1] ?? 126));
$batal = PengajuanCuti::findOrFail((int)($argv[2] ?? 127));
if (!in_array($final->status, ['approved','partially_approved'], true) || $batal->status !== 'cancelled' || !$final->memilikiSkCuti()) {
    exit("Fixture tidak sesuai: gunakan ID cuti resmi dan cuti dibatalkan.\n");
}
$service = app(KonfirmasiCutiService::class);
$before = [snapshot($final), snapshot($batal)];
foreach ([$final, $batal] as $p) {
    $owner = Pegawai::findOrFail($p->pegawai_id)->user_id;
    foreach (['terima','batalkan'] as $method) {
        uji("{$method} ditolak pada status {$p->status}", function () use ($service,$owner,$p,$method) {
            tolak(fn() => $method === 'terima' ? $service->terima($owner,$p->id) : $service->batalkan($owner,$p->id,'Uji keamanan'), ValidationException::class,'konfirmasi');
        });
    }
}
$other = Pegawai::where('status','aktif')->where('id','!=',$final->pegawai_id)->whereHas('user',fn($q) => $q->whereIn('role',['pegawai','atasan','kepala_bagian']))->first();
if ($other) {
    uji('Controller menolak konfirmasi milik pegawai lain', function () use ($other,$final,$service) {
        auth()->setUser(User::findOrFail($other->user_id));
        tolak(fn() => app(CutiController::class)->konfirmasi(Request::create('/','POST',['keputusan'=>'terima']),$final->id,$service), ModelNotFoundException::class);
    });
} else { $skip++; echo "[SKIP] Tidak ada pegawai lain aktif.\n"; }
foreach (['atasan','kepala_bagian'] as $role) {
    uji("Route penerbitan SK tidak tersedia untuk $role", fn() => cek(!Route::has($role.'.persetujuan-cuti.terbitkan-sk')));
}
uji('Route penerbitan SK direktur tersedia', fn() => cek(Route::has('direktur.persetujuan-cuti.terbitkan-sk')));
foreach ([$final,$batal] as $p) {
    $director = $p->persetujuans()->where('role_approver','direktur')->first();
    if (!$director) { $skip++; echo "[SKIP] Tidak ada persetujuan direktur untuk {$p->id}.\n"; continue; }
    uji("Controller menolak penerbitan SK pada {$p->status}", function () use ($director,$p) {
        auth()->setUser(User::findOrFail(Pegawai::findOrFail($director->approver_id)->user_id));
        tolak(fn() => app(PersetujuanCutiController::class)->terbitkanSk(Request::create('/','POST'),$p->id,app(SkCutiService::class)),HttpException::class,null,403);
    });
}
uji('Pengajuan, detail, kuota, mutasi, SK, surat dan presensi tidak berubah', fn() => cek($before === [snapshot($final),snapshot($batal)]));
uji('Tidak ada transaksi tertinggal', fn() => cek(DB::transactionLevel() === 0));
echo "\nPASS: $pass | FAIL: $fail | SKIP: $skip\n";
exit($fail > 0 ? 1 : 0);
