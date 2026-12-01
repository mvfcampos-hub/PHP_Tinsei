<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CorreiosCartoesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.correios.base_url' => 'https://api.correios.com.br',
            'services.correios.usuario' => 'usuario',
            'services.correios.codigo_acesso' => 'segredo',
            'services.correios.cnpj' => null,
        ]);
    }

    public function test_lista_cartoes_do_contrato(): void
    {
        Http::fake([
            'api.correios.com.br/token/v1/autentica/contrato' => Http::response([
                'token' => 'tok123',
                'cnpj' => '12345678000199',
            ]),
            'api.correios.com.br/meucontrato/v1/empresas/12345678000199/contratos/9912345678/cartoes*' => Http::response([
                'itens' => [['numero' => '0074000000', 'status' => 'ATIVO']],
            ]),
        ]);

        $this->artisan('correios:cartoes', ['contrato' => '9912345678'])
            ->expectsOutputToContain('0074000000')
            ->assertSuccessful();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/autentica/contrato')
            && $r['numero'] === '9912345678'
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('usuario:segredo')));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/cartoes')
            && $r->hasHeader('Authorization', 'Bearer tok123'));
    }

    public function test_pede_cnpj_quando_token_nao_traz(): void
    {
        Http::fake([
            'api.correios.com.br/token/v1/autentica/contrato' => Http::response(['token' => 'tok123']),
        ]);

        $this->artisan('correios:cartoes', ['contrato' => '9912345678'])
            ->expectsOutputToContain('--cnpj')
            ->assertFailed();
    }

    public function test_mostra_erro_de_autenticacao(): void
    {
        Http::fake(['*' => Http::response(['msgs' => ['Usuário ou senha inválidos']], 401)]);

        $this->artisan('correios:cartoes', ['contrato' => '9912345678'])
            ->expectsOutputToContain('Usuário ou senha inválidos')
            ->assertFailed();
    }
}
