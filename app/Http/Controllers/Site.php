<?php

namespace App\Http\Controllers;

use App\Models\Entry as E;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Site
{
    public function medicines()
    {
        return E::rows('medicines')->where('visible', 1)->where('active', 1);
    }

    public function detail($id, $slug)
    {
        $medicine = $this->medicines()->findOrFail($id);
        if ($slug !== (Str::slug($medicine->name) ?: 'item')) {
            return redirect('/medicines/'.$id.'/'.(Str::slug($medicine->name) ?: 'item'), 301);
        }

        return $this->show('medicine', $medicine);
    }

    public function show($page = 'home', $medicine = null)
    {
        abort_if(validator(request()->all(), [
            'q' => 'nullable|string|max:120',
            'category_id' => 'nullable|integer',
        ])->fails(), 422, 'Invalid medicine filters.');
        $pages = E::rows('pages')->get();
        $article = $pages->firstWhere('slug', $page);
        abort_unless($article || in_array($page, ['home', 'medicines', 'pharmacists', 'categories']) || $medicine, 404);
        $site = E::rows('website')->firstOrFail();
        $profile = E::rows('profile')->firstOrFail();
        $seo = E::rows('seo')->firstOrFail();
        $team = E::rows('pharmacists')->where('visible', 1)->get();
        $licences = E::rows('licences')->where('visible', 1)->get();
        $q = $this->medicines();
        if ($page === 'home') {
            $q->where('featured', 1);
        }
        if (request('category_id')) {
            $q->where('category_id', request()->integer('category_id'));
        }
        if (request()->filled('q')) {
            $q->where(function ($q) {
                foreach (['name', 'generic', 'brand', 'manufacturer', 'composition'] as $key) {
                    $q->orWhere($key, 'like', '%'.request()->string('q').'%');
                }
            });
        }
        $items = $q->orderBy('name')->paginate(12)->withQueryString();
        $categories = E::rows('categories')->whereIn('id', $this->medicines()->select('category_id'))
            ->when($page === 'categories', fn ($query) => $query->addSelect([
                'medicine_count' => $this->medicines()->selectRaw('COUNT(*)')->whereColumn('category_id', 'categories.id'),
            ])->orderBy('name'))->get();
        $theme = E::rows('theme')->value('name');
        if (config("themes.$theme.version") !== 1 || ! view()->exists("themes.$theme.site")) {
            $theme = 'classic';
        }
        $base = rtrim(view()->shared('settings')->public_url, '/');
        $title = ($medicine?->name ?? ucfirst($page)).' · '.$site->name;

        return view("themes.$theme.site", compact('page', 'medicine', 'site', 'profile', 'seo', 'team', 'licences', 'items', 'categories', 'article', 'pages', 'base', 'title'));
    }

    public function asset($table, $id, $field)
    {
        $row = E::rows($table)->findOrFail($id);
        $type = E::fields($table)[$field][0] ?? null;
        abort_unless(in_array($type, ['image', 'file']) && $row->$field, 404);
        $public = $type === 'image' && match ($table) {
            'medicines' => $row->visible && $row->active,
            'pharmacists' => $row->visible,
            'website','profile','seo' => true,default => false
        };
        abort_unless($public || auth()->user()?->can('manage'), 404);
        $disk = Storage::disk('local');
        abort_unless(preg_match('~\Auploads/[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp|pdf)\z~i', $row->$field)
 && $disk->exists($row->$field), 404);

        return $disk->response($row->$field, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], $type === 'file' ? 'attachment' : 'inline');
    }

    public function map()
    {
        $base = rtrim(view()->shared('settings')->public_url, '/');
        $urls = array_unique(['', 'medicines', 'pharmacists', 'categories', ...E::rows('pages')->pluck('slug')]);
        foreach ($this->medicines()->cursor() as $m) {
            $urls[] = 'medicines/'.$m->id.'/'.(Str::slug($m->name) ?: 'item');
        }
        $xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.e("$base/$url").'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
