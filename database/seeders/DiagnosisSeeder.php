<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DiagnosisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('diagnosis')->insert([
            ['kode' => 'A00', 'nama_diagnosis' => 'Cholera', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A00.0', 'nama_diagnosis' => 'Cholera due to vibrio cholerae 01, biovar cholerae', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A00.1', 'nama_diagnosis' => 'Cholera due to vibrio cholerae 01, biovar eltor', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A00.9', 'nama_diagnosis' => 'Cholera, unspecified', 'created_at' => now(), 'updated_at' => now()],
            
            ['kode' => 'A01', 'nama_diagnosis' => 'Typhoid and paratyphoid fevers', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A01.0', 'nama_diagnosis' => 'Typhoid fever', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A01.1', 'nama_diagnosis' => 'Paratyphoid fever a', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A01.2', 'nama_diagnosis' => 'Paratyphoid fever b', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A01.3', 'nama_diagnosis' => 'Paratyphoid fever c', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A01.4', 'nama_diagnosis' => 'Paratyphoid fever, unspecified', 'created_at' => now(), 'updated_at' => now()],
            
            ['kode' => 'A02', 'nama_diagnosis' => 'Other salmonella infections', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A02.0', 'nama_diagnosis' => 'Salmonella enteritis', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A02.1', 'nama_diagnosis' => 'Salmonella septicaemia', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A02.2', 'nama_diagnosis' => 'Localized salmonella infections', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A02.8', 'nama_diagnosis' => 'Other specified salmonella infections', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A02.9', 'nama_diagnosis' => 'Salmonella infection, unspecified', 'created_at' => now(), 'updated_at' => now()],
            
            ['kode' => 'A03', 'nama_diagnosis' => 'Shigellosis', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A03.0', 'nama_diagnosis' => 'Shigellosis due to shigella dysenteriae', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A03.1', 'nama_diagnosis' => 'Shigellosis due to shigella flexneri', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'A03.2', 'nama_diagnosis' => 'Shigellosis due to shigella boydii', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
