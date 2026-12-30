<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Items\Uploaditems;
use App\Models\Business;
use App\Models\category;
use App\Models\items;
use App\Models\unit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class UploadItemsTest extends TestCase
{
    private User $owner;

    private Business $business;

    /**
     * The project migrations use MySQL-only statements, so the tables
     * this component touches are built directly on the in-memory SQLite database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('customer');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug');
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->uuid('business_id');
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->boolean('allow_decimal')->nullable();
            $table->string('symbol')->nullable();
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->unsignedInteger('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->string('description')->nullable();
            $table->string('cost_price');
            $table->string('type')->default('Service');
            $table->string('product_stock')->default('no');
            $table->boolean('track_batch')->default(false);
            $table->string('selling_price');
            $table->string('market_price')->nullable();
            $table->string('image')->nullable();
            $table->string('commission')->nullable();
            $table->string('commission_type')->nullable();
            $table->string('require_plate_number')->default('no');
            $table->uuid('unit_id');
            $table->string('status')->default('active');
            $table->boolean('is_published')->default(false);
            $table->uuid('category_id');
            $table->uuid('business_id');
            $table->uuid('outlet_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Houses', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function csv(array $rows): UploadedFile
    {
        $content = collect($rows)
            ->map(fn (array $row) => collect($row)->map(fn ($value) => '"'.str_replace('"', '""', $value).'"')->implode(','))
            ->implode("\n");

        return UploadedFile::fake()->createWithContent('items.csv', $content);
    }

    /**
     * @return array<int, string>
     */
    private function header(): array
    {
        return [
            'name (required)', 'cost_price (required)', 'selling_price (required)', 'type (required)',
            'category_name (required)', 'unit_name (required)', 'description (optional)', 'market_price (optional)',
            'product_stock (optional)', 'commission (optional)', 'commission_type (optional)',
        ];
    }

    public function test_template_marks_required_and_optional_columns_without_status_or_plate(): void
    {
        $response = Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->call('downloadTemplate');

        $response->assertFileDownloaded('items_template.csv');

        $columns = array_keys(Uploaditems::templateColumns());

        $this->assertNotContains('status', $columns);
        $this->assertNotContains('require_plate_number', $columns);
        $this->assertTrue(Uploaditems::templateColumns()['name']['required']);
        $this->assertFalse(Uploaditems::templateColumns()['description']['required']);
    }

    public function test_missing_categories_and_units_are_created_once_on_import(): void
    {
        $file = $this->csv([
            $this->header(),
            ['Maji Kubwa', '500', '1000', 'product', 'Vinywaji', 'PC', '', '', '', '', ''],
            ['Soda', '400', '800', 'product', 'vinywaji', 'pc', '', '', '', '', ''],
            ['Full Car Wash', '5000', '15000', 'Service', 'Premium Services', 'Per Service', 'Complete wash', '', 'no', '1000', 'fixed'],
        ]);

        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $file)
            ->call('parseFile')
            ->assertSet('parseErrors', [])
            ->assertSet('newCategoryNames', ['Vinywaji', 'Premium Services'])
            ->assertSet('newUnitNames', ['PC', 'Per Service'])
            ->call('importItems')
            ->assertSet('successCount', 3)
            ->assertSet('errorCount', 0);

        $this->assertSame(2, category::where('business_id', $this->business->id)->count());
        $this->assertSame(2, unit::count());

        $vinywaji = category::where('name', 'Vinywaji')->firstOrFail();
        $this->assertSame('vinywaji', $vinywaji->slug);
        $this->assertSame('active', $vinywaji->status);
        $this->assertSame(2, items::where('category_id', $vinywaji->id)->count());
    }

    public function test_existing_category_and_unit_are_matched_case_insensitively(): void
    {
        $category = category::create(['name' => 'Books', 'slug' => 'books', 'status' => 'active', 'business_id' => $this->business->id]);
        $unit = unit::create(['name' => 'Piece', 'status' => 'active']);

        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                $this->header(),
                ['Note Book', '1000', '2000', 'product', 'BOOKS', 'piece', '', '', '', '', ''],
            ]))
            ->call('parseFile')
            ->assertSet('newCategoryNames', [])
            ->assertSet('newUnitNames', [])
            ->call('importItems')
            ->assertSet('successCount', 1);

        $this->assertSame(1, category::count());
        $this->assertSame(1, unit::count());
        $this->assertDatabaseHas('items', ['name' => 'Note Book', 'category_id' => $category->id, 'unit_id' => $unit->id]);
    }

    public function test_the_pharmacy_template_asks_only_what_the_system_cannot_fill_in(): void
    {
        $download = Livewire::actingAs($this->owner)->test(Uploaditems::class)->call('downloadTemplate')->assertFileDownloaded('items_template.csv');
        $this->assertStringNotContainsString('track_batch', base64_decode($download->effects['download']['content']));

        // With a pharmacy among several businesses, the business decides which template it is
        $pharmacy = Business::create(['name' => 'Afya', 'type' => 'pharmacy', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $download = Livewire::actingAs($this->owner)->test(Uploaditems::class)
            ->call('downloadTemplate')->assertNoFileDownloaded()->assertHasErrors('business_id')
            ->set('business_id', $pharmacy->id)->assertDontSee('<code>product_stock</code>', false)
            ->call('downloadTemplate')->assertFileDownloaded('pharmacy_items_template.csv');

        $lines = explode("\n", trim(base64_decode($download->effects['download']['content'])));
        $this->assertSame(['name (required)', 'cost_price (required)', 'selling_price (required)', 'category_name (required)', 'unit_name (required)', 'track_batch (required)'], str_getcsv($lines[0]));

        // The template can be uploaded just as it was downloaded
        Livewire::actingAs($this->owner)->test(Uploaditems::class)->set('business_id', $pharmacy->id)
            ->set('file', UploadedFile::fake()->createWithContent('items.csv', implode("\n", $lines)))
            ->assertSet('parseErrors', [])->assertSee('Batch and expiry date')->call('importItems')->assertSet('successCount', 1);

        $item = items::sole();
        $this->assertSame(['product', 'yes', true, null, null, null, null],
            [$item->type, $item->product_stock, $item->track_batch, $item->description, $item->market_price, $item->commission, $item->commission_type]);
    }

    public function test_a_pharmacy_must_answer_the_batch_question_and_other_columns_are_ignored(): void
    {
        Business::query()->update(['type' => 'pharmacy']);
        $page = Livewire::actingAs($this->owner)->test(Uploaditems::class);

        $page->set('file', $this->csv([$this->header(), ['Panadol', '10', '20', 'product', 'Medicine', 'Tablet', '', '', '', '', '']]))
            ->assertSee('Missing required column(s): track_batch');

        $page->set('file', $this->csv([
            [...$this->header(), 'track_batch'],
            ['Panadol', '10', '20', 'Service', 'Medicine', 'Tablet', 'Text', 'NILL', 'no', 'NILL', 'NILL', 'YES'],
            ['Comb', '10', '20', '', 'Cosmetics', 'Piece', '', '', '', '', '', ''],
        ]))->assertSet('parseErrors', ["Row 3: track_batch must be 'yes' or 'no'"])->call('importItems')->assertSet('successCount', 1);

        $item = items::sole();
        $this->assertSame(['product', 'yes', true, null, null], [$item->type, $item->product_stock, $item->track_batch, $item->description, $item->commission]);
    }

    public function test_the_batch_column_turns_on_batch_and_stock_tracking(): void
    {
        Business::query()->update(['type' => 'pharmacy']);

        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                [...$this->header(), 'track_batch (optional)'],
                ['Panadol', '10', '20', 'product', 'Medicine', 'Tablet', '', '', '', '', '', 'yes'],
                ['Comb', '10', '20', 'product', 'Cosmetics', 'Piece', '', '', '', '', '', 'no'],
            ]))
            ->call('parseFile')
            ->call('importItems')
            ->assertSet('successCount', 2);

        $medicine = items::where('name', 'Panadol')->firstOrFail();
        $this->assertSame([true, 'yes'], [$medicine->track_batch, $medicine->product_stock]);
        $this->assertFalse(items::where('name', 'Comb')->firstOrFail()->track_batch);
    }

    public function test_imported_items_default_to_active_without_plate_number_and_blank_optionals(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                $this->header(),
                ['Laptop', '600000', '750000', 'product', 'Computer', 'PC', '', '', '', '', ''],
            ]))
            ->call('parseFile')
            ->call('importItems')
            ->assertSet('successCount', 1);

        $item = items::where('name', 'Laptop')->firstOrFail();

        $this->assertSame('active', $item->status);
        $this->assertSame('no', $item->require_plate_number);
        $this->assertSame('no', $item->product_stock);
        $this->assertNull($item->description);
        $this->assertNull($item->market_price);
        $this->assertNull($item->commission);
    }

    public function test_row_missing_a_required_field_is_rejected(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                $this->header(),
                ['Laptop', '600000', '', 'product', 'Computer', 'PC', '', '', '', '', ''],
                ['', '100', '200', 'gadget', '', '', '', '', 'maybe', '', ''],
            ]))
            ->call('parseFile')
            ->assertSet('parseErrors', [
                'Row 2: Selling price must be a valid positive number',
                'Row 3: Name is required',
                "Row 3: Type must be 'Service' or 'product'",
                "Row 3: product_stock must be 'yes' or 'no'",
                'Row 3: Category name is required',
                'Row 3: Unit name is required',
            ])
            ->assertSet('newCategoryNames', [])
            ->call('importItems')
            ->assertSet('successCount', 0)
            ->assertSet('errorCount', 2);

        $this->assertSame(0, items::count());
        $this->assertSame(0, category::count());
    }

    public function test_file_missing_required_column_shows_error(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                ['name', 'cost_price', 'selling_price', 'type', 'category_name'],
                ['Laptop', '600000', '750000', 'product', 'Computer'],
            ]))
            ->call('parseFile')
            ->assertSet('showPreview', false)
            ->assertSet('parsedItems', [])
            ->assertSee('Missing required column(s): unit_name');
    }

    public function test_old_template_with_status_and_plate_columns_still_imports_as_active(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Uploaditems::class)
            ->set('file', $this->csv([
                ['name', 'description', 'cost_price', 'selling_price', 'market_price', 'type', 'product_stock', 'require_plate_number', 'commission', 'commission_type', 'category_name', 'unit_name', 'status'],
                ['Full Car Wash', 'Complete wash', '5000', '15000', '20000', 'Service', 'no', 'yes', '1000', 'fixed', 'Premium Services', 'Per Service', 'inactive'],
            ]))
            ->call('parseFile')
            ->assertSet('parseErrors', [])
            ->call('importItems')
            ->assertSet('successCount', 1);

        $this->assertDatabaseHas('items', [
            'name' => 'Full Car Wash',
            'status' => 'active',
            'require_plate_number' => 'no',
            'commission_type' => 'fixed',
        ]);
    }
}
