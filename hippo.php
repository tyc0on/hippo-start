<?php
// hippo.php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

function hippo_s3_client(): S3Client
{
    static $client = null;
    if ($client instanceof S3Client) {
        return $client;
    }

    $key      = getenv('SPACES_KEY')      ?: '';
    $secret   = getenv('SPACES_SECRET')   ?: '';
    $region   = getenv('SPACES_REGION')   ?: 'us-east-1';
    $endpoint = getenv('SPACES_ENDPOINT') ?: 'https://sfo3.digitaloceanspaces.com';

    if ($key === '' || $secret === '') {
        throw new RuntimeException('SPACES_KEY or SPACES_SECRET is not set in the environment.');
    }

    $client = new S3Client([
        'version'               => 'latest',
        'region'                => $region,
        'endpoint'              => $endpoint,
        'use_path_style_endpoint' => false,
        'credentials'           => [
            'key'    => $key,
            'secret' => $secret,
        ],
    ]);

    return $client;
}

function hippo_bucket(): string
{
    $bucket = getenv('SPACES_BUCKET') ?: '';
    if ($bucket === '') {
        throw new RuntimeException('SPACES_BUCKET is not set in the environment.');
    }
    return $bucket;
}

function hippo_prefix(): string
{
    $prefix = getenv('SPACES_PREFIX') ?: 'hippo/';
    if ($prefix !== '' && substr($prefix, -1) !== '/') {
        $prefix .= '/';
    }
    return $prefix;
}

/**
 * Store a single example JSON object at:
 *   {SPACES_PREFIX}/examples/{id}.json
 */
function hippo_store_example(array $example): void
{
    if (!isset($example['id']) || $example['id'] === '') {
        throw new InvalidArgumentException('Example must have a non-empty "id" field.');
    }

    $id  = (string) $example['id'];
    $key = hippo_prefix() . "examples/{$id}.json";

    $client = hippo_s3_client();
    $bucket = hippo_bucket();

    $body = json_encode($example, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($body === false) {
        throw new RuntimeException('Failed to JSON-encode example payload.');
    }

    $client->putObject([
        'Bucket'      => $bucket,
        'Key'         => $key,
        'Body'        => $body,
        'ContentType' => 'application/json',
        'ACL'         => 'private',
    ]);
}

/**
 * List all examples under:
 *   {SPACES_PREFIX}/examples/
 * Returns array of JSON-decoded example objects.
 */
function hippo_list_examples(): array
{
    $client = hippo_s3_client();
    $bucket = hippo_bucket();
    $prefix = hippo_prefix() . 'examples/';

    $examples = [];
    $params   = [
        'Bucket' => $bucket,
        'Prefix' => $prefix,
    ];

    do {
        $resp = $client->listObjectsV2($params);

        if (!empty($resp['Contents'])) {
            foreach ($resp['Contents'] as $obj) {
                $key = $obj['Key'] ?? null;
                if (!$key) {
                    continue;
                }

                try {
                    $result = $client->getObject([
                        'Bucket' => $bucket,
                        'Key'    => $key,
                    ]);

                    $data = json_decode((string) $result['Body'], true);
                    if (is_array($data)) {
                        $examples[] = $data;
                    }
                } catch (AwsException $e) {
                    error_log("hippo_list_examples: failed to get {$key}: " . $e->getMessage());
                }
            }
        }

        $params['ContinuationToken'] = $resp['NextContinuationToken'] ?? null;
    } while (!empty($params['ContinuationToken']));

    // Sort by id for a stable order
    usort($examples, function ($a, $b) {
        return strcmp((string)($a['id'] ?? ''), (string)($b['id'] ?? ''));
    });

    return $examples;
}
