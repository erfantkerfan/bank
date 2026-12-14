<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserIdentifierTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['username'])]
    #[TestWith(['acc_id'])]
    public function test_database_reserves_each_identifier_even_after_soft_deletion(string $field): void
    {
        $original = $this->userData('original', 1);
        DB::table('users')->insert($original + ['deleted_at' => now()]);
        $next = $this->userData('other', 2);
        $next[$field] = $original[$field];

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('users')->insert($next);
    }

    #[TestWith(['username', false])]
    #[TestWith(['acc_id', false])]
    #[TestWith(['username', true])]
    #[TestWith(['acc_id', true])]
    public function test_an_identifier_taken_after_validation_returns_a_field_error(string $field, bool $editing): void
    {
        $admin = User::create($this->userData('admin', 1) + ['is_admin' => true, 'is_super_admin' => true]);
        $this->actingAs($admin);
        $member = User::create($this->userData('member', 2));
        $form = $this->userData('candidate', 3) + [
            'password_confirmation' => 'test-password', 'active' => 1, 'is_admin' => 0, 'is_super_admin' => 0,
        ] + array_fill_keys([
            'email', 'faculty_number', 'home_number', 'relation', 'note', 'instalment', 'instalment_force',
            'period', 'period_force', 'loan_row', 'loan_row_force', 'Cheque', 'Cheque_force', 'start_date', 'start_date_force',
        ], null);
        $winner = $this->userData('winner', 4);
        $winner[$field] = $form[$field];
        // Put a competing write between the form's unique check and the SQL write.
        User::saving(static function (User $user) use ($winner) {
            if ($user->username === 'candidate') {
                DB::table('users')->insert($winner);
            }
        });

        $url = $editing ? route('user_edit', $member) : route('register');
        $this->post($url, $form)->assertRedirect()->assertSessionHasErrors($field);
        $this->assertDatabaseHas('users', ['username' => $winner['username'], 'acc_id' => $winner['acc_id']]);
        $this->assertDatabaseMissing('users', ['username' => 'candidate', 'acc_id' => 3]);
        $this->assertDatabaseHas('users', ['id' => $member->id, 'username' => 'member', 'acc_id' => 2]);
    }

    private function userData(string $username, int $account): array
    {
        return [
            'username' => $username, 'acc_id' => $account, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => 'test-password',
        ];
    }
}
