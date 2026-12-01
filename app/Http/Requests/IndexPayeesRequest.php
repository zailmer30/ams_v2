<?php

namespace App\Http\Requests;

class IndexPayeesRequest extends LookupIndexRequest
{
    protected function permission(): string
    {
        return 'payees.view';
    }

    protected function sortable(): array
    {
        return ['name', 'payee_type', 'created_at'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'title', 'signatory_name'];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }
}
