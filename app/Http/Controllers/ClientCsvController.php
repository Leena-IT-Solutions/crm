<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientCsvController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $query = Client::query()
            ->visibleTo($user)
            ->with(['categories', 'status', 'source', 'assignee:id,name'])
            ->orderByDesc('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $categoryIds = collect(explode(',', (string) $request->query('categories', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->values();

        if ($categoryIds->isNotEmpty()) {
            $matchMode = $request->query('category_match', 'any');
            if ($matchMode === 'all') {
                foreach ($categoryIds as $catId) {
                    $query->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $catId));
                }
            } else {
                $query->whereHas('categories', fn (Builder $q) => $q->whereIn('client_categories.id', $categoryIds));
            }
        }

        if ($statusId = (int) $request->query('status_id')) {
            $query->where('status_id', $statusId);
        }

        if ($segment = $request->query('segment')) {
            $query->whereHas('status', fn (Builder $q) => $q->where('segment_type', $segment));
        }

        $filename = 'crm_clients_' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Name',
                'Company',
                'Mobile',
                'WhatsApp Number',
                'Alternate Mobile',
                'Email',
                'Categories',
                'Primary Category',
                'Status',
                'Source',
                'Interest Rating (0-9)',
                'Conversion Score (0-9)',
                'Conversion Band',
                'Deal Value',
                'City',
                'State',
                'Pincode',
                'Address',
                'Assigned To',
                'Last Contacted At',
                'Next Follow-up At',
                'Notes',
            ]);

            $query->chunk(250, function ($clients) use ($out) {
                foreach ($clients as $client) {
                    $categoriesList = $client->categories->pluck('name')->implode(', ');
                    $primaryCat = $client->categories->firstWhere('pivot.is_primary', true)?->name
                        ?? $client->categories->first()?->name
                        ?? '';

                    fputcsv($out, [
                        $client->name,
                        $client->company,
                        $client->mobile,
                        $client->whatsapp_number,
                        $client->alt_mobile,
                        $client->email,
                        $categoriesList,
                        $primaryCat,
                        $client->status?->name ?? '',
                        $client->source?->name ?? '',
                        $client->interest_rating,
                        $client->conversion_score,
                        $client->conversion_band,
                        $client->deal_value,
                        $client->city,
                        $client->state,
                        $client->pincode,
                        $client->address,
                        $client->assignee?->name ?? '',
                        $client->last_contacted_at?->format('Y-m-d H:i'),
                        $client->next_follow_up_at?->format('Y-m-d H:i'),
                        $client->notes,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'name',
                'company',
                'mobile',
                'whatsapp_number',
                'alt_mobile',
                'email',
                'categories',
                'status',
                'source',
                'city',
                'state',
                'pincode',
                'address',
                'deal_value',
                'notes',
            ]);
            fputcsv($out, [
                'Rajesh Deshmukh',
                'Sunrise Academy',
                '9820112233',
                '9820112233',
                '',
                'rajesh@sunriseacademy.in',
                'School / Institute, VIP / High Value',
                'Interested',
                'Reference / Referral',
                'Mumbai',
                'Maharashtra',
                '400001',
                'MG Road, Fort',
                '45000',
                'Interested in annual contract',
            ]);
            fclose($out);
        }, 'crm_clients_import_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
