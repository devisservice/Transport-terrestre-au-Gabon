<?php

namespace Tests\Feature\Authorization;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matrice complète rôle × permission vérifiée au niveau du Gate.
 */
class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{UserRole, list<Permission>}>
     */
    public static function grantedPermissions(): array
    {
        return [
            'administrateur transporteur' => [UserRole::CompanyAdmin, Permission::cases()],
            'superviseur' => [UserRole::Supervisor, [Permission::ManageNetwork, Permission::SellTickets, Permission::CancelBookings, Permission::BoardPassengers, Permission::ViewReports]],
            'agent' => [UserRole::AgencyAgent, [Permission::SellTickets, Permission::BoardPassengers]],
        ];
    }

    /**
     * @param  list<Permission>  $granted
     */
    #[DataProvider('grantedPermissions')]
    public function test_role_has_exactly_its_permissions(UserRole $role, array $granted): void
    {
        $user = $this->staff(Company::factory()->create(), $role);

        foreach (Permission::cases() as $permission) {
            $this->assertSame(
                in_array($permission, $granted, true),
                $user->can($permission->value),
                "{$role->value} / {$permission->value}",
            );
        }
    }

    public function test_platform_admin_passes_every_permission(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value), $permission->value);
        }
    }
}
