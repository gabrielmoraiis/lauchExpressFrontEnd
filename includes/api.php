<?php
function api(string $endpoint, string $method = 'GET', array|null $data = null, string|null $token = null): array {
    $ch = curl_init(API_URL . $endpoint);

    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $method = strtoupper($method);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $raw  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'code' => 0, 'message' => 'Sem conexão com o servidor. Verifique se o backend está rodando.', 'data' => null];
    }

    $body = json_decode($raw, true);

    if ($code >= 200 && $code < 300) {
        return ['ok' => true, 'code' => $code, 'data' => $body, 'message' => null];
    }

    // o backend pode devolver 'mensagem' ou 'message', tenta os dois
    $msg = $body['mensagem'] ?? $body['message'] ?? $body['error'] ?? $body['erro'] ?? "Erro $code";
    return ['ok' => false, 'code' => $code, 'message' => $msg, 'data' => $body];
}
