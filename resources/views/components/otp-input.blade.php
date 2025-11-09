@php
    $extraAlpineAttributes = $getExtraAlpineAttributes();
    $id = $getId();
    $isConcealed = $isConcealed();
    $isDisabled = $isDisabled();
    $isPrefixInline = $isPrefixInline();
    $isSuffixInline = $isSuffixInline();
    $prefixActions = $getPrefixActions();
    $prefixIcon = $getPrefixIcon();
    $prefixLabel = $getPrefixLabel();
    $suffixActions = $getSuffixActions();
    $suffixIcon = $getSuffixIcon();
    $suffixLabel = $getSuffixLabel();
    $statePath = $getStatePath();
    $numberInput = $getNumberInput();
    $isAutofocused = $isAutofocused();
    $inputType = $getType();
    $autocomplete = $getAutocomplete();
    $isRtl = $getInputsContainerDirection();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :id="$getId()" :label="$getLabel()" :label-sr-only="$isLabelHidden()"
    :hint="$getHint()" :hint-icon="$getHintIcon()" :required="$isRequired()" :state-path="$getStatePath()">
    <div x-data="{
        state: $wire.$entangle('{{ $getStatePath() }}'),
        length: {{ $numberInput }},
        autoFocus: '{{ $isAutofocused }}',
        type: '{{ $inputType }}',
        init: function() {
            if (this.autoFocus) {
                this.$refs[1].focus();
            }
    
            if (this.state != null) {
                const arr = Array.from(String(this.state), Number);
                arr.forEach((element, i) => {
                    this.$refs[(i + 1)].value = element ?? '';
                });
            }
        },
        handleInput(e, i) {
            const input = e.target;
            if (input.value.length > 1) {
                input.value = input.value.substring(0, 1);
            }
    
            this.state = Array.from(Array(this.length), (element, i) => {
                const el = this.$refs[(i + 1)];
                return el.value ? el.value : '';
            }).join('');
    
    
            if (i < this.length) {
                this.$refs[i + 1].focus();
                this.$refs[i + 1].select();
            }
            if (i == this.length) {
                @this.set('{{ $getStatePath() }}', this.state)
            }
        },
    
        handlePaste(e) {
            const paste = e.clipboardData.getData('text');
            this.value = paste;
            const inputs = Array.from(Array(this.length));
    
            inputs.forEach((element, i) => {
                this.$refs[(i + 1)].focus();
                this.$refs[(i + 1)].value = paste[i] || '';
            });
        },
    
        handleBackspace(e) {
            const ref = e.target.getAttribute('x-ref');
            e.target.value = '';
            const previous = ref - 1;
            this.$refs[previous] && this.$refs[previous].focus();
            this.$refs[previous] && this.$refs[previous].select();
            e.preventDefault();
        },
    }">
        <div class="flex justify-between gap-6 fi-otp-input-container" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">

            @foreach (range(1, $numberInput) as $column)
                <div class="fi-input-wrapper flex items-center gap-2 overflow-hidden rounded-lg border border-gray-300 bg-white px-3 py-2 shadow-sm transition duration-75 focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 {{ $isDisabled ? 'bg-gray-50 text-gray-500 dark:bg-gray-800 dark:text-gray-400' : '' }}"
                    >
                    @if ($prefixIcon)
                        <x-filament::icon :icon="$prefixIcon" class="h-5 w-5 text-gray-400" />
                    @endif
                    <input {{ $isDisabled ? 'disabled' : '' }} type="{{ $inputType }}" maxlength="1"
                        x-ref="{{ $column }}" required autocomplete="{{ $autocomplete }}"
                        class="fi-input fi-otp-input block w-full border-none py-1.5 text-base text-gray-950 transition duration-75 placeholder:text-gray-400 focus:ring-0 disabled:text-gray-500 disabled:[-webkit-text-fill-color:var(--color-gray-500)] disabled:placeholder:[-webkit-text-fill-color:var(--color-gray-400)] dark:text-white dark:placeholder:text-gray-500 dark:disabled:text-gray-400 dark:disabled:[-webkit-text-fill-color:var(--color-gray-400)] dark:disabled:placeholder:[-webkit-text-fill-color:var(--color-gray-500)] sm:text-sm sm:leading-6 bg-white/0 ps-3 pe-3 text-center"
                        x-on:input="handleInput($event, {{ $column }})" x-on:paste="handlePaste($event)"
                        x-on:keydown.backspace="handleBackspace($event)" />
                    @if ($suffixIcon)
                        <x-filament::icon :icon="$suffixIcon" class="h-5 w-5 text-gray-400" />
                    @endif
                </div>
            @endforeach

        </div>
    </div>
</x-dynamic-component>

<style>
    input.fi-otp-input[type=number] {
        -webkit-appearance: textfield;
        -moz-appearance: textfield;
        appearance: textfield;
        overflow: visible;
    }

    input.fi-otp-input[type=number]::-webkit-inner-spin-button,
    input.fi-otp-input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        margin: 0
    }
</style>
