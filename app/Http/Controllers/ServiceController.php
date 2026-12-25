<?php

namespace App\Http\Controllers;

use App\Models\Expert;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceCategory;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::active()->main()->with('category')->orderBy('sort_order')->get();

        return view('pages.services.index', [
            'categories' => ServiceCategory::active()->with(['services' => fn ($q) => $q->main()])->orderBy('sort_order')->get(),
            'services' => $services,
            'serviceCount' => $services->count(),
        ]);
    }

    /**
     * One service, on a page of its own.
     *
     * Scoped to its main service, so /services/ict-digital-consultancy/cybersecurity
     * reads as the path it is, and a service cannot be reached under a parent it
     * does not belong to. A service that sits under another one, such as a
     * training under Skill Training, is sent on to its address under that parent.
     */
    public function service(ServiceCategory $serviceCategory, Service $service)
    {
        abort_unless($serviceCategory->is_active && $service->is_active, 404);

        if ($service->parent_id) {
            return redirect()->to($service->url(), 301);
        }

        return $this->detail($serviceCategory, $service, null,
            $serviceCategory->services()->main()->active()->whereKeyNot($service->id)->get());
    }

    /** A service listed under another one: one training of Skill Training. */
    public function child(ServiceCategory $serviceCategory, Service $service, string $child)
    {
        abort_unless($serviceCategory->is_active && $service->is_active, 404);

        $training = $service->children()->active()->where('slug', $child)->firstOrFail();

        return $this->detail($serviceCategory, $training, $service,
            $service->children()->active()->whereKeyNot($training->id)->get());
    }

    protected function detail(ServiceCategory $category, Service $service, ?Service $parent, $siblings)
    {
        return view('pages.services.detail', [
            'category' => $category,
            'service' => $service,
            'parent' => $parent,
            'children' => $service->children()->active()->get(),
            'siblings' => $siblings,
            'experts' => Expert::with('category')->active()->where('type', 'expert')
                ->whereHas('consultancyApplication.expertiseServices', fn ($query) => $query->whereKey($service->id))
                ->orderBy('sort_order')->orderBy('id')->take(3)->get(),
        ]);
    }

    public function show(ServiceCategory $serviceCategory)
    {
        abort_unless($serviceCategory->is_active, 404);

        $serviceCategory->load(['services' => fn ($q) => $q->main()->withCount(['children' => fn ($c) => $c->active()])]);
        $experts = Expert::active()->where('type', 'expert')->forServiceArea($serviceCategory);

        return view('pages.services.show', [
            'category' => $serviceCategory,
            'siblings' => ServiceCategory::active()->with(['services' => fn ($q) => $q->main()])->whereKeyNot($serviceCategory->id)->orderBy('sort_order')->get(),
            'experts' => (clone $experts)->with('category')->orderBy('sort_order')->orderBy('id')->take(3)->get(),
            'projects' => Project::public()->with('category')->where('service_category_id', $serviceCategory->id)->orderBy('sort_order')->take(3)->get(),
            'expertCount' => $experts->count(),
            'projectCount' => Project::public()->where('service_category_id', $serviceCategory->id)->count(),
        ]);
    }
}
