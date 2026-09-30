@props([
    'class' => null,
    'users' => [],
    'overlap' => '4',
    'limit' => '3',
    'size' => null,
    'rounded' => 'full',
])

@php
    $overlapClasses = [
        '0' => '-space-x-0',
        '1' => '-space-x-1',
        '2' => '-space-x-2',
        '3' => '-space-x-3',
        '4' => '-space-x-4',
        '5' => '-space-x-5',
        '6' => '-space-x-6',
        '7' => '-space-x-7',
        '8' => '-space-x-8',
        '9' => '-space-x-9',
        '10' => '-space-x-10',
    ];
    
    $extra = $users->count() > $limit ? $users->count() - $limit + 1 : 0;
    $limit = $users->count() - $extra;
@endphp

<div @class(['flex items-center', $overlapClasses[$overlap] => $overlap])>

    @foreach ($users->take($limit) as $user)
        <x-klick::avatar
            :email="$user->email"
            :src="$user->profile_photo_url"
            :size="$size"
            :rounded="$rounded"
            @class([
                'relative object-cover object-center hover:z-10 focus:z-10',
                $class,
            ])
        />
    @endforeach

    @if ($extra)
        <x-klick::avatar
            :name="'+ ' . $extra"
            :size="$size"
            :rounded="$rounded"
            @class([
                'relative object-cover object-center hover:z-10 focus:z-10',
                $class,
            ])
        />
    @endif

</div>
