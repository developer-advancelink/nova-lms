{{--
    DRAG-AND-DROP FILE FIELD

    Expects:
      $inputId      unique id for the file input on this page
      $buttonLabel  submit button text
      $required     optional, defaults true
      $accept       optional, defaults to the mime list the controllers allow
      $hint         optional, the line under the prompt naming what is allowed

    The real <input type="file"> is kept in the DOM and still named "file" —
    dropping a file assigns it to that input via DataTransfer, so the form posts
    exactly as it did before and server-side validation is unchanged. Clicking
    the zone opens the normal picker, so this is additive: nothing depends on
    drag being available.
--}}
@php
    $required = $required ?? true;
    $accept = $accept ?? '.pdf,.docx,.pptx';
    $hint = $hint ?? __('PDF, DOCX or PPTX · up to 10 MB');
@endphp

<div x-data="{
        dragging: false,
        fileName: '',
        fileSize: '',
        pick(files) {
            if (! files || ! files.length) return;
            const input = this.$refs.input;
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            input.files = dt.files;
            this.fileName = files[0].name;
            this.fileSize = (files[0].size / 1024 / 1024).toFixed(2) + ' MB';
        },
        clear() {
            this.$refs.input.value = '';
            this.fileName = '';
            this.fileSize = '';
        }
     }"
     class="space-y-3">

    <div @dragover.prevent="dragging = true"
         @dragleave.prevent="dragging = false"
         @drop.prevent="dragging = false; pick($event.dataTransfer.files)"
         @click="$refs.input.click()"
         role="button"
         tabindex="0"
         @keydown.enter.prevent="$refs.input.click()"
         @keydown.space.prevent="$refs.input.click()"
         :class="dragging
            ? 'border-[var(--brand)] bg-[#E8EEF4]'
            : 'border-[#C8D3E0] bg-[#E8EEF4]/50 hover:border-[var(--brand)] hover:bg-[#E8EEF4]'"
         class="rounded-lg border-2 border-dashed px-4 py-6 text-center cursor-pointer transition-colors
                focus:outline-none focus:ring-2 focus:ring-[var(--brand)]">

        <template x-if="! fileName">
            <div class="space-y-1">
                <svg class="w-6 h-6 mx-auto text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-sm text-slate-600">
                    <span class="font-medium text-[var(--brand)]">{{ __('Drop a file here') }}</span>
                    <span x-text="dragging ? '' : @js(' '.__('or click to browse'))"></span>
                </p>
                <p class="text-xs text-slate-400">{{ $hint }}</p>
            </div>
        </template>

        <template x-if="fileName">
            <div class="flex items-center justify-center gap-3 text-sm">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-medium text-slate-800 truncate" x-text="fileName"></span>
                <span class="text-xs text-slate-400" x-text="fileSize"></span>
                <button type="button" @click.stop="clear()"
                        class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors">
                    {{ __('Remove') }}
                </button>
            </div>
        </template>
    </div>

    {{-- The actual field the form submits. Hidden, not removed. --}}
    <input type="file"
           id="{{ $inputId }}"
           name="file"
           x-ref="input"
           accept="{{ $accept }}"
           @if($required) required @endif
           @change="pick($event.target.files)"
           class="sr-only">

    <div class="flex justify-end">
        <button type="submit"
                class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2.5
                       hover:bg-[var(--brand-hover)] transition-colors">
            {{ __($buttonLabel) }}
        </button>
    </div>
</div>
