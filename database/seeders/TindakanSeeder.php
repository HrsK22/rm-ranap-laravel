<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TindakanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('tindakans')->insert([
            ['kode' => '00', 'nama_tindakan' => 'Procedures and interventions, Not Elsewhere Classified', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.0', 'nama_tindakan' => 'Therapeutic ultrasound', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.01', 'nama_tindakan' => 'Therapeutic ultrasound of vessels of head and neck', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.02', 'nama_tindakan' => 'Therapeutic ultrasound of heart', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.03', 'nama_tindakan' => 'Therapeutic ultrasound of peripheral vascular vessels', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.09', 'nama_tindakan' => 'Other therapeutic ultrasound', 'created_at' => now(), 'updated_at' => now()],
            
            ['kode' => '00.1', 'nama_tindakan' => 'Pharmaceuticals', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.10', 'nama_tindakan' => 'Implantation of chemotherapeutic agent', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.11', 'nama_tindakan' => 'Infusion of drotrecogin alfa (activated)', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.12', 'nama_tindakan' => 'Administration of inhaled nitric oxide', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.13', 'nama_tindakan' => 'Injection or infusion of nesiritide', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.14', 'nama_tindakan' => 'Injection or infusion of oxazolidinone class of antibiotics', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.15', 'nama_tindakan' => 'High-dose infusion interleukin-2(il-2)', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.16', 'nama_tindakan' => 'Pressurized treatment of venous bypass graft (conduit) with pha', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.17', 'nama_tindakan' => 'Infusion of vasopressor agent', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.18', 'nama_tindakan' => 'Infusion of immunosuppressive antibody therapy during inductio', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.19', 'nama_tindakan' => 'Disruption of blood brain barrier via infusion (bbbd)', 'created_at' => now(), 'updated_at' => now()],
            
            ['kode' => '00.2', 'nama_tindakan' => 'Intravascular imaging of blood vessels', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.21', 'nama_tindakan' => 'Intravascular imaging of extracranial cerebral vessels', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => '00.22', 'nama_tindakan' => 'Intravascular imaging of intrathoracic vessels', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
