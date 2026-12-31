<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

final class TrashSafeUploadService
{
    // GESTPHAR_SAFE_UPLOAD_B02B

    private const PROFILES = [

        // GESTPHAR_RELEASE_INSTALLER_C06E

        'release_installer' => [
            'disk' => 'r2',
            'directory' => 'releases',
            'operation' => 'installer_replacement',
            'maximum_bytes' => 104857600,
            'mime_types' => [
                'application/octet-stream' => 'exe',
                'application/x-msdownload' => 'exe',
                'application/vnd.microsoft.portable-executable' => 'exe',
            ],
        ],


        // GESTPHAR_PROFILE_PHOTO_C06D

        'profile_photo' => [
            'disk' => 'public',
            'directory' => 'profile-photos',
            'operation' => 'profile_photo_replacement',
            'maximum_bytes' => 10485760,
            'mime_types' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ],
        ],


        'media_image' => [
            'disk' => 'public',
            'directory' => 'media/images',
            'operation' => 'file_replacement',
            'maximum_bytes' => 10485760,
            'mime_types' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ],
        ],

        'media_video' => [
            'disk' => 'public',
            'directory' => 'media/videos',
            'operation' => 'file_replacement',
            'maximum_bytes' => 104857600,
            'mime_types' => [
                'video/mp4' => 'mp4',
            ],
        ],

        'testimonial_photo' => [
            'disk' => 'public',
            'directory' => 'testimonials',
            'operation' => 'file_replacement',
            'maximum_bytes' => 2097152,
            'mime_types' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ],
        ],
    ];

    public function supportedProfiles(): array
    {
        return array_keys(self::PROFILES);
    }

    public function profile(string $profile): array
    {
        if (!array_key_exists($profile, self::PROFILES)) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_PROFILE_UNKNOWN'
            );
        }

        return self::PROFILES[$profile];
    }

    public function assertConfiguration(
        string $profile
    ): void {

        $definition = $this->profile($profile);

        app(TrashFilePreservationService::class)
            ->assertPreservation(
                $definition['operation']
            );

        $disk = $definition['disk'];

        $config = config(
            'filesystems.disks.' . $disk
        );

        if (
            !is_array($config)
            || ($config['driver'] ?? null) !== 's3'
            || ($config['throw'] ?? false) !== true
            || ($config['visibility'] ?? null) !== (
                $profile === 'release_installer'
                    ? 'private'
                    : 'public'
            )
            || (
                $profile === 'release_installer'
                && !empty($config['url'])
            )
            || empty($config['bucket'])
            || empty($config['endpoint'])
            || empty($config['key'])
            || empty($config['secret'])
            || !empty($config['root'])
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_DISK_CONFIGURATION_INVALID'
            );
        }

        $identity = app(
            TrashObjectIdentityService::class
        );

        $identity->namespaceForDisk($disk);

        if (
            $identity->status()['same_bucket'] !== false
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_BUCKET_SEPARATION_REQUIRED'
            );
        }

        $temporaryDisk =
            config('livewire.temporary_file_upload.disk')
            ?: config('filesystems.default');

        if (
            !is_string($temporaryDisk)
            || config(
                'filesystems.disks.'
                . $temporaryDisk
                . '.driver'
            ) !== 'local'
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_LOCAL_TEMPORARY_DISK_REQUIRED'
            );
        }
    }

    public function validateMetadata(
        string $profile,
        string $mimeType,
        int $size
    ): array {

        $definition = $this->profile($profile);

        if (
            !array_key_exists(
                $mimeType,
                $definition['mime_types']
            )
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_MIME_TYPE_DENIED'
            );
        }

        if (
            $size <= 0
            || $size > $definition['maximum_bytes']
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_SIZE_INVALID'
            );
        }

        return [
            'disk' => $definition['disk'],
            'directory' => $definition['directory'],
            'mime_type' => $mimeType,
            'extension' =>
                $definition['mime_types'][$mimeType],
            'size' => $size,
        ];
    }

    public function generatePath(
        string $profile,
        string $mimeType,
        int $size,
        ?int $userId = null
    ): string {

        $metadata = $this->validateMetadata(
            $profile,
            $mimeType,
            $size
        );

        $filename = bin2hex(random_bytes(32))
            . '.'
            . $metadata['extension'];

        $directory = $metadata['directory'];

        if ($profile === 'profile_photo') {

            if ($userId === null || $userId <= 0) {
                throw new RuntimeException(
                    'GESTPHAR_PROFILE_UPLOAD_USER_REQUIRED'
                );
            }

            $directory .= '/' . $userId;

        } elseif ($userId !== null) {

            throw new RuntimeException(
                'GESTPHAR_UPLOAD_UNEXPECTED_USER'
            );
        }

        $path = $directory
            . '/'
            . $filename;

        $identity = app(
            TrashObjectIdentityService::class
        );

        if (!$identity->isSafePath($path)) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_PATH_INVALID'
            );
        }

        $identity->identifyPath(
            $metadata['disk'],
            $path
        );

        return $path;
    }

    public function store(
        \Illuminate\Http\UploadedFile $file,
        string $profile,
        ?int $userId = null
    ): string {

        $this->assertConfiguration($profile);

        if ($file instanceof TemporaryUploadedFile) {

            if ($profile === 'profile_photo') {
                throw new RuntimeException(
                    'GESTPHAR_PROFILE_HTTP_UPLOAD_REQUIRED'
                );
            }

            if (!$file->exists()) {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_TEMPORARY_FILE_MISSING'
                );
            }

        } else {

            if ($profile !== 'profile_photo') {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_LIVEWIRE_FILE_REQUIRED'
                );
            }

            if (!$file->isValid()) {
                throw new RuntimeException(
                    'GESTPHAR_PROFILE_HTTP_UPLOAD_INVALID'
                );
            }

            $realPath = $file->getRealPath();

            if (
                !is_string($realPath)
                || !is_file($realPath)
                || !is_readable($realPath)
            ) {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_TEMPORARY_FILE_MISSING'
                );
            }
        }

        if (
            $profile === 'release_installer'
            && strtolower(
                $file->getClientOriginalExtension()
            ) !== 'exe'
        ) {
            throw new RuntimeException(
                'GESTPHAR_INSTALLER_EXTENSION_DENIED'
            );
        }

        // Reject renamed non-PE files before any R2 write.
        if ($profile === 'release_installer') {
            $stream = $file->readStream();
            if (!is_resource($stream)) {
                throw new RuntimeException('GESTPHAR_INSTALLER_READ_FAILED');
            }
            try {
                $header = fread($stream, 64);
                if (!is_string($header) || strlen($header) !== 64 || substr($header, 0, 2) !== 'MZ') {
                    throw new RuntimeException('GESTPHAR_INSTALLER_PE_INVALID');
                }
                $offset = unpack('Voffset', substr($header, 60, 4))['offset'];
                if ($offset < 64 || $offset > 104857596 || $offset > $file->getSize() - 4
                    || fseek($stream, $offset) !== 0 || fread($stream, 4) !== "PE\0\0") {
                    throw new RuntimeException('GESTPHAR_INSTALLER_PE_INVALID');
                }
            } finally {
                fclose($stream);
            }
        }

        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        $metadata = $this->validateMetadata(
            $profile,
            $mimeType,
            $size
        );

        $path = $this->generatePath(
            $profile,
            $mimeType,
            $size,
            $userId
        );

        $disk = Storage::disk(
            $metadata['disk']
        );

        if (!$disk instanceof AwsS3V3Adapter) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_S3_ADAPTER_REQUIRED'
            );
        }

        $config = $disk->getConfig();

        if (
            ($config['bucket'] ?? null) !==
                config(
                    'filesystems.disks.'
                    . $metadata['disk']
                    . '.bucket'
                )
            || ($config['endpoint'] ?? null) !==
                config(
                    'filesystems.disks.'
                    . $metadata['disk']
                    . '.endpoint'
                )
            || !empty($config['root'])
        ) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_STORAGE_CONFIGURATION_MISMATCH'
            );
        }

        $stream = $file instanceof TemporaryUploadedFile
            ? $file->readStream()
            : fopen($realPath, 'rb');

        if (!is_resource($stream)) {
            throw new RuntimeException(
                'GESTPHAR_UPLOAD_STREAM_UNAVAILABLE'
            );
        }

        try {

            $result = $disk->getClient()->putObject([
                'Bucket' => $config['bucket'],
                'Key' => $path,
                'Body' => $stream,
                'ContentType' => $mimeType,
                'ContentLength' => $size,
                'IfNoneMatch' => '*',
            ]);

            $status = (int) (
                $result['@metadata']['statusCode'] ?? 0
            );

            if ($status !== 200) {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_RESPONSE_INVALID'
                );
            }

            return $path;

        } catch (\Aws\Exception\AwsException $exception) {

            $status = $exception->getStatusCode();

            if ($status === 412) {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_COLLISION_DENIED'
                );
            }

            if ($status === 409) {
                throw new RuntimeException(
                    'GESTPHAR_UPLOAD_CONCURRENT_CONFLICT'
                );
            }

            throw new RuntimeException(
                'GESTPHAR_UPLOAD_REMOTE_FAILURE'
            );

        } catch (Throwable $exception) {

            throw new RuntimeException(
                'GESTPHAR_UPLOAD_NOT_CONFIRMED'
            );

        } finally {

            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function status(): array
    {
        return [
            'supported_profiles' =>
                $this->supportedProfiles(),

            'conditional_write_required' => true,
            'original_filename_used' => false,
            'overwrite_allowed' => false,
            'unconditional_fallback_allowed' => false,
            'old_files_preserved' => true,
            'physical_deletion_authorized' => false,
        ];
    }
}
