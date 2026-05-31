<?php

namespace App\Livewire;

use Livewire\Component;

class FormPreviewModal extends Component
{
    public bool $show = false;

    public array $formData = [];

    public array $members = [];

    // District / Block / GP label maps (passed from parent)
    public array $districts = [];

    public array $blocks = [];

    public array $gps = [];

    public array $assemblies = [];

    protected $listeners = ['openFormPreview'];

    public function openFormPreview(array $payload): void
    {
        $this->formData   = $payload['formData']   ?? [];
        $this->members    = $payload['members']    ?? [];
        $this->districts  = $payload['districts']  ?? [];
        $this->blocks     = $payload['blocks']     ?? [];
        $this->gps        = $payload['gps']        ?? [];
        $this->assemblies = $payload['assemblies'] ?? [];
        $this->show = true;
    }

    public function close(): void
    {
        $this->show = false;
    }

    // ─── helpers ─────────────────────────────────────────────────────────────

    /** Resolve a label by id from a flat array like [['id'=>1,'name'=>'Foo'], ...] */
    public function labelById(array $list, $id, string $key = 'name'): string
    {
        foreach ($list as $item) {
            if ((string) ($item['id'] ?? '') === (string) $id) {
                return $item[$key] ?? $id;
            }
        }
        return $id ?? '—';
    }

    public function render()
    {
        return view('livewire.form-preview-modal');
    }
}
