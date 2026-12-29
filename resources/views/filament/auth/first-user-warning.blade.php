<div
    role="alert"
    class="border-warning-500/40 bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400 rounded-lg border p-4 text-sm"
>
    <p class="font-semibold">{{ __('Full instance access') }}</p>
    <p class="mt-1">
        {{ __('This first account becomes the root user.') }}
        @if (app()->isProduction() && config('app.first_user_window') > 0)
            {{ __('Create it within :minutes minutes after the instance starts.', ['minutes' => config('app.first_user_window')]) }}
        @endif
    </p>
</div>
