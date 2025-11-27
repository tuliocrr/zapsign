<?php

require 'vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class ZapSignService
{
    private $client;
    private $token;

    public function __construct()
    {
        //$this->token = '8760de19-e488-4fd0-813f-7fb81f52e8189b8eb645-95e7-417d-afa9-2cc789f18b0c'; // Substitua pelo seu token de sandbox
        $this->token = '21120d35-5ea2-4ccb-8eeb-dd2cbf0a235100c8406a-a486-45bd-a233-c8e09778d52c';

        $this->client = new Client([
            'base_uri' => 'https://sandbox.api.zapsign.com.br/api/v1/',
            'headers' => [
                'Authorization' => "Bearer {$this->token}",
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    /**
     * Envia o PDF para assinatura e retorna o link
     */
    public function enviarDocumento($caminhoPdf = null, $nomeDocumento = null, $signatarioNome = null, $signatarioEmail = null)
    {
        try {


            // 1. Cria documento
            $response = $this->client->post('docs/', [
                'json' => [

                    'name' => 'RF Beneficios - Contrato de Prestação de Serviços Nº 001/2024',
                    'url_pdf' => 'https://zapsign.s3.amazonaws.com/2022/1/pdf/63d19807-cbfa-4b51-8571-215ad0f4eb98/ca42e7be-c932-482c-b70b-92ad7aea04be.pdf',
                    'one_click_active' => true,
                    'require_signature' => true,
                    'external_id' => '3',
                    'signers' => [
                        [
                            'external_id' => '3',
                            'name' => 'Maria Perez',
                            'email' => 'maria@gmail.com',
                            'send_automatic_email' => false
                        ],
                        [
                            'name' => 'Túlio Carvalho',
                            'email' => 'tulioyqr@gmail.com',
                            'auto_sign' => true,
                            'lock_email' => true,
                            'auth_mode' => 'api',
                        ]
                    ],
                    'lang' => 'pt-BR',
                    'signed_file_only_finished' => false,
                    'folder_path' => '/',
                    'created_by' => '',
                    'date_limit_to_sign' => null,
                    'signature_order_active' => false,
                    'reminder_every_n_days' => 0,
                    'allow_refuse_signature' => false,
                    'disable_signers_get_original_file' => false

                ]
            ]);


            $response = json_decode($response->getBody()->getContents(), true);

            var_dump($response);
            die;
        } catch (RequestException $e) {
            $error = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : $e->getMessage();
            throw new \Exception("Erro ao enviar documento: $error");
        }
    }

    public function sign()
    {
        $response = $this->client->post('sign/', [
            'json' => [
                'user_token' => '1da6acaa-363f-4ddc-a6a9-54ab2e3e13fd',
                'signer_tokens' => [
                    'b263ab5b-b5ea-4984-ae97-8b80383cf2b5'
                ]
            ]
        ]);
        var_dump($response = json_decode($response->getBody()->getContents(), true));
    }

    /**
     * Consulta status do documento e URL do PDF assinado
     */
    public function consultarStatus($documentKey)
    {
        try {
            $response = $this->client->get("documents/{$documentKey}/");

            $body = json_decode($response->getBody(), true);

            return [
                'status' => $body['status'],
                'signed_file_url' => $body['signed_file_url'] ?? null,
            ];
        } catch (RequestException $e) {
            $error = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : $e->getMessage();
            throw new \Exception("Erro ao consultar status: $error");
        }
    }
}



$zapsign = new ZapSignService();

try {
    $res = $zapsign->enviarDocumento();
    die($res);

    echo "Documento enviado. Link para assinar: " . $res['sign_url'] . PHP_EOL;

    // Esperar um tempo e consultar status
    $status = $zapsign->consultarStatus($res['document_key']);

    echo "Status atual: " . $status['status'] . PHP_EOL;

    if ($status['status'] === 'signed') {
        echo "PDF assinado: " . $status['signed_file_url'] . PHP_EOL;
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
