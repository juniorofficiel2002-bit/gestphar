<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        // GESTPHAR_REST07_FINAL

        $legal = app(\App\Services\LegalConsentService::class);

        $documents = $legal->validate(
            $input,
            'registration'
        );

        return \Illuminate\Support\Facades\DB::transaction(
            function () use ($input, $legal, $documents) {

                $user = User::create([
                    'name' => $input['name'],
                    'email' => $input['email'],
                    'password' => $input['password'],
                ]);

                $legal->record(
                    $documents,
                    'registration',
                    (int) $user->id
                );

                return $user;
            }
        );
    }
}
