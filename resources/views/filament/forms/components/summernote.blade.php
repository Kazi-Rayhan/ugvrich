<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            async init() {
                const { default: mount } = await import(@js(Vite::asset('resources/js/summernote.js')));

                if (!this.$el.isConnected) return;

                this.dispose = mount(this.$refs.editor, (html) => {
                    this.$wire.$set(@js($getStatePath()), html, false);
                });
            },
            destroy() {
                this.dispose?.();
            },
        }"
    >
        <textarea
            id="{{ $getId() }}"
            x-ref="editor"
            aria-label="{{ $getLabel() }}"
        >{{ $getState() }}</textarea>
    </div>
</x-dynamic-component>
