<?php

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuoteRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'service_needed' => ['required', 'string', 'max:255'],
            'property_type' => ['nullable', 'string', 'max:100'],
            'number_of_guards' => ['nullable', 'integer', 'min:0'],
            'preferred_start_date' => ['nullable', 'date'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        QuoteRequest::create($data + ['status' => 'new']);

        return back()->with('status', 'Quote request submitted. The operations team can now review it in admin.');
    }
}
