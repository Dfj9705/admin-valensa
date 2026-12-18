<div class="mt-3" data-title="{{ $name }}" x-data="{
    manual: false,
    status: '',
    async copyLink() {
        try {
            await navigator.clipboard.writeText(this.$refs.url.value);
            this.manual = false;
            this.status = 'Enlace copiado';
        } catch {
            this.manual = true;
            this.status = 'Selecciona y copia el enlace manualmente.';
            this.$nextTick(() => this.$refs.url.select());
        }
    },
    async shareLink() {
        this.status = '';
        try {
            await navigator.share({ title: this.$root.dataset.title, url: this.$refs.url.value });
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.manual = true;
                this.status = 'Puedes copiar el enlace para compartirlo.';
            }
        }
    }
}">
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn flex-grow-1" x-show="typeof navigator.share === 'function'" style="display:none" @click="shareLink()">
            ↗ Compartir
        </button>
        <button type="button" class="btn flex-grow-1" @click="copyLink()">
            ⧉ Copiar enlace
        </button>
    </div>
    <input x-ref="url" class="form-control mt-2" aria-label="Enlace del producto" readonly
           value="{{ $detail }}" x-show="manual" style="display:none" @click="$el.select()">
    <div role="status" class="text-center pt-1" x-text="status"></div>
</div>
