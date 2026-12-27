<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function generate(): array
    {
        return $this->postJson('/api/invoices/generate', ['fee_type_id' => FeeType::value('id'),
            'academic_year_id' => AcademicYear::value('id'), 'period' => '2026-12', 'due_date' => '2026-12-10'])->json();
    }

    public function test_generate_tidak_membuat_duplikat(): void
    {
        Sanctum::actingAs(User::where('role', 'bendahara')->first(), ['*']);

        $this->assertSame(20, $this->generate()['created']);
        $this->assertSame(0, $this->generate()['created']);
    }

    public function test_cicilan_lebih_bayar_dan_pembatalan(): void
    {
        Sanctum::actingAs(User::where('role', 'bendahara')->first(), ['*']);
        $this->generate();
        $invoice = Invoice::first();
        $url = "/api/invoices/{$invoice->id}/payments";

        $id = $this->postJson($url, ['amount' => 50000, 'method' => 'cash'])
            ->assertCreated()->json('id');
        $this->assertSame('partial', $invoice->refresh()->status);

        $this->postJson($url, ['amount' => 100001, 'method' => 'cash'])->assertUnprocessable();

        $this->postJson("/api/payments/{$id}/void", ['reason' => 'Salah input'])->assertOk();
        $this->assertSame('unpaid', $invoice->refresh()->status);
    }

    public function test_guru_tidak_boleh_membuat_tagihan(): void
    {
        Sanctum::actingAs(User::where('role', 'guru')->first(), ['*']);

        $this->postJson('/api/invoices/generate', [])->assertForbidden();
    }

    public function test_laporan_tunggakan_hanya_tagihan_belum_lunas_dengan_sisa(): void
    {
        Sanctum::actingAs(User::where('role', 'bendahara')->first(), ['*']);

        $unpaid = Invoice::factory()->create(['amount' => 150000, 'status' => 'unpaid']);
        $partial = Invoice::factory()->create(['amount' => 150000, 'status' => 'partial']);
        Payment::factory()->for($partial)->create(['amount' => 50000]);
        Payment::factory()->for($partial)->create(['amount' => 20000, 'voided_at' => now()]);
        Invoice::factory()->create(['amount' => 150000, 'status' => 'paid']);

        $rows = collect($this->getJson('/api/invoices/outstanding')->assertOk()->json('data'));

        $this->assertEqualsCanonicalizing([$unpaid->id, $partial->id], $rows->pluck('id')->all());
        $this->assertSame(150000, $rows->firstWhere('id', $unpaid->id)['remaining']);
        $this->assertSame(50000, $rows->firstWhere('id', $partial->id)['paid_amount']);
        $this->assertSame(100000, $rows->firstWhere('id', $partial->id)['remaining']);
    }

    public function test_ortu_tidak_bisa_membuka_laporan_tunggakan(): void
    {
        Sanctum::actingAs(User::where('role', 'ortu')->first(), ['*']);

        $this->getJson('/api/invoices/outstanding')->assertForbidden();
    }

    public function test_ortu_melihat_rincian_tagihan_anaknya_dan_pembayaran_aktif(): void
    {
        $ortu = User::where('role', 'ortu')->first();
        $student = Student::factory()->create(['guardian_user_id' => $ortu->id]);
        $enrollment = Enrollment::factory()->for($student)->create();
        $invoice = Invoice::factory()->for($enrollment)->for(FeeType::first())->create([
            'amount' => 150000,
        ]);
        $anotherGuardian = User::factory()->role(Role::Ortu)->create();
        $anotherStudent = Student::factory()->create(['guardian_user_id' => $anotherGuardian->id]);
        Invoice::factory()->for(Enrollment::factory()->for($anotherStudent)->create())
            ->for(FeeType::first())->create();
        Payment::factory()->for($invoice)->create(['amount' => 50000]);
        Payment::factory()->for($invoice)->create(['amount' => 20000, 'voided_at' => now()]);

        Sanctum::actingAs($ortu, ['*']);

        $this->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.fee_type.name', FeeType::first()->name)
            ->assertJsonPath('data.0.enrollment.classroom.name', $enrollment->classroom->name)
            ->assertJsonPath('data.0.paid_amount', 50000)
            ->assertJsonPath('data.0.remaining', 100000);
    }
}
