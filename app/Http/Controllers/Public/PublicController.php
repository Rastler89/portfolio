<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\PageResource;
use App\Models\CmsPage;

abstract class PublicController extends Controller
{
    /**
     * Props `page` de una página fija, o null si aún no existe en el CMS.
     *
     * @return array<string, mixed>|null
     */
    protected function page(string $key): ?array
    {
        $page = CmsPage::with('ogImage')->where('key', $key)->first();

        return $page ? PageResource::make($page)->resolve() : null;
    }
}
