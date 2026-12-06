<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/test/admin', function () {
            return response()->json(['status' => 'ok']);
        })->middleware([
            'auth:sanctum',
            'active',
            'role:admin',
        ]);
    }

    private function makeUser(
        string $role,
        bool $active = true
    ): User {
        $user = new User();

        $user->active = $active;

        $user->setRelation('role', new Role([
            'name' => $role,
        ]));

        return $user;
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/api/v1/test/admin')
            ->assertStatus(401);
    }

    public function test_customer_is_forbidden(): void
    {
        Sanctum::actingAs($this->makeUser('customer'));

        $this->getJson('/api/v1/test/admin')
            ->assertStatus(403);
    }

    public function test_employee_is_forbidden(): void
    {
        Sanctum::actingAs($this->makeUser('employee'));

        $this->getJson('/api/v1/test/admin')
            ->assertStatus(403);
    }

    public function test_admin_is_allowed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/v1/test/admin')
            ->assertStatus(200);
    }

    public function test_inactive_admin_is_forbidden(): void
    {
        Sanctum::actingAs(
            $this->makeUser('admin', false)
        );

        $this->getJson('/api/v1/test/admin')
            ->assertStatus(403);
    }

    public function test_customer_cannot_view_another_order(): void
    {
        $user = $this->makeUser('customer');
        $user->id = 1;

        $order = new \App\Models\Order();
        $order->user_id = 2;

        $policy = new \App\Policies\OrderPolicy();

        $this->assertFalse($policy->view($user, $order));

        $order->user_id = 1;

        $this->assertTrue($policy->view($user, $order));
    }

    // Rechazar invitados en endpoints administrativos
    public function test_guest_cannot_access_real_admin_endpoints(): void
    {
        $endpoints = [
            '/api/v1/admin/users',
            '/api/v1/admin/products',
            '/api/v1/admin/inventory',
            '/api/v1/admin/payments',
        ];

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)
                ->assertStatus(401);
        }
    }
    // Rechazar clientes en endpoints administrativos

    public function test_customer_cannot_access_real_admin_endpoints(): void
    {
        Sanctum::actingAs($this->makeUser('customer'));

        $endpoints = [
            '/api/v1/admin/users',
            '/api/v1/admin/products',
            '/api/v1/admin/inventory',
            '/api/v1/admin/payments',
        ];

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)
                ->assertStatus(403);
        }
    }

    // Rechazar empleados en endpoints administrativos
    public function test_employee_cannot_access_real_admin_endpoints(): void
{
    Sanctum::actingAs($this->makeUser('employee'));

    $endpoints = [
        '/api/v1/admin/users',
        '/api/v1/admin/products',
        '/api/v1/admin/inventory',
        '/api/v1/admin/payments',
    ];

    foreach ($endpoints as $endpoint) {
        $this->getJson($endpoint)
            ->assertStatus(403);
    }
}
}
