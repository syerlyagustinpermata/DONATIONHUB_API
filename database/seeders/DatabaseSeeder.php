<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@donationhub.test'],
            ['name' => 'Admin DonationHub', 'phone' => '081200000001', 'password' => 'password', 'role' => 'admin']
        );

        User::firstOrCreate(
            ['email' => 'donatur@donationhub.test'],
            ['name' => 'Donatur Contoh', 'phone' => '081200000002', 'password' => 'password', 'role' => 'user']
        );

        $categories = collect([
            'Pendidikan' => 'Bantuan biaya sekolah, beasiswa, dan sarana belajar.',
            'Kesehatan' => 'Bantuan biaya pengobatan dan layanan kesehatan.',
            'Bencana Alam' => 'Bantuan darurat untuk korban bencana.',
            'Kemanusiaan' => 'Bantuan sosial untuk kaum dhuafa dan masyarakat rentan.',
            'Keagamaan' => 'Pembangunan dan perawatan sarana ibadah.',
        ])->mapWithKeys(fn ($desc, $name) => [
            $name => Category::firstOrCreate(['name' => $name], ['description' => $desc]),
        ]);

        $programs = [
            ['Beasiswa Anak Desa Kedungwaru', 'Pendidikan', 50000000, 'Beasiswa untuk 20 anak berprestasi dari keluarga kurang mampu.'],
            ['Operasi Jantung Bayi Aisyah', 'Kesehatan', 120000000, 'Biaya operasi dan perawatan intensif bayi Aisyah.'],
            ['Bantuan Korban Banjir Bandang', 'Bencana Alam', 75000000, 'Logistik, selimut, dan dapur umum bagi pengungsi banjir.'],
            ['Paket Sembako untuk Lansia', 'Kemanusiaan', 30000000, 'Paket sembako bulanan untuk 100 lansia sebatang kara.'],
        ];

        foreach ($programs as [$title, $category, $target, $description]) {
            Program::firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category]->id,
                'created_by' => $admin->id,
                'description' => $description,
                'target_amount' => $target,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'status' => 'active',
            ]);
        }
    }
}
