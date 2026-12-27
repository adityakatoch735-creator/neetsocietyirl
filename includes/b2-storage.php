<?php
/**
 * Backblaze B2 S3-compatible private PDF storage.
 * Object keys are stored in chapter_resources as b2://<key>; student pages
 * turn them into short-lived signed GET URLs at render time.
 */
function b2_config(): array
{
    $bucket = trim((string) getenv('B2_BUCKET'));
    $region = trim((string) getenv('B2_REGION'));
    $endpoint = rtrim(trim((string) getenv('B2_ENDPOINT')), '/');
    $keyId = trim((string) getenv('B2_KEY_ID'));
    $secret = trim((string) getenv('B2_APPLICATION_KEY'));
    if ($bucket === '' || $region === '' || $endpoint === '' || $keyId === '' || $secret === '') {
        throw new RuntimeException('Backblaze B2 is not fully configured in the hosting environment.');
    }
    $parts = parse_url($endpoint);
    if (!$parts || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
        throw new RuntimeException('B2 endpoint must be a valid HTTPS endpoint.');
    }
    return compact('bucket', 'region', 'endpoint', 'keyId', 'secret') + ['host' => $parts['host']];
}

function b2_signing_key(string $secret, string $date, string $region): string
{
    $dateKey = hash_hmac('sha256', $date, 'AWS4' . $secret, true);
    $regionKey = hash_hmac('sha256', $region, $dateKey, true);
    $serviceKey = hash_hmac('sha256', 's3', $regionKey, true);
    return hash_hmac('sha256', 'aws4_request', $serviceKey, true);
}

function b2_object_path(string $bucket, string $key): string
{
    $segments = array_map('rawurlencode', explode('/', ltrim($key, '/')));
    return '/' . rawurlencode($bucket) . '/' . implode('/', $segments);
}

function b2_upload_pdf(string $tmpPath, string $objectKey, string $mime = 'application/pdf'): void
{
    $c = b2_config();
    if (!is_file($tmpPath) || !is_readable($tmpPath)) {
        throw new RuntimeException('The uploaded PDF could not be read.');
    }
    $body = file_get_contents($tmpPath);
    if ($body === false) {
        throw new RuntimeException('Could not read the uploaded PDF.');
    }
    $date = gmdate('Ymd');
    $amzDate = gmdate('Ymd\THis\Z');
    $payloadHash = hash('sha256', $body);
    $path = b2_object_path($c['bucket'], $objectKey);
    $canonicalHeaders = "host:" . $c['host'] . "\n"
        . "x-amz-content-sha256:" . $payloadHash . "\n"
        . "x-amz-date:" . $amzDate;
    $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
    $canonicalRequest = "PUT\n" . $path . "\n\n" . $canonicalHeaders . "\n" . $signedHeaders . "\n" . $payloadHash;
    $scope = $date . '/' . $c['region'] . '/s3/aws4_request';
    $stringToSign = "AWS4-HMAC-SHA256\n" . $amzDate . "\n" . $scope . "\n" . hash('sha256', $canonicalRequest);
    $signature = hash_hmac('sha256', $stringToSign, b2_signing_key($c['secret'], $date, $c['region']));
    $authorization = 'AWS4-HMAC-SHA256 Credential=' . $c['keyId'] . '/' . $scope
        . ', SignedHeaders=' . $signedHeaders . ', Signature=' . $signature;
    $url = $c['endpoint'] . $path;
    $context = stream_context_create(['http' => [
        'method' => 'PUT',
        'header' => "Host: {$c['host']}\r\n"
            . "Content-Type: {$mime}\r\n"
            . "Content-Length: " . strlen($body) . "\r\n"
            . "x-amz-content-sha256: {$payloadHash}\r\n"
            . "x-amz-date: {$amzDate}\r\n"
            . "Authorization: {$authorization}\r\n",
        'content' => $body,
        'timeout' => 45,
        'ignore_errors' => true,
    ]]);
    $response = @file_get_contents($url, false, $context);
    $status = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) $status = (int) $m[1];
    }
    if ($status < 200 || $status >= 300) {
        error_log('B2 upload failed with HTTP status ' . $status . '; response: ' . substr((string) $response, 0, 500));
        $detail = trim(strip_tags((string) $response));
        $detail = preg_replace('/[\\r\\n\\t]+/', ' ', $detail);
        $detail = substr((string) $detail, 0, 300);
        $message = 'Backblaze B2 upload failed (HTTP ' . $status . ').';
        if ($detail !== '') $message .= ' ' . $detail;
        throw new RuntimeException($message);
    }
}

function b2_presigned_get_url(string $objectKey, int $expires = 3600): string
{
    $c = b2_config();
    $expires = max(60, min(604800, $expires));
    $date = gmdate('Ymd');
    $amzDate = gmdate('Ymd\THis\Z');
    $scope = $date . '/' . $c['region'] . '/s3/aws4_request';
    $path = b2_object_path($c['bucket'], $objectKey);
    $params = [
        'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
        'X-Amz-Credential' => $c['keyId'] . '/' . $scope,
        'X-Amz-Date' => $amzDate,
        'X-Amz-Expires' => (string) $expires,
        'X-Amz-SignedHeaders' => 'host',
    ];
    ksort($params);
    $queryParts = [];
    foreach ($params as $name => $value) {
        $queryParts[] = rawurlencode($name) . '=' . rawurlencode($value);
    }
    $canonicalQuery = implode('&', $queryParts);
    $canonicalRequest = "GET\n" . $path . "\n" . $canonicalQuery . "\nhost:" . $c['host'] . "\nhost\nUNSIGNED-PAYLOAD";
    $stringToSign = "AWS4-HMAC-SHA256\n" . $amzDate . "\n" . $scope . "\n" . hash('sha256', $canonicalRequest);
    $signature = hash_hmac('sha256', $stringToSign, b2_signing_key($c['secret'], $date, $c['region']));
    return $c['endpoint'] . $path . '?' . $canonicalQuery . '&X-Amz-Signature=' . $signature;
}
