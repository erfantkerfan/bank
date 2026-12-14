<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_password_change_keeps_password_fields_out_of_session_input(): void
    {
        $member = User::create([
            'username' => 'member', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => bcrypt('test-current-password'),
        ]);

        $this->actingAs($member)->from(route('setpassword_form'))->post(route('setpassword'), [
            'oldpassword' => 'test-current-password',
            'password' => 'test-new-password',
            'password_confirmation' => 'mistyped-confirmation',
        ])->assertRedirect(route('setpassword_form'))
            ->assertSessionHasErrors('password')
            ->assertSessionDoesntHaveErrors('oldpassword')
            ->assertSessionMissing(['_old_input.oldpassword', '_old_input.password', '_old_input.password_confirmation']);
    }
}
