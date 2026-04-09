<?php
	if (isset($_SERVER['HTTP_ORIGIN'])) {
		header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
		header('Access-Control-Allow-Credentials: true');
		header('Access-Control-Max-Age: 86400');    // cache for 1 day
	}

	require_once('SwaggerClient-php/vendor/autoload.php');

	// Using staging/internal environment credentials  
	$token_url = 'https://stg-sso.dit.gov.bt/oauth2/token';
	$test_api_url = 'https://staging-datahub-apim.dit.gov.bt/dcrc_family_details_api/1.0.0';

	// Staging client credentials (internal network)
	$client_id = "eFNTXeORINYvAbJiNm_b0byGfiIa";
	$client_secret = "0Rmf6PyI_PaUn05d4NYaUrf2Y00a";

	$access_token = getAccessToken();
//	echo "cc = ".$access_token;

	function getAccessToken() {
		global $token_url, $client_id, $client_secret;

		$content = "grant_type=client_credentials";
		$authorization = base64_encode("$client_id:$client_secret");
		$header = array("Authorization: Basic {$authorization}","Content-Type: application/x-www-form-urlencoded");

		$curl = curl_init();
		curl_setopt_array($curl, array(
			CURLOPT_URL => $token_url,
			CURLOPT_HTTPHEADER => $header,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $content
		));
		$response = curl_exec($curl);
		curl_close($curl);

		return json_decode($response)->access_token;
	}
	$config = Swagger\Client\Configuration::getDefaultConfiguration()->setAccessToken($access_token);
	$config->setHost($test_api_url);

	$apiInstance = new Swagger\Client\Api\DefaultApi(
		new GuzzleHttp\Client(['verify' => false]),
		$config
	);

	// Accept CID from both POST and GET parameters
	$cid = isset($_POST['cid']) ? trim($_POST['cid']) : (isset($_GET['cid']) ? trim($_GET['cid']) : '');
	
	if (empty($cid)) {
		http_response_code(400);
		echo json_encode(array(
			'error' => 'Missing required cid parameter'
		));
		exit;
	}

	try {
		// Call the correct staging API endpoint for family details
		$result1 = $apiInstance->familydetailsCidGet($cid);
		
		$data1 = json_decode($result1, true);

		// Handle the staging API response format
		if (isset($data1['familyDetailsResponse']) && is_array($data1['familyDetailsResponse'])) {
			foreach ($data1['familyDetailsResponse'] as $cDetails1){
				 $cDetail1 = $cDetails1;
			}
			echo json_encode($cDetail1);
		} else {
			http_response_code(502);
			echo json_encode(array(
				'error' => 'Invalid response from census service',
				'response' => $data1
			));
		}
		// echo json_encode(array(
		// 						'record'=> $cDetail1,
		// 					));
 	/*
		echo "<pre>";
		print_r($cDetail1);

		echo "CID = ".$cDetail1[0]['cid'];
		echo "<br />";
		echo "DOb = ".$cDetail1[0]['dob'];
		*/
  } catch (Exception $e) {
		echo 'Exception when calling DefaultApi->citizendetailsCidGet: ', $e->getMessage(), PHP_EOL;
   	}
?>
