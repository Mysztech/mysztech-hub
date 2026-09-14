<?php

namespace App\Filament\Storefront\Pages;

use Filament\Pages\Page;
use App\Services\OnlineOrdering\OnlineCatalogService;
use App\Services\OnlineOrdering\OnlineOrderService;
use Illuminate\Support\Str;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;

class StorefrontPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = '{slug}';
    protected static ?string $title = 'Order Online';
    protected string $view = 'filament.storefront.pages.storefront-page';
    protected static bool $shouldRegisterNavigation = false;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        // The storefront banner provides the visible page heading. Keeping
        // Filament's default heading would duplicate it, especially on mobile.
        return null;
    }

    public $storefrontSlug;
    public $cart = [];
    public ?array $data = [];
    
    public $setting;
    public $menu;
    public $groupedMenu = [];
    public $total = 0;

    public function mount($slug)
    {
        $this->storefrontSlug = $slug;
        
        $catalog = app(OnlineCatalogService::class);
        $this->setting = $catalog->settingForSlug($slug);
        
        if ($this->setting) {
            $this->menu = collect($catalog->menu($this->setting));
            
            // Group the menu by category
            $this->groupedMenu = $this->menu->groupBy(function ($item) {
                return $item['category'] ? $item['category']['name'] : 'Uncategorized';
            })->toArray();
            
            // Set page title to outlet name
            static::$title = 'Order from ' . $this->setting->outlet->name;
        }

        $this->form->fill();
    }
    
    public function form(Schema $form): Schema
    {
        $components = [
            TextInput::make('name')
                ->required()
                ->maxLength(120),
            TextInput::make('phone')
                ->required()
                ->tel()
                ->maxLength(40),
            TextInput::make('email')
                ->email()
                ->maxLength(255),
            Textarea::make('remarks')
                ->label('Notes')
                ->placeholder('Allergies, pickup note, etc.')
                ->maxLength(500),
        ];

        if ($this->setting && $this->setting->qr_payment_image) {
            $components[] = FileUpload::make('payment_receipt')
                ->label('Payment Receipt (Required)')
                ->required()
                ->image()
                ->directory(fn () => $this->setting->outlet->company_id . '/online-ordering-receipts')
                ->disk('online_ordering')
                ->maxSize(5120)
                ->helperText('Upload a screenshot of your payment receipt if you paid via QR code.');
        }

        return $form
            ->components($components)
            ->statePath('data');
    }

    public function addToCart($itemId)
    {
        $found = false;
        foreach ($this->cart as &$item) {
            if ($item['item_id'] === $itemId) {
                $item['quantity']++;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $this->cart[] = [
                'item_id' => $itemId,
                'quantity' => 1,
                'modifier_option_ids' => [],
            ];
        }
        
        $this->calculateTotal();
        
        Notification::make()
            ->title('Added to cart')
            ->success()
            ->send();
    }
    
    public function updateQuantity($index, $amount)
    {
        if (isset($this->cart[$index])) {
            $this->cart[$index]['quantity'] += $amount;
            if ($this->cart[$index]['quantity'] <= 0) {
                unset($this->cart[$index]);
                $this->cart = array_values($this->cart);
            }
        }
        $this->calculateTotal();
    }
    
    protected function calculateTotal()
    {
        $total = 0;
        foreach ($this->cart as $cartItem) {
            $menuItem = $this->menu->firstWhere('id', $cartItem['item_id']);
            if ($menuItem) {
                $total += $menuItem['price'] * $cartItem['quantity'];
            }
        }
        $this->total = $total;
    }

    public function checkout(OnlineCatalogService $catalog, OnlineOrderService $orders)
    {
        if (empty($this->cart)) {
            Notification::make()->title('Cart is empty')->danger()->send();
            return;
        }

        $setting = $catalog->settingForSlug($this->storefrontSlug, true);
        
        if (!$setting->accepting_orders) {
            Notification::make()->title('Store is not accepting orders')->danger()->send();
            return;
        }

        $payload = $this->form->getState();
        
        $orderData = [
            'fulfillment_type' => 'pickup',
            'customer' => [
                'name' => $payload['name'],
                'phone' => $payload['phone'],
                'email' => $payload['email'] ?? null,
            ],
            'remarks' => $payload['remarks'] ?? null,
            'payment_receipt' => $payload['payment_receipt'] ?? null,
            'items' => $this->cart,
        ];
        
        try {
            $order = $orders->place($setting, $orderData, Str::uuid()->toString());
            
            $this->cart = [];
            $this->total = 0;
            $this->form->fill();
            
            Notification::make()
                ->title("Order {$order->order_number} confirmed")
                ->body("Please pay RM " . number_format($order->total_amount, 2) . " when collecting it. \nTracking code: {$order->public_token}")
                ->success()
                ->persistent()
                ->send();
                
        } catch (\Exception $e) {
            Notification::make()
                ->title('Order failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
