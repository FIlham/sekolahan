<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\Invoice;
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
        Sanctum::actingAs(User::where('role', 'bendahara')->first());

        $this->assertSame(20, $this->generate()['created']);
        $this->assertSame(0, $this->generate()['created']);
    }

    public function test_cicilan_lebih_bayar_dan_pembatalan(): void
    {
        Sanctum::actingAs(User::where('role', 'bendahara')->first());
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
        Sanctum::actingAs(User::where('role', 'guru')->first());

        $this->postJson('/api/invoices/generate', [])->assertForbidden();
    }
}
