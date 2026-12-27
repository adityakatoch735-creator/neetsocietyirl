<?php
/**
 * Backblaze B2 private PDF storage using the official AWS SDK.
 * Object keys are stored as b2://<key>; student pages receive short-lived
 * S3-compatible presigned GET URLs.
 */
require_once '/opt/neet-deps/vendor/autoload.php';

use Aws\\S3\\S3Client;
use Aws\\Exception\\AwsException;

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

    return compact('bucket', 'region', 'endpoint', 'keyId', 'secret');
}

function b2_client(): S3Client
{
    static $client = null;
    if ($client instanceof S3Client) {
        return $client;
    }

    $c = b2_config();
    $client = new S3Client([
        'version' => 'latest',
        'region' => $c['region'],
        'endpoint' => $c['endpoint'],
        'use_path_style_endpoint' => true,
        'signature_version' => 'v4',
        'credentials' => [
            'key' => $c['keyId'],
            'secret' => $c['secret'],
        ],
    ]);

    return $client;
}

function b2_upload_pdf(string $tmpPath, string $objectKey, string $mime = 'application/pdf'): void
{
    if (!is_file($tmpPath) || !is_readable($tmpPath)) {
        throw new RuntimeException('The uploaded PDF could not be read.');
    }

    $c = b2_config();
    try {
        b2_client()->putObject([
            'Bucket' => $c['bucket'],
            'Key' => ltrim($objectKey, '/'),
            'SourceFile' => $tmpPath,
            'ContentType' => $mime,
        ]);
    } catch (AwsException $e) {
        error_log('B2 SDK upload failed: ' . $e->getAwsErrorCode() . ' HTTP ' . (string) $e->getStatusCode());
        $status = (int) $e->getStatusCode();
        throw new RuntimeException(
            'Backblaze B2 upload failed' . ($status ? ' (HTTP ' . $status . ')' : '') .
            '. Check the B2 bucket permissions and endpoint configuration.'
        );
    }
}

function b2_presigned_get_url(string $objectKey, int $expires = 3600): string
{
    $c = b2_config();
    $expires = max(60, min(604800, $expires));

    try {
        $command = b2_client()->getCommand('GetObject', [
            'Bucket' => $c['bucket'],
            'Key' => ltrim($objectKey, '/'),
        ]);
        $request = b2_client()->createPresignedRequest($command, '+' . $expires . ' seconds');
        return (string) $request->getUri();
    } catch (AwsException $e) {
        error_log('B2 SDK presign failed: ' . $e->getAwsErrorCode() . ' HTTP ' . (string) $e->getStatusCode());
        throw new RuntimeException('Could not create a secure PDF viewing link.');
    }
}
