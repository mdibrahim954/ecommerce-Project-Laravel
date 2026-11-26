<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    /** @return array<string, mixed> */
    private function details(array $overrides = []): array
    {
        return ['name' => 'Rafi Islam', 'email' => 'rafi@example.com', 'phone' => '01811111111', 'role' => 'author', 'is_active' => '1', 'password' => 'secret123', 'password_confirmation' => 'secret123', ...$overrides];
    }

    public function test_super_admin_can_add_edit_and_remove_a_user(): void
    {
        $this->actingAs($this->superAdmin)->post('/admin/users', $this->details())->assertSessionHasNoErrors();
        $user = User::query()->firstWhere('email', 'rafi@example.com');
        $this->assertSame(UserRole::Author, $user->role);
        $this->assertTrue(Hash::check('secret123', $user->password));

        $this->put("/admin/users/{$user->id}", $this->details(['name' => 'Rafi Hasan', 'role' => 'moderator']))->assertSessionHasNoErrors();
        $this->assertSame(['Rafi Hasan', UserRole::Moderator], [$user->refresh()->name, $user->role]);

        $order = Order::factory()->for($user)->create();
        $this->delete("/admin/users/{$user->id}")->assertSessionHas('status');
        $this->assertModelMissing($user);
        $this->assertNull($order->refresh()->user_id);
    }

    public function test_role_status_and_password_can_be_changed(): void
    {
        $user = User::factory()->create();
        $token = $user->remember_token;
        $this->actingAs($this->superAdmin);

        $this->patch("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame(UserRole::Admin, $user->refresh()->role);
        $this->assertNotSame($token, $user->remember_token);

        $this->patch("/admin/users/{$user->id}/status", ['is_active' => '0']);
        $this->assertFalse($user->refresh()->is_active);

        $this->put("/admin/users/{$user->id}/password", ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrorsIn('password', ['password']);
        $this->put("/admin/users/{$user->id}/password", ['password' => 'brandnew1', 'password_confirmation' => 'brandnew1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brandnew1', $user->refresh()->password));
    }

    public function test_reset_link_can_be_emailed(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($this->superAdmin)->post("/admin/users/{$user->id}/reset-link")->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_the_last_super_admin_is_protected(): void
    {
        $other = User::factory()->superAdmin()->create();
        $this->actingAs($this->superAdmin)->patch("/admin/users/{$other->id}/role", ['role' => 'admin'])->assertSessionHasNoErrors();

        $this->patch("/admin/users/{$this->superAdmin->id}/role", ['role' => 'customer'])->assertForbidden();
        $this->delete("/admin/users/{$this->superAdmin->id}")->assertForbidden();
        $this->put("/admin/users/{$this->superAdmin->id}", $this->details(['email' => 'me@example.com', 'role' => 'customer', 'is_active' => '0']))->assertSessionHasNoErrors();
        $this->assertSame([UserRole::SuperAdmin, true], [$this->superAdmin->refresh()->role, $this->superAdmin->is_active]);
    }

    public function test_admin_cannot_touch_equal_or_higher_roles_or_grant_them(): void
    {
        $admin = User::factory()->admin()->create();
        $peer = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $this->actingAs($admin);

        foreach ([$peer, $this->superAdmin] as $target) {
            $this->get("/admin/users/{$target->id}/edit")->assertForbidden();
            $this->put("/admin/users/{$target->id}", $this->details())->assertForbidden();
            $this->patch("/admin/users/{$target->id}/role", ['role' => 'customer'])->assertForbidden();
            $this->put("/admin/users/{$target->id}/password", ['password' => 'secret123', 'password_confirmation' => 'secret123'])->assertForbidden();
            $this->post("/admin/users/{$target->id}/reset-link")->assertForbidden();
            $this->delete("/admin/users/{$target->id}")->assertForbidden();
        }

        $this->patch("/admin/users/{$customer->id}/role", ['role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->post('/admin/users', $this->details(['role' => 'admin']))->assertSessionHasErrors('role');
        $this->put("/admin/users/{$customer->id}", $this->details(['role' => 'admin']))->assertSessionHasErrors('role');
        $this->patch("/admin/users/{$customer->id}/role", ['role' => 'moderator'])->assertSessionHasNoErrors();
        $this->get('/admin/roles')->assertForbidden();
        $this->put('/admin/roles', ['permissions' => ['admin' => ['settings']]])->assertForbidden();
    }

    public function test_moderator_manages_customers_but_not_authors(): void
    {
        $author = User::factory()->author()->create();
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())->delete("/admin/users/{$author->id}")->assertForbidden();
        $this->patch("/admin/users/{$customer->id}/role", ['role' => 'author'])->assertSessionHasErrors('role');
        $this->patch("/admin/users/{$customer->id}/status", ['is_active' => '0'])->assertSessionHasNoErrors();
    }

    public function test_each_role_reaches_only_its_own_areas(): void
    {
        $areas = ['dashboard' => '/admin', 'orders' => '/admin/orders', 'products' => '/admin/products', 'users' => '/admin/users', 'menus' => '/admin/menus', 'settings' => '/admin/settings', 'pages' => '/admin/pages'];
        $allowed = [
            'superAdmin' => array_keys($areas),
            'admin' => array_keys($areas),
            'moderator' => ['dashboard', 'orders', 'users'],
            'author' => ['products', 'pages'],
        ];

        foreach ($allowed as $state => $reachable) {
            $this->actingAs(User::factory()->{$state}()->create());

            foreach ($areas as $area => $url) {
                $expected = in_array($area, $reachable, true) ? 200 : ($area === 'dashboard' ? 302 : 403);
                $this->assertSame($expected, $this->get($url)->status(), "{$state} {$url}");
            }
        }

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_staff_without_dashboard_lands_on_their_first_area(): void
    {
        $this->actingAs(User::factory()->author()->create())->get('/admin')->assertRedirect(route('admin.products.index'));
    }

    public function test_super_admin_can_change_what_a_role_may_do(): void
    {
        $author = User::factory()->author()->create();

        $this->actingAs($this->superAdmin)->get('/admin/roles')->assertOk();
        $this->put('/admin/roles', ['permissions' => ['author' => ['menus'], 'super_admin' => [], 'customer' => ['settings']]])->assertSessionHasNoErrors();

        $this->actingAs($author)->get('/admin/menus')->assertOk();
        $this->get('/admin/products')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/admin/settings')->assertOk();
    }

    public function test_user_pages_open_and_filter(): void
    {
        $author = User::factory()->author()->create(['name' => 'Only Author']);
        User::factory()->create(['name' => 'Some Customer']);

        $this->actingAs($this->superAdmin)->get('/admin/users?role=author')->assertOk()->assertSee('Only Author')->assertDontSee('Some Customer');
        $this->get('/admin/users?q=Some')->assertSee('Some Customer')->assertDontSee('Only Author');
        $this->get('/admin/users/create')->assertOk();
        $this->get("/admin/users/{$author->id}/edit")->assertOk();
        $this->get("/admin/users/{$this->superAdmin->id}/edit")->assertOk()->assertDontSee('Set new password');
    }
}
