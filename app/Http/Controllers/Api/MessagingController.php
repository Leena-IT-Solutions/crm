<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessagingController extends Controller
{
    public function templates(Request $request): JsonResponse
    {
        $query = MessageTemplate::query()->orderBy('name');
        if ($channel = $request->input('channel')) {
            $query->where('channel', $channel);
        }
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'status' => true,
            'templates' => $query->get(),
        ]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:sms,whatsapp'],
            'body' => ['required', 'string', 'max:2000'],
            'provider_template_id' => ['nullable', 'string', 'max:150'],
            'language_code' => ['nullable', 'string', 'max:15'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template = MessageTemplate::create([
            'name' => $validated['name'],
            'channel' => $validated['channel'],
            'body' => $validated['body'],
            'provider_template_id' => $validated['provider_template_id'] ?? null,
            'language_code' => $validated['language_code'] ?? 'en',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Template saved.',
            'template' => $template,
        ], 201);
    }

    public function updateTemplate(Request $request, MessageTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:sms,whatsapp'],
            'body' => ['required', 'string', 'max:2000'],
            'provider_template_id' => ['nullable', 'string', 'max:150'],
            'language_code' => ['nullable', 'string', 'max:15'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Template updated.',
            'template' => $template,
        ]);
    }

    public function destroyTemplate(MessageTemplate $template): JsonResponse
    {
        $template->delete();

        return response()->json([
            'status' => true,
            'message' => 'Template deleted.',
        ]);
    }

    public function sendToClient(Request $request, Client $client, MessagingService $messaging): JsonResponse
    {
        $user = $request->user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'channel' => ['required', 'in:sms,whatsapp'],
            'template_id' => ['nullable', 'exists:message_templates,id'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $template = ! empty($validated['template_id']) ? MessageTemplate::find($validated['template_id']) : null;
        $rawBody = $validated['body'] ?: $template?->body;

        if (! $rawBody) {
            return response()->json([
                'status' => false,
                'message' => 'Provide either a template_id or message body.',
            ], 422);
        }

        $log = $messaging->sendToClient(
            client: $client,
            channel: $validated['channel'],
            body: $rawBody,
            template: $template,
            sender: $user
        );

        return response()->json([
            'status' => $log->status !== 'failed',
            'message' => $log->status === 'failed' ? ($log->error_message ?: 'Dispatch failed') : 'Message sent successfully.',
            'message_log' => $log,
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        $query = MessageLog::visibleTo($request->user())
            ->with(['client:id,name,mobile', 'template:id,name', 'campaign:id,name'])
            ->orderByDesc('id');

        if ($channel = $request->input('channel')) {
            $query->where('channel', $channel);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return response()->json([
            'status' => true,
            'logs' => $query->paginate($request->integer('per_page', 25)),
        ]);
    }
}
