{{--
    DRAG-AND-DROP FILE FIELD

    Expects:
      $inputId      unique id for the file input on this page
      $buttonLabel  submit button text
      $required     optional, defaults true
      $accept       optional, defaults to the mime list the controllers allow
      $hint         optional, the line under the prompt naming what is allowed
      $multiple     optional, false; true posts files[] instead of file
      $max          optional, with $multiple: how many more will be accepted

    The real <input type="file"> is kept in the DOM — dropping assigns to it
    via DataTransfer, so the form posts exactly as it would have and
    server-side validation is unchanged. Clicking the zone opens the normal
    picker, so this is additive: nothing depends on drag being available.

    With $multiple the chosen files are listed and each can be taken out
    again before posting, which matters because a file picker has no way to
    deselect one.
--}}
@php
    $required = $required ?? true;
    $accept = $accept ?? '.pdf,.docx,.pptx';
    $hint = $hint ?? __('PDF, DOCX or PPTX · up to 10 MB');
    $multiple = $multiple ?? false;
    $max = $max ?? null;
@endphp

<div x-data="{
        multiple: {{ $multiple ? 'true' : 'false' }},
        max: {{ $max === null ? 'null' : (int) $max }},
        dragging: false,
        files: [],
        error: '',

        pick(list) {
            if (! list || ! list.length) return;

            const incoming = Array.from(list);
            const next = this.multiple ? this.files.concat(incoming) : incoming.slice(0, 1);

            if (this.max !== null && next.length > this.max) {
                this.error = @js(__('That is more files than this assignment will take.'));
                return;
            }

            this.error = '';
            this.files = next;
            this.sync();
        },

        remove(index) {
            this.files.splice(index, 1);
            this.error = '';
            this.sync();
        },

        {{-- The input is the thing that posts, so it is rebuilt from the
             list rather than the list being read off it. --}}
        sync() {
            const dt = new DataTransfer();
            this.files.forEach(f => dt.items.add(f));
            this.$refs.input.files = dt.files;
        },

        size(bytes) {
            return bytes < 1024 * 1024
                ? Math.round(bytes / 1024) + ' KB'
                : (bytes / 1024 / 1024).toFixed(1) + ' MB';
        },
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
            ? 'border-[var(--brand)] bg-[var(--surface)]'
            : 'border-[var(--line)] bg-[var(--surface)]/50 hover:border-[var(--brand)] hover:bg-[var(--surface)]'"
         class="rounded-lg border-2 border-dashed px-4 py-6 text-center cursor-pointer transition-colors
                focus:outline-none focus:ring-2 focus:ring-[var(--brand)]">

        <template x-if="! files.length">
            <div class="space-y-1">
                <svg class="w-6 h-6 mx-auto text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-sm text-slate-600">
                    <span class="font-medium text-[var(--brand)]">
                        {{ $multiple ? __('Drop files here') : __('Drop a file here') }}
                    </span>
                    <span x-text="dragging ? '' : @js(' '.__('or click to browse'))"></span>
                </p>
                <p class="text-xs text-slate-400">{{ $hint }}</p>
            </div>
        </template>

        {{-- Single-file callers keep the compact one-line confirmation. --}}
        <template x-if="files.length && ! multiple">
            <div class="flex items-center justify-center gap-3 text-sm">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-medium text-slate-800 truncate" x-text="files[0].name"></span>
                <span class="text-xs text-slate-400" x-text="size(files[0].size)"></span>
                <button type="button" @click.stop="files = []; sync()"
                        class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors">
                    {{ __('Remove') }}
                </button>
            </div>
        </template>

        <template x-if="files.length && multiple">
            <div class="space-y-2 text-left">
                <template x-for="(f, i) in files" :key="f.name + f.size + i">
                    <div class="flex items-center gap-3 rounded-lg bg-white border border-[var(--line)] px-3 py-2">
                        <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-sm font-medium text-slate-800 truncate flex-1" x-text="f.name"></span>
                        <span class="text-xs text-slate-400 flex-shrink-0" x-text="size(f.size)"></span>
                        <button type="button" @click.stop="remove(i)"
                                class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors flex-shrink-0">
                            {{ __('Remove') }}
                        </button>
                    </div>
                </template>
                <p class="text-xs text-slate-400 pt-1">{{ __('Click or drop again to add more.') }}</p>
            </div>
        </template>
    </div>

    <p x-show="error" x-cloak class="text-xs text-rose-600" x-text="error"></p>

    {{-- The actual field the form submits. Hidden, not removed. --}}
    <input type="file"
           id="{{ $inputId }}"
           name="{{ $multiple ? 'files[]' : 'file' }}"
           x-ref="input"
           accept="{{ $accept }}"
           @if($multiple) multiple @endif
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
