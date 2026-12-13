<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $roleTable = config('permission.table_names.roles');
        $rolePivotTable = config('permission.table_names.model_has_roles');
        $permissionPivotTable = config('permission.table_names.role_has_permissions');

        DB::transaction(function () use ($roleTable, $rolePivotTable, $permissionPivotTable): void {
            $oldRoles = DB::table($roleTable)->where('name', 'editeur')->get();

            foreach ($oldRoles as $oldRole) {
                $newRoleId = DB::table($roleTable)
                    ->where('name', 'communication')
                    ->where('guard_name', $oldRole->guard_name)
                    ->value('id');

                if (! $newRoleId) {
                    DB::table($roleTable)
                        ->where('id', $oldRole->id)
                        ->update(['name' => 'communication']);

                    continue;
                }

                DB::table($rolePivotTable)
                    ->where('role_id', $oldRole->id)
                    ->orderBy('model_type')
                    ->orderBy('model_id')
                    ->get(['model_type', 'model_id'])
                    ->each(fn (object $assignment) => DB::table($rolePivotTable)->insertOrIgnore([
                        'role_id' => $newRoleId,
                        'model_type' => $assignment->model_type,
                        'model_id' => $assignment->model_id,
                    ]));

                DB::table($permissionPivotTable)
                    ->where('role_id', $oldRole->id)
                    ->get(['permission_id'])
                    ->each(fn (object $permission) => DB::table($permissionPivotTable)->insertOrIgnore([
                        'role_id' => $newRoleId,
                        'permission_id' => $permission->permission_id,
                    ]));

                DB::table($roleTable)->where('id', $oldRole->id)->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // This data migration is intentionally forward-only to avoid splitting merged role assignments.
    }
};
