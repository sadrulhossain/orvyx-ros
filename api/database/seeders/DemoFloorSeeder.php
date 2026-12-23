<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\BuildingFloor;
use App\Models\Line;
use App\Models\Machine;
use App\Models\Operation;
use App\Models\Operator;
use App\Models\Section;
use Illuminate\Support\Facades\Hash;

/**
 * A made-up factory floor: buildings, floors, sections, lines, machines, operations and operators (PIN 1234).
 * Part of DemoMasterDataSeeder. Defect codes and process templates come with the application.
 */
class DemoFloorSeeder extends DemoDataSeeder
{
    protected function fill(): void
    {
        $building = Building::query()->firstOrCreate(['code' => 'B1'], ['name' => 'Production building 1']);
        $floors = [];

        foreach (['F1' => 'Ground floor', 'F2' => '1st floor', 'F3' => '2nd floor', 'F4' => '3rd floor'] as $code => $name) {
            $floors[$code] = BuildingFloor::query()->firstOrCreate(['building_id' => $building->id, 'code' => $code], ['name' => $name])->id;
        }

        $sections = [];

        foreach ([
            ['CUT', 'Cutting', 'cutting', 'F1'],
            ['PARTS', 'Sub-assembly', 'sub_assembly', 'F2'],
            ['SEW', 'Sewing', 'sewing', 'F2'],
            ['WASH', 'Washing and processing', 'processing', 'F1'],
            ['QC', 'Quality control', 'quality', 'F3'],
            ['FIN', 'Finishing', 'finishing', 'F3'],
            ['PACK', 'Packing', 'packing', 'F4'],
        ] as [$code, $name, $type, $floor]) {
            $sections[$code] = Section::query()->firstOrCreate(['code' => $code], ['name' => $name, 'stage_type' => $type, 'building_floor_id' => $floors[$floor]]);
        }

        $lines = [];

        foreach ([
            ['CT-1', 'Cutting table 1', 'CUT', 4, 4], ['CT-2', 'Cutting table 2', 'CUT', 4, 4],
            ['PL-1', 'Parts line 1', 'PARTS', 12, 4],
            ['SL-1', 'Sewing line 1', 'SEW', 25, 6], ['SL-2', 'Sewing line 2', 'SEW', 25, 6], ['SL-3', 'Sewing line 3', 'SEW', 20, 5], ['SL-4', 'Sewing line 4', 'SEW', 20, 5],
            ['WS-1', 'Washing 1', 'WASH', 6, 4], ['QC-1', 'Inspection table 1', 'QC', 6, 2], ['FN-1', 'Finishing line 1', 'FIN', 15, 8], ['PK-1', 'Packing line 1', 'PACK', 10, 6],
        ] as [$code, $name, $section, $operators, $helpers]) {
            $lines[$code] = Line::query()->firstOrCreate(['code' => $code], ['name' => $name, 'section_id' => $sections[$section]->id, 'operators' => $operators, 'helpers' => $helpers]);
        }

        // Prefix, type, how many on each sewing line and how many spare in the pool.
        foreach ([['SNLS', 'Single needle lock stitch', 4, 4], ['OL', 'Overlock', 2, 2], ['FL', 'Flatlock', 1, 2], ['BH', 'Button hole', 0, 2], ['BA', 'Button attach', 0, 2]] as [$prefix, $type, $perLine, $spare]) {
            $number = 0;

            foreach (['SL-1', 'SL-2', 'SL-3', 'SL-4', null] as $code) {
                for ($i = 0; $i < ($code === null ? $spare : $perLine); $i++) {
                    $number++;
                    $machine = sprintf('%s-%02d', $prefix, $number);
                    Machine::query()->firstOrCreate(['code' => $machine], [
                        'name' => "{$type} {$number}", 'machine_type' => $type, 'tag_number' => "TAG-{$machine}",
                        'line_id' => $code === null ? null : $lines[$code]->id, 'building_floor_id' => $floors['F2'],
                    ]);
                }
            }
        }

        foreach ([
            ['OP-SPREAD', 'Fabric spreading', 'cutting', null, '0.400'],
            ['OP-CUT', 'Cutting', 'cutting', 'Straight knife', '0.350'],
            ['OP-COLLAR', 'Collar make', 'sub_assembly', 'Single needle lock stitch', '1.100'],
            ['OP-CUFF', 'Cuff make', 'sub_assembly', 'Single needle lock stitch', '0.900'],
            ['OP-POCKET', 'Pocket attach', 'sub_assembly', 'Single needle lock stitch', '0.650'],
            ['OP-SHOULDER', 'Shoulder join', 'sewing', 'Overlock', '0.350'],
            ['OP-NECK', 'Neck rib attach', 'sewing', 'Overlock', '0.500'],
            ['OP-SLEEVE', 'Sleeve attach', 'sewing', 'Overlock', '0.700'],
            ['OP-SIDE', 'Side seam', 'sewing', 'Overlock', '0.800'],
            ['OP-HEM', 'Bottom hem', 'sewing', 'Flatlock', '0.450'],
            ['OP-BHOLE', 'Button hole', 'finishing', 'Button hole', '0.400'],
            ['OP-BATTACH', 'Button attach', 'finishing', 'Button attach', '0.400'],
            ['OP-WASH', 'Garment wash', 'processing', null, '1.000'],
            ['OP-INSPECT', 'Garment inspection', 'quality', null, '0.800'],
            ['OP-THREAD', 'Thread trimming', 'finishing', null, '0.500'],
            ['OP-IRON', 'Ironing', 'finishing', 'Steam iron', '0.900'],
            ['OP-FOLD', 'Fold and poly pack', 'packing', null, '0.600'],
            ['OP-CARTON', 'Carton packing', 'packing', null, '0.300'],
        ] as [$code, $name, $type, $machine, $smv]) {
            Operation::query()->firstOrCreate(['code' => $code], ['name' => $name, 'stage_type' => $type, 'machine_type' => $machine, 'smv' => $smv]);
        }

        foreach (['Rahima Akter', 'Shahin Alam', 'Nasrin Sultana', 'Jahid Hasan', 'Mousumi Khatun', 'Rubel Mia', 'Salma Begum', 'Arif Hossain', 'Parvin Akter', 'Sumon Ali'] as $i => $name) {
            Operator::query()->firstOrCreate(['code' => sprintf('OPR-%03d', $i + 1)], ['name' => $name, 'pin_hash' => Hash::make('1234')]);
        }
    }
}
