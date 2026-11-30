<?php

namespace HiEvents\Http\Request\Team;

use HiEvents\Http\Request\BaseRequest;

class TeamNameRequest extends BaseRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:80']];
    }

    public function messages(): array
    {
        return ['name.required' => __('Give your team a name.')];
    }
}
