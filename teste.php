<?php

class ZapSignService
{
    private $token;
    private $baseUri;

    public function __construct()
    {
        //$this->token = '8760de19-e488-4fd0-813f-7fb81f52e8189b8eb645-95e7-417d-afa9-2cc789f18b0c'; tulio sandbox
        $this->token = '21120d35-5ea2-4ccb-8eeb-dd2cbf0a235100c8406a-a486-45bd-a233-c8e09778d52c'; // rf sandbox
        $this->baseUri = 'https://sandbox.api.zapsign.com.br/api/v1/';
    }

    public function request($method, $endpoint, $data = null)
    {
        $url = $this->baseUri . ltrim($endpoint, '/');
        $headers = [
            'Authorization: Bearer ' . $this->token,
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent: ZapSignClient/1.0'
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($method === 'GET') {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \Exception("Erro cURL: $error");
        }

        curl_close($ch);

        if ($httpCode >= 400) {
            throw new \Exception("Erro HTTP $httpCode: $response");
        }

        return json_decode($response, true);
    }

    /**
     * Envia o PDF para assinatura e retorna o link
     */
    public function enviarDocumento($hash, $caminhoPdf,  $numeroContrato, $signatarioId, $signatarioNome, $signatarioEmail)
    {
        try {
            $data = [
                'name' => 'RF Beneficios - Contrato de Nº ' . $numeroContrato,
                'url_pdf' => $caminhoPdf,
                'one_click_active' => true,
                'require_signature' => true,
                'external_id' => $hash,
                'signers' => [
                    [
                        'external_id' => $signatarioId,
                        'name' => $signatarioNome,
                        'email' => $signatarioEmail,
                        'send_automatic_email' => false
                    ],
                    [
                        'name' => 'RF Benefícios',
                        'email' => 'atendimento@rfbeneficios.com.br',
                        'send_automatic_email' => false
                    ],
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
            ];

            $response = $this->request('POST', 'docs/', $data);

            // Assina o documento
            $this->request('POST', 'sign/', [
                'user_token' => '1da6acaa-363f-4ddc-a6a9-54ab2e3e13fd',
                'signer_tokens' => [
                    $response["signers"][1]["token"]
                ]
            ]);

            return $response;
        } catch (\Exception $e) {
            throw new \Exception("Erro ao enviar documento: " . $e->getMessage());
        }
    }

    /**
     * Consulta status do documento e URL do PDF assinado
     */
    public function consultarStatus($documentKey)
    {
        try {
            $response = $this->request('GET', "documents/{$documentKey}/");

            return [
                'status' => isset($response['status']) ? $response['status'] : null,
                'signed_file_url' => isset($response['signed_file_url']) ? $response['signed_file_url'] : null,
            ];
        } catch (\Exception $e) {
            throw new \Exception("Erro ao consultar status: " . $e->getMessage());
        }
    }
}

var_dump((new ZapSignService())->request('POST', 'sign/', [
    'user_token' => '1da6acaa-363f-4ddc-a6a9-54ab2e3e13fd',
    'signer_tokens' => [
        'b263ab5b-b5ea-4984-ae97-8b80383cf2b5'
    ]
]));
