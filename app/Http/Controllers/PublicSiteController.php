<?php

namespace App\Http\Controllers;

use App\Models\Site;

class PublicSiteController extends Controller
{
    // The live website. Only published sites are visible, and no secret token is needed.
    public function show(string $slug)
    {
        $site = Site::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('site.page', [
            'site'     => $site,
            'sections' => $site->sections()->get()->keyBy('type'),
            'preview'  => false,
        ]);
    }
}