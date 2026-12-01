<?php

namespace App\Http\Requests;

class IndexMunicipalitiesRequest extends LookupIndexRequest
{
    protected function permission(): string
    {
        return 'municipalities.view';
    }

    protected function sortable(): array
    {
        return ['name', 'psgc_code', 'created_at'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'psgc_code'];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }
}
