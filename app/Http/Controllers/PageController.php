<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\JobPost;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'services' => Service::with('category')->where('is_published', true)->latest()->get(),
            'featuredServices' => Service::with('category')->where('is_featured', true)->where('is_published', true)->take(6)->get(),
            'posts' => BlogPost::where('status', 'published')->latest('published_at')->take(3)->get(),
            'testimonials' => Testimonial::where('is_published', true)->take(3)->get(),
        ]);
    }

    public function services(): View
    {
        return view('public.services', [
            'categories' => ServiceCategory::with(['services' => fn ($query) => $query->where('is_published', true)])->get(),
            'services' => Service::with('category')->where('is_published', true)->latest()->get(),
        ]);
    }

    public function service(Service $service): View
    {
        abort_unless($service->is_published, 404);

        return view('public.service-show', [
            'service' => $service->load('category'),
            'relatedServices' => Service::where('id', '!=', $service->id)->where('is_published', true)->take(3)->get(),
        ]);
    }

    public function quote(): View
    {
        return view('public.quote', [
            'services' => Service::where('is_published', true)->orderBy('title')->get(),
        ]);
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function blog(): View
    {
        return view('public.blog', [
            'posts' => BlogPost::where('status', 'published')->latest('published_at')->get(),
        ]);
    }

    public function careers(): View
    {
        return view('public.careers', [
            'jobs' => JobPost::where('is_published', true)->latest()->get(),
        ]);
    }
}
