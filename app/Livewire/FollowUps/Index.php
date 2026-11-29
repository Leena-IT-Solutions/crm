<?php

namespace App\Livewire\FollowUps;

use App\Models\FollowUp;
use App\Models\User;
use App\Services\ClientScoringService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: 'today')]
    public string $tab = 'today'; // today, overdue, upcoming, completed, calendar

    public string $filterChannel = '';
    public string $filterAssignee = '';
    public string $calendarMonth = '';

    // Complete & Rate Modal
    public bool $showCompleteModal = false;
    public ?int $completingId = null;
    public string $completeClientName = '';
    public string $completeOutcome = 'connected';
    public ?int $completeRating = 7;
    public string $completeSummary = '';
    public bool $chainNextFollowUp = false;
    public string $chainNextDueAt = '';

    // Reschedule Modal
    public bool $showRescheduleModal = false;
    public ?int $reschedulingId = null;
    public string $rescheduleDueAt = '';
    public string $rescheduleRemarks = '';

    public function mount(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['today', 'overdue', 'upcoming', 'completed', 'calendar'], true)) {
            $this->tab = $tab;
            $this->resetPage();
        }
    }

    public function changeMonth(int $delta): void
    {
        $dt = Carbon::createFromFormat('Y-m', $this->calendarMonth)->startOfMonth()->addMonths($delta);
        $this->calendarMonth = $dt->format('Y-m');
    }

    public function openCompleteModal(int $id): void
    {
        $fu = FollowUp::visibleTo(Auth::user())->with('client')->findOrFail($id);
        $this->completingId = $fu->id;
        $this->completeClientName = $fu->client?->name ?? 'Client';
        $this->completeOutcome = 'connected';
        $this->completeRating = 7;
        $this->completeSummary = 'Completed: ' . $fu->purpose;
        $this->chainNextFollowUp = false;
        $this->chainNextDueAt = now()->addDays(3)->setTime(10, 30)->format('Y-m-d\TH:i');
        $this->showCompleteModal = true;
    }

    public function submitCompletion(ClientScoringService $scoring): void
    {
        $this->validate([
            'completeSummary' => ['required', 'string', 'max:3000'],
            'completeRating' => ['nullable', 'integer', 'min:0', 'max:9'],
        ]);

        $fu = FollowUp::visibleTo(Auth::user())->with('client')->findOrFail($this->completingId);
        $client = $fu->client;

        $fu->update([
            'status' => 'done',
            'completed_at' => now(),
            'remarks' => trim($this->completeSummary),
        ]);

        if ($client) {
            $comm = $client->communications()->create([
                'user_id' => Auth::id(),
                'channel' => $fu->channel,
                'direction' => 'outbound',
                'summary' => trim($this->completeSummary),
                'outcome' => $this->completeOutcome,
                'response_rating' => $this->completeRating,
                'communicated_at' => now(),
            ]);

            if ($this->chainNextFollowUp && $this->chainNextDueAt) {
                FollowUp::create([
                    'client_id' => $client->id,
                    'user_id' => $fu->user_id ?: Auth::id(),
                    'created_by' => Auth::id(),
                    'communication_id' => $comm->id,
                    'due_at' => $this->chainNextDueAt,
                    'channel' => $fu->channel,
                    'purpose' => 'Follow-up continuation',
                    'status' => 'pending',
                ]);
            }

            $scoring->recalculate($client);
        }

        $this->showCompleteModal = false;
        session()->flash('status_banner', 'Follow-up completed and response rating recorded.');
    }

    public function openRescheduleModal(int $id): void
    {
        $fu = FollowUp::visibleTo(Auth::user())->findOrFail($id);
        $this->reschedulingId = $fu->id;
        $this->rescheduleDueAt = now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i');
        $this->rescheduleRemarks = '';
        $this->showRescheduleModal = true;
    }

    public function submitReschedule(): void
    {
        $this->validate([
            'rescheduleDueAt' => ['required', 'date'],
        ]);

        $fu = FollowUp::visibleTo(Auth::user())->findOrFail($this->reschedulingId);
        $fu->update([
            'status' => 'rescheduled',
            'remarks' => trim($this->rescheduleRemarks) ?: $fu->remarks,
        ]);

        FollowUp::create([
            'client_id' => $fu->client_id,
            'user_id' => $fu->user_id,
            'created_by' => Auth::id(),
            'due_at' => $this->rescheduleDueAt,
            'channel' => $fu->channel,
            'purpose' => $fu->purpose,
            'status' => 'pending',
        ]);

        $this->showRescheduleModal = false;
        session()->flash('status_banner', 'Follow-up rescheduled.');
    }

    public function markMissed(int $id, ClientScoringService $scoring): void
    {
        $fu = FollowUp::visibleTo(Auth::user())->with('client')->findOrFail($id);
        $fu->update(['status' => 'missed']);
        if ($fu->client) {
            $scoring->recalculate($fu->client);
        }
        session()->flash('status_banner', 'Follow-up marked as missed.');
    }

    public function render()
    {
        $user = Auth::user();
        $base = fn () => FollowUp::query()->visibleTo($user);

        $counts = [
            'today' => $base()->where('status', 'pending')->whereDate('due_at', today())->count(),
            'overdue' => $base()->where('status', 'pending')->where('due_at', '<', today())->count(),
            'upcoming' => $base()->where('status', 'pending')->where('due_at', '>', now()->endOfDay())->count(),
            'completed' => $base()->where('status', 'done')->count(),
        ];

        $query = FollowUp::query()
            ->visibleTo($user)
            ->with(['client.categories', 'client.status', 'assignee:id,name']);

        if ($this->filterChannel !== '') {
            $query->where('channel', $this->filterChannel);
        }
        if ($this->filterAssignee !== '') {
            $query->where('user_id', (int) $this->filterAssignee);
        }

        match ($this->tab) {
            'today' => $query->where('status', 'pending')->whereDate('due_at', today())->orderBy('due_at'),
            'overdue' => $query->where('status', 'pending')->where('due_at', '<', now())->orderBy('due_at'),
            'upcoming' => $query->where('status', 'pending')->where('due_at', '>', now()->endOfDay())->orderBy('due_at'),
            'completed' => $query->where('status', 'done')->orderByDesc('completed_at'),
            default => $query->where('status', 'pending')->orderBy('due_at'),
        };

        // Calendar grid data when on calendar tab
        $calendarDays = [];
        $monthTitle = '';
        if ($this->tab === 'calendar') {
            $monthStart = Carbon::createFromFormat('Y-m', $this->calendarMonth)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $monthTitle = $monthStart->format('F Y');

            $monthItems = FollowUp::visibleTo($user)
                ->with('client:id,name,mobile')
                ->whereBetween('due_at', [$monthStart->copy()->startOfWeek(), $monthEnd->copy()->endOfWeek()])
                ->when($this->filterChannel !== '', fn (Builder $q) => $q->where('channel', $this->filterChannel))
                ->orderBy('due_at')
                ->get()
                ->groupBy(fn ($item) => $item->due_at->format('Y-m-d'));

            $cursor = $monthStart->copy()->startOfWeek();
            $gridEnd = $monthEnd->copy()->endOfWeek();
            while ($cursor->lte($gridEnd)) {
                $key = $cursor->format('Y-m-d');
                $calendarDays[] = [
                    'date' => $cursor->copy(),
                    'in_month' => $cursor->month === $monthStart->month,
                    'is_today' => $cursor->isToday(),
                    'items' => $monthItems->get($key, collect()),
                ];
                $cursor->addDay();
            }
        }

        return view('livewire.follow-ups.index', [
            'followUps' => $this->tab === 'calendar' ? collect() : $query->paginate(15),
            'counts' => $counts,
            'staff' => User::where('is_active', true)->orderBy('name')->get(),
            'calendarDays' => $calendarDays,
            'monthTitle' => $monthTitle,
        ]);
    }
}
