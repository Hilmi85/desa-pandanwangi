<ul class="nav-list {{ $depth ? 'nav-list--nested' : '' }}">
    @foreach ($items as $menuItem)
        @php($menuUrl = $menuItem->publicUrl())
        <li class="nav-list__item">
            @if ($depth < 1 && $menuItem->children->isNotEmpty())
                <details class="nav-dropdown">
                    <summary>{{ $menuItem->label }} <x-icon name="chevron-right" size="16" class="icon nav-dropdown__chevron" /></summary>
                    @include('public.partials.menu-items', ['items' => $menuItem->children, 'depth' => $depth + 1])
                </details>
            @else
                <a href="{{ $menuUrl }}" target="{{ $menuItem->target }}" @if($menuItem->target === '_blank') rel="noopener noreferrer" @endif @if (url($menuUrl) === request()->url()) aria-current="page" @endif>{{ $menuItem->label }}</a>
            @endif
        </li>
    @endforeach
</ul>
