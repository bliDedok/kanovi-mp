<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <span id="sync-status" class="small text-secondary">Menghubungkan…</span>
    <strong id="sync-changes" class="text-success" role="status" aria-live="polite"></strong>
</div>
@push('scripts')
<script src="{{ asset('js/sync.js') }}" defer></script>
@endpush
