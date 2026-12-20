<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AccountRequest extends BillingDetailsRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->user()->id)],
            // A new email address is a takeover path (password reset goes there), so it needs the current password.
            'current_password' => [Rule::requiredIf(fn () => strtolower((string) $this->input('email')) !== strtolower((string) $this->user()->email)), 'nullable', 'current_password'],
        ];
    }
}
