<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user, plus its customer profile.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^(\+?20|0)?1[0125][0-9]{8}$/',
                Rule::unique(Customer::class, 'phone'),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        $customer = Customer::withTrashed()
            ->where('phone', $input['phone'])
            ->orWhere('email', $input['email'])
            ->first();

        if ($customer !== null) {
            if ($customer->trashed()) {
                $customer->restore();
            }

            $customer->fill([
                'user_id' => $user->getKey(),
                'name' => $input['name'],
                'phone' => $input['phone'],
                'email' => $input['email'],
            ])->save();
        } else {
            Customer::query()->create([
                'user_id' => $user->getKey(),
                'name' => $input['name'],
                'phone' => $input['phone'],
                'email' => $input['email'],
            ]);
        }

        return $user;
    }
}
