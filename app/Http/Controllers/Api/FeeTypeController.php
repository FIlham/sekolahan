<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeeTypeRequest;
use App\Models\FeeType;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class FeeTypeController extends Controller
{
    /** Daftar pendek untuk dipilih saat membuat tagihan, jadi tidak dipaginasi. */
    public function index(): Collection
    {
        return FeeType::orderBy('name')->orderBy('id')->get();
    }

    public function store(FeeTypeRequest $request): FeeType
    {
        return FeeType::create($request->validated());
    }

    public function update(FeeTypeRequest $request, FeeType $feeType): FeeType
    {
        $feeType->update($request->validated());

        return $feeType;
    }

    public function destroy(FeeType $feeType): Response
    {
        abort_if($feeType->invoices()->exists(), 409, 'Jenis tagihan masih dipakai tagihan.');
        $feeType->delete();

        return response()->noContent();
    }
}
