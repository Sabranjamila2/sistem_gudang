@props(['items' => []])

<nav class="mt-1" aria-label="Breadcrumb">
    <ol class="flex items-center gap-1 text-sm text-gray-500">
        @php($count = count($items))
        @foreach ($items as $index => $item)
            @php($isLast = $index === $count - 1)
            <li class="flex items-center">
                @if(!empty($item['url']) && !$isLast)
                    <a href="{{ $item['url'] }}" class="hover:text-gray-700">{{ $item['label'] }}</a>
                @else
                    <span class="text-gray-600">{{ $item['label'] }}</span>
                @endif
            </li>
            @if(!$isLast)
            <li class="px-1 text-gray-400" aria-hidden="true">/
            </li>
            @endif
        @endforeach
    </ol>
    
</nav>

