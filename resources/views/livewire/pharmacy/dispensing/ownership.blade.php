<div>
    @if ($hpercode && !$dispensingBlocked)
        <div class="flex justify-end mb-2">
            <button type="button" class="btn btn-sm btn-ghost" wire:click="finishDispensing"
                wire:loading.attr="disabled">Finish dispensing</button>
        </div>
    @endif
</div>
