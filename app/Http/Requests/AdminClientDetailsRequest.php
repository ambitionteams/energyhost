<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** Staff editing a client's profile and billing address (/{admin}/clients/{user}): same rules as the client's own form. */
class AdminClientDetailsRequest extends BillingDetailsRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->route('user')->id)],
        ];
    }
}
