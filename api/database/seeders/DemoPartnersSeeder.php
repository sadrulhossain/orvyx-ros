<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Supplier;

/** Made-up buyers and suppliers. Part of DemoMasterDataSeeder; never of DatabaseSeeder. */
class DemoPartnersSeeder extends DemoDataSeeder
{
    protected function fill(): void
    {
        foreach ([
            ['BUY-01', 'Northwind Apparel', 'United Kingdom', 'Emma Clarke'],
            ['BUY-02', 'Bluepeak Retail', 'Germany', 'Jonas Weber'],
            ['BUY-03', 'Harbor & Pine', 'United States', 'Olivia Reed'],
            ['BUY-04', 'Maison Lumiere', 'France', 'Claire Martin'],
            ['BUY-05', 'Sakura Wear', 'Japan', 'Ken Ito'],
        ] as [$code, $name, $country, $contact]) {
            Buyer::query()->firstOrCreate(['code' => $code], [
                'name' => "{$name} (demo)", 'country' => $country, 'contact_person' => $contact, 'email' => strtolower($code).'@example.test',
            ]);
        }

        foreach ([
            ['SUP-01', 'Meghna Knit Fabrics', 'Bangladesh', 'BDT', 15],
            ['SUP-02', 'Eastern Woven Mills', 'China', 'USD', 45],
            ['SUP-03', 'Delta Sewing Threads', 'Bangladesh', 'BDT', 7],
            ['SUP-04', 'Prime Trims and Accessories', 'Bangladesh', 'BDT', 10],
            ['SUP-05', 'Union Zipper', 'Hong Kong', 'USD', 30],
            ['SUP-06', 'Padma Packaging', 'Bangladesh', 'BDT', 7],
        ] as [$code, $name, $country, $currency, $lead]) {
            Supplier::query()->firstOrCreate(['code' => $code], [
                'name' => "{$name} (demo)", 'country' => $country, 'currency' => $currency, 'lead_time_days' => $lead,
                'payment_terms_days' => 30, 'email' => strtolower($code).'@example.test',
            ]);
        }
    }
}
