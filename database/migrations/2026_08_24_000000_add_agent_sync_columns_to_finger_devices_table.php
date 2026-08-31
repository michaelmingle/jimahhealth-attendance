<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddAgentSyncColumnsToFingerDevicesTable extends Migration
{
    public function up()
    {
        Schema::table('finger_devices', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('serialNumber');
        });

        // Raw statement instead of Blueprint::change() to avoid requiring doctrine/dbal.
        DB::statement('ALTER TABLE finger_devices MODIFY serialNumber VARCHAR(255) NULL');
    }

    public function down()
    {
        Schema::table('finger_devices', function (Blueprint $table) {
            $table->dropColumn('last_seen_at');
        });

        DB::statement('ALTER TABLE finger_devices MODIFY serialNumber VARCHAR(255) NOT NULL');
    }
}
