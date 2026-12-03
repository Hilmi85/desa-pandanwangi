<section class="share-tools" aria-label="Bagikan halaman" data-share data-share-title="{{ $title }}" data-share-url="{{ $canonical ?? url()->current() }}">
    <span class="share-tools__label"><x-icon name="share" size="18" /> Bagikan</span>
    <button class="button button--quiet" type="button" data-native-share><x-icon name="share" size="18" /> Bagikan</button>
    <a class="button button--quiet" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($title.' '.($canonical ?? url()->current())) }}"><x-icon name="message-circle" size="18" /> WhatsApp</a>
    <a class="button button--quiet" target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($canonical ?? url()->current()) }}"><x-icon name="share" size="18" /> Facebook</a>
    <a class="button button--quiet" target="_blank" rel="noopener noreferrer" href="https://twitter.com/intent/tweet?text={{ rawurlencode($title) }}&url={{ rawurlencode($canonical ?? url()->current()) }}"><x-icon name="share" size="18" /> X</a>
    <button class="button button--quiet" type="button" data-copy-link><x-icon name="copy" size="18" /> Salin tautan</button>
</section>
