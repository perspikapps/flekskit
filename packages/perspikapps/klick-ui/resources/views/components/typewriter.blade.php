@props(['text' => 'Placeholder 1|Placeholder 2', 'class' => null, 'cursorClass' => null, 'cursor' => '|', 'reactive' => null])

@php
    $text = explode('|', $text);
    
    $reactiveClassFixed = [
        'sm' => 'inline sm:hidden',
        'md' => 'inline md:hidden',
        'lg' => 'inline lg:hidden',
        'xl' => 'inline xl:hidden',
        '2xl' => 'inline 2xl:hidden',
    ];
    
    $reactiveClassAnime = [
        'sm' => 'hidden sm:inline',
        'md' => 'hidden md:inline',
        'lg' => 'hidden lg:inline',
        'xl' => 'hidden xl:inline',
        '2xl' => 'hidden 2xl:inline',
    ];
    
@endphp

<span
    x-data='{
    value: "@php($text[0])",
    textArray: @json($text, JSON_HEX_APOS | JSON_HEX_QUOT),
    textIndex: 0,
    charIndex: 5,
    pauseEnd: 1500,
    cursorSpeed: 420,
    pauseStart: 20,
    typeSpeed: 110,
    direction: "forward"
}'
    x-init="(() => {
    
        let typingInterval = setInterval(startTyping, $data.typeSpeed);
    
        function startTyping() {
            let current = $data.textArray[$data.textIndex];
            if ($data.charIndex > current.length) {
                $data.direction = 'backward';
                clearInterval(typingInterval);
                setTimeout(function() {
                    typingInterval = setInterval(startTyping, $data.typeSpeed);
                }, $data.pauseEnd);
            }
    
            $data.value = current.substring(0, $data.charIndex);
            if ($data.direction == 'forward') {
                $data.charIndex += 1;
            } else {
                if ($data.charIndex == 0) {
                    $data.direction = 'forward';
                    clearInterval(typingInterval);
                    setTimeout(function() {
    
                        $data.textIndex += 1;
                        if ($data.textIndex >= $data.textArray.length) {
                            $data.textIndex = 0;
                        }
    
                        typingInterval = setInterval(startTyping, $data.typeSpeed);
                    }, $data.pauseStart);
                }
                $data.charIndex -= 1;
            }
        }
    
        setInterval(function() {
            if ($refs.cursor.classList.contains('invisible')) {
                $refs.cursor.classList.remove('invisible');
            } else {
                $refs.cursor.classList.add('invisible');
            }
        }, $data.cursorSpeed);
    
    })()">
    <span class="inline h-auto overflow-hidden whitespace-nowrap">
        <span @class([$reactiveClassFixed[$reactive] ?? 'hidden', $class])>{{ $text[0] }}</span>
        <span @class([$reactiveClassAnime[$reactive] ?? 'inline', $class]) x-text="value">{{ $text[0] }}</span>
        <span @class(['invisible', $cursorClass]) x-ref="cursor" class="hidden">{{ $cursor }}</span>
    </span>
</span>
