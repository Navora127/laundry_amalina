<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
        ];

        if (! $user->isCustomer()) {
            $rules['email'] = [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ];
        }

        Validator::make($input, $rules)->validateWithBag('updateProfileInformation');

        $attributes = [
            'name' => trim($input['name']),
        ];

        if (! $user->isCustomer()) {
            $attributes['email'] = mb_strtolower(trim((string) $input['email']));
        }

        $user->forceFill($attributes)->save();
    }
}
