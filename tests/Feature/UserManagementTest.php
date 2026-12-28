<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function newUser(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Editor Baru',
            'email' => 'Baru@Example.com',
            'role' => 'editor',
            'password' => 'rahasia123',
        ], $overrides);
    }

    public function test_svp_can_open_the_users_page_but_editor_cannot(): void
    {
        $svp = User::factory()->svp()->create(['name' => 'Bu Supervisor']);
        User::factory()->editor()->create(['name' => 'Pak Editor']);

        $this->actingAs($svp)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Bu Supervisor')
            ->assertSee('Pak Editor');

        $this->actingAs(User::factory()->editor()->create())
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_svp_can_add_an_editor_with_a_hashed_password_and_lowercase_email(): void
    {
        $svp = User::factory()->svp()->create();

        $this->actingAs($svp)->post(route('users.store'), $this->newUser())
            ->assertRedirect(route('users.index'))
            ->assertSessionHasNoErrors();

        $created = User::where('email', 'baru@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame(Role::Editor, $created->role);
        $this->assertTrue(Hash::check('rahasia123', $created->password));
    }

    public function test_svp_can_add_another_svp(): void
    {
        $svp = User::factory()->svp()->create();

        $this->actingAs($svp)->post(route('users.store'), $this->newUser(['role' => 'svp', 'email' => 'svp2@example.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Role::Svp, User::where('email', 'svp2@example.com')->first()->role);
    }

    public function test_duplicate_email_short_password_and_bad_role_are_rejected(): void
    {
        $svp = User::factory()->svp()->create();
        User::factory()->editor()->create(['email' => 'ada@example.com']);

        $this->actingAs($svp)->post(route('users.store'), $this->newUser(['email' => 'ADA@example.com']))
            ->assertSessionHasErrors('email');

        $this->actingAs($svp)->post(route('users.store'), $this->newUser(['password' => 'pendek']))
            ->assertSessionHasErrors('password');

        $this->actingAs($svp)->post(route('users.store'), $this->newUser(['role' => 'admin']))
            ->assertSessionHasErrors('role');
    }

    public function test_editor_cannot_create_or_delete_users(): void
    {
        $editor = User::factory()->editor()->create();
        $other = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('users.store'), $this->newUser())->assertForbidden();
        $this->actingAs($editor)->delete(route('users.destroy', $other))->assertForbidden();

        $this->assertNotNull($other->fresh());
    }

    public function test_deleting_an_editor_keeps_their_videos(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();
        $video = Video::factory()->create(['assigned_to' => $editor->id, 'created_by' => $svp->id]);

        $this->actingAs($svp)->delete(route('users.destroy', $editor))
            ->assertRedirect(route('users.index'));

        $this->assertNull(User::find($editor->id));
        $this->assertNotNull($video->fresh());
        $this->assertNull($video->fresh()->assigned_to);
    }

    public function test_svp_cannot_delete_their_own_account(): void
    {
        $svp = User::factory()->svp()->create();
        User::factory()->svp()->create();

        $this->actingAs($svp)->delete(route('users.destroy', $svp))
            ->assertSessionHasErrors('status');

        $this->assertNotNull($svp->fresh());
    }

    public function test_one_svp_can_delete_another_svp(): void
    {
        $svp = User::factory()->svp()->create();
        $other = User::factory()->svp()->create();

        $this->actingAs($svp)->delete(route('users.destroy', $other))
            ->assertSessionHasNoErrors();

        $this->assertNull(User::find($other->id));
    }
}
