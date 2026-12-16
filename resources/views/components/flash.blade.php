@if (session('status'))
    <div role="status" class="rounded-md bg-success-container text-on-success-container px-4 py-3 flex items-start gap-2.5">
        <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">check_circle</span>
        <p class="font-body text-body-md">{{ session('status') }}</p>
    </div>
@endif

@if ($errors->hasAny(['status', 'ids']))
    <div role="alert" class="rounded-md bg-error/10 border border-error/40 text-error px-4 py-3 flex items-start gap-2.5">
        <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">error</span>
        <div class="font-body text-body-md flex flex-col gap-0.5">
            @foreach (array_merge($errors->get('status'), $errors->get('ids')) as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    </div>
@endif
