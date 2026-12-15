<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

// The validators' "unique" checks race without these. Soft-deleted rows count, as in the validators.
// Fails if duplicates already exist: rename or merge those rows first.
class AddUniqueCodes extends Migration
{
    private const COLUMNS = [
        'products' => 'code',
        'purchases' => 'code',
        'sales' => 'code',
        'clients' => 'legal_document_code',
        'suppliers' => 'legal_document_code',
    ];

    public function up()
    {
        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->unique($column);
            });
        }
    }

    public function down()
    {
        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique([$column]);
            });
        }
    }
}
