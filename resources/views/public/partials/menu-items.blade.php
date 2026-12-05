<ul class="nav-list {{ $depth ? 'nav-list--nested' : '' }}">
    @foreach ($items as $menuItem)
        @php($menuUrl = $menuItem->publicUrl())
        @php($childActive = $depth < 1 && $menuItem->children->isNotEmpty() && $menuItem->children->contains(static fn ($child) => url($child->publicUrl()) === url()->current()))
        <li class="nav-list__item">
            @if ($depth < 1 && $menuItem->children->isNotEmpty())
                <details class="nav-dropdown">
                    <summary @if ($childActive) aria-current="true" @endif>
                        <span>{{ $menuItem->label }}</span>
                        <x-icon name="chevron-down" size="16" class="icon nav-dropdown__chevron" />
                    </summary>
                    @include('public.partials.menu-items', ['items' => $menuItem->children, 'depth' => $depth + 1])
                </details>
            @else
                <a href="{{ $menuUrl }}" target="{{ $menuItem->target }}" @if($menuItem->target === '_blank') rel="noopener noreferrer" @endif @if (url($menuUrl) === url()->current()) aria-current="page" @endif>{{ $menuItem->label }}</a>
            @endif
        </li>
    @endforeach
</ul>
