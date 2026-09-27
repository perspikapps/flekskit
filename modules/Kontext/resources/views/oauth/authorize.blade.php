@extends('kontext::layouts.public', ['title' => 'Authorize'])

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        @if ($error)
            <h1 class="text-xl font-semibold">Authorization failed</h1>
            <p class="mt-3 text-sm text-red-600 dark:text-red-400">{{ $error }}</p>
        @else
            <h1 class="text-xl font-semibold">Authorize {{ $client->name }}</h1>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                <strong>{{ $client->name }}</strong> wants to use the MCP server
                <strong>{{ $server->name }}</strong> on your behalf as {{ auth()->user()->email }}.
            </p>
            <p class="mt-2 break-all text-xs text-gray-500">Redirects to {{ $params['redirect_uri'] ?? '' }}</p>

            <form method="POST" action="{{ route('kontext.oauth.decide') }}" class="mt-6 flex flex-col gap-3 sm:flex-row-reverse">
                @csrf
                @foreach ($params as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <button type="submit" name="decision" value="approve"
                        class="min-h-11 flex-1 rounded-lg bg-indigo-600 px-4 font-medium text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">Allow</button>
                <button type="submit" name="decision" value="deny"
                        class="min-h-11 flex-1 rounded-lg border border-gray-300 px-4 font-medium hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">Deny</button>
            </form>
        @endif
    </div>
@endsection
