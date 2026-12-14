<?php

use App\Enums\Perfil;
use App\Models\Associacao;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeInOrder(['Identificação', 'Endereço', 'Contatos', 'Associação']);
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('member profile can update coordinates, gate photo and sync user without altering admin fields', function () {
    Storage::fake('public');

    $user = User::factory()->membro()->create();
    $membro = $user->membro;
    $outraAssociacao = Associacao::factory()->create();
    $cpfOriginal = $membro->num_cpf_membro;
    $associacaoOriginal = $membro->idt_associacao;
    $foto = UploadedFile::fake()->image('portao-perfil.jpg', 640, 480);

    $membro->update(['dat_adesao' => '2025-02-01']);

    $this->actingAs($user);

    Volt::test('pages.membros.form', ['membro' => $membro, 'modoPerfil' => true])
        ->set('nom_membro', 'Maria Atualizada')
        ->set('eml_membro', 'maria.nova@example.com')
        ->set('end_numero', '12B')
        ->set('num_latitude', '-15,7938890')
        ->set('num_longitude', '-47,8827780')
        ->set('fotoPortao', $foto)
        // Tentativa de adulterar campos administrativos (incluindo data de adesão)
        ->set('tip_associado', Perfil::ADMIN->value)
        ->set('idt_associacao', $outraAssociacao->idt_associacao)
        ->set('num_cpf_membro', '111.111.111-11')
        ->set('dat_adesao', '2026-12-01')
        ->call('salvar')
        ->assertHasNoErrors()
        ->assertDispatched('profile-updated');

    $user->refresh();
    $membro->refresh();

    expect($user->name)->toBe('Maria Atualizada')
        ->and($user->email)->toBe('maria.nova@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($membro->nom_membro)->toBe('Maria Atualizada')
        ->and($membro->eml_membro)->toBe('maria.nova@example.com')
        ->and($membro->end_numero)->toBe('12')
        ->and($membro->end_complemento)->toContain('Lote B')
        ->and((string) $membro->num_latitude)->toBe('-15.7938890')
        ->and((string) $membro->num_longitude)->toBe('-47.8827780')
        ->and($membro->arq_foto_portao)->not->toBeNull()
        // Campos administrativos preservados
        ->and($membro->tip_associado)->toBe(Perfil::MEMBRO)
        ->and($membro->idt_associacao)->toBe($associacaoOriginal)
        ->and($membro->num_cpf_membro)->toBe($cpfOriginal)
        ->and($membro->dat_adesao->format('Y-m-d'))->toBe('2025-02-01');

    Storage::disk('public')->assertExists($membro->arq_foto_portao);
});

test('director can update own join date in profile while keeping association locked and blocking admin promotion', function () {
    $diretor = User::factory()->diretor()->create();
    $membro = $diretor->membro;
    $outraAssociacao = Associacao::factory()->create();
    $associacaoOriginal = $membro->idt_associacao;
    $membro->update(['dat_adesao' => '2025-01-01']);

    $this->actingAs($diretor);

    // Não pode se promover a Administrador
    Volt::test('pages.membros.form', ['membro' => $membro, 'modoPerfil' => true])
        ->set('tip_associado', Perfil::ADMIN->value)
        ->call('salvar')
        ->assertHasErrors(['tip_associado']);

    // Pode alterar a própria data de adesão e manter associação bloqueada
    Volt::test('pages.membros.form', ['membro' => $membro, 'modoPerfil' => true])
        ->set('idt_associacao', $outraAssociacao->idt_associacao)
        ->set('tip_associado', Perfil::DIRETOR->value)
        ->set('dat_adesao', '2025-06-15')
        ->call('salvar')
        ->assertHasNoErrors();

    $membro->refresh();

    expect($membro->idt_associacao)->toBe($associacaoOriginal)
        ->and($membro->tip_associado)->toBe(Perfil::DIRETOR)
        ->and($membro->dat_adesao->format('Y-m-d'))->toBe('2025-06-15');
});

test('member profile keeps email verification when email is unchanged', function () {
    $user = User::factory()->membro()->create();

    $this->actingAs($user);

    Volt::test('pages.membros.form', ['membro' => $user->membro, 'modoPerfil' => true])
        ->set('nom_membro', 'Mesmo Email')
        ->set('eml_membro', $user->email)
        ->call('salvar')
        ->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull()
        ->and($user->name)->toBe('Mesmo Email');
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
