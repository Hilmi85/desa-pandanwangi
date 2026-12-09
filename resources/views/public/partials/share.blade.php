@php($shareLabel = ($compact ?? false) ? ($compactLabel ?? 'Bagikan album') : 'Bagikan informasi')
@php($shareDescription = ($compact ?? false) ? ($compactDescription ?? 'Sebarkan foto dan cerita album ini.') : 'Sebarkan informasi desa.')
<section class="share-tools {{ ($compact ?? false) ? 'share-tools--compact' : '' }}" aria-label="Bagikan halaman" data-share data-share-title="{{ $title }}" data-share-url="{{ $canonical ?? url()->current() }}">
    <div class="share-tools__heading">
        <span class="share-tools__icon"><x-icon name="share" size="19" /></span>
        <span class="share-tools__copy">
            <strong>{{ $shareLabel }}</strong>
            <small>{{ $shareDescription }}</small>
        </span>
    </div>
    <div class="share-tools__actions">
        <button class="button button--quiet share-tools__action share-tools__action--native" type="button" aria-label="{{ $shareLabel }}" title="{{ $shareLabel }}" data-native-share><x-icon name="share" size="19" /></button>
        <a class="button button--quiet share-tools__action share-tools__action--whatsapp" aria-label="Bagikan melalui WhatsApp" title="WhatsApp" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($title.' '.($canonical ?? url()->current())) }}"><x-icon name="whatsapp" size="19" /></a>
        <a class="button button--quiet share-tools__action share-tools__action--facebook" aria-label="Bagikan melalui Facebook" title="Facebook" target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($canonical ?? url()->current()) }}"><x-icon name="facebook" size="19" /></a>
        <a class="button button--quiet share-tools__action" aria-label="Bagikan melalui X" title="X" target="_blank" rel="noopener noreferrer" href="https://twitter.com/intent/tweet?text={{ rawurlencode($title) }}&url={{ rawurlencode($canonical ?? url()->current()) }}"><span class="share-tools__x-mark" aria-hidden="true">X</span></a>
        <button class="button button--quiet share-tools__action share-tools__action--copy" type="button" aria-label="Salin tautan" title="Salin tautan" data-copy-link><x-icon name="copy" size="19" /></button>
    </div>
</section>
