<?php

namespace App\Services\Correios;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Autenticação e consultas de contrato na API dos Correios (CWS).
 *
 * Basic Auth: usuário do Meu Correios + código de acesso à API
 * (gerado em cws.correios.com.br > Gestão de acesso a API's).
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
     * POST /token/v1/autentica/cartaopostagem — token + dados do cartão
     * (contrato, DR, CNPJ).
     *
     * @return array<string, mixed>
     */
    public function autenticarCartaoPostagem(string $numeroCartao): array
    {
        return $this->autenticar('/token/v1/autentica/cartaopostagem', $numeroCartao);
    }

    /**
     * POST /token/v1/autentica/contrato — token vinculado ao contrato.
     * Usado quando ainda não se sabe o número do cartão de postagem.
     *
     * @return array<string, mixed>
     */
    public function autenticarContrato(string $numeroContrato): array
    {
        return $this->autenticar('/token/v1/autentica/contrato', $numeroContrato);
    }

    /**
     * GET /meucontrato/v1/empresas/{cnpj}/contratos/{contrato}/cartoes
     * Lista os cartões de postagem do contrato.
     *
     * @return array<mixed> Resposta da API (lista de cartões, possivelmente paginada em "itens").
     */
    public function listarCartoes(string $token, string $cnpj, string $contrato): array
    {
        $cnpj = $this->somenteDigitos($cnpj);
        $contrato = $this->somenteDigitos($contrato);

        $response = $this->http()
            ->withToken($token)
            ->get("{$this->baseUrl}/meucontrato/v1/empresas/{$cnpj}/contratos/{$contrato}/cartoes");

        return $this->tratar($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function autenticar(string $path, string $numero): array
    {
        if (blank($this->usuario) || blank($this->codigoAcesso)) {
            throw new RuntimeException('Defina CORREIOS_USUARIO e CORREIOS_CODIGO_ACESSO no .env.');
        }

        $response = $this->http()
            ->withBasicAuth($this->usuario, $this->codigoAcesso)
            ->post($this->baseUrl.$path, ['numero' => $this->somenteDigitos($numero)]);

        return $this->tratar($response);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->timeout(20);
    }

    /**
     * @return array<mixed>
     */
    private function tratar(Response $response): array
    {
        if ($response->failed()) {
            $msgs = $response->json('msgs');
            $detalhe = is_array($msgs) ? implode(' | ', $msgs) : $response->body();

            throw new RuntimeException("Correios respondeu HTTP {$response->status()}: {$detalhe}");
        }

        return $response->json() ?? [];
    }

    private function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor);
    }
}
