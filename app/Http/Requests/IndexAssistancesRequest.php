<?php

namespace App\Http\Requests;

class IndexAssistancesRequest extends LookupIndexRequest
{
    protected function permission(): string
    {
        return 'assistances.view';
    }

    protected function sortable(): array
    {
        return ['name', 'description', 'created_at'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'slug', 'description'];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }
}
