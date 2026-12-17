<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctor_commission_recalculations', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->index();
            $table->unsignedBigInteger('doctor_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->string('order_number', 255);
            $table->string('product_name', 255);
            $table->boolean('old_eligible')->nullable();
            $table->decimal('old_rate', 5, 2)->nullable();
            $table->decimal('old_net', 14, 4)->nullable();
            $table->decimal('new_rate', 5, 2);
            $table->decimal('new_net', 14, 4);
            $table->bigInteger('old_cents');
            $table->bigInteger('new_cents');
            $table->string('net_source', 40);
            $table->string('scope', 20);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->date('period_from');
            $table->date('period_to');
            $table->string('actor', 100);
            $table->timestamp('created_at');
            $table->index(['doctor_id', 'order_id']);
            $table->index(['doctor_id', 'created_at']);
            $table->unique(['batch_id','order_item_id'], 'f19_recalc_batch_item');
        });
    }

    public function down(): void
    {
        if (DB::table('doctor_commission_recalculations')->exists()) {
            throw new \RuntimeException('Sono presenti ricalcoli: non eliminare lo storico.');
        }
        Schema::dropIfExists('doctor_commission_recalculations');
    }
};
