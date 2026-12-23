<?php

namespace Database\Seeders;

use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Size;
use App\Models\Supplier;
use App\Models\SupplierMaterial;
use App\Models\Unit;

/** Made-up colours, sizes and materials, with who supplies what. Part of DemoMasterDataSeeder. */
class DemoMaterialsSeeder extends DemoDataSeeder
{
    protected function fill(): void
    {
        $colours = [];

        foreach (['White' => '#ffffff', 'Black' => '#000000', 'Navy' => '#1f2a44', 'Royal blue' => '#2a52be', 'Red' => '#c8102e', 'Bottle green' => '#006a4e', 'Grey melange' => '#9ea1a3', 'Khaki' => '#c3b091', 'Maroon' => '#800000', 'Sky blue' => '#87ceeb'] as $name => $hex) {
            $colours[$name] = Colour::query()->firstOrCreate(['name' => $name], ['hex' => $hex])->id;
        }

        foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '28', '30', '32', '34', '36', '38'] as $i => $name) {
            Size::query()->firstOrCreate(['name' => $name], ['sort' => ($i + 1) * 10]);
        }

        foreach ([
            // code, name, category, division, unit, colour, reorder level, supplier
            ['FAB-001', 'Cotton single jersey 160 GSM, white', 'Fabric', 'fabric', 'kg', 'White', '500', 'SUP-01'],
            ['FAB-002', 'Cotton single jersey 160 GSM, navy', 'Fabric', 'fabric', 'kg', 'Navy', '500', 'SUP-01'],
            ['FAB-003', 'Pique 220 GSM, black', 'Fabric', 'fabric', 'kg', 'Black', '300', 'SUP-01'],
            ['FAB-004', 'Cotton poplin 40s, sky blue', 'Fabric', 'fabric', 'yd', 'Sky blue', '1000', 'SUP-02'],
            ['FAB-005', 'Cotton twill 240 GSM, khaki', 'Fabric', 'fabric', 'yd', 'Khaki', '1000', 'SUP-02'],
            ['FAB-006', 'Rib 1x1, grey melange', 'Fabric', 'fabric', 'kg', 'Grey melange', '100', 'SUP-01'],
            ['THR-001', 'Sewing thread 40/2, white', 'Thread', 'trims', 'cone', 'White', '100', 'SUP-03'],
            ['THR-002', 'Sewing thread 40/2, navy', 'Thread', 'trims', 'cone', 'Navy', '100', 'SUP-03'],
            ['THR-003', 'Sewing thread 40/2, black', 'Thread', 'trims', 'cone', 'Black', '100', 'SUP-03'],
            ['BTN-001', 'Shirt button 18L', 'Buttons and zippers', 'trims', 'grs', null, '20', 'SUP-04'],
            ['BTN-002', 'Metal jeans button 27L', 'Buttons and zippers', 'trims', 'grs', null, '10', 'SUP-04'],
            ['ZIP-001', 'Nylon zipper 7 inch, black', 'Buttons and zippers', 'trims', 'pcs', 'Black', '1000', 'SUP-05'],
            ['LBL-001', 'Woven main label', 'Labels and tags', 'trims', 'pcs', null, '5000', 'SUP-04'],
            ['LBL-002', 'Care label', 'Labels and tags', 'trims', 'pcs', null, '5000', 'SUP-04'],
            ['LBL-003', 'Hang tag', 'Labels and tags', 'trims', 'pcs', null, '5000', 'SUP-04'],
            ['PKG-001', 'Poly bag 12 x 16 inch', 'Cartons and poly', 'packing', 'pcs', null, '5000', 'SUP-06'],
            ['PKG-002', 'Export carton, 5 ply', 'Cartons and poly', 'packing', 'pcs', null, '200', 'SUP-06'],
            ['PKG-003', 'Gum tape 2 inch', 'Cartons and poly', 'packing', 'roll', null, '50', 'SUP-06'],
        ] as [$code, $name, $category, $division, $unit, $colour, $reorder, $supplier]) {
            $material = Material::query()->firstOrCreate(['code' => $code], [
                'name' => $name,
                'material_category_id' => MaterialCategory::query()->firstOrCreate(['name' => $category], ['division' => $division])->id,
                'unit_id' => Unit::query()->where('code', $unit)->value('id') ?? Unit::query()->firstOrCreate(['code' => $unit], ['name' => $unit])->id,
                'colour_id' => $colour === null ? null : $colours[$colour],
                'reorder_level' => $reorder,
            ]);
            $supplierId = Supplier::query()->where('code', $supplier)->value('id');

            if ($supplierId !== null) {
                SupplierMaterial::query()->firstOrCreate(['supplier_id' => $supplierId, 'material_id' => $material->id]);
            }
        }
    }
}
