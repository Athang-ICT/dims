<?php
header('Content-Type: application/json');

if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    http_response_code(204);
    exit;
}

$apiTargets = array(
    array(
        'name'      => 'prod',
        'token_url' => 'https://sso.tech.gov.bt/oauth2/token',
        'api_base'  => 'https://datahub-apim.tech.gov.bt/dcrc_allcitizendetailsapi/1.0.0',
    ),
    array(
        'name'      => 'staging',
        'token_url' => 'https://stg-sso.dit.gov.bt/oauth2/token',
        'api_base'  => 'https://staging-datahub-apim.dit.gov.bt/dcrc_allcitizendetailsapi/1.0.0',
    ),
);

$client_id     = "eFNTXeORINYvAbJiNm_b0byGfiIa";
$client_secret = "0Rmf6PyI_PaUn05d4NYaUrf2Y00a";

function getAccessToken($tokenUrl) {
    global $client_id, $client_secret;
    $authorization = base64_encode("$client_id:$client_secret");
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL            => $tokenUrl,
        CURLOPT_HTTPHEADER     => array(
            "Authorization: Basic {$authorization}",
            "Content-Type: application/x-www-form-urlencoded",
        ),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => "grant_type=client_credentials",
        CURLOPT_TIMEOUT        => 10,
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    if ($response === false || empty($response)) {
        return null;
    }
    $data = json_decode($response, true);
    return isset($data['access_token']) ? $data['access_token'] : null;
}

function citizenLookup($apiBase, $accessToken, $cid) {
    $url  = rtrim($apiBase, '/') . '/allcitizendetails/' . rawurlencode($cid);
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL            => $url,
        CURLOPT_HTTPHEADER     => array(
            "Authorization: Bearer {$accessToken}",
            "Accept: application/json",
        ),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ));
    $response   = curl_exec($curl);
    $httpCode   = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($curl);
    curl_close($curl);

    if ($curlError) {
        return array('error' => $curlError, 'code' => 0);
    }
    return array('body' => $response, 'code' => $httpCode);
}

$cid = isset($_POST['cid']) ? trim($_POST['cid']) : '';
if (empty($cid)) {
    http_response_code(400);
    echo json_encode(array('error' => 'Missing required cid parameter'));
    exit;
}

$lastError  = null;
$usedTarget = null;
$citizenData = null;

foreach ($apiTargets as $target) {
    $accessToken = getAccessToken($target['token_url']);
    if (empty($accessToken)) {
        $lastError = 'Could not get access token from ' . $target['name'];
        continue;
    }

    $result = citizenLookup($target['api_base'], $accessToken, $cid);

    // cURL transport error (e.g. DNS resolution failure) — try next target
    if (isset($result['error'])) {
        $lastError = $result['error'];
        continue;
    }

    if ($result['code'] === 200) {
        $decoded = json_decode($result['body'], true);
        // Unwrap nested response if present
        $record = null;
        if (isset($decoded['allCitizenDetailsResponse']['allCitizenDetail'][0])) {
            $record = $decoded['allCitizenDetailsResponse']['allCitizenDetail'][0];
        } elseif (isset($decoded['all_citizen_details_response']['all_citizen_detail'][0])) {
            $record = $decoded['all_citizen_details_response']['all_citizen_detail'][0];
        } elseif (isset($decoded['cid'])) {
            // Flat single-object response
            $record = $decoded;
        }

        if ($record !== null) {
            $usedTarget  = $target['name'];
            $citizenData = $record;
            break;
        }
        // Non-empty 200 but unexpected shape — treat as error and try next
        $lastError = 'Unexpected response shape from ' . $target['name'];
        continue;
    }

    // Non-200 HTTP (404 = not found, skip; others = error)
    if ($result['code'] === 404) {
        // CID not found on this target — could try next, but usually same data
        $lastError = 'CID not found on ' . $target['name'];
        continue;
    }

    $lastError = 'HTTP ' . $result['code'] . ' from ' . $target['name'];
}

if ($citizenData !== null) {
    header('X-Census-Source: ' . $usedTarget);
    echo json_encode($citizenData);
} else {
    http_response_code(502);
    echo json_encode(array(
        'error'   => 'Could not retrieve citizen data',
        'message' => $lastError,
    ));
}
