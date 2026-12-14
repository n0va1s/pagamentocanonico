<?php

use App\Enums\Perfil;
use App\Models\Associacao;
use App\Models\Membro;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

test('pagina de novo membro exibe blocos de identificacao, endereco, contatos e associacao', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get(route('membros.create'))
        ->assertOk()
        ->assertSeeInOrder([
            'Identificação',
            'Endereço',
            'Usar minha localização atual',
            'Latitude',
            'Longitude',
            'Ver no Google Maps',
            'Contatos',
            'Associação',
            'Tipo de associação',
        ]);
});

test('cadastro de novo membro exige latitude, longitude e foto do portao', function () {
    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();

    $this->actingAs($admin);

    Volt::test('pages.membros.form')
        ->set('idt_associacao', $associacao->idt_associacao)
        ->set('nom_membro', 'Maria da Silva')
        ->set('num_cpf_membro', fake('pt_BR')->unique()->cpf())
        ->set('eml_membro', 'maria.silva@example.com')
        ->set('tip_associado', Perfil::MEMBRO->value)
        ->call('salvar')
        ->assertHasErrors([
            'num_latitude' => 'required',
            'num_longitude' => 'required',
            'fotoPortao' => 'required',
        ]);

    expect(Membro::where('eml_membro', 'maria.silva@example.com')->exists())->toBeFalse();
});

test('cadastro de novo membro valida faixa de coordenadas e formato de imagem', function () {
    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();

    $this->actingAs($admin);

    Volt::test('pages.membros.form')
        ->set('idt_associacao', $associacao->idt_associacao)
        ->set('nom_membro', 'Carlos Souza')
        ->set('num_cpf_membro', fake('pt_BR')->unique()->cpf())
        ->set('eml_membro', 'carlos.souza@example.com')
        ->set('num_latitude', '95.123456')
        ->set('num_longitude', '-185.654321')
        ->set('fotoPortao', UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'))
        ->set('tip_associado', Perfil::MEMBRO->value)
        ->call('salvar')
        ->assertHasErrors([
            'num_latitude' => 'between',
            'num_longitude' => 'between',
            'fotoPortao',
        ]);
});

test('cadastro de novo membro salva coordenadas normalizadas e foto do portao', function () {
    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();
    $foto = UploadedFile::fake()->image('portao.jpg', 800, 600);

    $this->actingAs($admin);

    Volt::test('pages.membros.form')
        ->set('idt_associacao', $associacao->idt_associacao)
        ->set('nom_membro', 'Ana Paula Oliveira')
        ->set('num_cpf_membro', fake('pt_BR')->unique()->cpf())
        ->set('eml_membro', 'ana.paula@example.com')
        ->set('num_latitude', '-15,7938890')
        ->set('num_longitude', '-47,8827780')
        ->set('fotoPortao', $foto)
        ->set('tip_associado', Perfil::MEMBRO->value)
        ->call('salvar')
        ->assertHasNoErrors()
        ->assertRedirect(route('membros.index'));

    $membro = Membro::where('eml_membro', 'ana.paula@example.com')->first();

    expect($membro)->not->toBeNull()
        ->and((string) $membro->num_latitude)->toBe('-15.7938890')
        ->and((string) $membro->num_longitude)->toBe('-47.8827780')
        ->and($membro->arq_foto_portao)->not->toBeNull()
        ->and($membro->urlMapa())->toBe('https://www.google.com/maps?q=-15.7938890,-47.8827780');

    Storage::disk('public')->assertExists($membro->arq_foto_portao);
});

test('edicao de membro preserva foto atual e substitui arquivo quando nova foto e enviada', function () {
    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();
    $fotoAntiga = UploadedFile::fake()->image('portao-antigo.jpg')->store('membros/portoes', 'public');

    $membro = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'num_latitude' => -15.7938890,
        'num_longitude' => -47.8827780,
        'arq_foto_portao' => $fotoAntiga,
    ]);

    $this->actingAs($admin);

    // Salva sem enviar nova foto: deve preservar a foto antiga
    Volt::test('pages.membros.form', ['membro' => $membro])
        ->set('nom_membro', 'Nome Atualizado')
        ->call('salvar')
        ->assertHasNoErrors();

    $membro->refresh();
    expect($membro->nom_membro)->toBe('Nome Atualizado')
        ->and($membro->arq_foto_portao)->toBe($fotoAntiga);
    Storage::disk('public')->assertExists($fotoAntiga);

    // Envia nova foto: deve substituir e apagar a anterior
    $novaFoto = UploadedFile::fake()->image('portao-novo.png', 640, 480);

    Volt::test('pages.membros.form', ['membro' => $membro])
        ->set('fotoPortao', $novaFoto)
        ->call('salvar')
        ->assertHasNoErrors();

    $membro->refresh();
    expect($membro->arq_foto_portao)->not->toBe($fotoAntiga);
    Storage::disk('public')->assertMissing($fotoAntiga);
    Storage::disk('public')->assertExists($membro->arq_foto_portao);
});

test('edicao de membro nao altera associacao mas permite admin e diretor alterarem tipo e data de adesao', function () {
    $admin = User::factory()->admin()->create();
    $associacaoOriginal = Associacao::factory()->create();
    $outraAssociacao = Associacao::factory()->create();

    $membro = Membro::factory()->create([
        'idt_associacao' => $associacaoOriginal->idt_associacao,
        'tip_associado' => Perfil::MEMBRO,
        'dat_adesao' => '2025-01-10',
    ]);

    $this->actingAs($admin);

    Volt::test('pages.membros.form', ['membro' => $membro])
        ->set('idt_associacao', $outraAssociacao->idt_associacao)
        ->set('tip_associado', Perfil::DIRETOR->value)
        ->set('dat_adesao', '2026-03-15')
        ->call('salvar')
        ->assertHasNoErrors();

    $membro->refresh();

    expect($membro->idt_associacao)->toBe($associacaoOriginal->idt_associacao)
        ->and($membro->tip_associado)->toBe(Perfil::DIRETOR)
        ->and($membro->dat_adesao->format('Y-m-d'))->toBe('2026-03-15');
});

test('diretor pode alterar tipo para honorario mas nao pode promover membro para administrador', function () {
    $diretor = User::factory()->diretor()->create();
    $membro = Membro::factory()->create([
        'idt_associacao' => $diretor->membro->idt_associacao,
        'tip_associado' => Perfil::MEMBRO,
    ]);

    $this->actingAs($diretor);

    Volt::test('pages.membros.form', ['membro' => $membro])
        ->set('tip_associado', Perfil::ADMIN->value)
        ->call('salvar')
        ->assertHasErrors(['tip_associado']);

    expect($membro->refresh()->tip_associado)->toBe(Perfil::MEMBRO);

    Volt::test('pages.membros.form', ['membro' => $membro])
        ->set('tip_associado', Perfil::HONORARIO->value)
        ->call('salvar')
        ->assertHasNoErrors();

    expect($membro->refresh()->tip_associado)->toBe(Perfil::HONORARIO);
});

test('exclusao de membro remove a foto do portao do storage', function () {
    $foto = UploadedFile::fake()->image('portao-remover.jpg')->store('membros/portoes', 'public');
    $membro = Membro::factory()->create([
        'arq_foto_portao' => $foto,
    ]);

    Storage::disk('public')->assertExists($foto);

    $membro->delete();

    Storage::disk('public')->assertMissing($foto);
});

test('listagem de membros exibe link do mapa e foto do portao nos cards', function () {
    $admin = User::factory()->admin()->create();
    $associacao = Associacao::factory()->create();
    $foto = UploadedFile::fake()->image('portao-card.jpg')->store('membros/portoes', 'public');

    $membro = Membro::factory()->create([
        'idt_associacao' => $associacao->idt_associacao,
        'nom_membro' => 'Roberto Portao',
        'num_latitude' => -15.7938890,
        'num_longitude' => -47.8827780,
        'arq_foto_portao' => $foto,
    ]);

    $this->actingAs($admin);

    $this->get(route('membros.index'))
        ->assertOk()
        ->assertSee('Roberto Portao')
        ->assertSee('Ver no mapa')
        ->assertSee('https://www.google.com/maps?q=-15.7938890,-47.8827780')
        ->assertSee($membro->urlFotoPortao());
});
