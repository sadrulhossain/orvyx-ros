<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The tables of the production floor, planning and quotation, on the shared master data.
return new class extends Migration
{
    public function up(): void
    {
        // A client's version of a default process template (config/process_templates.php).
        Schema::create('process_templates', function (Blueprint $table) {
            $table->id();
            $table->string('garment_type', 40)->unique();
            $table->jsonb('stages');
            $table->timestamps();
        });

        // An order's own copy of its process template, taken when it is planned.
        Schema::create('order_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->string('label', 100);
            $table->string('type', 30);
            $table->jsonb('after');
            $table->string('rework_to', 40)->nullable();
            $table->boolean('optional')->default(false);
            $table->boolean('outsourceable')->default(false);
            $table->boolean('enabled')->default(true);
            $table->boolean('outsourced')->default(false);
            $table->unsignedInteger('sort');
            $table->timestamps();
            $table->unique(['order_id', 'key']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('stage_type', 30);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('lines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('operators')->default(0);
            $table->unsignedInteger('helpers')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('machine_type', 60)->nullable();
            $table->foreignId('line_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('stage_type', 30);
            $table->string('machine_type', 60)->nullable();
            // Standard minute value per piece.
            $table->decimal('smv', 8, 3);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('operation_breakdowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('style_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operation_id')->constrained()->restrictOnDelete();
            $table->string('stage_key', 40);
            $table->unsignedInteger('sequence');
            $table->decimal('smv', 8, 3);
            $table->timestamps();
            $table->unique(['style_id', 'stage_key', 'operation_id']);
        });

        Schema::create('line_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->string('stage_key', 40);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quantity');
            // What the target was worked out from, kept so a later change does not move it.
            $table->decimal('smv', 10, 3)->nullable();
            $table->unsignedInteger('workers');
            $table->decimal('efficiency_percent', 5, 2);
            $table->unsignedInteger('hourly_target');
            $table->timestamps();
            $table->index(['line_id', 'start_date']);
        });

        Schema::create('lays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('line_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            // Marker: pieces of each size in one ply, and its length in the fabric's unit.
            $table->jsonb('ratio');
            $table->decimal('marker_length', 10, 3);
            $table->decimal('marker_efficiency', 5, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->date('lay_date');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'number']);
        });

        Schema::create('lay_rolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lay_id')->constrained()->cascadeOnDelete();
            $table->string('roll_number', 40);
            $table->string('shade_lot', 40);
            $table->unsignedInteger('plies');
            $table->decimal('fabric_used', 14, 4);
            $table->timestamps();
            $table->unique(['lay_id', 'roll_number']);
        });

        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lay_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->string('shade_lot', 40);
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['order_id', 'number']);
        });

        Schema::create('bundle_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedInteger('quantity')->nullable();
            $table->decimal('fabric_used', 14, 4)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        // The lines a user works on. Without `floor_tracking.all_lines` these are the only ones they see.
        Schema::create('line_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['line_id', 'user_id']);
        });

        // The client's defect codes, seeded from config/defect_codes.php.
        Schema::create('defect_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('category', 40);
            $table->string('severity', 20);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('outsourced_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('stage_key', 40);
            $table->string('vendor', 150);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('received')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->string('status', 20)->default('draft');
            $table->date('sent_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('defect_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Where it was found.
            $table->string('stage_key', 40);
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('defect_code', 40);
            $table->string('severity', 20);
            $table->foreignId('operation_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('operator_ref', 40)->nullable();
            $table->unsignedInteger('quantity');
            $table->string('action', 20);
            $table->string('reject_grade', 10)->nullable();
            $table->date('work_date');
            $table->unsignedSmallInteger('hour');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['line_id', 'work_date']);
        });

        Schema::create('rework_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defect_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->string('from_stage', 40);
            $table->string('to_stage', 40);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('passed')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->string('reject_grade', 10)->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->index(['status', 'line_id']);
        });

        // Parts replaced to save a faulty garment.
        Schema::create('part_recoveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rework_job_id')->constrained()->cascadeOnDelete();
            $table->string('part', 100);
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        // The ledger of what moved through each stage. A wrong entry is removed, never edited.
        Schema::create('stage_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('stage_key', 40);
            $table->foreignId('line_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->unsignedSmallInteger('hour');
            $table->unsignedInteger('quantity_in')->default(0);
            $table->unsignedInteger('quantity_out')->default(0);
            $table->unsignedInteger('quantity_rejected')->default(0);
            $table->unsignedInteger('quantity_reworked')->default(0);
            // Set when the count was made by quality or outsourced work, which then owns it.
            $table->foreignId('defect_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('outsourced_job_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'stage_key']);
            $table->index(['line_id', 'work_date']);
        });

        // Hourly totals per line and stage, which the dashboards poll.
        Schema::create('line_hour_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('stage_key', 40);
            $table->date('work_date');
            $table->unsignedSmallInteger('hour');
            $table->unsignedInteger('quantity_in')->default(0);
            $table->unsignedInteger('quantity_out')->default(0);
            $table->unsignedInteger('quantity_rejected')->default(0);
            $table->unsignedInteger('quantity_reworked')->default(0);
            $table->timestamps();
            $table->unique(['line_id', 'work_date', 'hour', 'order_id', 'stage_key']);
        });

        Schema::create('final_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->date('inspection_date');
            $table->unsignedInteger('lot_quantity');
            $table->unsignedInteger('sample_size');
            $table->unsignedInteger('accept_limit');
            $table->unsignedInteger('defective')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('notes', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('packing_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'number']);
        });

        Schema::create('cartons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->foreignId('packing_list_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('pieces');
            // False for a short or odd carton, such as the last of a colour.
            $table->boolean('follows_rule');
            $table->timestamps();
            $table->unique(['order_id', 'number']);
        });

        Schema::create('carton_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_id')->constrained()->cascadeOnDelete();
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['carton_id', 'colour_id', 'size_id']);
        });

        // One delivery note takes one packing list out of the factory.
        Schema::create('deliveries_out', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_list_id')->unique()->constrained()->restrictOnDelete();
            $table->date('delivery_date');
            $table->string('destination', 200);
            $table->string('vehicle', 60)->nullable();
            $table->string('driver', 100)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('buyer_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_out_id')->constrained('deliveries_out')->restrictOnDelete();
            $table->date('return_date');
            $table->unsignedInteger('quantity');
            $table->string('reason', 255);
            $table->timestamps();
        });

        // The packing stage is counted from its cartons.
        Schema::table('stage_counts', fn (Blueprint $table) => $table->foreignId('carton_id')->nullable()->constrained()->cascadeOnDelete());

        // Factory workers who enter work at shared computers. They have no sign-in of their own.
        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('pin_hash');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });

        foreach (['stage_counts', 'defect_entries'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('operator_id')->nullable()->constrained()->restrictOnDelete());
        }

        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('building_floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['building_id', 'code']);
        });

        // The machine pool: where a machine is, and whether it can be put on a line.
        Schema::table('machines', function (Blueprint $table) {
            $table->string('tag_number', 40)->nullable()->unique();
            $table->foreignId('building_floor_id')->nullable()->constrained('building_floors')->restrictOnDelete();
            $table->string('status', 20)->default('available');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('building_floor_id')->nullable()->constrained('building_floors')->restrictOnDelete();
        });

        // A line setup: one order on one line, with its own copy of the operations.
        Schema::create('line_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->string('stage_key', 40);
            $table->unsignedInteger('hourly_target');
            $table->decimal('efficiency_percent', 5, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'line_id', 'stage_key']);
        });

        Schema::create('line_plan_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name', 100);
            $table->string('machine_type', 60)->nullable();
            $table->decimal('smv', 8, 3);
            $table->unsignedSmallInteger('machines_required')->default(0);
            $table->unsignedSmallInteger('operators_required')->default(0);
            $table->timestamps();
        });

        Schema::create('machine_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_plan_operation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
            $table->index(['machine_id', 'start_date', 'end_date']);
        });

        Schema::create('operator_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_plan_operation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['line_plan_operation_id', 'operator_id']);
        });

        // A saved setup, reused for similar styles.
        Schema::create('line_plan_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('stage_key', 40);
            $table->unsignedInteger('hourly_target');
            $table->decimal('efficiency_percent', 5, 2);
            $table->timestamps();
        });

        Schema::create('line_plan_template_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_plan_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name', 100);
            $table->string('machine_type', 60)->nullable();
            $table->decimal('smv', 8, 3);
            $table->timestamps();
        });

        Schema::table('line_plan_operations', function (Blueprint $table) {
            $table->unsignedSmallInteger('station_no')->nullable();
        });

        // Plans made before stations existed: one station per operation, in sequence.
        DB::statement('UPDATE line_plan_operations SET station_no = r.n FROM (SELECT id, row_number() OVER (PARTITION BY line_plan_id ORDER BY sequence, id) AS n FROM line_plan_operations) r WHERE line_plan_operations.id = r.id');

        Schema::create('operator_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operation_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->timestamps();
            $table->unique(['operator_id', 'operation_id']);
        });

        // Processes of a garment type: the planner's overrides of config/garment_processes.php.
        Schema::create('garment_processes', function (Blueprint $table) {
            $table->id();
            $table->string('garment_type', 40);
            $table->string('process_key', 40);
            $table->string('name', 100);
            $table->unsignedSmallInteger('sequence');
            // The source marks the complicated ones with an asterisk; the meaning is still to be confirmed.
            $table->boolean('complicated')->default(false);
            // Needs expert workers and more machines. Only a hint.
            $table->boolean('delicate')->default(false);
            $table->timestamps();
            $table->unique(['garment_type', 'process_key']);
        });

        Schema::table('lines', function (Blueprint $table) {
            $table->unsignedSmallInteger('machine_capacity')->nullable();
        });

        // An order on one line, over some dates; the machines and operators are entered per process.
        Schema::create('order_line_setups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('target_override')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'line_id']);
        });

        Schema::create('order_line_setup_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_line_setup_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('process_key', 40);
            $table->string('name', 100);
            $table->boolean('complicated')->default(false);
            $table->boolean('delicate')->default(false);
            $table->unsignedSmallInteger('operators')->default(0);
            $table->timestamps();
            $table->unique(['order_line_setup_id', 'process_key']);
        });

        // Machine types are free labels.
        Schema::create('order_line_setup_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_line_setup_process_id')->constrained()->cascadeOnDelete();
            $table->string('machine_type', 60);
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->unique(['order_line_setup_process_id', 'machine_type'], 'setup_machine_unique');
        });

        // Dated history of changes to a line's allocation.
        Schema::create('line_setup_moves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_line_setup_id')->constrained()->cascadeOnDelete();
            $table->date('effective_from');
            $table->string('reason', 255);
            $table->jsonb('before');
            $table->jsonb('after');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('line_setup_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('garment_type', 40);
            $table->timestamps();
        });

        Schema::create('line_setup_template_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_setup_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('process_key', 40);
            $table->string('name', 100);
            $table->boolean('complicated')->default(false);
            $table->boolean('delicate')->default(false);
            $table->unsignedSmallInteger('operators')->default(0);
            // List of {machine_type, quantity}.
            $table->jsonb('machines');
            $table->timestamps();
        });

        // What the line supervisor types each hour. Kept with what a later learning phase needs.
        Schema::create('hourly_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->restrictOnDelete();
            // Stable key of the style's garment type, as it was when the count was typed.
            $table->string('garment_type', 40);
            $table->date('work_date');
            $table->unsignedSmallInteger('day_number');
            // The hour that starts at this time, 0 to 23.
            $table->unsignedSmallInteger('hour');
            $table->unsignedInteger('quantity');
            $table->boolean('overtime')->default(false);
            // Machines on the line that day: assigned from the RP8 pool, and entered in the planner's line setup.
            $table->unsignedSmallInteger('machines_assigned')->default(0);
            $table->unsignedSmallInteger('machines_planned')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['order_id', 'line_id', 'work_date', 'hour']);
            $table->index(['line_id', 'work_date']);
        });

        // Money is an integer in 1/10000 of the quotation's currency; the rate is the BDT value of one unit.
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('style_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->string('status', 16)->default('draft');
            $table->string('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->unsignedInteger('order_quantity');
            $table->unsignedSmallInteger('production_days');
            $table->unsignedSmallInteger('total_lines')->nullable();
            $table->unsignedSmallInteger('lines_required')->nullable();
            $table->unsignedSmallInteger('machines_per_line')->nullable();
            // Pieces per line per hour, typed by hand.
            $table->unsignedInteger('normal_rate')->nullable();
            // Profit per batch: an amount, or a percent of goods plus manufacturing.
            $table->bigInteger('profit_amount')->nullable();
            $table->decimal('profit_percent', 7, 2)->nullable();
            // List of {colour_id, quantity|null}; size id => pieces in one batch.
            $table->jsonb('colours')->nullable();
            $table->jsonb('size_ratio')->nullable();
            // Frozen when the quotation is confirmed; unit_price is the quoted (rounded) price per piece.
            $table->bigInteger('batch_price')->nullable();
            $table->bigInteger('unit_price')->nullable();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            // goods (bill of materials, per batch), lump (lump sum per batch) or cost (manufacturing cost head).
            $table->string('kind', 8);
            $table->unsignedSmallInteger('position');
            // Key of config('quotations.cost_heads') for a cost line.
            $table->string('cost_key', 40)->nullable();
            $table->foreignId('material_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description', 150)->nullable();
            $table->string('unit_label', 20)->nullable();
            $table->decimal('quantity', 14, 4)->nullable();
            $table->bigInteger('unit_price')->nullable();
            $table->bigInteger('amount')->default(0);
            $table->timestamps();
        });

        // The price agreed with the buyer (per piece, in the order's currency) and the days it was priced for.

        // The buyer's approval: the only start check of cutting.

        // Fabric length that became pieces; what was used beyond it is wastage.
        Schema::table('lays', fn (Blueprint $table) => $table->decimal('fabric_cut', 14, 4)->nullable()->after('marker_efficiency'));

        // A bundle is one piece position of a size on the marker; its pieces are numbered by ply.
        Schema::table('bundles', function (Blueprint $table) {
            $table->unsignedSmallInteger('marker_position')->nullable()->after('size_id');
            $table->unsignedInteger('first_piece')->default(1)->after('shade_lot');
        });

        // Pieces are tracked by number only when found defective.
        Schema::table('defect_entries', fn (Blueprint $table) => $table->jsonb('piece_numbers')->nullable());
        Schema::table('bundle_events', fn (Blueprint $table) => $table->jsonb('piece_numbers')->nullable());

        // The one user who records a station or check point.
        Schema::create('station_users', function (Blueprint $table) {
            $table->id();
            $table->string('station_key', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('qc_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('stage_key', 40);
            // The sewing line, for the check at its end.
            $table->foreignId('line_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->unsignedInteger('checked');
            $table->unsignedInteger('defective');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'stage_key']);
        });

        // Defective pieces by the process at fault. What is not reworked, recovered or scrapped is open.
        Schema::create('qc_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_check_id')->constrained()->cascadeOnDelete();
            $table->string('process_key', 40);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('reworked')->default(0);
            $table->unsignedInteger('recovered')->default(0);
            $table->unsignedInteger('scrapped')->default(0);
            $table->timestamps();
        });

        Schema::create('faulty_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_defect_id')->constrained()->cascadeOnDelete();
            $table->string('part', 100);
            $table->string('process_key', 40);
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::table('stage_counts', fn (Blueprint $table) => $table->foreignId('qc_check_id')->nullable()->constrained()->cascadeOnDelete());

        Schema::table('cartons', function (Blueprint $table) {
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->string('dimensions', 60)->nullable();
        });

        // Values the planner types over what is learned, per garment type.
        Schema::create('planner_values', function (Blueprint $table) {
            $table->id();
            $table->string('garment_type', 40);
            // rate, mmp, smv or ramp (config/learning.php).
            $table->string('kind', 10);
            // The process key or ramp day; empty for the garment type itself.
            $table->string('subject', 40)->default('');
            $table->decimal('value', 10, 4);
            $table->timestamps();
            $table->unique(['garment_type', 'kind', 'subject']);
        });

        // Which alerts a person has had; the message itself is a notification.
        Schema::create('alerts_sent', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->timestamp('created_at');
            $table->primary(['user_id', 'key']);
        });

        // Material received, typed per order.
        Schema::create('material_readiness', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('received_on');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'material_id']);
        });
    }

    public function down(): void
    {
        foreach (['alerts_sent', 'material_readiness', 'planner_values', 'faulty_parts', 'qc_defects', 'qc_checks', 'station_users', 'quotation_lines', 'quotations', 'hourly_counts', 'line_setup_template_processes', 'line_setup_templates', 'line_setup_moves', 'order_line_setup_machines', 'order_line_setup_processes', 'order_line_setups', 'garment_processes', 'operator_skills', 'line_plan_template_operations', 'line_plan_templates', 'operator_assignments', 'machine_assignments', 'line_plan_operations', 'line_plans', 'building_floors', 'buildings', 'operators', 'buyer_returns', 'deliveries_out', 'carton_lines', 'cartons', 'packing_lists', 'final_inspections', 'line_hour_outputs', 'stage_counts', 'part_recoveries', 'rework_jobs', 'defect_entries', 'outsourced_jobs', 'defect_codes', 'line_staff', 'bundle_events', 'bundles', 'lay_rolls', 'lays', 'line_allocations', 'operation_breakdowns', 'operations', 'machines', 'lines', 'sections', 'order_stages', 'process_templates'] as $table) {
            DB::statement("drop table if exists {$table} cascade");
        }
    }
};
