<?php

namespace App\Console\Commands;

use App\Services\Correios\CorreiosAuth;
use Illuminate\Console\Command;
use Throwable;

class CorreiosCartao extends Command
{
    protected $signature = 'correios:cartao
        {numero? : Número do cartão de postagem (padrão: CORREIOS_CARTAO_POSTAGEM)}
        {--json : Mostra a resposta completa da API}';

    protected $description = 'Autentica no CWS dos Correios com o cartão de postagem e mostra cartão, contrato e DR';

    public function handle(): int
    {
        $numero = $this->argument('numero') ?: config('services.correios.cartao_postagem');

        if (blank($numero)) {
            $this->error('Informe o número do cartão: php artisan correios:cartao 0074000000');

            return self::FAILURE;
        }

        try {
            $dados = CorreiosAuth::fromConfig()->autenticarCartaoPostagem($numero);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line(json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $cartao = $dados['cartaoPostagem'] ?? [];

        $this->table(['Campo', 'Valor'], [
            ['Cartão de postagem', $cartao['numero'] ?? '-'],
            ['Contrato', $cartao['contrato'] ?? '-'],
            ['DR', $cartao['dr'] ?? '-'],
            ['CNPJ', $dados['cnpj'] ?? '-'],
            ['Ambiente', $dados['ambiente'] ?? '-'],
            ['Token expira em', $dados['expiraEm'] ?? '-'],
        ]);

        $this->comment('Use --json para ver a resposta completa (inclui o token e as APIs liberadas).');

        return self::SUCCESS;
    }
}
