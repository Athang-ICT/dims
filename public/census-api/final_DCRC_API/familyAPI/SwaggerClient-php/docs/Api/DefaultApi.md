# Swagger\Client\DefaultApi

All URIs are relative to *https://localhost*

Method | HTTP request | Description
------------- | ------------- | -------------
[**familyDetailsByHouseHoldNoHouseHoldNoGet**](DefaultApi.md#familyDetailsByHouseHoldNoHouseHoldNoGet) | **GET** /familyDetailsByHouseHoldNo/{houseHoldNo} | 
[**healthcheckGet**](DefaultApi.md#healthcheckGet) | **GET** /healthcheck | 


# **familyDetailsByHouseHoldNoHouseHoldNoGet**
> \Swagger\Client\Model\FamilyDetailResponse familyDetailsByHouseHoldNoHouseHoldNoGet($house_hold_no)



### Example
```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');

// Configure OAuth2 access token for authorization: OAuth2
$config = Swagger\Client\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');

$apiInstance = new Swagger\Client\Api\DefaultApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$house_hold_no = "house_hold_no_example"; // string | 

try {
    $result = $apiInstance->familyDetailsByHouseHoldNoHouseHoldNoGet($house_hold_no);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling DefaultApi->familyDetailsByHouseHoldNoHouseHoldNoGet: ', $e->getMessage(), PHP_EOL;
}
?>
```

### Parameters

Name | Type | Description  | Notes
------------- | ------------- | ------------- | -------------
 **house_hold_no** | **string**|  |

### Return type

[**\Swagger\Client\Model\FamilyDetailResponse**](../Model/FamilyDetailResponse.md)

### Authorization

[OAuth2](../../README.md#OAuth2)

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: Not defined

[[Back to top]](#) [[Back to API list]](../../README.md#documentation-for-api-endpoints) [[Back to Model list]](../../README.md#documentation-for-models) [[Back to README]](../../README.md)

# **healthcheckGet**
> healthcheckGet()



### Example
```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');

$apiInstance = new Swagger\Client\Api\DefaultApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);

try {
    $apiInstance->healthcheckGet();
} catch (Exception $e) {
    echo 'Exception when calling DefaultApi->healthcheckGet: ', $e->getMessage(), PHP_EOL;
}
?>
```

### Parameters
This endpoint does not need any parameter.

### Return type

void (empty response body)

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: Not defined

[[Back to top]](#) [[Back to API list]](../../README.md#documentation-for-api-endpoints) [[Back to Model list]](../../README.md#documentation-for-models) [[Back to README]](../../README.md)

