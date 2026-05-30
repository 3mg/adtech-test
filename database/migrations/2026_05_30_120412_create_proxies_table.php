<?php

use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('proxies', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default(ProxyType::Http->value);
            $table->string('host');
            $table->unsignedInteger('port');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->text('config')->nullable();
            $table->string('unique_hash', 64)->storedAs(
                "sha2(concat_ws('|', `host`, `port`, coalesce(`username`, ''), coalesce(`password`, ''), coalesce(`config`, '')), 256)"
            );
            $table->string('status')->default(ProxyStatus::Unchecked->value);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->unique('unique_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proxies');
    }
};
