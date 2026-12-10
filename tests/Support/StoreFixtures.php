<?php

namespace Tests\Support;

use App\Models\Address;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\CustomerProfile;
use App\Models\Inventory;
use App\Models\InventoryLocation;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\State;
use App\Models\StoreServiceablePincode;
use App\Models\SystemSetting;
use App\Models\Tax;
use App\Models\User;
use App\Services\Store\StoreSettings;
use Illuminate\Support\Str;

/**
 * Builds Store data for tests. Every test using it runs inside a database
 * transaction (DatabaseTransactions) against the local test database, so
 * nothing created here is kept.
 */
trait StoreFixtures
{
    public function inr(): Currency
    {
        return Currency::query()->firstOrCreate(['code' => 'INR'], ['name' => 'Indian Rupee', 'symbol' => '₹', 'decimal_places' => 2, 'is_active' => true]);
    }

    public function storeCategory(array $attributes = []): ProductCategory
    {
        $name = $attributes['name'] ?? 'Test Samagri ' . Str::random(6);

        return ProductCategory::query()->forceCreate(array_merge([
            'category_code' => 'TC-' . Str::upper(Str::random(8)),
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'sort_order' => 0,
            'featured' => false,
            'active' => true,
        ], $attributes));
    }

    public function storeProduct(float $price = 100, int $stock = 10, array $attributes = [], ?ProductCategory $category = null): Product
    {
        $category ??= $this->storeCategory();
        $name = $attributes['name'] ?? 'Test Diya ' . Str::random(6);

        $product = Product::query()->forceCreate(array_merge([
            'product_category_id' => $category->id,
            'product_code' => 'TP-' . Str::upper(Str::random(10)),
            'sku' => 'SKU-' . Str::upper(Str::random(10)),
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'is_digital' => false,
            'featured' => false,
            'active' => true,
            'sort_order' => 0,
        ], $attributes));

        ProductPrice::query()->forceCreate([
            'product_id' => $product->id,
            'currency_id' => $this->inr()->id,
            'pricing_type' => 'regular',
            'amount' => $price,
            'is_default' => true,
            'active' => true,
        ]);

        $location = InventoryLocation::query()->firstOrCreate(['location_code' => 'STORE-MAIN'], ['name' => 'Main Store', 'location_type' => 'store', 'country' => 'India', 'active' => true]);
        Inventory::query()->forceCreate([
            'product_id' => $product->id,
            'inventory_location_id' => $location->id,
            'quantity_on_hand' => $stock,
            'quantity_reserved' => 0,
            'quantity_available' => $stock,
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'track_inventory' => true,
            'allow_backorder' => false,
            'active' => true,
        ]);

        return $product->fresh();
    }

    public function inventoryOf(Product $product): Inventory
    {
        return Inventory::query()->where('product_id', $product->id)->firstOrFail();
    }

    public function customer(): User
    {
        $user = User::query()->forceCreate([
            'name' => 'Test Devotee',
            'email' => 'store-test-' . Str::lower(Str::random(10)) . '@example.test',
            'mobile' => '9' . random_int(100000000, 999999999),
            'password' => bcrypt(Str::random(20)),
            'status' => 'active',
        ]);

        CustomerProfile::query()->forceCreate([
            'user_id' => $user->id,
            'customer_number' => 'CUST-T' . Str::upper(Str::random(10)),
            'profile_status' => 'complete',
            'is_booking_eligible' => true,
        ]);

        return $user->fresh();
    }

    public function addressFor(User $user, string $pincode = '500001'): Address
    {
        $country = Country::query()->firstOrCreate(['iso_code' => 'IN'], ['name' => 'India', 'is_active' => true]);
        $state = State::query()->firstOrCreate(['country_id' => $country->id, 'name' => 'Telangana'], ['is_active' => true]);
        $city = City::query()->firstOrCreate(['state_id' => $state->id, 'name' => 'Hyderabad'], ['is_active' => true]);

        return Address::query()->forceCreate([
            'user_id' => $user->id,
            'address_type' => 'home',
            'name' => 'Test Devotee',
            'phone' => '9876543210',
            'address_line_1' => '1-2-3 Temple Street',
            'city_id' => $city->id,
            'state_id' => $state->id,
            'country_id' => $country->id,
            'postal_code' => $pincode,
            'is_default' => true,
        ]);
    }

    public function storeSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            SystemSetting::query()->updateOrCreate(['key' => 'store.' . $key], [
                'group' => 'store',
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'value_type' => is_bool($value) ? 'boolean' : 'string',
                'is_public' => false,
                'is_active' => true,
            ]);
        }

        app(StoreSettings::class)->refresh();
    }

    public function pincode(string $code, array $attributes = []): StoreServiceablePincode
    {
        return StoreServiceablePincode::query()->create(array_merge([
            'pincode' => $code,
            'cod_available' => true,
            'is_active' => true,
        ], $attributes));
    }

    public function productTax(float $percentage, string $name = 'GST'): void
    {
        $tax = Tax::query()->forceCreate(['name' => $name, 'code' => 'T-' . Str::upper(Str::random(8)), 'percentage' => $percentage, 'is_active' => true]);
        $tax->modules()->create(['module' => 'products', 'is_enabled' => true]);
    }

    public function fakeCashfreeKeys(): void
    {
        config([
            'services.cashfree.client_id' => 'TEST_CLIENT_ID',
            'services.cashfree.client_secret' => 'TEST_CLIENT_SECRET',
            'services.cashfree.environment' => 'sandbox',
        ]);
    }

}
