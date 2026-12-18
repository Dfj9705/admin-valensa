<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('productos', 'slug')) {
            Schema::table('productos', fn (Blueprint $t) => $t->string('slug', 191)->nullable()->unique());
        }
        Producto::whereNull('slug')->chunkById(200, function ($items) {
            foreach ($items as $item) {
                $item->getConnection()->table('productos')->where('pro_id', $item->getKey())
                    ->update(['slug' => $item->newSlug()]);
            }
        }, 'pro_id');
    }

    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $t) => $t->dropUnique(['slug']));
        Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('slug'));
    }
};
