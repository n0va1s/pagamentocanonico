<?php

use App\Models\Ofx;
use App\Models\Resumo;
use App\Models\Transacao;
use App\Services\OfxParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Gera um arquivo OFX sintético do Banco do Brasil codificado em ISO-8859-1
 * (sem ENCODING:UTF-8) para exercitar detecção dinâmica de encoding, descarte
 * de linhas de saldo, limpeza de descrições/CPFs e geração de resumos.
 */
function criarOfxBbSintetico(): string
{
    $blocos = [
        // 2 registros informacionais de saldo que devem ser ignorados pelo parser
        [
            'TRNTYPE' => 'OTHER',
            'DTPOSTED' => '20260825000000[-3:BRT]',
            'TRNAMT' => '0.00',
            'NAME' => 'Saldo Anterior',
            'MEMO' => 'Saldo Anterior',
        ],
        [
            'TRNTYPE' => 'OTHER',
            'DTPOSTED' => '20260930000000[-3:BRT]',
            'TRNAMT' => '0.00',
            'NAME' => 'Saldo do dia',
            'MEMO' => 'Saldo do dia',
        ],
        // 5 transações específicas verificadas nas asserções
        [
            'TRNTYPE' => 'CREDIT',
            'DTPOSTED' => '20260902000000[-3:BRT]',
            'TRNAMT' => '240.00',
            'FITID' => 'BB_RF_1',
            'CHECKNUM' => '9903',
            'NAME' => 'BB Rende Fácil',
            'MEMO' => 'BB Rende Fácil',
        ],
        [
            'TRNTYPE' => 'DEBIT',
            'DTPOSTED' => '20260903000000[-3:BRT]',
            'TRNAMT' => '-100.00',
            'FITID' => 'BB_RF_2',
            'CHECKNUM' => '9903',
            'NAME' => 'BB Rende Fácil',
            'MEMO' => 'BB Rende Fácil',
        ],
        [
            'TRNTYPE' => 'CREDIT',
            'DTPOSTED' => '20260915000000[-3:BRT]',
            'TRNAMT' => '40.00',
            'FITID' => 'BB_ROBERTO',
            'CHECKNUM' => '11729024928721',
            'NAME' => 'Pix - Recebido',
            'MEMO' => '15/09 10:00 ROBERTO LINDAU',
        ],
        [
            'TRNTYPE' => 'CREDIT',
            'DTPOSTED' => '20260910000000[-3:BRT]',
            'TRNAMT' => '40.00',
            'FITID' => 'BB_JOAO',
            'CHECKNUM' => '50552236870722',
            'NAME' => 'Pix - Recebido',
            'MEMO' => '10/09 14:20 00085236250110 JOAO PAULO',
        ],
        [
            'TRNTYPE' => 'CREDIT',
            'DTPOSTED' => '20260912000000[-3:BRT]',
            'TRNAMT' => '440.00',
            'FITID' => 'BB_PAULO',
            'CHECKNUM' => '30552236870723',
            'NAME' => 'Pix - Recebido',
            'MEMO' => '12/09 11:30 11122233344 PAULO EDUARDO',
        ],
    ];

    // 30 transações adicionais para totalizar exatamente 35 transações válidas
    for ($i = 1; $i <= 30; $i++) {
        $ehCredito = $i <= 25;
        $dia = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $blocos[] = [
            'TRNTYPE' => $ehCredito ? 'CREDIT' : 'DEBIT',
            'DTPOSTED' => "202609{$dia}000000[-3:BRT]",
            'TRNAMT' => $ehCredito ? '40.00' : '-25.00',
            'FITID' => "BB_GEN_{$i}",
            'CHECKNUM' => (string) (90000000000000 + $i),
            'NAME' => $ehCredito ? 'Pix - Recebido' : 'Pix - Enviado',
            'MEMO' => "{$dia}/09 09:00 MEMBRO SINTETICO {$i}",
        ];
    }

    $linhasBlocos = '';
    foreach ($blocos as $bloco) {
        $fitidTag = isset($bloco['FITID']) ? "<FITID>{$bloco['FITID']}" : '';
        $checknumTag = isset($bloco['CHECKNUM']) ? "<CHECKNUM>{$bloco['CHECKNUM']}" : '';

        $linhasBlocos .= <<<BLOCO
            <STMTTRN>
              <TRNTYPE>{$bloco['TRNTYPE']}
              <DTPOSTED>{$bloco['DTPOSTED']}
              <TRNAMT>{$bloco['TRNAMT']}
              {$fitidTag}
              {$checknumTag}
              <NAME>{$bloco['NAME']}
              <MEMO>{$bloco['MEMO']}
            </STMTTRN>

        BLOCO;
    }

    $conteudoUtf8 = <<<OFX
    OFXHEADER:100
    DATA:OFXSGML
    VERSION:102
    SECURITY:NONE
    ENCODING:USASCII
    CHARSET:1252
    COMPRESSION:NONE
    OLDFILEUID:NONE
    NEWFILEUID:NONE

    <OFX>
      <BANKMSGSRSV1>
        <STMTTRNRS>
          <STMTRS>
            <BANKACCTFROM>
              <BANKID>1
              <ACCTID>32443-4
            </BANKACCTFROM>
            <BANKTRANLIST>
              <DTSTART>20260825000000[-3:BRT]
              <DTEND>20260930000000[-3:BRT]
    {$linhasBlocos}
            </BANKTRANLIST>
          </STMTRS>
        </STMTTRNRS>
      </BANKMSGSRSV1>
    </OFX>
    OFX;

    $conteudoIso = mb_convert_encoding($conteudoUtf8, 'ISO-8859-1', 'UTF-8');
    $caminho = sys_get_temp_dir().'/ofx_bb_test_'.bin2hex(random_bytes(8)).'.ofx';
    file_put_contents($caminho, $conteudoIso);

    return $caminho;
}

test('ofx parser service processes BB OFX file correctly', function () {
    $filePath = criarOfxBbSintetico();

    try {
        expect(file_exists($filePath))->toBeTrue();

        $service = new OfxParserService;
        $ofx = $service->processar($filePath, '202609.ofx');

        // Assert Ofx model is correctly saved
        expect($ofx)->toBeInstanceOf(Ofx::class);
        expect($ofx->des_arquivo)->toBe('202609.ofx');
        expect($ofx->cod_banco)->toBe('1');
        expect($ofx->num_conta)->toBe('32443-4');
        expect($ofx->dat_inicio->format('Y-m-d'))->toBe('2026-08-25');
        expect($ofx->dat_fim->format('Y-m-d'))->toBe('2026-09-30');

        // Assert all 35 statement transactions are persisted (balance rows ignored)
        expect(Transacao::count())->toBe(35);
        expect($ofx->qtd_transacao)->toBe(35);

        // Assert that Saldo Anterior or Saldo do dia are not in database
        expect(Transacao::where('nom_pessoa', 'like', '%Saldo%')->count())->toBe(0);
        expect(Transacao::whereNull('num_transacao')->orWhere('num_transacao', '')->count())->toBe(0);

        // Assert that dynamic encoding correctly handled accentuation (e.g. "BB Rende Fácil")
        $rendeFacil = Transacao::where('nom_pessoa', 'BB Rende Fácil')->first();
        expect($rendeFacil)->not->toBeNull();
        expect($rendeFacil->nom_pessoa)->toBe('BB Rende Fácil');

        // Assert that payer names are correctly cleaned from starting date/time and document numbers
        $pixRoberto = Transacao::where('num_check', '11729024928721')->first();
        expect($pixRoberto)->not->toBeNull();
        expect($pixRoberto->des_transacao)->toBe('ROBERTO LINDAU');

        $pixJoao = Transacao::where('num_check', '50552236870722')->first();
        expect($pixJoao)->not->toBeNull();
        expect($pixJoao->des_transacao)->toBe('JOAO PAULO');
        expect($pixJoao->num_cpf_pagador)->toBe('85236250110');

        // Assert that monthly summaries (credits only) are correctly generated
        expect(Resumo::count())->toBeGreaterThan(0);

        // The single CREDIT of 440,00 (Paulo Eduardo) must appear as a summary
        $resumoPaulo = Resumo::all()->first(fn ($r) => (float) $r->val_total === 440.00);
        expect($resumoPaulo)->not->toBeNull();
        expect($resumoPaulo->qtd_transacao)->toBe(1);
    } finally {
        @unlink($filePath);
    }
});

test('ofx parser service does not duplicate ofx records when importing the same file twice', function () {
    $filePath = criarOfxBbSintetico();

    try {
        $service = new OfxParserService;

        $ofx1 = $service->processar($filePath, 'Extrato1.ofx');
        $ofx2 = $service->processar($filePath, 'Extrato2.ofx');

        // Both should point to the same DB record
        expect($ofx1->idt_ofx)->toBe($ofx2->idt_ofx);
        expect(Ofx::count())->toBe(1);

        // Totals should remain correct (idempotent reimport)
        expect($ofx2->qtd_transacao)->toBe(35);
        expect(Transacao::count())->toBe(35);

        // Check if filename was updated
        expect($ofx2->des_arquivo)->toBe('Extrato2.ofx');
    } finally {
        @unlink($filePath);
    }
});
