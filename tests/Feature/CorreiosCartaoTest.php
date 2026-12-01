<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CorreiosCartaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.correios.base_url' => 'https://api.correios.com.br',
            'services.correios.usuario' => 'usuario',
            'services.correios.codigo_acesso' => 'segredo',
        ]);
    }

    public function test_autentica_com_cartao_e_mostra_contrato_e_dr(): void
    {
        Http::fake([
            'api.correios.com.br/token/v1/autentica/cartaopostagem' => Http::response([
                'ambiente' => 'PRODUCAO',
                'cnpj' => '12345678000199',
                'expiraEm' => '2026-12-02T10:00:00',
                'token' => 'abc',
                'cartaoPostagem' => ['numero' => '0074000000', 'contrato' => '9912345678', 'dr' => 74],
            ]),
        ]);

        $this->artisan('correios:cartao', ['numero' => '0074000000'])
            ->expectsOutputToContain('9912345678')
            ->assertSuccessful();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r['numero'] === '0074000000'
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('usuario:segredo')));
    }

    public function test_mostra_erro_da_api(): void
    {
        Http::fake(['*' => Http::response(['msgs' => ['Cartão não encontrado']], 404)]);

        $this->artisan('correios:cartao', ['numero' => '123'])
            ->expectsOutputToContain('Cartão não encontrado')
            ->assertFailed();
    }
}
