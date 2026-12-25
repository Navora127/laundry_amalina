<?php

use App\Enums\UserRole;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaTemplate;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:deploy-init', function () {
    $this->call('migrate', ['--force' => true]);

    $resetAdmin = filter_var(env('RESET_ADMIN_ON_DEPLOY', false), FILTER_VALIDATE_BOOL);

    $seeders = [
        'SettingSeeder' => Setting::query()->doesntExist(),
        'CatalogSeeder' => ServiceCategory::query()->doesntExist(),
        'WaTemplateSeeder' => WaTemplate::query()->doesntExist(),
        'AdminSeeder' => $resetAdmin || User::query()->where('role', UserRole::Admin)->doesntExist(),
    ];

    foreach ($seeders as $seeder => $isEmpty) {
        if ($isEmpty) {
            $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
        }
    }

    if (User::query()->where('role', UserRole::Admin)->doesntExist()) {
        $this->warn('Admin belum dibuat. Isi ADMIN_EMAIL dan ADMIN_PASSWORD (plus RESET_ADMIN_ON_DEPLOY=true untuk reset) lalu redeploy.');
    }
})->purpose('Run migrations and seed empty tables on deployment');
