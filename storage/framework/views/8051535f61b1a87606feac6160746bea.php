<?php
    $name = $getId();
    $statePath = $getStatePath();
    $isPrefixInline = $isPrefixInline();
    $isSuffixInline = $isSuffixInline();
    $prefixActions = $getPrefixActions();
    $prefixIcon = $getPrefixIcon();
    $prefixIconColor = $getPrefixIconColor();
    $prefixLabel = $getPrefixLabel();
    $suffixActions = $getSuffixActions();
    $suffixIcon = $getSuffixIcon();
    $suffixIconColor = $getSuffixIconColor();
    $suffixLabel = $getSuffixLabel();
    $locale = app()->getLocale();
    $isDisabled = $isDisabled();
    $isReadOnly = ! $getAllowInput();
    $inputAttributes = [
        'id' => $getId(),
        'name' => $name,
        'disabled' => $isDisabled,
        'placeholder' => $getPlaceholder(),
        'required' => $isRequired(),
        'readonly' => $isReadOnly,
        'type' => 'text',
        'autocomplete' => 'off',
        'x-on:click' => 'openPicker()',
        'x-on:focus' => $getAllowInput() ? '' : 'openPicker()',
    ];

    if ($getAllowInput()) {
        $inputAttributes['x-init'] = 'inputMask ? updateInputValue() : null';
    } else {
        $inputAttributes['x-model'] = 'inputValue';
    }
?>

<?php if (isset($component)) { $__componentOriginal511d4862ff04963c3c16115c05a86a9d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal511d4862ff04963c3c16115c05a86a9d = $attributes; } ?>
<?php $component = Illuminate\View\DynamicComponent::resolve(['component' => $getFieldWrapperView()] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('dynamic-component'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\DynamicComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['field' => $field]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div
        <?php if(\Filament\Support\Facades\FilamentView::hasSpaMode()): ?>
            x-load="visible || event (ax-modal-opened)"
        <?php else: ?>
            x-load
        <?php endif; ?>
        x-ignore
        x-load-src="<?php echo e(\Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('dateRangeComponent', 'malzariey/filament-daterangepicker-filter')); ?>"
        x-data="dateRangeComponent({
            state: $wire.<?php echo e($applyStateBindingModifiers("\$entangle('{$statePath}')")); ?>,
            name: <?php echo \Illuminate\Support\Js::from($name)->toHtml() ?>,
            locale: <?php echo \Illuminate\Support\Js::from($locale)->toHtml() ?>,
            timezone: <?php echo \Illuminate\Support\Js::from($getTimezone())->toHtml() ?>,
            displayFormat: <?php echo \Illuminate\Support\Js::from($getDisplayFormat())->toHtml() ?>,
            separator: <?php echo \Illuminate\Support\Js::from($getRangeSeparator())->toHtml() ?>,
            firstDay: <?php echo \Illuminate\Support\Js::from($getFirstDayOfWeek())->toHtml() ?>,

            singleCalendar: <?php echo \Illuminate\Support\Js::from($getSingleCalendar())->toHtml() ?>,
            linkedCalendars: <?php echo \Illuminate\Support\Js::from($getLinkedCalendars())->toHtml() ?>,
            alwaysShowCalendars: <?php echo \Illuminate\Support\Js::from($isAlwaysShowCalendar())->toHtml() ?>,
            showDropdowns: <?php echo \Illuminate\Support\Js::from($getShowDropdowns())->toHtml() ?>,
            showWeekNumbers: <?php echo \Illuminate\Support\Js::from($getShowWeekNumbers())->toHtml() ?>,
            showISOWeekNumbers: <?php echo \Illuminate\Support\Js::from($getShowISOWeekNumbers())->toHtml() ?>,

            minDate: <?php echo \Illuminate\Support\Js::from($getMinDate())->toHtml() ?>,
            maxDate: <?php echo \Illuminate\Support\Js::from($getMaxDate())->toHtml() ?>,
            minYear: <?php echo \Illuminate\Support\Js::from($getMinYear())->toHtml() ?>,
            maxYear: <?php echo \Illuminate\Support\Js::from($getMaxYear())->toHtml() ?>,
            disabledDates: <?php echo \Illuminate\Support\Js::from($getDisabledDates())->toHtml() ?>,
            maxSpan: <?php echo \Illuminate\Support\Js::from($getMaxSpan())->toHtml() ?>,

            timePicker: <?php echo \Illuminate\Support\Js::from($getTimePicker())->toHtml() ?>,
            timePicker24: <?php echo \Illuminate\Support\Js::from($getTimePicker24())->toHtml() ?>,
            timePickerSecond: <?php echo \Illuminate\Support\Js::from($getTimePickerSecond())->toHtml() ?>,
            timePickerIncrement: <?php echo \Illuminate\Support\Js::from($getTimePickerIncrement())->toHtml() ?>,

            ranges: <?php echo \Illuminate\Support\Js::from($getRanges())->toHtml() ?>,
            disableRange: <?php echo \Illuminate\Support\Js::from($getDisableRanges())->toHtml() ?>,
            disableCustomRange: <?php echo \Illuminate\Support\Js::from($getDisableCustomRange())->toHtml() ?>,
            useRangeLabels: <?php echo \Illuminate\Support\Js::from($getUseRangeLabels())->toHtml() ?>,

            autoApply: <?php echo \Illuminate\Support\Js::from($getAutoApply())->toHtml() ?>,
            opens: <?php echo \Illuminate\Support\Js::from($getOpens())->toHtml() ?>,
            drops: <?php echo \Illuminate\Support\Js::from($getDrops())->toHtml() ?>,
            teleport: <?php echo \Illuminate\Support\Js::from($getTeleport())->toHtml() ?>,
            allowInput: <?php echo \Illuminate\Support\Js::from($getAllowInput())->toHtml() ?>,
            pickerType: <?php echo \Illuminate\Support\Js::from($getPickerTypeValue())->toHtml() ?>,

            applyLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.apply'))->toHtml() ?>,
            cancelLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.cancel'))->toHtml() ?>,
            fromLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.from'))->toHtml() ?>,
            toLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.to'))->toHtml() ?>,
            customRangeLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.custom'))->toHtml() ?>,
            weekLabel: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.weekLabel'))->toHtml() ?>,
            sunday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.su'))->toHtml() ?>,
            monday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.mo'))->toHtml() ?>,
            tuesday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.tu'))->toHtml() ?>,
            wednesday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.we'))->toHtml() ?>,
            thursday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.th'))->toHtml() ?>,
            friday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.fr'))->toHtml() ?>,
            saturday: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.sa'))->toHtml() ?>,
            january: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.january'))->toHtml() ?>,
            february: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.february'))->toHtml() ?>,
            march: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.march'))->toHtml() ?>,
            april: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.april'))->toHtml() ?>,
            may: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.may'))->toHtml() ?>,
            june: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.june'))->toHtml() ?>,
            july: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.july'))->toHtml() ?>,
            august: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.august'))->toHtml() ?>,
            september: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.september'))->toHtml() ?>,
            october: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.october'))->toHtml() ?>,
            november: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.november'))->toHtml() ?>,
            december: <?php echo \Illuminate\Support\Js::from(__('filament-daterangepicker-filter::message.december'))->toHtml() ?>,
        })"
        x-on:keydown="handleKeydown"
        x-on:keydown.esc="isOpen() && $event.stopPropagation()"
        wire:ignore.self
        id="fi-daterangepicker-<?php echo e($name); ?>"
        <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processElementKey('fi-daterangepicker-{{ $name }}', get_defined_vars()); ?>wire:key="fi-daterangepicker-<?php echo e($name); ?>"
        <?php echo e($attributes->merge($getExtraAttributes(), escape: false)->class(['fi-fo-date-range-picker relative'])); ?>

        <?php echo e($getExtraAlpineAttributeBag()); ?>

    >
        
        <?php if (isset($component)) { $__componentOriginal505efd9768415fdb4543e8c564dad437 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal505efd9768415fdb4543e8c564dad437 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.input.wrapper','data' => ['disabled' => $isDisabled,'inlinePrefix' => $isPrefixInline,'inlineSuffix' => $isSuffixInline,'prefix' => $prefixLabel,'prefixActions' => $prefixActions,'prefixIcon' => $prefixIcon,'prefixIconColor' => $prefixIconColor,'suffix' => $suffixLabel,'suffixActions' => $suffixActions,'suffixIcon' => $suffixIcon,'suffixIconColor' => $suffixIconColor,'valid' => ! $errors->has($statePath),'class' => 'fi-fo-date-range-picker-input','attributes' => \Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::input.wrapper'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['disabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isDisabled),'inline-prefix' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isPrefixInline),'inline-suffix' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isSuffixInline),'prefix' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($prefixLabel),'prefix-actions' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($prefixActions),'prefix-icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($prefixIcon),'prefix-icon-color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($prefixIconColor),'suffix' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($suffixLabel),'suffix-actions' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($suffixActions),'suffix-icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($suffixIcon),'suffix-icon-color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($suffixIconColor),'valid' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! $errors->has($statePath)),'class' => 'fi-fo-date-range-picker-input','attributes' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag()))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <div
                x-ref="trigger"
                class="relative w-full"
            >
                <?php if (isset($component)) { $__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.input.index','data' => ['xRef' => 'input','attributes' => \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())->merge($inputAttributes, escape: false)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['x-ref' => 'input','attributes' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())->merge($inputAttributes, escape: false))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e)): ?>
<?php $attributes = $__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e; ?>
<?php unset($__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e)): ?>
<?php $component = $__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e; ?>
<?php unset($__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e); ?>
<?php endif; ?>
            </div>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $attributes = $__attributesOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__attributesOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $component = $__componentOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__componentOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>

        
        <template x-teleport="body">
            <div
                x-ref="dropdown"
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="!$refs.trigger?.contains($event.target) && cancel()"
                @click.stop
                @keydown.escape.stop.prevent="cancel()"
                class="fi-daterangepicker-dropdown"
                :id="`fi-daterangepicker-dropdown-${instanceId}`"
                :data-drops="config.drops"
                role="dialog"
                aria-modal="true"
                :aria-label="config.name"
            >
                <div class="fi-daterangepicker-content">
                    
                    <div class="fi-daterangepicker-top">
                        
                        <template x-if="hasRanges">
                            <div class="fi-daterangepicker-ranges">
                                <ul role="listbox">
                                    <template x-for="(range, label) in config.ranges" :key="label">
                                        <li>
                                            <button
                                                type="button"
                                                @click="selectPreset(label)"
                                                class="fi-daterangepicker-range-btn"
                                                :class="{
                                                    'fi-active': isActiveRange(label)
                                                }"
                                                role="option"
                                                x-text="label"
                                            ></button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        
                        <div class="fi-daterangepicker-calendars" :class="{ 'fi-has-ranges': hasRanges }">
                        
                        <template x-if="isDayPicker">
                            <template x-for="offset in (config.singleCalendar ? [0] : [0, 1])" :key="offset">
                                <div class="fi-daterangepicker-calendar">
                                    
                                    <div class="fi-daterangepicker-header">
                                        <button
                                            type="button"
                                            @click="prevMonth()"
                                            x-show="offset === 0"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Previous month"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="offset !== 0" class="w-5"></span>

                                        <div class="fi-daterangepicker-month-year">
                                            <template x-if="config.showDropdowns">
                                                <div class="flex items-center gap-1">
                                                    <select
                                                        x-model="viewDate.add(offset, 'month').month()"
                                                        @change="setMonth($event.target.value)"
                                                        class="fi-daterangepicker-select"
                                                    >
                                                        <template x-for="m in months" :key="m.value">
                                                            <option
                                                                :value="m.value"
                                                                x-text="m.label"
                                                                :selected="viewDate.add(offset, 'month').month() === m.value"
                                                            ></option>
                                                        </template>
                                                    </select>
                                                    <select
                                                        @change="setYear($event.target.value)"
                                                        class="fi-daterangepicker-select"
                                                    >
                                                        <template x-for="y in years" :key="y">
                                                            <option
                                                                :value="y"
                                                                x-text="y"
                                                                :selected="viewDate.add(offset, 'month').year() === y"
                                                            ></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </template>
                                            <template x-if="!config.showDropdowns">
                                                <span
                                                    class="fi-daterangepicker-month-label"
                                                    x-text="generateGrid(offset).monthName + ' ' + generateGrid(offset).year"
                                                ></span>
                                            </template>
                                        </div>

                                        <button
                                            type="button"
                                            @click="nextMonth()"
                                            x-show="config.singleCalendar ? true : offset === 1"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Next month"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="!config.singleCalendar && offset === 0" class="w-5"></span>
                                    </div>

                                    
                                    <div class="fi-daterangepicker-weekdays">
                                        <template x-if="config.showWeekNumbers || config.showISOWeekNumbers">
                                            <span class="fi-daterangepicker-week-label" x-text="config.labels.weekLabel"></span>
                                        </template>
                                        <template x-for="day in weekDays" :key="day">
                                            <span class="fi-daterangepicker-weekday" x-text="day"></span>
                                        </template>
                                    </div>

                                    
                                    <div class="fi-daterangepicker-days" role="grid">
                                        <template x-for="(week, wIndex) in generateGrid(offset).weeks" :key="wIndex">
                                            <div class="fi-daterangepicker-week" role="row">
                                                <template x-if="week[0].weekNumber !== null">
                                                    <span
                                                        class="fi-daterangepicker-week-number"
                                                        x-text="week[0].weekNumber"
                                                    ></span>
                                                </template>
                                                <template x-for="day in week" :key="day.dateString">
                                                    <button
                                                        type="button"
                                                        @click="handleDayClick(day)"
                                                        @mouseenter="handleDayHover(day)"
                                                        @mouseleave="handleDayLeave()"
                                                        :disabled="day.disabled"
                                                        class="fi-daterangepicker-day"
                                                        :class="{
                                                            'fi-selected': day.isSelected,
                                                            'fi-in-range': day.inRange,
                                                            'fi-start': day.isStart,
                                                            'fi-end': day.isEnd,
                                                            'fi-today': day.isToday,
                                                            'fi-off-month': !day.isCurrentMonth,
                                                            'fi-disabled': day.disabled,
                                                            'fi-focused': isFocused(day.date),
                                                        }"
                                                        role="gridcell"
                                                        :aria-selected="day.isSelected"
                                                        :aria-disabled="day.disabled"
                                                        :tabindex="isFocused(day.date) ? 0 : -1"
                                                    >
                                                        <span x-text="day.day"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </template>

                        
                        <template x-if="isMonthPicker">
                            <template x-for="offset in (config.singleCalendar ? [0] : [0, 1])" :key="offset">
                                <div class="fi-daterangepicker-calendar fi-month-picker">
                                    
                                    <div class="fi-daterangepicker-header">
                                        <button
                                            type="button"
                                            @click="prevYear()"
                                            x-show="offset === 0"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Previous year"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="offset !== 0" class="w-5"></span>

                                        <div class="fi-daterangepicker-month-year">
                                            <input
                                                type="number"
                                                inputmode="numeric"
                                                pattern="[0-9]*"
                                                :value="generateMonthGrid(offset).year"
                                                :min="config.minYear ?? undefined"
                                                :max="config.maxYear ?? undefined"
                                                @change="setYear(parseInt($event.target.value || generateMonthGrid(offset).year) - parseInt(offset || 0)); $nextTick(() => $event.target.value = generateMonthGrid(offset).year)"
                                                @keydown.enter.prevent="setYear(parseInt($event.target.value || generateMonthGrid(offset).year) - parseInt(offset || 0)); $nextTick(() => $event.target.value = generateMonthGrid(offset).year)"
                                                class="fi-daterangepicker-select fi-daterangepicker-year-input"
                                                style="width: 5.5rem; text-align: center;"
                                                aria-label="Year"
                                            />
                                        </div>

                                        <button
                                            type="button"
                                            @click="nextYear()"
                                            x-show="config.singleCalendar ? true : offset === 1"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Next year"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="!config.singleCalendar && offset === 0" class="w-5"></span>
                                    </div>

                                    
                                    <div class="fi-daterangepicker-month-grid" role="grid">
                                        <template x-for="(month, mIndex) in generateMonthGrid(offset).months" :key="month.dateString">
                                            <button
                                                type="button"
                                                @click="handleMonthClick(month)"
                                                @mouseenter="handleMonthHover(month)"
                                                @mouseleave="handleDayLeave()"
                                                :disabled="month.disabled"
                                                class="fi-daterangepicker-month-cell"
                                                :class="{
                                                    'fi-selected': month.isSelected,
                                                    'fi-in-range': month.inRange,
                                                    'fi-start': month.isStart,
                                                    'fi-end': month.isEnd,
                                                    'fi-current': month.isCurrentMonth,
                                                    'fi-disabled': month.disabled,
                                                }"
                                                role="gridcell"
                                                :aria-selected="month.isSelected"
                                                :aria-disabled="month.disabled"
                                            >
                                                <span x-text="month.shortName"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </template>

                        
                        <template x-if="isYearPicker">
                            <template x-for="offset in (config.singleCalendar ? [0] : [0, 1])" :key="offset">
                                <div class="fi-daterangepicker-calendar fi-year-picker">
                                    
                                    <div class="fi-daterangepicker-header">
                                        <button
                                            type="button"
                                            @click="prevDecade()"
                                            x-show="offset === 0"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Previous decade"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-left','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="offset !== 0" class="w-5"></span>

                                        <span
                                            class="fi-daterangepicker-month-label"
                                            x-text="generateYearGrid(offset).decadeStart + ' - ' + generateYearGrid(offset).decadeEnd"
                                        ></span>

                                        <button
                                            type="button"
                                            @click="nextDecade()"
                                            x-show="config.singleCalendar ? true : offset === 1"
                                            class="fi-daterangepicker-nav-btn"
                                            aria-label="Next decade"
                                        >
                                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-right','class' => 'h-5 w-5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                        </button>
                                        <span x-show="!config.singleCalendar && offset === 0" class="w-5"></span>
                                    </div>

                                    
                                    <div class="fi-daterangepicker-year-grid" role="grid">
                                        <template x-for="(yearItem, yIndex) in generateYearGrid(offset).years" :key="yearItem.dateString">
                                            <button
                                                type="button"
                                                @click="handleYearClick(yearItem)"
                                                @mouseenter="handleYearHover(yearItem)"
                                                @mouseleave="handleDayLeave()"
                                                :disabled="yearItem.disabled"
                                                class="fi-daterangepicker-year-cell"
                                                :class="{
                                                    'fi-selected': yearItem.isSelected,
                                                    'fi-in-range': yearItem.inRange,
                                                    'fi-start': yearItem.isStart,
                                                    'fi-end': yearItem.isEnd,
                                                    'fi-current': yearItem.isCurrentYear,
                                                    'fi-out-decade': !yearItem.inDecade,
                                                    'fi-disabled': yearItem.disabled,
                                                }"
                                                role="gridcell"
                                                :aria-selected="yearItem.isSelected"
                                                :aria-disabled="yearItem.disabled"
                                            >
                                                <span x-text="yearItem.year"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </template>
                        </div> 
                    </div> 

                    
                    <template x-if="config.timePicker">
                        <div class="fi-daterangepicker-time">
                            <div class="fi-daterangepicker-time-row">
                                
                                <div class="fi-daterangepicker-time-col">
                                    <label class="fi-daterangepicker-time-label" x-text="config.labels.from"></label>
                                    <div class="fi-daterangepicker-time-inputs">
                                        <select x-model="startTime.hour" x-on:change="handleTimeChange(true)" class="fi-daterangepicker-select fi-time">
                                            <template x-for="h in hourOptions" :key="h.value">
                                                <option :value="h.value" x-text="h.label"></option>
                                            </template>
                                        </select>
                                        <span class="fi-daterangepicker-time-separator">:</span>
                                        <select x-model="startTime.minute" x-on:change="handleTimeChange(true)" class="fi-daterangepicker-select fi-time">
                                            <template x-for="m in minuteOptions" :key="m.value">
                                                <option :value="m.value" x-text="m.label"></option>
                                            </template>
                                        </select>
                                        <template x-if="config.timePickerSecond">
                                            <span class="fi-daterangepicker-time-separator">:</span>
                                        </template>
                                        <template x-if="config.timePickerSecond">
                                            <select x-model="startTime.second" x-on:change="handleTimeChange(true)" class="fi-daterangepicker-select fi-time">
                                                <template x-for="s in secondOptions" :key="s.value">
                                                    <option :value="s.value" x-text="s.label"></option>
                                                </template>
                                            </select>
                                        </template>
                                        <template x-if="!config.timePicker24">
                                            <select x-model="startTime.ampm" x-on:change="handleTimeChange(true)" class="fi-daterangepicker-select fi-ampm">
                                                <option value="AM">AM</option>
                                                <option value="PM">PM</option>
                                            </select>
                                        </template>
                                    </div>
                                </div>

                                
                                <template x-if="!config.singleCalendar">
                                    <div class="fi-daterangepicker-time-col">
                                        <label class="fi-daterangepicker-time-label" x-text="config.labels.to"></label>
                                        <div class="fi-daterangepicker-time-inputs">
                                            <select x-model="endTime.hour" x-on:change="handleTimeChange(false)" class="fi-daterangepicker-select fi-time">
                                                <template x-for="h in hourOptions" :key="h.value">
                                                    <option :value="h.value" x-text="h.label"></option>
                                                </template>
                                            </select>
                                            <span class="fi-daterangepicker-time-separator">:</span>
                                            <select x-model="endTime.minute" x-on:change="handleTimeChange(false)" class="fi-daterangepicker-select fi-time">
                                                <template x-for="m in minuteOptions" :key="m.value">
                                                    <option :value="m.value" x-text="m.label"></option>
                                                </template>
                                            </select>
                                            <template x-if="config.timePickerSecond">
                                                <span class="fi-daterangepicker-time-separator">:</span>
                                            </template>
                                            <template x-if="config.timePickerSecond">
                                                <select x-model="endTime.second" x-on:change="handleTimeChange(false)" class="fi-daterangepicker-select fi-time">
                                                    <template x-for="s in secondOptions" :key="s.value">
                                                        <option :value="s.value" x-text="s.label"></option>
                                                    </template>
                                                </select>
                                            </template>
                                            <template x-if="!config.timePicker24">
                                                <select x-model="endTime.ampm" x-on:change="handleTimeChange(false)" class="fi-daterangepicker-select fi-ampm">
                                                    <option value="AM">AM</option>
                                                    <option value="PM">PM</option>
                                                </select>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    
                    <template x-if="!config.autoApply">
                        <div class="fi-daterangepicker-actions">
                            
                            <template x-if="selection.start && (config.singleCalendar || selection.end)">
                                <div class="fi-daterangepicker-selection-preview">
                                    <span x-text="config.timePicker ? applyTime(selection.start, startTime).format(config.displayFormat) : selection.start.format(config.displayFormat)"></span>
                                    <template x-if="!config.singleCalendar && selection.end">
                                        <span class="fi-daterangepicker-selection-preview-arrow">→</span>
                                    </template>
                                    <template x-if="!config.singleCalendar && selection.end">
                                        <span x-text="config.timePicker ? applyTime(selection.end, endTime).format(config.displayFormat) : selection.end.format(config.displayFormat)"></span>
                                    </template>
                                </div>
                            </template>

                            <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['color' => 'gray','size' => 'sm','@click' => 'cancel()']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => 'gray','size' => 'sm','@click' => 'cancel()']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                                <span x-text="config.labels.cancel"></span>
                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $attributes = $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $component = $__componentOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>

                            <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['size' => 'sm','@click' => 'applySelection()']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'sm','@click' => 'applySelection()']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                                <span x-text="config.labels.apply"></span>
                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $attributes = $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $component = $__componentOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $attributes = $__attributesOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $component = $__componentOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__componentOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\vendor\malzariey\filament-daterangepicker-filter\resources\views/date-range-picker.blade.php ENDPATH**/ ?>