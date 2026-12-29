<?php

namespace Tests\Feature;

use App\Models\MasterHariLibur;
use App\Models\User;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterHariLiburTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create([
            'name' => 'Uji ' . $role,
            'email' => $role . '.hari-libur@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    private function data(): array
    {
        return [
            'tanggal' => '2027-01-04',
            'jenis' => 'daerah',
            'keterangan' => 'Simulasi libur daerah',
            'sumber' => 'Dokumen pengujian',
            'tautan_sumber' => 'https://example.test/dokumen',
            'aktif' => '1',
        ];
    }

    public function test_master_can_add_list_update_and_deactivate_holidays(): void
    {
        $this->actingAs($this->account('master'));
        $data = $this->data();
        $filter = ['bulan' => 1, 'tahun' => 2027];
        $this->post(route('master.hari-libur.store'), $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.hari-libur.index', $filter));

        $holiday = MasterHariLibur::where('tanggal', $data['tanggal'])->firstOrFail();
        $this->get(route('master.hari-libur.index', $filter))
            ->assertOk()->assertSee('Simulasi libur daerah')->assertSee('Dokumen pengujian');
        $this->get(route('master.hari-libur.index', ['bulan' => 2, 'tahun' => 2027]))
            ->assertOk()->assertDontSee('Simulasi libur daerah');
        $this->get(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 2028]))
            ->assertOk()->assertDontSee('Simulasi libur daerah');
        $this->assertSame('Hari libur: Simulasi libur daerah', HariLibur::detail($data['tanggal'])['label']);
        $this->assertSame('Dokumen pengujian', HariLibur::detail($data['tanggal'])['source']);
        $this->assertSame(1, HariLibur::jumlahHariKerjaReguler(Carbon::parse('2027-01-01'), Carbon::parse('2027-01-04')));

        $this->post(route('master.hari-libur.store'), $data)->assertSessionHasErrors('tanggal');
        $this->put(route('master.hari-libur.update', $holiday), array_replace($data, ['aktif' => '0']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.hari-libur.index', $filter));

        $this->assertFalse($holiday->fresh()->aktif);
        $this->assertNull(HariLibur::detail($data['tanggal']));
        $this->assertNotNull(HariLibur::detail('2027-01-03')); // Sunday
        $this->assertSame(2, HariLibur::jumlahHariKerjaReguler(Carbon::parse('2027-01-01'), Carbon::parse('2027-01-04')));
    }

    public function test_master_can_delete_only_the_selected_holiday_and_reuse_its_date(): void
    {
        $this->actingAs($this->account('master'));
        $data = $this->data();
        $target = MasterHariLibur::create($data);
        $other = MasterHariLibur::create(array_replace($data, [
            'tanggal' => '2027-01-05',
            'keterangan' => 'Tanggal lain',
        ]));

        $this->get(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 2027]))
            ->assertOk()->assertSee('data-holiday-delete', false);

        $url = route('master.hari-libur.destroy', $target);
        $this->delete($url)
            ->assertRedirect(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 2027]));
        $this->assertDatabaseMissing('master_hari_liburs', ['id' => $target->id]);
        $this->assertDatabaseHas('master_hari_liburs', ['id' => $other->id]);
        $this->assertNull(HariLibur::detail($data['tanggal']));
        $this->assertNotNull(HariLibur::detail('2027-01-05'));
        $this->delete($url)->assertNotFound();
        $this->post(route('master.hari-libur.store'), $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 2027]));
        $this->assertNotNull(HariLibur::detail($data['tanggal']));
    }

    public function test_master_requires_source_and_non_master_is_forbidden(): void
    {
        $this->actingAs($this->account('master'));
        $this->post(route('master.hari-libur.store'), array_replace($this->data(), ['sumber' => '']))
            ->assertSessionHasErrors('sumber');
        $this->post(route('master.hari-libur.store'), array_replace($this->data(), ['tautan_sumber' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('tautan_sumber');

        $holiday = MasterHariLibur::create($this->data());
        $this->actingAs($this->account('pegawai'));
        $this->get(route('master.hari-libur.index'))->assertForbidden();
        $this->post(route('master.hari-libur.store'), $this->data())->assertForbidden();
        $this->delete(route('master.hari-libur.destroy', $holiday))->assertForbidden();
        $this->assertDatabaseHas('master_hari_liburs', ['id' => $holiday->id]);
    }

    public function test_holiday_date_is_stored_without_time_and_last_day_of_month_is_included(): void
    {
        $this->actingAs($this->account('master'));
        $holiday = MasterHariLibur::create(array_replace($this->data(), [
            'tanggal' => '2027-03-31',
            'keterangan' => 'Libur akhir bulan',
        ]));

        $this->assertSame('2027-03-31', $holiday->fresh()->getRawOriginal('tanggal'));
        $this->assertSame('Hari libur: Libur akhir bulan', HariLibur::detail('2027-03-31')['label']);
        $this->get(route('master.hari-libur.index', ['bulan' => 3, 'tahun' => 2027]))
            ->assertOk()->assertSee('Libur akhir bulan');

        $this->assertSame(0, HariLibur::jumlahHariKerjaReguler(
            Carbon::parse('2027-03-31'), Carbon::parse('2027-03-31')
        ));
    }

    public function test_year_filter_and_holiday_input_are_limited_to_1900_through_2100(): void
    {
        $this->actingAs($this->account('master'));
        $this->get(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 2026]))
            ->assertOk()->assertSee('value="1900"', false)->assertSee('value="2100"', false)
            ->assertSee('value="2025"', false);
        $this->getJson(route('master.hari-libur.index', ['bulan' => 1, 'tahun' => 1899]))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun');
        $this->post(route('master.hari-libur.store'), array_replace($this->data(), ['tanggal' => '1899-12-31']))
            ->assertSessionHasErrors('tanggal');
        $this->post(route('master.hari-libur.store'), array_replace($this->data(), ['tanggal' => '2101-01-01']))
            ->assertSessionHasErrors('tanggal');
        $this->post(route('master.hari-libur.store'), array_replace($this->data(), ['tanggal' => '2100-12-31']))
            ->assertSessionHasNoErrors()->assertRedirect(route('master.hari-libur.index', ['bulan' => 12, 'tahun' => 2100]));
    }

    public function test_master_starts_empty_and_explicit_holidays_must_be_entered_manually(): void
    {
        $this->assertSame(0, MasterHariLibur::count());
        $this->assertNull(HariLibur::detail('2026-08-25'));
        $this->assertNull(HariLibur::detail('2027-01-01'));
        $this->assertNull(HariLibur::detail('2027-01-18'));
        $this->assertNotNull(HariLibur::detail('2027-01-02')); // Saturday
        $this->assertNotNull(HariLibur::detail('2027-01-03')); // Sunday
    }
    public function test_excel_template_has_blank_import_sheet_and_separate_examples(): void
    {
        $book = app(\App\Services\HariLiburExcelService::class)->templateWorkbook();
        $file = tempnam(sys_get_temp_dir(), 'holiday-template');
        try {
            $this->assertSame('Hari Libur', $book->getSheet(0)->getTitle());
            $this->assertSame('tanggal', $book->getSheet(0)->getCell('A1')->getValue());
            $this->assertNull($book->getSheet(0)->getCell('A2')->getValue());
            $example = $book->getSheetByName('Contoh Pengisian');
            $this->assertNotNull($example);
            $this->assertSame('nasional', $example->getCell('B2')->getValue());
            $this->assertSame('daerah', $example->getCell('B3')->getValue());
            $this->assertSame('cuti_bersama', $example->getCell('B4')->getValue());
            $this->assertSame(0, (int) $example->getCell('F4')->getValue());
            $this->assertNotNull($book->getSheetByName('Petunjuk'));

            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
            $this->actingAs($this->account('master'));
            $upload = new \Illuminate\Http\UploadedFile($file, 'template-hari-libur.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post(route('master.hari-libur.import'), ['file' => $upload, 'tahun' => 2027])
                ->assertSessionHasErrors('file');
            $this->assertDatabaseCount('master_hari_liburs', 0);

            $this->get(route('master.hari-libur.index'))
                ->assertOk()->assertSee('Unduh Template Excel')->assertSee('Contoh Pengisian');
        } finally {
            $book->disconnectWorksheets();
            @unlink($file);
        }
    }

    public function test_excel_import_skips_existing_dates_and_lists_full_year(): void
    {
        $this->actingAs($this->account('master'));
        MasterHariLibur::create($this->data());
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getActiveSheet()->fromArray([
            ['tanggal', 'jenis', 'keterangan', 'sumber', 'tautan_sumber', 'aktif'],
            ['2027-01-04', 'nasional', 'Tidak boleh menimpa', 'Dokumen', null, 1],
            ['2027-11-20', 'daerah', 'Libur baru', 'Dokumen', null, 1],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'holiday');
        try {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
            $upload = new \Illuminate\Http\UploadedFile($file, 'hari-libur.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post(route('master.hari-libur.import'), ['file' => $upload, 'tahun' => 2027])
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('master.hari-libur.index', ['bulan' => 0, 'tahun' => 2027]));
            $this->assertDatabaseHas('master_hari_liburs', ['tanggal' => '2027-01-04', 'keterangan' => 'Simulasi libur daerah']);
            $this->assertDatabaseHas('master_hari_liburs', ['tanggal' => '2027-11-20', 'keterangan' => 'Libur baru']);
            $this->get(route('master.hari-libur.index', ['bulan' => 0, 'tahun' => 2027]))
                ->assertOk()->assertSee('Simulasi libur daerah')->assertSee('Libur baru');
        } finally {
            $book->disconnectWorksheets();
            @unlink($file);
        }
    }

}
