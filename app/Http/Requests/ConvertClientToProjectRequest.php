<?php

namespace App\Http\Requests;

use App\Models\Project;

class ConvertClientToProjectRequest extends StoreProjectRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'client_id' => $this->route('client')?->id,
            'status' => $this->input('status', Project::STATUS_BERJALAN),
        ]);
    }
}
