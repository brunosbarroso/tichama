<?php

namespace Tests\Feature;

use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_be_created_without_email_and_with_contact_fields(): void
    {
        $unidade = Unidade::create(['nome' => 'HFM']);
        $setor = $unidade->setores()->create(['nome' => 'Pediatria']);

        $user = User::create([
            'name' => 'Usuário Sem E-mail',
            'username' => 'sememail',
            'password' => 'password',
            'celular' => '11987654321',
            'unidade_id' => $unidade->id,
            'setor_id' => $setor->id,
        ]);

        $user->refresh();

        $this->assertNull($user->email);
        $this->assertSame('11987654321', $user->celular);
        $this->assertTrue($user->unidade->is($unidade));
        $this->assertTrue($user->setor->is($setor));
    }

    public function test_email_is_optional_and_blank_emails_do_not_conflict(): void
    {
        User::factory()->create(['email' => null]);
        $segundo = User::factory()->create(['email' => null]);

        $this->assertNull($segundo->email);
        $this->assertDatabaseCount('users', 2);
    }
}
