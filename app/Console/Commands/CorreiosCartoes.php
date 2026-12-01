<?php

namespace App\Console\Commands;

use App\Services\Correios\CorreiosAuth;
use Illuminate\Console\Command;
use Throwable;

class CorreiosCartoes extends Command
{
    protected $signature = 'correios:cartoes
        {contrato? : Número do contrato (padrão: CORREIOS_CONTRATO)}
        {--cnpj= : CNPJ do contrato (padrão: o que vier no token ou CORREIOS_CNPJ)}
        {--json : Mostra as respostas completas da API}';

    protected $description = 'Descobre os cartões de postagem de um contrato dos Correios (CWS)';

    public function handle(): int
    {
        $contrato = $this->argument('contrato') ?: config('services.correios.contrato');

        if (blank($contrato)) {
            $this->error('Informe o contrato: php artisan correios:cartoes 9912345678');

            return self::FAILURE;
        }

        $api = CorreiosAuth::fromConfig();

        try {
            $auth = $api->autenticarContrato($contrato);
        } catch (Throwable $e) {
            $this->error('Falha ao autenticar pelo contrato: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Autenticado pelo contrato '.$contrato.'.');

        // Algumas respostas de autenticação já trazem o(s) cartão(ões).
        $cartoesNoToken = $this->extrairCartoes($auth);

        $cnpj = $this->option('cnpj') ?: ($auth['cnpj'] ?? null) ?: config('services.correios.cnpj');
        $listagem = null;

        if (blank($cnpj)) {
            $this->warn('CNPJ não veio no token. Informe com --cnpj=... ou CORREIOS_CNPJ para listar os cartões.');
        } else {
            try {
                $listagem = $api->listarCartoes($auth['token'] ?? '', $cnpj, $contrato);
            } catch (Throwable $e) {
                $this->warn('Não foi possível listar os cartões: '.$e->getMessage());
            }
        }

        if ($this->option('json')) {
            $semToken = $auth;
            unset($semToken['token']);
            $this->line('Autenticação (sem o token):');
            $this->line(json_encode($semToken, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->line('Cartões:');
            $this->line(json_encode($listagem, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $cartoes = array_merge($cartoesNoToken, $listagem ? $this->extrairCartoes($listagem) : []);
        $cartoes = collect($cartoes)->unique('numero')->values();

        if ($cartoes->isEmpty()) {
            $this->warn('Nenhum cartão encontrado. Rode com --json para ver o que a API respondeu.');

            return $listagem === null && $cartoesNoToken === [] ? self::FAILURE : self::SUCCESS;
        }

        $this->table(['Cartão de postagem', 'Status', 'DR', 'Unidade/Descrição'], $cartoes->map(fn ($c) => [
            $c['numero'] ?? '-',
            $c['status'] ?? $c['situacao'] ?? '-',
            $c['dr'] ?? $c['codigoDr'] ?? '-',
            $c['descricao'] ?? $c['unidadePostagem'] ?? '-',
        ])->all());

        $this->comment('Coloque o número no .env em CORREIOS_CARTAO_POSTAGEM e teste com: php artisan correios:cartao');

        return self::SUCCESS;
    }

    /**
     * Aceita os formatos mais comuns: lista direta, {"itens": [...]},
     * {"cartoes": [...]} ou {"cartaoPostagem": {...}}.
     *
     * @return list<array<string, mixed>>
     */
    private function extrairCartoes(array $dados): array
    {
        if (array_is_list($dados)) {
            return array_values(array_filter($dados, 'is_array'));
        }

        foreach (['itens', 'cartoes', 'cartoesPostagem'] as $chave) {
            if (isset($dados[$chave]) && is_array($dados[$chave])) {
                return array_values(array_filter($dados[$chave], 'is_array'));
            }
        }

        if (isset($dados['cartaoPostagem']['numero'])) {
            return [$dados['cartaoPostagem']];
        }

        return [];
    }
}
