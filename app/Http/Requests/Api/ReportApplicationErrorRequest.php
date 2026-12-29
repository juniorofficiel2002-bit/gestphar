<?php

namespace App\Http\Requests\Api;

use App\Models\ApplicationError;
use App\Models\ClientInstallation;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ReportApplicationErrorRequest extends FormRequest
{
    // ============================================
    // AUTHENTIFICATION
    // ============================================

    public function installation(): ClientInstallation
    {
        $installation = $this->attributes->get(
            'client_installation'
        );

        abort_unless(
            $installation instanceof ClientInstallation,
            401
        );

        return $installation;
    }

    public function authorize(): bool
    {
        $installation = $this->attributes->get(
            'client_installation'
        );

        return $installation instanceof ClientInstallation
            && $installation->canReportErrors();
    }

    // ============================================
    // VALIDATION DES RAPPORTS
    // ============================================

    public function rules(): array
    {
        return [

            'report_id' => [
                'required',
                'uuid',
            ],

            'application_version' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9._+-]+$/D',
            ],

            'level' => [
                'required',
                'string',
                Rule::in(
                    array_keys(ApplicationError::levels())
                ),
            ],

            'category' => [
                'required',
                'string',
                Rule::in([
                    'application',
                    'database',
                    'storage',
                    'network',
                    'license',
                    'activation',
                    'backup',
                    'synchronization',
                    'update',
                    'printing',
                    'performance',
                    'configuration',
                ]),
            ],

            'error_code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Z][A-Z0-9_]*$/D',
            ],

            'occurred_at' => [
                'required',
                'date',
                'before_or_equal:now',
            ],

            // ====================================
            // METADONNEES TECHNIQUES AUTORISEES
            // ====================================

            'metadata' => [
                'sometimes',
                'array:database_available,storage_available,network_available,backup_success,sync_success,duration_ms,retry_count,memory_usage_mb',
            ],

            'metadata.database_available' => [
                'sometimes',
                'boolean',
            ],

            'metadata.storage_available' => [
                'sometimes',
                'boolean',
            ],

            'metadata.network_available' => [
                'sometimes',
                'boolean',
            ],

            'metadata.backup_success' => [
                'sometimes',
                'boolean',
            ],

            'metadata.sync_success' => [
                'sometimes',
                'boolean',
            ],

            'metadata.duration_ms' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:86400000',
            ],

            'metadata.retry_count' => [
                'sometimes',
                'integer',
                'min:0',
                'max:1000000',
            ],

            'metadata.memory_usage_mb' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:16777216',
            ],

            // ====================================
            // CHAMPS INTERDITS
            // ====================================

            'user_id' => ['missing'],

            'license_id' => ['missing'],

            'license_key' => ['missing'],

            'installation_reference' => ['missing'],

            'machine_id' => ['missing'],

            'token' => ['missing'],

            'password' => ['missing'],

            'secret' => ['missing'],

            'source' => ['missing'],

            'status' => ['missing'],

            'occurrences' => ['missing'],

            'message' => ['missing'],

            'exception' => ['missing'],

            'stack_trace' => ['missing'],

            'patient' => ['missing'],

            'patients' => ['missing'],

            'medical_data' => ['missing'],

            'invoice' => ['missing'],

            'database_dump' => ['missing'],

        ];
    }

    // ============================================
    // REJET DES CHAMPS INCONNUS
    // ============================================

    public function withValidator(
        Validator $validator
    ): void {

        $validator->after(function (Validator $validator): void {

            $allowed = [

                'report_id',

                'application_version',

                'level',

                'category',

                'error_code',

                'occurred_at',

                'metadata',

            ];

            $unknown = array_diff(
                array_keys($this->all()),
                $allowed
            );

            if ($unknown !== []) {

                $validator->errors()->add(
                    'payload',
                    'Unsupported report fields.'
                );

            }

        });
    }

    // ============================================
    // DONNEES TECHNIQUES VALIDEES
    // ============================================

    public function technicalData(): array
    {
        $data = $this->validated();

        $metadata = $data['metadata'] ?? [];

        $booleanFields = [

            'database_available',

            'storage_available',

            'network_available',

            'backup_success',

            'sync_success',

        ];

        foreach ($booleanFields as $field) {

            if (array_key_exists($field, $metadata)) {

                $metadata[$field] = filter_var(
                    $metadata[$field],
                    FILTER_VALIDATE_BOOLEAN
                );

            }

        }

        return [

            'report_id' => $data['report_id'],

            'application_version' =>
                $data['application_version'],

            'level' => $data['level'],

            'category' => $data['category'],

            'error_code' => $data['error_code'],

            'occurred_at' => $data['occurred_at'],

            'metadata' => $metadata,

        ];
    }

    // ============================================
    // REPONSES SECURISEES
    // ============================================

    protected function failedAuthorization()
    {
        $this->reject(
            'REPORTING_NOT_AUTHORIZED',
            'Transmission des rapports non autorisée.',
            'Error reporting is not authorized.',
            403
        );
    }

    protected function failedValidation(
        Validator $validator
    ) {

        $this->reject(
            'INVALID_ERROR_REPORT',
            'Le rapport technique est invalide.',
            'The technical report is invalid.',
            422
        );
    }

    private function reject(
        string $code,
        string $messageFr,
        string $messageEn,
        int $status
    ): never {

        $locale = $this->getPreferredLanguage([
            'fr',
            'en',
        ]) ?? 'fr';

        throw new HttpResponseException(

            response()->json([

                'success' => false,

                'error' => [

                    'code' => $code,

                    'message' => $locale === 'en'
                        ? $messageEn
                        : $messageFr,

                ],

            ], $status)

                ->header(
                    'Cache-Control',
                    'no-store, private'
                )

        );
    }
}