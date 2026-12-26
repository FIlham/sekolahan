<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Services\SchoolSettings;

class SettingController extends Controller
{
    public function show(SchoolSettings $settings): array
    {
        return $settings->all();
    }

    public function update(SettingRequest $request, SchoolSettings $settings): array
    {
        $settings->update($request->validated(), $request->user());

        return $settings->all();
    }
}
