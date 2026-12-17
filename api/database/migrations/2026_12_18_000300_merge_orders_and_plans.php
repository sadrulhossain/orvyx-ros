<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * One order model for the whole suite (docs/MERGE_MAP.md). The order owns its bill of materials; the plan holds what
 * each material requires and the batches, one colour each. Existing store data is carried over, nothing is dropped
 * before it has been copied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('buyer_reference', 'buyer_po');
            $table->renameColumn('ship_date', 'delivery_date');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->jsonb('size_ratio')->nullable();
            $table->unsignedBigInteger('unit_price')->nullable(); // stored money units (App\Support\Money)
            $table->unsignedInteger('production_days')->nullable();
            $table->date('approval_date')->nullable();
            $table->string('approval_reference', 100)->nullable();
            $table->string('approved_by', 100)->nullable();
            $table->boolean('is_abnormal')->default(false);
        });

        $this->packingRules();
        $this->orderBomLines();
        $this->plans();
        $this->batches();

        // An order whose requirements and quantities were already worked out is planned.
        DB::statement(<<<'SQL'
            update orders o set status = 'planned' where o.status = 'confirmed'
                and exists (select 1 from order_plans p join plan_materials m on m.order_plan_id = p.id where p.order_id = o.id)
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('The merge of orders and plans cannot be rolled back; restore the backup taken before the upgrade.');
    }

    private function packingRules(): void
    {
        Schema::create('packing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('method', 30);
            $table->unsignedInteger('pieces_per_carton')->nullable();
            $table->jsonb('size_ratio')->nullable();
            $table->string('instructions', 1000)->nullable();
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            insert into packing_rules (order_id, method, pieces_per_carton, instructions, created_at, updated_at)
            select id, case packing_method when 'solid_assorted' then 'size_ratio' when 'assorted' then 'assorted' else 'solid' end,
                   pieces_per_carton, packing_notes, created_at, updated_at
            from orders where packing_method is not null or pieces_per_carton is not null or packing_notes is not null
            SQL);

        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['packing_method', 'pieces_per_carton', 'packing_notes']));
    }

    private function orderBomLines(): void
    {
        Schema::create('order_bom_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('colour_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('basis', 12)->default('per_piece');
            $table->decimal('consumption', 18, 4);
            $table->decimal('wastage_percent', 5, 2)->default(0);
            $table->string('rounding', 16)->default('none');
            $table->boolean('by_colour_set')->default(false);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        DB::statement('create unique index order_bom_lines_line_unique on order_bom_lines (order_id, material_id, coalesce(colour_id, 0), coalesce(size_id, 0))');
        DB::statement(<<<'SQL'
            insert into order_bom_lines (order_id, material_id, colour_id, size_id, consumption, wastage_percent, created_at, updated_at)
            select p.order_id, m.material_id, m.colour_id, m.size_id, m.consumption, m.wastage_percent, m.created_at, m.updated_at
            from plan_materials m join order_plans p on p.id = m.order_plan_id order by m.id
            SQL);
    }

    private function plans(): void
    {
        Schema::table('order_plans', function (Blueprint $table) {
            $table->unsignedInteger('batch_size')->default(12);
            $table->date('material_need_by')->nullable();
            $table->date('cutting_start')->nullable();
            $table->date('sewing_start')->nullable();
            $table->date('finishing_start')->nullable();
        });
        DB::statement('update order_plans set material_need_by = materials_due, cutting_start = production_start, finishing_start = production_end');
        Schema::table('order_plans', fn (Blueprint $table) => $table->dropColumn(['materials_due', 'production_start', 'production_end']));

        // What each material requires, by the formula the store used: per line over its colour and size, rounded up.
        DB::statement(<<<'SQL'
            create temporary table merged_requirements on commit drop as
            select f.order_plan_id, f.material_id, sum(f.required)::numeric(18, 4) as required
            from (
                select pm.order_plan_id, pm.material_id,
                       ceil(coalesce(sum(l.quantity), 0) * pm.consumption * (100 + pm.wastage_percent) * 100) / 10000 as required
                from plan_materials pm
                join order_plans p on p.id = pm.order_plan_id
                left join order_lines l on l.order_id = p.order_id
                    and (pm.colour_id is null or l.colour_id = pm.colour_id)
                    and (pm.size_id is null or l.size_id = pm.size_id)
                group by pm.id
            ) f
            group by f.order_plan_id, f.material_id
            having sum(f.required) > 0
            SQL);

        DB::statement('delete from plan_materials');
        DB::statement('drop index if exists plan_materials_line_unique');
        Schema::table('plan_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('colour_id');
            $table->dropConstrainedForeignId('size_id');
            $table->dropColumn(['consumption', 'wastage_percent']);
        });
        Schema::table('plan_materials', function (Blueprint $table) {
            $table->decimal('required_quantity', 18, 4);
            $table->decimal('raw_quantity', 18, 4)->nullable();
            $table->decimal('rounding_loss', 18, 4)->default(0);
            $table->decimal('purchase_quantity', 18, 4)->nullable();
            $table->foreignId('purchase_unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->jsonb('inputs')->nullable();
            $table->unique(['order_plan_id', 'material_id']);
        });
        DB::statement(<<<'SQL'
            insert into plan_materials (order_plan_id, material_id, required_quantity, raw_quantity, created_at, updated_at)
            select order_plan_id, material_id, required, required, now(), now() from merged_requirements
            SQL);
        DB::statement('drop table merged_requirements');
    }

    private function batches(): void
    {
        Schema::table('batches', fn (Blueprint $table) => $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete());
        DB::statement('update batches set order_id = (select order_id from order_plans where order_plans.id = batches.order_plan_id)');
        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['order_plan_id', 'number']);
            $table->dropConstrainedForeignId('order_plan_id');
        });
        Schema::table('batches', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable(false)->change();
            $table->foreignId('size_id')->nullable()->change();
            $table->unique(['order_id', 'number']);
        });

        // Plans the store screens opened and never filled.
        DB::statement(<<<'SQL'
            delete from order_plans p where p.material_need_by is null and p.cutting_start is null and p.finishing_start is null
                and not exists (select 1 from plan_materials m where m.order_plan_id = p.id)
                and not exists (select 1 from batches b where b.order_id = p.order_id)
            SQL);
    }
};
