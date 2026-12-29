<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class TrashObjectIdentityService
{
    // GESTPHAR_CANONICAL_OBJECT_IDENTITY_B03

    private const DISKS = [
        'public',
        'r2',
    ];

    public function supportedDisks(): array
    {
        return self::DISKS;
    }

    public function isSafePath(string $path): bool
    {
        if (
            $path === ''
            || strlen($path) > 1024
            || trim($path) !== $path
            || str_starts_with($path, '/')
            || str_contains($path, '\\')
            || str_contains($path, '//')
            || str_contains($path, '%')
            || str_contains($path, '?')
            || str_contains($path, '#')
            || str_contains($path, ':')
            || preg_match('/[\x00-\x1F\x7F]/', $path)
            || preg_match('//u', $path) !== 1
        ) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {

            if (
                $segment === ''
                || $segment === '.'
                || $segment === '..'
                || trim($segment) !== $segment
            ) {
                return false;
            }
        }

        return true;
    }

    private function configuration(string $disk): array
    {
        if (!in_array($disk, self::DISKS, true)) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_DISK_NOT_SUPPORTED'
            );
        }

        $configuration = config(
            'filesystems.disks.' . $disk,
            []
        );

        if (($configuration['driver'] ?? null) !== 's3') {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_DRIVER_INVALID'
            );
        }

        return $configuration;
    }

    private function endpointIdentity(
        string $endpoint
    ): string {

        $parts = parse_url($endpoint);

        if (
            !is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || isset($parts['port'])
            || !in_array(
                $parts['path'] ?? '',
                ['', '/'],
                true
            )
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_ENDPOINT_INVALID'
            );
        }

        $host = strtolower($parts['host']);

        if (
            !str_ends_with(
                $host,
                '.r2.cloudflarestorage.com'
            )
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_ENDPOINT_NOT_R2'
            );
        }

        return 'https://' . $host;
    }

    public function namespaceForDisk(
        string $disk
    ): array {

        $configuration = $this->configuration($disk);

        $endpoint = $this->endpointIdentity(
            (string) ($configuration['endpoint'] ?? '')
        );

        $bucket = (string) (
            $configuration['bucket'] ?? ''
        );

        if (
            $bucket === ''
            || preg_match(
                '/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/D',
                $bucket
            ) !== 1
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_BUCKET_INVALID'
            );
        }

        $configuredRoot = $configuration['root'] ?? '';

        if (!is_string($configuredRoot)) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_ROOT_INVALID'
            );
        }

        $root = trim($configuredRoot, '/');

        if (
            $root !== ''
            && !$this->isSafePath($root)
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_ROOT_INVALID'
            );
        }

        if (!empty($configuration['prefix'])) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_PREFIX_REQUIRES_REVIEW'
            );
        }

        return [
            'disk' => $disk,
            'endpoint' => $endpoint,
            'bucket' => $bucket,
            'root' => $root,
        ];
    }

    public function identifyPath(
        string $disk,
        string $path
    ): array {

        if (!$this->isSafePath($path)) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_PATH_INVALID'
            );
        }

        $namespace = $this->namespaceForDisk($disk);

        $key = $namespace['root'] === ''
            ? $path
            : $namespace['root'] . '/' . $path;

        if (!$this->isSafePath($key)) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_KEY_INVALID'
            );
        }

        $identity = hash(
            'sha256',
            json_encode([
                $namespace['endpoint'],
                $namespace['bucket'],
                $key,
            ], JSON_THROW_ON_ERROR)
        );

        return [
            'disk' => $disk,
            'path' => $path,
            'key' => $key,
            'identity' => $identity,
            'source' => 'path',
        ];
    }

    public function sameObject(
        string $firstDisk,
        string $firstPath,
        string $secondDisk,
        string $secondPath
    ): bool {

        $first = $this->identifyPath(
            $firstDisk,
            $firstPath
        );

        $second = $this->identifyPath(
            $secondDisk,
            $secondPath
        );

        return hash_equals(
            $first['identity'],
            $second['identity']
        );
    }


    private function parseHttpsUrl(string $url): array
    {
        if (
            $url === ''
            || strlen($url) > 8192
            || trim($url) !== $url
            || str_contains($url, '\\')
            || preg_match('/[\x00-\x20\x7F]/', $url)
        ) {
            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_INVALID'
            );
        }

        $parts = parse_url($url);

        if (
            !is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_INVALID'
            );
        }

        return $parts;
    }

    public function publicUrlIdentityAvailable(): bool
    {
        $base = config('filesystems.disks.public.url');

        if (!is_string($base) || $base === '') {
            return false;
        }

        try {
            $parts = $this->parseHttpsUrl($base);

            if (isset($parts['query'])) {
                return false;
            }

            $this->namespaceForDisk('public');

            return true;

        } catch (RuntimeException) {
            return false;
        }
    }

    public function identifyUrl(string $url): array
    {
        // GESTPHAR_URL_IDENTITY_B04

        if (!$this->publicUrlIdentityAvailable()) {

            throw new RuntimeException(
                'GESTPHAR_PUBLIC_URL_IDENTITY_UNAVAILABLE'
            );
        }

        $base = $this->parseHttpsUrl(
            (string) config('filesystems.disks.public.url')
        );

        $candidate = $this->parseHttpsUrl($url);

        if (
            strtolower($candidate['host'])
                !== strtolower($base['host'])
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_HOST_NOT_RECOGNIZED'
            );
        }

        if (isset($candidate['query'])) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_QUERY_REQUIRES_REVIEW'
            );
        }

        $basePath = rtrim(
            $base['path'] ?? '',
            '/'
        );

        $candidatePath = $candidate['path'] ?? '';

        $prefix = $basePath . '/';

        if (!str_starts_with(
            $candidatePath,
            $prefix
        )) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_PREFIX_MISMATCH'
            );
        }

        $encodedPath = substr(
            $candidatePath,
            strlen($prefix)
        );

        if (
            $encodedPath === ''
            || preg_match(
                '/%(?![0-9a-fA-F]{2})/',
                $encodedPath
            )
            || preg_match(
                '/%(?:2f|5c|25|00)/i',
                $encodedPath
            )
        ) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_ENCODING_UNSAFE'
            );
        }

        $decodedPath = rawurldecode($encodedPath);

        if (!$this->isSafePath($decodedPath)) {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_PATH_INVALID'
            );
        }

        $namespace = $this->namespaceForDisk('public');

        // Non-empty roots require explicit verification of
        // the public URL to physical object key mapping.

        if ($namespace['root'] !== '') {

            throw new RuntimeException(
                'GESTPHAR_OBJECT_URL_ROOT_REQUIRES_REVIEW'
            );
        }

        $identity = $this->identifyPath(
            'public',
            $decodedPath
        );

        $identity['source'] = 'url';

        return $identity;
    }

    public function resolveReference(
        string $disk,
        string $type,
        string $value
    ): array {

        try {

            if ($type === 'path') {

                $identity = $this->identifyPath(
                    $disk,
                    $value
                );

            } elseif (
                $type === 'url'
                && $disk === 'public'
            ) {

                $identity = $this->identifyUrl($value);

            } else {

                throw new RuntimeException(
                    'GESTPHAR_REFERENCE_TYPE_UNSUPPORTED'
                );
            }

            return [
                'resolved' => true,
                'object' => $identity,
                'requires_review' => false,
                'physical_deletion_authorized' => false,
            ];

        } catch (RuntimeException) {

            return [
                'resolved' => false,
                'object' => null,
                'requires_review' => true,
                'physical_deletion_authorized' => false,
            ];
        }
    }

    public function status(): array
    {
        $public = $this->namespaceForDisk('public');

        $private = $this->namespaceForDisk('r2');

        return [
            'supported_disks' => self::DISKS,

            'same_endpoint' =>
                $public['endpoint'] === $private['endpoint'],

            'same_bucket' =>
                $public['bucket'] === $private['bucket'],

            'same_root' =>
                $public['root'] === $private['root'],

            'path_identity_available' => true,

            'url_identity_available' => $this->publicUrlIdentityAvailable(),

            'indirect_reference_coverage_complete' => false,

            'physical_deletion_authorized' => false,
        ];
    }
}