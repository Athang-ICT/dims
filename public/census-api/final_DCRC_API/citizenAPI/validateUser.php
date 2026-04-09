<?php

	if (isset($_SERVER['HTTP_ORIGIN'])) {
        header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');    // cache for 1 day
    }
	header('Content-Type: application/json');

	if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
		header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
		header('Access-Control-Allow-Headers: Content-Type, Authorization');
		http_response_code(204);
		exit;
	}

	require_once('SwaggerClient-php/vendor/autoload.php');

	$apiTargets = array(
		array(
			'name' => 'prod',
			'token_url' => 'https://sso.tech.gov.bt/oauth2/token',
			'api_url' => 'https://datahub-apim.tech.gov.bt/dcrc_allcitizendetailsapi/1.0.0'
		),
		array(
			'name' => 'staging',
			'token_url' => 'https://stg-sso.dit.gov.bt/oauth2/token',
			'api_url' => 'https://staging-datahub-apim.dit.gov.bt/dcrc_allcitizendetailsapi/1.0.0'
		)
	);


	//	client (application) credentials on stg-api.gov.bt
	$client_id = "eFNTXeORINYvAbJiNm_b0byGfiIa";
	$client_secret = "0Rmf6PyI_PaUn05d4NYaUrf2Y00a";

	function getAccessToken($tokenUrl) {
		global $client_id, $client_secret;

		$content = "grant_type=client_credentials";
		$authorization = base64_encode("$client_id:$client_secret");
		$header = array("Authorization: Basic {$authorization}","Content-Type: application/x-www-form-urlencoded");

		$curl = curl_init();
		curl_setopt_array($curl, array(
			CURLOPT_URL => $tokenUrl,
			CURLOPT_HTTPHEADER => $header,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $content
		));
		$response = curl_exec($curl);
		curl_close($curl);

		if ($response === false || empty($response)) {
			return null;
		}

		$tokenData = json_decode($response, true);
		return isset($tokenData['access_token']) ? $tokenData['access_token'] : null;
	}
	$cid = isset($_POST['cid']) ? trim($_POST['cid']) : (isset($_GET['cid']) ? trim($_GET['cid']) : '');
	if ($cid === '') {
		$rawInput = file_get_contents('php://input');
		if (!empty($rawInput)) {
			$payload = json_decode($rawInput, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($payload) && isset($payload['cid'])) {
				$cid = trim((string) $payload['cid']);
			}
		}
	}
	if ($cid === '') {
		http_response_code(400);
		echo json_encode(array('error' => 'Missing required cid parameter'));
		exit;
	}


	try {
		$result1 = null;
		$lastException = null;
		$usedTarget = null;

		foreach ($apiTargets as $target) {
			$accessToken = getAccessToken($target['token_url']);
			if (empty($accessToken)) {
				$lastException = new Exception('Unable to retrieve access token from ' . $target['name'] . ' environment');
				continue;
			}

			$config = Swagger\Client\Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
			$config->setHost($target['api_url']);

			$apiInstance = new Swagger\Client\Api\DefaultApi(
				new GuzzleHttp\Client(['verify' => false]),
				$config
			);

			try {
				$result1 = $apiInstance->allcitizendetailsCidGet($cid);
				$usedTarget = $target['name'];
				break;
			} catch (Exception $e) {
				$lastException = $e;
				if (stripos($e->getMessage(), 'Could not resolve host') === false && stripos($e->getMessage(), '401') === false) {
					break;
				}
			}
		}

		if ($result1 === null) {
			throw $lastException;
		}

		if (is_object($result1) && method_exists($result1, 'getAllCitizenDetailsResponse')) {
			$allCitizenDetailsResponse = $result1->getAllCitizenDetailsResponse();
			$records = is_object($allCitizenDetailsResponse) && method_exists($allCitizenDetailsResponse, 'getAllCitizenDetail')
				? $allCitizenDetailsResponse->getAllCitizenDetail()
				: null;
			$data1 = json_decode((string) $result1, true);
		} elseif (is_string($result1)) {
			$data1 = json_decode($result1, true);
			$records = $data1['allCitizenDetailsResponse']['allCitizenDetail']
				?? $data1['all_citizen_details_response']['all_citizen_detail']
				?? null;
		} else {
			$data1 = $result1;
			$records = $data1['allCitizenDetailsResponse']['allCitizenDetail']
				?? $data1['all_citizen_details_response']['all_citizen_detail']
				?? null;
		}

		if (!is_array($records) || empty($records)) {
			http_response_code(502);
			echo json_encode(array('error' => 'Invalid response from census service', 'response' => $data1));
			exit;
		}

//		echo "CID = ".$cDetail1[0]['cid'];
//		echo "DOb = ".$cDetail1[0]['dob'];

		header('X-Census-Source: ' . $usedTarget);
		if (is_object($records[0])) {
			echo json_encode(json_decode((string) $records[0], true));
		} else {
			echo json_encode($records[0]);
		}


	} catch (Exception $e) {
		http_response_code(502);
		echo json_encode(array(
			'error' => 'Exception when calling DefaultApi->allcitizendetailsCidGet',
			'message' => $e->getMessage()
		));
   }

?>

