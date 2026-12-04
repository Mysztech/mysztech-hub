<?php

use App\Filament\Customer\Resources\ComboSets\Pages\CreateComboSet;
use App\Filament\Customer\Resources\ComboSets\Pages\EditComboSet;
use App\Models\Item;
use App\Services\ItemPackagingService;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

it('shows combo validation errors on the form and permits retrying creation', function (string $pageClass, string $hook) {
    $page = new $pageClass;
    $item = new Item(['name' => 'Combo']);
    $page->record = $item;
    $form = (new Schema($page))->model($item);
    (new ReflectionProperty($page, 'cachedSchemas'))->setValue($page, ['form' => $form]);

    $this->mock(ItemPackagingService::class)
        ->shouldReceive('sync')
        ->once()
        ->andThrow(ValidationException::withMessages(['packaging_sets' => 'Item is unavailable at an outlet.']));

    try {
        (new ReflectionMethod($page, $hook))->invoke($page);
        $this->fail('Expected combo validation to fail.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('data.packaging_sets');
    }

    if ($page instanceof CreateComboSet) {
        expect($page->record)->toBeNull()
            ->and($form->getRecord())->toBeNull();
    } else {
        expect($page->record)->toBe($item);
    }
})->with([
    [CreateComboSet::class, 'afterCreate'],
    [EditComboSet::class, 'afterSave'],
]);
