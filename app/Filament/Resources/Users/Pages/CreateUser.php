<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(
        array $data
    ): Model {

        abort_unless(
            auth()->check()
            && auth()->user()->is_admin,
            403
        );

        $validated = Validator::make($data, [

            'name' => 'required|string|max:255',

            'email' => 'required|email|max:255|unique:users,email',

            'password' => 'required|string|min:12|max:255',

            'phone' => 'nullable|string|max:20',

            'locale' => 'required|in:fr,en',

            'theme' => 'required|in:light,dark',

            'notifications_updates' => 'required|boolean',

        ])->validate();

        $user = new User($validated);

        $user->is_admin = false;

        $user->save();

        return $user;
    }
}