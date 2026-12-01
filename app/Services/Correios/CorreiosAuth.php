<?php

namespace App\Services\Correios;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Autenticação na API dos Correios (CWS) usando o cartão de postagem.
 *
 * POST {base_url}/token/v1/autentica/cartaopostagem
 * Basic Auth: usuário do Meu Correios + código de acesso à API
 * Body: {"numero": "<cartão de postagem>"}
 *
 * A resposta traz o token e os dados do cartão (contrato, DR, CNPJ, etc.).
 */
class CorreiosAuth
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $usuario,
        private readonly ?string $codigoAcesso,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            rtrim((string) config('services.correios.base_url'), '/'),
            config('services.correios.usuario'),
            config('services.correios.codigo_acesso'),
        );
    }

    /**
     * @return array<string, mixed> Resposta completa da API.
     */
    public function autenticarCartaoPostagem(string $numeroCartao): array
    {
        if (blank($this->usuario) || blank($this->codigoAcesso)) {
            throw new RuntimeException('Defina CORREIOS_USUARIO e CORREIOS_CODIGO_ACESSO no .env.');
        }

        $response = Http::withBasicAuth($this->usuario, $this->codigoAcesso)
            ->acceptJson()
            ->timeout(20)
            ->post("{$this->baseUrl}/token/v1/autentica/cartaopostagem", [
                'numero' => preg_replace('/\D/', '', $numeroCartao),
            ]);

        if ($response->failed()) {
            $msgs = $response->json('msgs');
            $detalhe = is_array($msgs) ? implode(' | ', $msgs) : $response->body();

            throw new RuntimeException("Correios respondeu HTTP {$response->status()}: {$detalhe}");
        }

        return $response->json();
    }
}
