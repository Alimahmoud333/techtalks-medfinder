<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the already-executed users table. It never edits the original
 * users migration, and every existing row and column is preserved.
 *
 * Order matters: this runs AFTER the pharmacies table exists, because
 * users.pharmacy_id references pharmacies.id while pharmacies.owner_id
 * references users.id (a circular dependency that is resolved by creating
 * pharmacies first and adding this foreign key afterwards).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->setRoleEnum(['customer', 'pharmacy_owner', 'pharmacy_staff', 'admin']);

        Schema::table('users', function (Blueprint $table) {
            // Only pharmacy_staff use this column. nullOnDelete() keeps the user
            // account if a pharmacy is deleted; the authorization layer denies
            // access to a staff member who has no pharmacy.
            $table->foreignId('pharmacy_id')
                ->nullable()
                ->after('role')
                ->constrained('pharmacies')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if ($this->isMySql()) {
                $table->dropForeign(['pharmacy_id']);
            }

            $table->dropColumn('pharmacy_id');
        });

        // The old enum has no pharmacy_staff value, so demote those users first.
        DB::table('users')->where('role', 'pharmacy_staff')->update(['role' => 'customer']);

        $this->setRoleEnum(['customer', 'pharmacy_owner', 'admin']);
    }

    /**
     * Redefine the role enum while keeping NOT NULL and DEFAULT 'customer'.
     *
     * MySQL/MariaDB: an explicit MODIFY (existing values are kept).
     * Other drivers (SQLite used by the test suite): Laravel's column change.
     *
     * @param  list<string>  $roles
     */
    private function setRoleEnum(array $roles): void
    {
        if ($this->isMySql()) {
            $list = implode(',', array_map(fn (string $role) => "'{$role}'", $roles));

            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM({$list}) NOT NULL DEFAULT 'customer'");

            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->default('customer')->change();
        });
    }

    private function isMySql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
