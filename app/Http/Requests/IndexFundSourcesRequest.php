<?php

namespace App\Http\Requests;

class IndexFundSourcesRequest extends LookupIndexRequest
{
    protected function permission(): string
    {
        return 'fund_sources.view';
    }

    protected function sortable(): array
    {
        return ['title', 'code', 'created_at'];
    }

    protected function searchColumns(): array
    {
        return ['title', 'code'];
    }

    protected function defaultSort(): string
    {
        return 'title';
    }
}
