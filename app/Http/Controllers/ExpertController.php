<?php

namespace App\Http\Controllers;

use App\Models\Expert;
use App\Models\ExpertPortfolio;
use App\Models\InnovatorMembership;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpertController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->routeIs('administrations.*', 'en.administrations.*') ? 'administration' : 'expert';

        $search = $request->string('q')->trim()->toString();
        $area = $request->string('area')->toString();
        $serviceArea = $type === 'expert' && $area
            ? ServiceCategory::active()->where('slug', $area)->first()
            : null;

        $directory = fn (Builder $query): Builder => $query->active()->where('type', $type)
            ->when($type === 'expert', fn (Builder $query) => $query->withSignedAgreement());
        $directoryQuery = $directory(Expert::query());

        $experts = (clone $directoryQuery)
            ->with('category')
            ->when($search, function ($q, $search) use ($type) {
                $q->where(function ($inner) use ($search, $type) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('research_interests', 'like', "%{$search}%")
                        ->orWhere('expertise', 'like', "%{$search}%");

                    if ($type === 'expert') {
                        foreach (['professional_skills', 'professional_skills_bn'] as $column) {
                            if ($inner->getConnection()->getDriverName() === 'sqlite') {
                                $inner->orWhereRaw("exists (select 1 from json_each(experts.{$column}) where value like ?)", ["%{$search}%"]);
                            } else {
                                $inner->orWhere($column, 'like', "%{$search}%");
                            }
                        }
                    }
                });
            })
            ->when($area, fn ($q, $slug) => $serviceArea
                ? $q->forServiceArea($serviceArea)
                : $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($type === 'administration', fn ($q) => $q->orderByDesc('is_featured'))
            ->orderBy('sort_order', 'asc')
            ->orderBy('id')
            ->paginate(9)
            ->withQueryString();

        $categories = ServiceCategory::query()
            ->withCount(['experts' => $directory])
            ->orderBy('sort_order')
            ->get();

        if ($type === 'expert') {
            foreach ($categories->filter(fn (ServiceCategory $category) => filled($category->department))->groupBy('department') as $departmentCategories) {
                $count = $departmentCategories->sum('experts_count');

                foreach ($departmentCategories as $category) {
                    $category->experts_count = $count;
                }
            }
        }

        return view($type === 'expert' ? 'pages.experts.directory' : 'pages.experts.index', [
            'experts' => $experts,
            'directoryRoute' => $type === 'administration' ? 'administrations.index' : 'experts.index',
            'translationPrefix' => $type === 'administration' ? 'site.administrations.' : 'site.experts.',
            'categories' => $categories->where('is_active', true),
            'totalExperts' => $directoryQuery->count(),
            'search' => $search,
            'area' => $area,
        ]);
    }

    public function show(Expert $expert)
    {
        abort_unless($expert->is_active, 404);

        $expert->load('category');
        $application = $expert->type === 'expert' ? $expert->consultancyApplication()->whereNotNull('signed_at')->first() : null;

        return view($expert->type === 'administration' ? 'pages.experts.show' : 'pages.experts.profile', [
            'expert' => $expert,
            'portfolios' => $application?->portfolios()->where('is_public', true)->latest()->get() ?? collect(),
            'related' => Expert::with('category')->active()
                ->where('type', $expert->type)
                ->whereKeyNot($expert->id)
                ->when($expert->service_category_id, fn ($q) => $q->where('service_category_id', $expert->service_category_id))
                ->orderBy('sort_order')
                ->take(3)
                ->get(),
        ]);
    }

    public function portfolio(Expert $expert, ExpertPortfolio $portfolio)
    {
        abort_unless($expert->is_active && $expert->type === 'expert' && $portfolio->is_public
            && $expert->consultancyApplication()->whereKey($portfolio->consultancy_application_id)->whereNotNull('signed_at')->exists(), 404);

        return Storage::disk('local')->download($portfolio->path, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function portrait(Expert $expert)
    {
        abort_unless($expert->is_active && $expert->type === 'expert', 404);

        return $this->applicationPortrait($expert->consultancyApplication()->whereNotNull('signed_at')->value('profile_photo_path'));
    }

    public function innovatorPortrait(InnovatorMembership $membership)
    {
        abort_unless($membership->user()->exists(), 404);

        return $this->applicationPortrait($membership->consultancy_portrait_path);
    }

    private function applicationPortrait(?string $path)
    {
        abort_unless(is_string($path) && preg_match('~\Aconsultancy-profile-photos/[\w.-]+\.(?:jpe?g|png|webp)\z~i', $path), 404);

        $contents = Storage::disk('local')->get($path);
        abort_if($contents === null, 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        abort_unless(in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true), 404);

        return response($contents, headers: [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
