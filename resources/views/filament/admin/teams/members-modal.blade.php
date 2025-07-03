<div class="space-y-4">
    @if($team->users->isNotEmpty())
    <div class="grid gap-4">
        @foreach($team->users->sortBy('name') as $user)
        <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <div class="flex items-center space-x-3">
                <div class="flex-shrink-0">
                    <img class="h-10 w-10 rounded-full object-cover" src="{{ $user->profile_photo_url }}"
                        alt="{{ $user->name }}">
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                        {{ $user->name }}
                        @if($user->id === $team->user_id)
                        <span
                            class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                            Owner
                        </span>
                        @endif
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $user->email }}
                    </p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                @if($user->email_verified_at)
                <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5 text-green-500"
                    title="Email verified" />
                @else
                <x-filament::icon icon="heroicon-o-x-circle" class="h-5 w-5 text-red-500" title="Email not verified" />
                @endif

                @if($user->two_factor_confirmed_at)
                <x-filament::icon icon="heroicon-o-shield-check" class="h-5 w-5 text-green-500"
                    title="Two-factor authentication enabled" />
                @endif

                @if($user->is_admin)
                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                    Admin
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 border-t pt-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <span class="font-medium text-gray-900 dark:text-gray-100">Total Members:</span>
                <span class="text-gray-600 dark:text-gray-400">{{ $team->users->count() }}</span>
            </div>
            <div>
                <span class="font-medium text-gray-900 dark:text-gray-100">Team Type:</span>
                <span class="text-gray-600 dark:text-gray-400">
                    {{ $team->personal_team ? 'Personal Team' : 'Collaborative Team' }}
                </span>
            </div>
        </div>
    </div>
    @else
    <div class="text-center py-8">
        <x-filament::icon icon="heroicon-o-users" class="mx-auto h-12 w-12 text-gray-400" />
        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No team members</h3>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            This team doesn't have any members yet.
        </p>
    </div>
    @endif
</div>