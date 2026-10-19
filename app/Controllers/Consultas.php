<?php

namespace App\Controllers;

class Consultas extends BaseController
{
    public function api_dni_ruc($tipo, $numero)
    {
        $db = \Config\Database::connect();
        $token = "facturalaya_erickpeso_05jFE7sAOudi8j0";

        $bloquear_busquedas = false;
        if ($bloquear_busquedas) {
            $resp['respuesta'] = 'error';
            $resp['titulo'] = 'Error';
            $resp['mensaje'] = 'Tenemos Problemas en los Servidores de SUNAT y RENIEC, ingresa los datos manualmente por favor...';
            return $this->response->setJSON($resp);
        }

        // El RUC se consulta en el padrón de SUNAT de la API de facturación; el DNI sigue con el servicio externo.
        if ($tipo == 'ruc') {
            return $this->consultarRuc((string) $numero);
        }

        if ($tipo == 'dni') {
            $ruta = "https://facturalahoy.com/api/persona/" . $numero . '/' . $token . '/completa';
        } else {
            $resp['respuesta'] = 'error';
            $resp['titulo'] = 'Error';
            $resp['mensaje'] = 'Tipo de Documento Desconocido';
            return $this->response->setJSON($resp);
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_URL => $ruta,
            CURLOPT_USERAGENT => 'Consulta Datos',
            CURLOPT_CONNECTTIMEOUT => 0,
            CURLOPT_TIMEOUT => 400,
            CURLOPT_FAILONERROR => true
        ));

        $data = curl_exec($curl);
        if (curl_error($curl)) {
            $error_msg = curl_error($curl);
        }

        curl_close($curl);

        if (isset($error_msg)) {
            $resp['respuesta'] = 'error';
            $resp['titulo'] = 'Error';
            $resp['data'] = $data;
            $resp['encontrado'] = false;
            $resp['mensaje'] = 'Error en Api de Búsqueda';
            $resp['errores_curl'] = $error_msg;
            return $this->response->setJSON($resp);
        }

        $data_resp = json_decode($data);
        if (!isset($data_resp->respuesta) || $data_resp->respuesta == 'error') {
            $resp['respuesta'] = 'error';
            $resp['titulo'] = 'Error';
            $resp['encontrado'] = false;
            $resp['data_resp'] = $data_resp;
            return $this->response->setJSON($resp);
        }

        $apiData = json_decode($data);

        // Look up ubigeo if available
        $ubigeoId = null;
        $codigoUbigeo = '';
        foreach (['codigo_ubigeo', 'ubigeo', 'cod_ubigeo'] as $key) {
            if (!empty($apiData->$key)) {
                $codigoUbigeo = preg_replace('/[^0-9]/', '', $apiData->$key);
                if (strlen($codigoUbigeo) >= 4) break;
            }
        }
        if (strlen($codigoUbigeo) === 6) {
            $row = $db->query("SELECT id FROM ubigeos WHERE codigo = ?", [$codigoUbigeo])->getRow();
            if ($row) $ubigeoId = $row->id;
        }

        $resp['respuesta'] = 'ok';
        $resp['encontrado'] = true;
        $resp['api'] = true;
        $resp['data'] = $apiData;
        $resp['ubigeo_id'] = $ubigeoId;

        return $this->response->setJSON($resp);
    }

    /**
     * Consulta un RUC en la API de facturación (GET /api/consulta/ruc/{ruc}) y responde con el mismo formato
     * que usan clientes, empresa y el formulario de comprobantes: respuesta, encontrado, data, ubigeo_id, mensaje.
     */
    private function consultarRuc(string $ruc)
    {
        $error = fn (string $mensaje) => $this->response->setJSON([
            'respuesta' => 'error',
            'titulo' => 'Error',
            'encontrado' => false,
            'mensaje' => $mensaje,
        ]);

        if (!preg_match('/^\d{11}$/', $ruc)) {
            return $error('El RUC debe tener 11 dígitos numéricos.');
        }

        $baseUrl = rtrim(env('SUNAT_API_URL', 'http://localhost:9500'), '/');
        try {
            $response = \Config\Services::curlrequest(['timeout' => 20])->request('GET', $baseUrl . '/api/consulta/ruc/' . $ruc, [
                'http_errors' => false,
                'headers' => ['X-API-Key' => env('SUNAT_API_KEY')],
            ]);
        } catch (\Throwable $e) {
            return $error('No se pudo conectar con la API de facturación para consultar el RUC.');
        }

        $body = json_decode($response->getBody(), true) ?? [];
        $status = $response->getStatusCode();

        if ($status === 404) {
            return $error('No se encontró el RUC en el padrón de SUNAT.');
        }
        if ($status === 402) {
            return $error($body['message'] ?? 'La cuenta de la API de facturación no tiene saldo para consultar RUC.');
        }
        if ($status !== 200 || empty($body['success'])) {
            return $error($body['messages']['error'] ?? $body['message'] ?? 'El servicio de consulta de RUC no está disponible en este momento.');
        }

        $ubigeoId = null;
        if (!empty($body['ubigeo'])) {
            $row = \Config\Database::connect()->query('SELECT id FROM ubigeos WHERE codigo = ?', [$body['ubigeo']])->getRow();
            $ubigeoId = $row->id ?? null;
        }

        return $this->response->setJSON([
            'respuesta' => 'ok',
            'encontrado' => true,
            'api' => true,
            'data' => [
                'ruc' => $body['ruc'] ?? $ruc,
                'razon_social' => $body['razon_social'] ?? '',
                'nombre_comercial' => '',
                'direccion' => $body['direccion'] ?? '',
                'estado' => $body['estado'] ?? '',
                'condicion' => $body['condicion'] ?? '',
                'ubigeo' => $body['ubigeo'] ?? '',
                'departamento' => $body['departamento'] ?? '',
                'provincia' => $body['provincia'] ?? '',
                'distrito' => $body['distrito'] ?? '',
                'actualizado_al' => $body['actualizado_al'] ?? '',
            ],
            'ubigeo_id' => $ubigeoId,
        ]);
    }
}
