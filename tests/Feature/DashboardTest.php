<?php

use App\Enums\Perfil;
use App\Models\Associacao;
use App\Models\Membro;
use App\Models\Ofx;
use App\Models\Resumo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated admin or director users can visit the dashboard', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('authenticated member users can visit the dashboard', function () {
    $user = User::factory()->membro()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('unapproved member sees pending approval alert on dashboard', function () {
    $user = User::factory()->membro()->create();
    // By default, the member created has ind_aprovado = false.
    expect($user->membro->ind_aprovado)->toBeFalse();

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('Aprovação Pendente');
    $response->assertSee('Sua vinculação à associação');
    $response->assertSee('está aguardando aprovação');
});

test('approved member with pending payments sees debtor status on dashboard', function () {
    // Create an approved member
    $user = User::factory()->membro()->create();
    $membro = $user->membro;
    $membro->update(['ind_aprovado' => true]);

    // Create an OFX import and an unpaid Resumo for this member
    $ofx = Ofx::factory()->create(['idt_associacao' => $membro->idt_associacao]);
    $membro->associacao->update(['des_chave_pix' => '123.456.789-00']);
    $user->refresh();
    Resumo::factory()->create([
        'idt_ofx' => $ofx->idt_ofx,
        'idt_membro' => $membro->idt_membro,
        'ind_pago' => false,
        'val_total' => 150.00,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('Pendente de pagamento');
    $response->assertSee('Realize o pagamento');
    $response->assertSee('R$ 150,00');
});

test('admin sees location and gate photo icons next to all approved members regardless of payment status', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();
    $ofx = Ofx::factory()->create(['idt_associacao' => $associacao->idt_associacao]);

    $fotoAdimplente = UploadedFile::fake()->image('portao-adimplente.jpg')->store('membros/portoes', 'public');
    $fotoInadimplente = UploadedFile::fake()->image('portao-inadimplente.jpg')->store('membros/portoes', 'public');
    $fotoHonorario = UploadedFile::fake()->image('portao-honorario.jpg')->store('membros/portoes', 'public');

    $membroAdimplente = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'nom_membro' => 'Membro Adimplente Com Dados',
        'tip_associado' => Perfil::MEMBRO,
        'ind_aprovado' => true,
        'num_latitude' => -15.7900001,
        'num_longitude' => -47.8800001,
        'arq_foto_portao' => $fotoAdimplente,
    ]);

    Resumo::factory()->create([
        'idt_ofx' => $ofx->idt_ofx,
        'idt_membro' => $membroAdimplente->idt_membro,
        'num_ano' => (int) date('Y'),
        'num_mes' => (int) date('n'),
        'val_total' => 500.00,
        'ind_pago' => true,
    ]);

    $membroInadimplente = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'nom_membro' => 'Membro Inadimplente Com Dados',
        'tip_associado' => Perfil::MEMBRO,
        'ind_aprovado' => true,
        'num_latitude' => -15.7900002,
        'num_longitude' => -47.8800002,
        'arq_foto_portao' => $fotoInadimplente,
    ]);

    $membroHonorario = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'nom_membro' => 'Membro Honorario Com Dados',
        'tip_associado' => Perfil::HONORARIO,
        'ind_aprovado' => true,
        'num_latitude' => -15.7900003,
        'num_longitude' => -47.8800003,
        'arq_foto_portao' => $fotoHonorario,
    ]);

    $membroSemDados = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'nom_membro' => 'Membro Sem Localizacao',
        'tip_associado' => Perfil::MEMBRO,
        'ind_aprovado' => true,
        'num_latitude' => null,
        'num_longitude' => null,
        'arq_foto_portao' => null,
    ]);

    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Abrir localização de Membro Adimplente Com Dados no Google Maps')
        ->assertSee('Ver foto do portão de Membro Adimplente Com Dados')
        ->assertSee($membroAdimplente->urlFotoPortao())
        ->assertSee('Abrir localização de Membro Inadimplente Com Dados no Google Maps')
        ->assertSee('Ver foto do portão de Membro Inadimplente Com Dados')
        ->assertSee($membroInadimplente->urlFotoPortao())
        ->assertSee('Abrir localização de Membro Honorario Com Dados no Google Maps')
        ->assertSee('Ver foto do portão de Membro Honorario Com Dados')
        ->assertSee($membroHonorario->urlFotoPortao())
        ->assertSee('Membro Sem Localizacao')
        ->assertSee('Localização de Membro Sem Localizacao não cadastrada')
        ->assertSee('Foto do portão de Membro Sem Localizacao não cadastrada')
        ->assertDontSee('Abrir localização de Membro Sem Localizacao no Google Maps')
        ->assertDontSee('Ver foto do portão de Membro Sem Localizacao');
});

test('director sees icons only for approved members of own association and cannot open other association photo', function () {
    Storage::fake('public');

    $diretor = User::factory()->diretor()->create();
    $diretor->membro->update(['ind_aprovado' => true]);
    $assocPropria = $diretor->membro->idt_associacao;
    $assocOutra = Associacao::factory()->create()->idt_associacao;

    $fotoPropria = UploadedFile::fake()->image('portao-proprio.jpg')->store('membros/portoes', 'public');
    $fotoOutra = UploadedFile::fake()->image('portao-outro.jpg')->store('membros/portoes', 'public');

    $membroProprio = Membro::factory()->create([
        'idt_associacao' => $assocPropria,
        'nom_membro' => 'Associado Local',
        'ind_aprovado' => true,
        'num_latitude' => -15.7911111,
        'num_longitude' => -47.8811111,
        'arq_foto_portao' => $fotoPropria,
    ]);

    $membroOutro = Membro::factory()->create([
        'idt_associacao' => $assocOutra,
        'nom_membro' => 'Associado Externo',
        'ind_aprovado' => true,
        'num_latitude' => -15.7922222,
        'num_longitude' => -47.8822222,
        'arq_foto_portao' => $fotoOutra,
    ]);

    $this->actingAs($diretor);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Abrir localização de Associado Local no Google Maps')
        ->assertSee('Ver foto do portão de Associado Local')
        ->assertDontSee('Associado Externo');

    Volt::test('pages.dashboard')
        ->call('abrirFotoPortao', $membroOutro->idt_membro)
        ->assertNotDispatched('open-modal')
        ->assertSet('fotoModalUrl', null);

    Volt::test('pages.dashboard')
        ->call('abrirFotoPortao', $membroProprio->idt_membro)
        ->assertDispatched('open-modal', name: 'foto-portao-modal')
        ->assertSet('fotoModalNome', 'Associado Local');
});

test('approved member and honorario see own location and gate photo icons on dashboard', function (Perfil $perfil) {
    Storage::fake('public');

    $user = User::factory()->create(['role' => $perfil]);
    $foto = UploadedFile::fake()->image('meu-portao.jpg')->store('membros/portoes', 'public');
    $membro = $user->membro;
    $membro->update([
        'tip_associado' => $perfil,
        'ind_aprovado' => true,
        'num_latitude' => -15.7933333,
        'num_longitude' => -47.8833333,
        'arq_foto_portao' => $foto,
    ]);

    $outroMembro = Membro::factory()->create([
        'idt_associacao' => $membro->idt_associacao,
        'ind_aprovado' => true,
        'arq_foto_portao' => UploadedFile::fake()->image('outro-portao.jpg')->store('membros/portoes', 'public'),
    ]);

    $this->actingAs($user->fresh());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee("Abrir localização de {$membro->nom_membro} no Google Maps")
        ->assertSee("Ver foto do portão de {$membro->nom_membro}");

    Volt::test('pages.dashboard')
        ->call('abrirFotoPortao', $outroMembro->idt_membro)
        ->assertNotDispatched('open-modal')
        ->assertSet('fotoModalUrl', null);

    Volt::test('pages.dashboard')
        ->call('abrirFotoPortao', $membro->idt_membro)
        ->assertDispatched('open-modal', name: 'foto-portao-modal')
        ->assertSet('fotoModalNome', $membro->nom_membro);
})->with([
    'membro' => [Perfil::MEMBRO],
    'honorario' => [Perfil::HONORARIO],
]);
