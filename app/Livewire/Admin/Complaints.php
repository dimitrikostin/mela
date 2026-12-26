<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\AdminAuditLog;
use App\Models\Complaint;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Жалобы на собеседников в чатах. Переписка открывается только отсюда, и только по жалобе. */
#[Title('Жалобы')]
class Complaints extends Component
{
    use UsesPager, RequiresAdmin, Flashes;

    #[Url]
    public string $status = 'new';

    public ?string $openId = null;
    public ?string $noteId = null;
    public string $note = '';

    public function updatedStatus(): void { $this->resetPage(); }

    /** Жалоба открывается в окне вместе с перепиской; просмотр переписки фиксируется в журнале. */
    public function openRow(string $id): void
    {
        $this->openId = $id;
        $this->noteId = null;
        $this->resetErrorBag();
        \App\Models\AccessLog::record('admin.chat', null, 'complaint', $id);
    }

    public function closeRow(): void
    {
        $this->openId = null;
        $this->noteId = null;
        $this->resetErrorBag();
    }

    public function startResolve(string $id): void
    {
        $this->noteId = $id;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function cancelResolve(): void
    {
        $this->noteId = null;
    }

    public function resolve(): void
    {
        $this->validate(['note' => 'required|string|min:3|max:1000'], [], ['note' => 'решение']);

        $c = Complaint::findOrFail($this->noteId);
        $c->update(['status' => 'resolved', 'admin_id' => auth()->id(), 'admin_note' => $this->note, 'resolved_at' => now()]);

        AdminAuditLog::create([
            'admin_id' => auth()->id(),
            'action' => 'complaint.resolve',
            'subject_type' => 'complaint',
            'subject_id' => $c->id,
            'details' => ['note' => $this->note],
        ]);

        $this->closeRow();
        $this->ok('Жалоба закрыта.');
    }

    public function render()
    {
        $q = Complaint::with(['reporter', 'against', 'conversation.executorProfile', 'conversation.customer']);

        if (in_array($this->status, ['new', 'resolved'], true)) {
            $q->where('status', $this->status);
        }

        $complaints = $q->latest('id')->paginate(10);

        $messages = $this->openId
            ? \App\Models\ConversationMessage::where('conversation_id', Complaint::whereKey($this->openId)->value('conversation_id'))->orderBy('id')->get()
            : collect();

        return view('livewire.admin.complaints', compact('complaints', 'messages'));
    }
}
