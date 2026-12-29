<?php
namespace App\Services;

use App\Models\HasilPenilaian;
use App\Models\LaporanHarian;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanCuti;
use App\Models\User;
use App\Models\PeriodePenilaian;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class NotificationEventService
{
    private function send(?User $user,string $event,string $kind,string $title,string $body,string $route,array $params=[]): void
    {
        if (!$user || !WebPushService::configured() || !WebPushService::eligible($user) || !Schema::hasTable('web_push_deliveries')) return;
        $url=Route::has($route)?route($route,$params,false):route($user->role.'.dashboard',[],false);
        app(WebPushService::class)->enqueue($user,$event,$kind,now('Asia/Jakarta')->toDateString(),$title,$body,$url,now()->addDay());
    }

    public function leave(PengajuanCuti $leave): void
    {
        if (!WebPushService::configured() || !($leave->wasRecentlyCreated || $leave->wasChanged(['status','current_approver_id'])) || $leave->status==='draft') return;
        $user=$leave->pegawai?->user;
        $approver=$leave->currentApprover()->with('user')->first()?->user;
        $event="leave:{$leave->id}:{$leave->status}:{$leave->current_approver_id}";
        $status=match($leave->status) {
            'pending_atasan'=>'Pengajuan diteruskan kepada atasan.',
            'pending_kepala_bagian'=>'Pengajuan menunggu persetujuan Kepala Bagian.',
            'pending_direktur'=>'Pengajuan menunggu persetujuan Direktur.',
            'pending_konfirmasi_pemohon'=>'Silakan konfirmasi tanggal cuti yang disetujui.',
            'pending_penerbitan_sk'=>'Pengajuan menunggu penerbitan SK.',
            'approved'=>'Selamat, cutimu telah disetujui dan SK diterbitkan.',
            'partially_approved'=>'Cuti disetujui sebagian. Silakan periksa tanggal yang disetujui.',
            'rejected'=>'Pengajuan cuti belum disetujui. Periksa hasil dan catatan.',
            'cancelled'=>'Pengajuan cuti telah dibatalkan.',
            default=>'Status pengajuan cuti telah diperbarui.',
        };
        if ($user) $this->send($user,$event.':applicant','leave_event','Status pengajuan cuti',$status,$user->role.'.cuti.show',[$leave->id]);
        if ($approver && in_array($leave->status,['pending_atasan','pending_kepala_bagian','pending_direktur','pending_penerbitan_sk'],true)) {
            $this->send($approver,$event.':approver','leave_event','Pengajuan cuti perlu diproses',
                $leave->pegawai->nama.' memiliki pengajuan cuti yang menunggu tindakan Anda.',
                $approver->role.'.persetujuan-cuti.show',[$leave->id]);
        }
    }

    public function leaveDecision(PersetujuanCuti $decision): void
    {
        if (!WebPushService::configured() || !$decision->wasChanged('status') || !in_array($decision->status,['approved','partially_approved','rejected'],true)) return;
        $reviewer=$decision->approver?->user;
        if ($reviewer) $this->send($reviewer,"leave-decision:{$decision->id}:{$decision->status}",'leave_event','Keputusan cuti tersimpan',
            'Keputusan pengajuan cuti telah berhasil dicatat.',$reviewer->role.'.persetujuan-cuti.show',[$decision->pengajuan_cuti_id]);
    }

    public function report(LaporanHarian $report): void
    {
        if (!WebPushService::configured() || !($report->wasRecentlyCreated || $report->wasChanged('status'))) return;
        if (in_array($report->status,['disetujui','ditolak'],true)) {
            $reviewer=$report->penyetuju?->user;
            if ($reviewer) $this->send($reviewer,"report-decision:{$report->id}:{$report->status}:".$report->updated_at?->timestamp,'report',
                'Keputusan laporan tersimpan','Keputusan laporan harian telah dicatat.',$reviewer->role.'.laporan.show',[$report->id]);
            return;
        }
        if ($report->status!=='diajukan') return;
        $p=$report->pegawai;
        $user=$p?->user;
        $reviewer=$p?->atasan?->user;
        $event="report:{$report->id}:submitted:".$report->updated_at?->timestamp;
        if ($user) $this->send($user,$event.':author','report','Laporan berhasil diajukan','Laporan harian telah dikirim. Menunggu persetujuan.', $user->role.'.laporan-harian.show',[$report->id]);
        if ($reviewer && in_array($reviewer->role,['atasan','kepala_bagian','direktur'],true)
            && app(TeamVisibilityService::class)->reportEmployeeIds($reviewer)->contains($p->id)) {
            $this->send($reviewer,$event.':reviewer','report','Laporan harian baru',$p->nama.' mengajukan laporan harian. Mohon periksa.',$reviewer->role.'.laporan.show',[$report->id]);
        }
    }

    public function result(HasilPenilaian $result): void
    {
        if (!WebPushService::configured() || !($result->wasRecentlyCreated || $result->wasChanged(['nilai_akhir','tukin_neto','status']))) return;
        $user=$result->pegawai?->user;
        if ($user) $this->send($user,"assessment:{$result->id}:".now('Asia/Jakarta')->toDateString(),'assessment','Pembaruan hasil kinerja',
            'Perhitungan KPI dan Tukin Anda telah diperbarui. Silakan lihat hasil pada aplikasi.',$user->role.'.dashboard');
    }

    public function finalPeriods(Carbon $now): void
    {
        // Bulk finalization does not fire model observers; poll only recently finalized periods.
        if ($now->minute % 5 !== 0) return;
        PeriodePenilaian::query()->where('status','final')->where('updated_at','>=',$now->copy()->subMinutes(10))
            ->chunkById(50,function($periods) {
                foreach($periods as $period) {
                    $period->hasilPenilaians()->with('pegawai.user')->chunkById(100,function($results) use($period) {
                        foreach($results as $result) {
                            $user=$result->pegawai?->user;
                            if ($user) $this->send($user,"assessment-final:{$period->id}",'assessment','Periode penilaian selesai',
                                'Periode '.$period->nama_periode.' telah selesai. Silakan lihat hasil kinerja Anda.',$user->role.'.dashboard');
                        }
                    });
                }
            });
    }
}
