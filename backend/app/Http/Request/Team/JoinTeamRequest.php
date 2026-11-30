<?php

namespace HiEvents\Http\Request\Team;

use HiEvents\Http\Request\BaseRequest;

class JoinTeamRequest extends BaseRequest
{
    public function rules(): array
    {
        return ['invite_code' => ['required', 'string', 'max:64']];
    }

    public function messages(): array
    {
        return ['invite_code.required' => __('Enter the team code.')];
    }
}
