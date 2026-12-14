<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('visitantes sao redirecionados para login nas rotas de manutencao', function (string $rota) {
    $this->get($rota)->assertRedirect(route('login'));
})->with(['/limpar-tudo', '/otimizar-tudo', '/storage-link']);

test('membros comuns nao podem acessar rotas de manutencao', function (string $rota) {
    $membro = User::factory()->membro()->create();

    $this->actingAs($membro)
        ->get($rota)
        ->assertRedirect(route('dashboard'));
})->with(['/limpar-tudo', '/otimizar-tudo', '/storage-link']);

test('diretores recebem 403 nas rotas de manutencao', function (string $rota) {
    $diretor = User::factory()->diretor()->create();

    $this->actingAs($diretor)
        ->get($rota)
        ->assertForbidden();
})->with(['/limpar-tudo', '/otimizar-tudo', '/storage-link']);

test('admin executa storage-link e recebe diagnostico detalhado', function () {
    $admin = User::factory()->admin()->create();

    Artisan::shouldReceive('call')
        ->once()
        ->with('storage:link', ['--force' => true])
        ->andReturn(0);

    Artisan::shouldReceive('output')
        ->once()
        ->andReturn('The [public/storage] link has been connected to [storage/app/public].');

    $this->actingAs($admin)
        ->get('/storage-link')
        ->assertOk()
        ->assertSee('Link simbólico do storage verificado/criado com sucesso!')
        ->assertSee('Saída do Artisan:')
        ->assertSee('Link ativo: Sim');
});

test('admin recebe erro 500 claro se storage-link lancar excecao', function () {
    $admin = User::factory()->admin()->create();

    Artisan::shouldReceive('call')
        ->once()
        ->with('storage:link', ['--force' => true])
        ->andThrow(new RuntimeException('symlink() has been disabled for security reasons'));

    $this->actingAs($admin)
        ->get('/storage-link')
        ->assertStatus(500)
        ->assertSee('Erro ao criar o link simbólico do storage:')
        ->assertSee('symlink() has been disabled');
});
