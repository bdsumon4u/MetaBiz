<?php

declare(strict_types=1);

use App\Enums\DomainStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id()->startingValue(1001);
            $table->binary('ulid', 16)->unique();
            $table->string('domain')->unique();
            $table->string('name')->index();
            $table->string('email')->unique();
            $table->string('phone')->unique();
            $table->longText('about')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('domain');
            $table->string('token');
            $table->string('status')->default(DomainStatus::PENDING);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'domain']);
            $table->index(['tenant_id', 'is_primary']);
        });

        Schema::create('tenant_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_owner')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
        });

        // Add a unique constraint on domain where status is VERIFIED
        // This ensures only one tenant can verify a domain
        // Note: This uses a partial unique index which is supported by PostgreSQL and MySQL 8.0+
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            // PostgreSQL supports partial unique indexes
            DB::statement('CREATE UNIQUE INDEX tenant_domains_domain_verified_unique ON tenant_domains (domain) WHERE status = \'verified\'');
        } elseif ($driver === 'mysql' && version_compare(DB::select('SELECT VERSION() as version')[0]->version, '8.0.0', '>=')) {
            // MySQL 8.0+ supports functional indexes
            DB::statement('CREATE UNIQUE INDEX tenant_domains_domain_verified_unique ON tenant_domains (domain, (CASE WHEN status = \'verified\' THEN 1 ELSE NULL END))');
        }
        // For other databases or older MySQL versions, the application-level check in markAsVerified() will enforce this
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_user');
        Schema::dropIfExists('tenant_domains');
        Schema::dropIfExists('tenants');
    }
};
