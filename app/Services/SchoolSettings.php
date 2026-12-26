<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SchoolSettings
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Nilai awal dari config, ditimpa oleh nilai di database.
     *
     * @return array{school: array<string, ?string>, modules: array<string, bool>}
     */
    public function all(): array
    {
        $settings = config('school');

        foreach (Setting::all() as $setting) {
            if (Arr::has($settings, $setting->key)) {
                Arr::set($settings, $setting->key, $setting->value);
            }
        }

        $settings['modules'] = array_map(boolval(...), $settings['modules']);

        return $settings;
    }

    public function moduleEnabled(string $module): bool
    {
        return $this->all()['modules'][$module] ?? false;
    }

    /**
     * Nilai null menghapus pengaturan sehingga kembali ke nilai awal.
     *
     * @param  array<string, array<string, mixed>>  $values
     */
    public function update(array $values, User $by): void
    {
        DB::transaction(function () use ($values, $by) {
            $before = Arr::dot($this->all());

            foreach (Arr::dot($values) as $key => $value) {
                $value === null
                    ? Setting::whereKey($key)->delete()
                    : Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }

            $changes = array_diff_assoc(Arr::dot($this->all()), $before);

            if ($changes !== []) {
                $this->audit->log($by, 'settings.updated', 'settings', [
                    'from' => Arr::only($before, array_keys($changes)),
                    'to' => $changes,
                ]);
            }
        });
    }
}
