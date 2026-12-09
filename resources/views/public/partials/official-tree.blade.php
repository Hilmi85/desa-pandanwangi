<ul class="official-tree {{ $level === 0 ? 'official-tree--root' : '' }}">
    @foreach ($nodes as $node)
        <li class="official-tree__node">
            <article class="official-card">
                @if ($node['official']->photoMedia)
                    <img
                        src="{{ $node['official']->photoMedia->url('thumbnail') }}"
                        alt="{{ $node['official']->photoMedia->alt_text ?: $node['official']->name }}"
                        width="96"
                        height="96"
                        loading="lazy"
                    >
                @else
                    <span class="official-card__avatar" aria-hidden="true">{{ mb_substr($node['official']->name, 0, 1) }}</span>
                @endif

                <div class="official-card__content">
                    <p class="eyebrow">{{ $node['official']->position }}</p>
                    <h3>{{ $node['official']->name }}</h3>

                    @if ($node['official']->period_start)
                        <p class="official-card__period">
                            Masa jabatan {{ $node['official']->period_start->locale('id')->translatedFormat('Y') }}
                            @if ($node['official']->period_end)
                                &ndash; {{ $node['official']->period_end->locale('id')->translatedFormat('Y') }}
                            @endif
                        </p>
                    @endif

                    @php($officialWhatsapp = \App\PublicSiteData::whatsappNumber((string) $node['official']->whatsapp))
                    @if ($officialWhatsapp !== '')
                        <a class="text-link official-card__contact" href="https://wa.me/{{ $officialWhatsapp }}" target="_blank" rel="noopener noreferrer">
                            <x-icon name="message-circle" size="17" />
                            Hubungi via WhatsApp
                            <x-icon name="arrow-right" size="16" />
                        </a>
                    @endif
                </div>
            </article>

            @if ($node['children']->isNotEmpty())
                @include('public.partials.official-tree', ['nodes' => $node['children'], 'level' => $level + 1])
            @endif
        </li>
    @endforeach
</ul>
