<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Volt::route('/dashboard', 'pages.dashboard')->name('dashboard');

    Route::middleware('role:admin,diretor')->group(function () {

        Volt::route('/aprovacoes', 'pages.aprovacoes')->name('aprovacoes');
        Volt::route('/despesas', 'pages.despesas.index')->name('despesas');

        Volt::route('/mensagens', 'pages.mensagens.index')->name('mensagens.index');
        Volt::route('/mensagens/criar', 'pages.mensagens.create')->name('mensagens.create');
        Volt::route('/mensagens/{mensagem}', 'pages.mensagens.show')->name('mensagens.show');

        Volt::route('/upload', 'pages.ofx.upload')->name('upload');

        Volt::route('/auditoria', 'pages.auditoria')->name('auditoria');

        Volt::route('/membros', 'pages.membros.index')->name('membros.index');
        Volt::route('/membros/novo', 'pages.membros.create')->name('membros.create');
        Volt::route('/membros/{membro}/editar', 'pages.membros.edit')->name('membros.edit');

        Route::middleware('role:admin')->group(function () {
            Volt::route('/associacoes', 'pages.associacoes.index')->name('associacoes.index');
            Volt::route('/associacoes/nova', 'pages.associacoes.create')->name('associacoes.create');
            Volt::route('/associacoes/{associacao}/editar', 'pages.associacoes.edit')->name('associacoes.edit');
            Volt::route('/associacoes/{associacao}/regras', 'pages.associacoes.regras')->name('associacoes.regras');
        });
    });

});

require __DIR__.'/settings.php';

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/limpar-tudo', function () {
        Artisan::call('optimize:clear');

        return response(
            "Todos os caches foram limpos com sucesso!\n\n".trim(Artisan::output()),
            200,
            ['Content-Type' => 'text/plain; charset=utf-8']
        );
    })->name('admin.limpar-tudo');

    Route::get('/otimizar-tudo', function () {
        Artisan::call('optimize');

        return response(
            "Aplicação otimizada com sucesso! (Configurações e rotas foram cacheadas)\n\n".trim(Artisan::output()),
            200,
            ['Content-Type' => 'text/plain; charset=utf-8']
        );
    })->name('admin.otimizar-tudo');

    Route::get('/storage-link', function () {
        try {
            $exitCode = Artisan::call('storage:link', ['--force' => true]);
            $output = trim(Artisan::output());
            $linkPath = public_path('storage');
            $linkExiste = is_link($linkPath) || file_exists($linkPath);
            $destino = is_link($linkPath) ? readlink($linkPath) : null;

            $status = $exitCode === 0 && $linkExiste ? 200 : 500;
            $resumo = $status === 200
                ? 'Link simbólico do storage verificado/criado com sucesso!'
                : 'Não foi possível criar o link simbólico do storage.';

            $detalhes = [
                $resumo,
                '',
                'Saída do Artisan: '.($output !== '' ? $output : '(sem saída)'),
                'Caminho do link: '.$linkPath,
                'Link ativo: '.($linkExiste ? 'Sim' : 'Não'),
                'Destino: '.($destino ?? 'N/A'),
            ];

            return response(
                implode("\n", $detalhes),
                $status,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        } catch (Throwable $e) {
            return response(
                "Erro ao criar o link simbólico do storage:\n".$e->getMessage(),
                500,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }
    })->name('admin.storage-link');
});
