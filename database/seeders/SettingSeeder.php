<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'store.name', 'value' => 'Laundry Amalina', 'type' => 'string'],
            ['key' => 'store.phone_e164', 'value' => '+6281234567890', 'type' => 'string'],
            ['key' => 'store.address', 'value' => 'Alamat toko laundry', 'type' => 'string'],
            ['key' => 'order.price_approval_threshold', 'value' => '10', 'type' => 'integer'],
            ['key' => 'order.auto_archive_days', 'value' => '90', 'type' => 'integer'],
            ['key' => 'receipt.paper_width', 'value' => '58', 'type' => 'integer'],
            ['key' => 'receipt.header_note', 'value' => 'Laundry Bersih, Rapi & Wangi', 'type' => 'string'],
            ['key' => 'receipt.footer_note', 'value' => 'Terima kasih atas kepercayaan Anda. Barang tidak diambil lebih dari 30 hari di luar tanggung jawab toko.', 'type' => 'string'],
            ['key' => 'receipt.show_customer_phone', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'receipt.show_cashier_name', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'receipt.auto_print', 'value' => '0', 'type' => 'boolean'],
            ['key' => 'receipt.printer_name', 'value' => '', 'type' => 'string'],
            ['key' => 'receipt.print_copies', 'value' => '1', 'type' => 'integer'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
