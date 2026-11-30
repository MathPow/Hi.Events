<?php

namespace HiEvents\Http\Request\Team;

use HiEvents\Http\Request\BaseRequest;

class TeamLegRequest extends BaseRequest
{
    public function rules(): array
    {
        return ['leg' => ['required', 'integer', 'min:1', 'max:100']];
    }
}
