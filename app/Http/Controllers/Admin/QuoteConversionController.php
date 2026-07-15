<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class QuoteConversionController extends Controller
{
    public function __invoke(QuoteRequest $quote): RedirectResponse
    {
        abort_unless(Auth::user()?->canAccessModule('quotes') && Auth::user()?->canAccessModule('clients'), 403);

        $client = Client::firstOrCreate([
            'email' => $quote->email,
        ], [
            'name' => $quote->company_name ?: $quote->full_name,
            'type' => strtolower($quote->property_type ?: 'corporate'),
            'contact_person' => $quote->full_name,
            'phone' => $quote->phone,
            'address' => $quote->location,
            'service_requested' => $quote->service_needed,
            'billing_status' => 'unpaid',
            'account_officer' => $quote->assigned_to ?: Auth::user()->name,
        ]);

        $quote->update([
            'status' => 'converted to client',
            'converted_client_id' => $client->id,
            'internal_note' => trim(($quote->internal_note ? $quote->internal_note."\n" : '').'Converted to client on '.now()->format('Y-m-d H:i').'.'),
        ]);

        AuditLog::record('converted', 'Quote converted to client.', $quote, [
            'quote_email' => $quote->email,
            'client_id' => $client->id,
            'client_name' => $client->name,
        ], 'quotes');

        return redirect()->route('admin.module', 'clients')->with('status', 'Quote converted to client.');
    }
}
