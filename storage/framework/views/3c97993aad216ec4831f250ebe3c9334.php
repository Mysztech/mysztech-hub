<?php
    use function Filament\Support\get_color_css_variables;
?>
<div
    class="
        environment-indicator
        fi-badge fi-color fi-text-color-600
        dark:fi-text-color-400
    "
    style="<?php echo e(get_color_css_variables($color, [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])); ?>"
>
    <?php echo e($environment); ?>


    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($branch)): ?>
        <code>(<?php echo e($branch); ?>)</code>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH D:\GithubProject\mts-pos-system-v2\vendor\pxlrbt\filament-environment-indicator\resources\views/badge.blade.php ENDPATH**/ ?>