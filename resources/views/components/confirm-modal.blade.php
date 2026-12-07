<div x-data="{
        open: false,
        title: 'Konfirmasi tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmText: 'Ya, lanjutkan',
        variant: 'danger',
        targetForm: null,
        show(detail) {
            this.title = detail.title || 'Konfirmasi tindakan';
            this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmText = detail.confirmText || 'Ya, lanjutkan';
            this.variant = detail.variant || 'danger';
            this.targetForm = detail.form || null;
            this.open = true;
        },
        proceed() {
            this.open = false;
            if (this.targetForm) {
                this.targetForm.submit();
            }
        }
     }"
     @open-confirm.window="show($event.detail)"
     @keydown.escape.window="open = false"
     x-show="open"
     x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     style="display: none;"
     role="dialog"
     aria-modal="true">
    <div class="fixed inset-0 bg-[#3c3c3c]/45" @click="open = false"></div>

    <div class="relative z-10 w-full max-w-md rounded-[16px] border-2 border-[#e5e5e5] bg-white p-6">
        <div class="flex items-start gap-3.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px]"
                  :class="variant === 'yellow' ? 'bg-[#ffc800]/25 text-[#5c4300]' : 'bg-[#ff4b4b]/15 text-[#dc2626]'">
                <x-icon name="alert" class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-[#3c3c3c]" x-text="title"></h3>
                <p class="mt-1 text-sm text-[#525252]" x-text="message"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" @click="open = false">
                Batal
            </x-button>
            <button type="button"
                    @click="proceed()"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border-b-[3px] px-4 py-2.5 text-sm font-semibold transition-colors active:translate-y-[1px]"
                    :class="variant === 'yellow'
                        ? 'border-[#d9a300] bg-[#ffc800] text-[#3c3c3c] hover:bg-[#f2be00]'
                        : 'border-[#dc2626] bg-[#ff4b4b] text-white hover:bg-[#ef4444]'"
                    x-text="confirmText">
            </button>
        </div>
    </div>
</div>
