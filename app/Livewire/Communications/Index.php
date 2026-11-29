<?php

namespace App\Livewire\Communications;

use App\Models\Communication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $channel = '';
    public string $direction = '';
    public string $minRating = '';
    public string $userId = '';

    public function updated($prop): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();
        $query = Communication::query()
            ->visibleTo($user)
            ->with(['client:id,name,company,mobile', 'user:id,name'])
            ->orderByDesc('communicated_at')
            ->orderByDesc('id');

        if ($s = trim($this->search)) {
            $query->where(function (Builder $q) use ($s) {
                $q->where('summary', 'like', "%{$s}%")
                    ->orWhereHas('client', fn (Builder $cq) => $cq->where('name', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%"));
            });
        }

        if ($this->channel !== '') {
            $query->where('channel', $this->channel);
        }

        if ($this->direction !== '') {
            $query->where('direction', $this->direction);
        }

        if ($this->minRating !== '') {
            $query->where('response_rating', '>=', (int) $this->minRating);
        }

        if ($this->userId !== '') {
            $query->where('user_id', (int) $this->userId);
        }

        return view('livewire.communications.index', [
            'communications' => $query->paginate(20),
            'staff' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
