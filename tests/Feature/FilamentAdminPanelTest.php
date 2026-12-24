<?php

namespace Tests\Feature;

use App\Events\OfferCreatedForCartItems;
use App\Events\OfferCreatedForFavorites;
use App\Events\PaymentStatusEvent;
use App\Filament\Livewire\AdminDatabaseNotifications;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Resources\AdminNotificationResource\Pages\ListAdminNotifications;
use App\Filament\Resources\AttributeDefinitionResource;
use App\Filament\Resources\BannerResource;
use App\Filament\Resources\BrandResource;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\ContactResource;
use App\Filament\Resources\OfferResource;
use App\Filament\Resources\OfferResource\Pages\CreateOffer;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusMail;
use App\Mail\OtpMail;
use App\Models\Address;
use App\Models\AttributeDefinition;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Favorite;
use App\Models\FilamentDatabaseNotification;
use App\Models\Governorate;
use Laravel\Sanctum\Sanctum;
use App\Models\Notification as UserNotification;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBanner;
use App\Models\Property;
use App\Models\Attribute;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\GovernorateSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $subAdmin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRoleSeeder::class);
        $this->seed(GovernorateSeeder::class);
        $this->seed(PageSeeder::class);

        $this->admin = User::where('email', 'admin@admin.com')->firstOrFail();

        $this->subAdmin = User::create([
            'first_name' => 'Sub',
            'last_name' => 'Manager',
            'email' => 'subadmin@mousastore.com',
            'phone' => '01011111111',
            'user_type' => 'admin',
            'is_verfived' => true,
            'password' => '123456789',
        ]);
        $this->subAdmin->assignRole('subAdmin');

        $this->customer = User::create([
            'first_name' => 'Ahmed',
            'last_name' => 'Customer',
            'email' => 'customer@example.com',
            'phone' => '01022222222',
            'user_type' => 'user',
            'is_verfived' => true,
            'password' => '123456789',
        ]);
        $this->customer->assignRole('user');
    }

    public function test_guest_and_customer_cannot_access_filament_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $loginResponse = $this->get('/admin/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('mainlogo.png', false);
        $loginResponse->assertSee('mainlogo-dark.png', false);
        $loginResponse->assertSee('#D9141E', false);
        $loginResponse->assertSee('--ms-primary-soft', false);
        $loginResponse->assertSee('Cairo', false);
        $loginResponse->assertSee('SPORTSWEAR', false);
        $loginResponse->assertSee('https://mousa-store-sooty.vercel.app/', false);

        $this->actingAs($this->customer)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_all_filament_pages_and_resources_render_for_admin(): void
    {
        $gov = Governorate::firstOrFail();
        $category = Category::create(['name_ar' => 'تيشيرتات', 'name_en' => 'T-Shirts', 'image' => 'cat.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'نايكي', 'name_en' => 'Nike', 'image' => 'brand.jpg']);
        $attrDef = AttributeDefinition::create(['name_ar' => 'المقاس', 'name_en' => 'Size']);
        $attrDef->values()->create(['value_ar' => 'كبير', 'value_en' => 'L']);

        $product = Product::create([
            'name_ar' => 'تيشيرت رياضي',
            'name_en' => 'Sports Tee',
            'desc_ar' => 'وصف عربي',
            'desc_en' => 'English description',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 450,
            'stock' => 20,
            'main_image' => 'main.jpg',
            'images' => ['g1.jpg'],
        ]);

        $offer = Offer::create([
            'property_id' => $variant->id,
            'discount_price' => 390,
            'start' => now()->addDay(),
            'end' => now()->addDays(5),
        ]);

        $order = Order::create([
            'order_number' => 'ORD-TEST-100',
            'user_id' => $this->customer->id,
            'total_price' => 490,
            'status' => 'pending',
            'user_name' => 'Ahmed Customer',
            'user_phone' => '01022222222',
            'user_address' => 'Cairo St',
            'governorate_id' => $gov->id,
        ]);
        $order->items()->attach($variant->id, ['quantity' => 1, 'price' => 450]);

        Payment::create([
            'order_id' => $order->id,
            'method' => 'cash',
            'amount' => 490,
            'status' => 'pending',
            'transaction_id' => 'TXN-100',
        ]);

        Address::create([
            'user_id' => $this->customer->id,
            'name_address' => 'Home',
            'city' => 'Cairo',
            'phone' => '01022222222',
            'address' => '12 Nile St',
        ]);

        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'rate' => 5,
            'comment' => 'Great fit',
        ]);

        Favorite::create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'is_favorite' => true,
        ]);

        $banner = Banner::create([
            'title_ar' => 'عرض خاص',
            'title_en' => 'Special Banner',
            'short_desc_ar' => 'وصف البانر',
            'short_desc_en' => 'Banner desc',
            'image' => 'banner.jpg',
        ]);

        $productBanner = ProductBanner::create([
            'title_ar' => 'إعلان مميز',
            'title_en' => 'Featured Ad',
            'desc_ar' => 'تفاصيل',
            'desc_en' => 'Details',
            'price' => 599,
            'image' => 'ad.jpg',
        ]);

        $setting = Setting::create([
            'governorate_id' => $gov->id,
            'shipping' => 60,
        ]);

        $contact = Contact::firstOrCreate(
            ['email' => 'support@mousastore.com'],
            [
                'phone' => '01000000000',
                'whatsapp' => '01000000000',
                'facebook' => 'https://facebook.com/mousastore',
                'address_ar' => 'القاهرة، مصر',
                'address_en' => 'Cairo, Egypt',
            ]
        );

        UserNotification::create([
            'user_id' => $this->admin->id,
            'title' => 'طلب جديد',
            'body' => 'تم إنشاء طلب تجريبي',
            'type' => 'order',
            'data' => ['order_id' => $order->id],
            'is_read' => false,
        ]);

        $page = Page::firstOrFail();

        $urls = [
            '/admin',
            '/admin/profile',
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$category->id}/edit",
            '/admin/brands',
            '/admin/brands/create',
            "/admin/brands/{$brand->id}/edit",
            '/admin/attribute-definitions',
            '/admin/attribute-definitions/create',
            "/admin/attribute-definitions/{$attrDef->id}/edit",
            '/admin/products',
            '/admin/products/create',
            "/admin/products/{$product->id}",
            "/admin/products/{$product->id}/edit",
            '/admin/offers',
            '/admin/offers/create',
            "/admin/offers/{$offer->id}/edit",
            '/admin/orders',
            "/admin/orders/{$order->id}",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$this->customer->id}/edit",
            '/admin/payments',
            '/admin/addresses',
            '/admin/reviews',
            '/admin/favorites',
            '/admin/banners',
            '/admin/banners/create',
            "/admin/banners/{$banner->id}/edit",
            '/admin/product-banners',
            '/admin/product-banners/create',
            "/admin/product-banners/{$productBanner->id}/edit",
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$page->id}/edit",
            '/admin/settings',
            '/admin/settings/create',
            "/admin/settings/{$setting->id}/edit",
            '/admin/contacts',
            "/admin/contacts/{$contact->id}/edit",
            '/admin/notifications',
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();
        }
    }

    public function test_order_workflow_actions_and_stock_restoration(): void
    {
        $gov = Governorate::firstOrFail();
        $category = Category::create(['name_ar' => 'أحذية', 'name_en' => 'Shoes', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'أديداس', 'name_en' => 'Adidas', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'حذاء جري',
            'name_en' => 'Running Shoe',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 1200,
            'stock' => 5,
            'main_image' => 's.jpg',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-FLOW-1',
            'user_id' => $this->customer->id,
            'total_price' => 1200,
            'status' => 'pending',
            'user_name' => 'Ahmed',
            'user_phone' => '01022222222',
            'user_address' => 'Giza',
            'governorate_id' => $gov->id,
        ]);
        $order->items()->attach($variant->id, ['quantity' => 2, 'price' => 1200]);

        $this->actingAs($this->admin);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('process');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'order_status',
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancel', data: ['notice' => 'Out of stock in branch']);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('Out of stock in branch', $order->fresh()->notice);
        $this->assertSame(7, $variant->fresh()->stock);

        $cancelNotification = UserNotification::where('user_id', $this->customer->id)
            ->where('type', 'order_status')
            ->latest('id')
            ->first();
        $this->assertNotNull($cancelNotification);
        $this->assertSame('cancelled', $cancelNotification->data['status'] ?? null);
        $this->assertFalse($cancelNotification->is_read);

        $order2 = Order::create([
            'order_number' => 'ORD-FLOW-2',
            'user_id' => $this->customer->id,
            'total_price' => 1200,
            'status' => 'processing',
            'user_name' => 'Ahmed',
            'user_phone' => '01022222222',
            'user_address' => 'Giza',
            'governorate_id' => $gov->id,
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order2->getRouteKey()])
            ->callAction('complete');

        $this->assertSame('completed', $order2->fresh()->status);

        $completeNotification = UserNotification::where('user_id', $this->customer->id)
            ->where('type', 'order_status')
            ->latest('id')
            ->first();
        $this->assertNotNull($completeNotification);
        $this->assertSame('completed', $completeNotification->data['status'] ?? null);
        $this->assertSame($order2->id, $completeNotification->data['order_id'] ?? null);
        $this->assertFalse($completeNotification->is_read);
    }

    public function test_offer_creation_dispatches_cart_and_favorite_events(): void
    {
        Event::fake([OfferCreatedForCartItems::class, OfferCreatedForFavorites::class]);

        $category = Category::create(['name_ar' => 'ملابس', 'name_en' => 'Apparel', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'بوما', 'name_en' => 'Puma', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'هودي',
            'name_en' => 'Hoodie',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 800,
            'stock' => 10,
            'main_image' => 'h.jpg',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(CreateOffer::class)
            ->fillForm([
                'property_id' => $variant->id,
                'discount_price' => 25,
                'start' => now()->addHour()->format('Y-m-d H:i:s'),
                'end' => now()->addDays(2)->format('Y-m-d H:i:s'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('offers', [
            'property_id' => $variant->id,
            'discount_price' => 25,
            'discount' => 25,
        ]);

        Event::assertDispatched(OfferCreatedForCartItems::class);
        Event::assertDispatched(OfferCreatedForFavorites::class);
    }

    public function test_policy_page_cms_creation_and_api_endpoint_contract(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'slug' => 'warranty-policy',
                'is_active' => true,
                'title_ar' => 'سياسة الضمان',
                'title_en' => 'Warranty Policy',
                'subtitle_ar' => 'تفاصيل الضمان للمنتجات الرياضية',
                'subtitle_en' => 'Sports gear warranty coverage',
                'sections_ar' => [
                    [
                        'heading' => 'مدة الضمان',
                        'body' => 'نضمن جودة التصنيع.',
                        'points' => [
                            ['point' => 'ضمان 30 يوماً'],
                            ['point' => 'يشمل عيوب الصناعة'],
                        ],
                    ],
                ],
                'sections_en' => [
                    [
                        'heading' => 'Coverage Duration',
                        'body' => 'Manufacturing quality guaranteed.',
                        'points' => [
                            ['point' => '30-day warranty'],
                            ['point' => 'Covers defects'],
                        ],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/pages/warranty-policy', ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'warranty-policy')
            ->assertJsonPath('data.title', 'سياسة الضمان')
            ->assertJsonPath('data.sections.0.points.0', 'ضمان 30 يوماً');

        $existingPage = Page::where('slug', 'return-policy')->firstOrFail();

        Livewire::test(EditPage::class, ['record' => $existingPage->getRouteKey()])
            ->set('data.title_en', 'Updated Return Policy')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated Return Policy', $existingPage->fresh()->title_en);
    }

    public function test_user_resource_creates_sub_admin_with_single_hashed_password(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_name' => 'Staff',
                'last_name' => 'Member',
                'email' => 'staff@mousastore.com',
                'phone' => '01033333333',
                'password' => 'StaffPass123',
                'role_name' => 'subAdmin',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::where('email', 'staff@mousastore.com')->firstOrFail();
        $this->assertSame('admin', $created->user_type);
        $this->assertTrue($created->hasRole('subAdmin'));
        $this->assertTrue(Hash::check('StaffPass123', $created->password));
    }

    public function test_sub_admin_restrictions_profile_password_update_and_emails_preserved(): void
    {
        $this->actingAs($this->subAdmin);

        $this->assertFalse(UserResource::canDelete($this->customer));
        $this->assertFalse(UserResource::canEdit($this->admin));
        $this->assertFalse(OrderResource::canDelete(new Order));
        $this->assertFalse(ContactResource::canEdit(new Contact));
        $this->assertTrue(ProductResource::canViewAny());
        $this->assertTrue(CategoryResource::canViewAny());
        $this->assertTrue(BrandResource::canViewAny());
        $this->assertTrue(AttributeDefinitionResource::canViewAny());
        $this->assertTrue(OfferResource::canViewAny());
        $this->assertTrue(BannerResource::canViewAny());

        $this->actingAs($this->admin);

        Livewire::test(EditProfile::class)
            ->fillForm([
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'phone' => '01099999999',
                'email' => $this->admin->email,
                'password' => 'NewSecret123!',
                'passwordConfirmation' => 'NewSecret123!',
                'currentPassword' => '123456789',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('NewSecret123!', $this->admin->fresh()->password));

        $this->get('/admin/switch-lang/en')->assertRedirect();
        $this->assertSame('en', session('lang'));

        $this->get('/api/v1/products')->assertOk();

        $mailHtml = (new OtpMail('123456', 'register', 10, 'Mousa'))->render();
        $this->assertStringContainsString('123456', $mailHtml);
    }

    public function test_filament_dashboard_database_notifications_and_api_notifications_work_together(): void
    {
        $gov = Governorate::firstOrFail();
        $category = Category::create(['name_ar' => 'إكسسوارات', 'name_en' => 'Accessories', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'نايكي', 'name_en' => 'Nike', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'شنطة جيم',
            'name_en' => 'Gym Bag',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 350,
            'stock' => 15,
            'main_image' => 'bag.jpg',
        ]);

        // 1. New Order triggers both legacy `notifications` row AND Filament `filament_notifications` bell entry
        $order = Order::create([
            'order_number' => 'ORD-BELL-1',
            'user_id' => $this->customer->id,
            'total_price' => 350,
            'status' => 'pending',
            'user_name' => 'Ahmed',
            'user_phone' => '01022222222',
            'user_address' => 'Cairo',
            'governorate_id' => $gov->id,
        ]);

        // 2. Low stock (stock hits 10) triggers low_stock_admin in both tables
        $variant->update(['stock' => 10]);

        // 3. Payment completed event triggers payment_completed in both tables
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'credit_card',
            'amount' => 350,
            'status' => 'completed',
            'transaction_id' => 'TXN-BELL-1',
        ]);
        PaymentStatusEvent::dispatch($payment);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'order',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'low_stock_admin',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'payment_completed',
        ]);

        $this->assertSame(3, FilamentDatabaseNotification::where('notifiable_id', $this->admin->id)->count());
        $this->assertSame(3, FilamentDatabaseNotification::where('notifiable_id', $this->subAdmin->id)->count());

        // 4. Filament Topbar Bell Livewire Component displays unread count and can mark all read
        $this->actingAs($this->admin);
        Livewire::test(AdminDatabaseNotifications::class)
            ->assertSee('3 unread notifications')
            ->assertSet('isOpen', false)
            ->set('isOpen', true)
            ->assertSee('ORD-BELL-1')
            ->call('markAllNotificationsAsRead');

        $this->assertSame(
            0,
            FilamentDatabaseNotification::where('notifiable_id', $this->admin->id)->whereNull('read_at')->count()
        );

        // 5. Broadcast notification from Filament Notification page saves global app notification without breaking API
        Livewire::test(ListAdminNotifications::class)
            ->callAction('broadcast', data: [
                'title' => 'تخفيضات نهاية الأسبوع',
                'body' => 'خصم حتى 30% على الملابس الرياضية',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('notifications', [
            'user_id' => null,
            'title' => 'تخفيضات نهاية الأسبوع',
            'type' => 'broadcast',
        ]);

        // 6. Frontend Customer API `/api/v1/notifications` returns Laravel paginated contract expected by the React store
        Sanctum::actingAs($this->customer);
        UserNotification::create([
            'user_id' => $this->customer->id,
            'title' => 'تحديث حالة الطلب',
            'body' => 'تم تأكيد واكتمال الطلب رقم ORD-BELL-1 بنجاح',
            'type' => 'order_status',
            'data' => ['order_id' => $order->id, 'status' => 'completed'],
            'is_read' => false,
        ]);

        $this->getJson('/api/v1/notifications?page=1&limit=10')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonFragment(['title' => 'تخفيضات نهاية الأسبوع'])
            ->assertJsonFragment(['type' => 'order_status', 'order_id' => $order->id]);

        $ordersResponse = $this->getJson('/api/v1/notifications/orders?page=1&limit=10')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonFragment(['type' => 'order_status', 'order_id' => $order->id]);
        $this->assertCount(1, $ordersResponse->json('data.data'));

        // 7. Guest and authenticated FCM token registration do not fail on null user_id or wipe user ownership
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/fcm-token', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'device_id' => 'device-abc-1',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('user_fcm_tokens', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'user_id' => null,
        ]);

        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/fcm-token-user', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'device_id' => 'device-abc-1',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('user_fcm_tokens', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'user_id' => $this->customer->id,
        ]);

        // Unauthenticated tab posting the same token keeps existing user_id instead of failing with SQL 1048
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/fcm-token', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'device_id' => 'device-abc-1',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('user_fcm_tokens', [
            'fcm_token' => 'test-browser-fcm-token-123',
            'user_id' => $this->customer->id,
        ]);
    }

    public function test_checkout_coupons_payment_methods_tax_shipping_and_guest_checkout(): void
    {
        $gov = Governorate::firstOrFail();
        Setting::updateOrCreate(
            ['governorate_id' => $gov->id],
            [
                'shipping' => 50,
                'estimated_days' => '2-4',
                'tax' => 10,
            ]
        );

        $category = Category::create(['name_ar' => 'أحذية', 'name_en' => 'Shoes', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'نايكي', 'name_en' => 'Nike', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'تيشيرت',
            'name_en' => 'Jersey',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 500,
            'stock' => 10,
            'main_image' => 'jersey.jpg',
        ]);

        \App\Models\Coupon::create([
            'code' => 'MOUSA10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 200,
            'max_discount_amount' => 150,
            'usage_limit' => 5,
            'is_active' => true,
        ]);

        // 1. Shipping returns estimated_days and tax
        $this->getJson('/api/v1/shippings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'governorate_id' => $gov->id,
                'estimated_days' => '2-4',
            ]);

        // 2. Payment methods returns only active methods and reflects Filament toggle changes
        $methodsResponse = $this->getJson('/api/v1/payment-methods')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['code' => 'cash'])
            ->assertJsonFragment(['code' => 'fawry']);
        $this->assertNotContains('valu', array_column($methodsResponse->json('data'), 'code'));

        \App\Models\PaymentMethod::where('code', 'valu')->update(['is_active' => true]);
        $this->getJson('/api/v1/payment-methods')
            ->assertOk()
            ->assertJsonFragment(['code' => 'valu']);

        // 3. Authenticated address creation works even without city/phone, cart includes tax_rate & tax_amount, coupon apply computes discount on active cart
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/address/create', [
            'name_address' => 'المنزل',
            'address' => 'الدقهلية - المنصورة - شارع الجمهورية',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.city', 'الدقهلية');

        $this->postJson('/api/v1/carts', [
            'property_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk();

        $this->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('tax_rate', 10)
            ->assertJsonPath('tax_amount', 100);

        $this->getJson('/api/v1/carts?governorate_id=' . $gov->id)
            ->assertOk()
            ->assertJsonPath('tax_rate', 10)
            ->assertJsonPath('tax_amount', 100);

        $this->postJson('/api/v1/coupons/apply', ['code' => 'mousa10'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'MOUSA10')
            ->assertJsonPath('data.discount_type', 'percent')
            ->assertJsonPath('data.discount_amount', 100)
            ->assertJsonPath('data.final_total', 900);

        // 4. Authenticated checkout with coupon_code calculates subtotal 1000 - 100 + 90 tax + 50 shipping = 1040
        $checkoutRes = $this->postJson('/api/v1/checkouts', [
            'user_name' => 'Ahmed Customer',
            'user_phone' => '+201022222222',
            'user_address' => '15 Nasr City Street, Cairo',
            'governorate_id' => $gov->id,
            'coupon_code' => 'MOUSA10',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('discount_amount', 100)
            ->assertJsonPath('tax_amount', 90)
            ->assertJsonPath('order.total_price', 1040);

        $userOrderId = $checkoutRes->json('order.id');
        $this->assertSame(1, \App\Models\Coupon::where('code', 'MOUSA10')->value('used_count'));

        // 5. Guest checkout accepts email, marketing_opt_in, items, coupon_code without login
        $this->app['auth']->forgetGuards();
        $guestCheckoutRes = $this->postJson('/api/v1/checkouts', [
            'user_name' => 'Guest Buyer',
            'user_phone' => '01099999999',
            'email' => 'guest@example.com',
            'marketing_opt_in' => true,
            'user_address' => '22 Maadi Corniche, Cairo',
            'governorate_id' => $gov->id,
            'coupon_code' => 'MOUSA10',
            'items' => [
                ['property_id' => $variant->id, 'quantity' => 1],
            ],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.user_email', 'guest@example.com')
            ->assertJsonPath('order.marketing_opt_in', true)
            ->assertJsonPath('order.total_price', 545);

        $guestOrderId = $guestCheckoutRes->json('order.id');

        // Guest can pay their own guest order (unified reference_code + payment_url), but not a user's order
        $this->postJson("/api/v1/orders/{$userOrderId}/pay", ['method' => 'fawry'])
            ->assertNotFound();

        $this->postJson("/api/v1/orders/{$guestOrderId}/pay", ['method' => 'fawry'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['payment_url', 'reference_code', 'payment', 'provider']);

        // 6. Filament Coupon, Payment Method, and Guest Order view pages load cleanly
        auth()->shouldUse('web');
        $this->actingAs($this->admin, 'web');
        $this->get('/admin/coupons')->assertOk();
        $this->get('/admin/coupons/create')->assertOk();
        $this->get('/admin/payment-methods')->assertOk();
        $this->get("/admin/orders/{$guestOrderId}")
            ->assertOk()
            ->assertSee('Jersey')
            ->assertSee('jersey.jpg')
            ->assertSee('MOUSA10');
    }

    public function test_order_status_emails_are_queued_with_branded_logo_template(): void
    {
        $gov = Governorate::firstOrFail();
        $category = Category::create(['name_ar' => 'ملابس رياضية', 'name_en' => 'Sportswear', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'نايكي', 'name_en' => 'Nike', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'تيشيرت تدريب برو',
            'name_en' => 'Pro Training Tee',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 650,
            'stock' => 10,
            'main_image' => 'tee.jpg',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-MAIL-101',
            'user_id' => $this->customer->id,
            'subtotal' => 650,
            'shipping_amount' => 50,
            'total_price' => 700,
            'status' => 'pending',
            'user_name' => 'Ahmed Customer',
            'user_phone' => '01022222222',
            'user_address' => '15 Tahrir St, Cairo',
            'governorate_id' => $gov->id,
        ]);
        $order->items()->attach($variant->id, ['quantity' => 1, 'price' => 650]);

        $guestOrder = Order::create([
            'order_number' => 'ORD-MAIL-GUEST',
            'user_id' => null,
            'user_email' => 'guest.buyer@example.com',
            'subtotal' => 650,
            'shipping_amount' => 50,
            'total_price' => 700,
            'status' => 'pending',
            'user_name' => 'Guest Buyer',
            'user_phone' => '01099999999',
            'user_address' => '20 Maadi St',
            'governorate_id' => $gov->id,
        ]);
        $guestOrder->items()->attach($variant->id, ['quantity' => 1, 'price' => 650]);

        Mail::fake();
        $this->actingAs($this->admin);

        // 1. Processing triggers queued email for registered customer
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('process');

        Mail::assertQueued(OrderStatusMail::class, function (OrderStatusMail $mail) use ($order): bool {
            return $mail->order->id === $order->id
                && $mail->status === 'processing'
                && $mail->hasTo($this->customer->email);
        });

        // 2. Completion (accepted & completed) triggers queued email for registered customer
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('complete');

        Mail::assertQueued(OrderStatusMail::class, function (OrderStatusMail $mail) use ($order): bool {
            return $mail->order->id === $order->id
                && $mail->status === 'completed'
                && $mail->hasTo($this->customer->email);
        });

        // 3. Cancellation on guest order sends queued email with notice
        Livewire::test(ViewOrder::class, ['record' => $guestOrder->getRouteKey()])
            ->callAction('cancel', data: ['notice' => 'نفد المقاس المطلوب حالياً']);

        Mail::assertQueued(OrderStatusMail::class, function (OrderStatusMail $mail) use ($guestOrder): bool {
            return $mail->order->id === $guestOrder->id
                && $mail->status === 'cancelled'
                && $mail->notice === 'نفد المقاس المطلوب حالياً'
                && $mail->hasTo('guest.buyer@example.com');
        });

        // 4. Verify rendered HTML templates contain store logo, product image & details, and status copy
        $processingHtml = (new OrderStatusMail($order->fresh(), 'processing'))->render();
        $this->assertTrue(
            str_contains($processingHtml, 'mainlogo-dark.png') || str_contains($processingHtml, 'data:image/png;base64,')
        );
        $this->assertStringContainsString('alt="Mousa Store"', $processingHtml);
        $this->assertStringContainsString('alt="تيشيرت تدريب برو"', $processingHtml);
        $this->assertStringContainsString('tee.jpg', $processingHtml);
        $this->assertStringContainsString('تم بدء تجهيز طلبك للشحن', $processingHtml);
        $this->assertStringContainsString('ORD-MAIL-101', $processingHtml);
        $this->assertStringContainsString('تيشيرت تدريب برو', $processingHtml);

        $completedHtml = (new OrderStatusMail($order->fresh(), 'completed'))->render();
        $this->assertStringContainsString('تم قبول وتأكيد طلبك بنجاح', $completedHtml);

        $cancelledHtml = (new OrderStatusMail($guestOrder->fresh(), 'cancelled', 'نفد المقاس المطلوب حالياً'))->render();
        $this->assertStringContainsString('تم إلغاء طلبك', $cancelledHtml);
        $this->assertStringContainsString('نفد المقاس المطلوب حالياً', $cancelledHtml);

        // 5. Verify MIME build with CID embedded logo works through actual mailer (no Mail::fake)
        Mail::swap(app('mail.manager'));
        config(['mail.default' => 'array']);
        Mail::to('guest.buyer@example.com')->send(new OrderStatusMail($guestOrder->fresh(), 'completed'));
    }

    public function test_guest_can_manage_cart_apply_coupon_checkout_pay_and_view_orders_without_auth(): void
    {
        $gov = Governorate::firstOrFail();
        Setting::updateOrCreate(
            ['governorate_id' => $gov->id],
            ['shipping' => 50, 'estimated_days' => '2-4', 'tax' => 10]
        );

        $category = Category::create(['name_ar' => 'إكسسوارات', 'name_en' => 'Accessories', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'أديداس', 'name_en' => 'Adidas', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'حقيبة ظهر',
            'name_en' => 'Backpack',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 500,
            'stock' => 20,
            'main_image' => 'bag.jpg',
        ]);

        \App\Models\Coupon::create([
            'code' => 'GUEST10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'is_active' => true,
        ]);

        $this->app['auth']->forgetGuards();

        // 1. Guest adds item to cart with explicit X-Guest-Token header (hidden from responses)
        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->postJson('/api/v1/carts', [
                'property_id' => $variant->id,
                'quantity' => 1,
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('guest_token')
            ->assertHeaderMissing('X-Guest-Token');

        // Separate guest sees empty cart
        $this->withHeaders(['X-Guest-Token' => 'guest-browser-2'])
            ->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('data', []);

        // 2. First guest updates quantity, views cart, applies coupon from guest DB cart, and mounts /address cleanly
        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->putJson("/api/v1/carts/{$variant->id}", ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('success', true);

        $cartRes = $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 1000)
            ->assertJsonPath('tax_amount', 100)
            ->assertJsonMissingPath('guest_token')
            ->assertJsonMissingPath('cart.guest_token');

        $guestCartId = $cartRes->json('cart.id');

        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->postJson('/api/v1/coupons/apply', ['code' => 'GUEST10'])
            ->assertOk()
            ->assertJsonPath('data.discount_amount', 100)
            ->assertJsonPath('data.final_total', 900);

        $this->getJson('/api/v1/address?page=1')
            ->assertOk()
            ->assertJsonPath('data.data', []);

        // 3. Guest places order using their DB cart (without passing items[])
        $checkout = $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->postJson('/api/v1/checkouts', [
                'user_name' => 'Guest Cart Buyer',
                'user_phone' => '01012345678',
                'email' => 'guest.cart@example.com',
                'user_address' => '10 Corniche El Nil, Cairo',
                'governorate_id' => $gov->id,
                'coupon_code' => 'GUEST10',
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('guest_token')
            ->assertJsonMissingPath('order.guest_token')
            ->assertHeaderMissing('X-Guest-Token')
            ->assertJsonPath('order.total_price', 1040);

        $guestOrderId = $checkout->json('order.id');
        $guestOrderNumber = $checkout->json('order.order_number');

        // Guest DB cart row is completely deleted after checkout
        $this->assertDatabaseMissing('carts', ['id' => $guestCartId]);

        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('data', []);

        // 4. First guest lists and views own order; second guest cannot access it
        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonFragment(['order_number' => $guestOrderNumber]);

        $this->withHeaders(['X-Guest-Token' => 'guest-browser-1'])
            ->getJson("/api/v1/order?order_id={$guestOrderId}")
            ->assertOk()
            ->assertJsonPath('data.order.order_number', $guestOrderNumber);

        $this->withHeaders(['X-Guest-Token' => 'guest-browser-2'])
            ->getJson("/api/v1/order?order_id={$guestOrderId}")
            ->assertOk()
            ->assertJsonPath('message', 'there is no order with this id');

        // 5. Fallback guest (no X-Guest-Token header) still keeps cart -> checkout -> orders -> payment continuity
        $this->withHeaders([])
            ->postJson('/api/v1/add-product', [
                'property_id' => $variant->id,
                'quantity' => 1,
            ])->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 500);

        $fallbackCheckout = $this->postJson('/api/v1/checkouts', [
            'user_name' => 'No Header Guest',
            'user_phone' => '01087654321',
            'user_address' => '55 Mohandeseen St, Giza',
            'governorate_id' => $gov->id,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $fallbackOrderId = $fallbackCheckout->json('order.id');
        $this->postJson("/api/v1/orders/{$fallbackOrderId}/pay", ['method' => 'cash'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // 6. Guest cart merges into authenticated user's cart on next access
        $this->withHeaders(['X-Guest-Token' => 'guest-merge-token'])
            ->postJson('/api/v1/carts', [
                'property_id' => $variant->id,
                'quantity' => 2,
            ])->assertOk();

        Sanctum::actingAs($this->customer);
        $this->withHeaders(['X-Guest-Token' => 'guest-merge-token'])
            ->getJson('/api/v1/carts')
            ->assertOk()
            ->assertJsonPath('cart.user_id', $this->customer->id)
            ->assertJsonPath('cart.subtotal', 1000);
    }

    public function test_guest_orders_merge_on_auth_and_confirmation_email_respects_locale_and_payment_reference(): void
    {
        $gov = Governorate::firstOrFail();
        Setting::updateOrCreate(
            ['governorate_id' => $gov->id],
            ['shipping' => 50, 'estimated_days' => '2-4', 'tax' => 0]
        );

        $category = Category::create(['name_ar' => 'أحذية', 'name_en' => 'Shoes', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'بوما', 'name_en' => 'Puma', 'image' => 'b.jpg']);
        $product = Product::create([
            'name_ar' => 'حذاء رياضي كلاسيك',
            'name_en' => 'Classic Running Shoe',
            'desc_ar' => 'وصف',
            'desc_en' => 'Desc',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);
        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 800,
            'stock' => 25,
            'main_image' => 'shoe.jpg',
        ]);

        \App\Models\Coupon::create([
            'code' => 'WELCOME10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'is_active' => true,
        ]);

        Mail::fake();
        $this->app['auth']->forgetGuards();

        // 1. Guest A places order with X-Device-Id + phone 01011112222
        $orderA = $this->withHeaders([
            'X-Device-Id' => 'dev-login-merge',
            'Accept-Language' => 'ar',
        ])->postJson('/api/v1/checkouts', [
            'user_name' => 'Guest One',
            'user_phone' => '01011112222',
            'email' => 'guest.one@example.com',
            'user_address' => '12 Nasr City, Cairo',
            'governorate_id' => $gov->id,
            'coupon_code' => 'WELCOME10',
            'items' => [['property_id' => $variant->id, 'quantity' => 1]],
        ])->assertOk()->json('order');

        // Confirm Arabic queued email
        Mail::assertQueued(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($orderA): bool {
            return $mail->order->id === $orderA['id']
                && $mail->mailLocale === 'ar'
                && $mail->hasTo('guest.one@example.com');
        });

        // Pay order A via Fawry so reference_code FW-... is attached
        $payA = $this->withHeaders(['X-Device-Id' => 'dev-login-merge'])
            ->postJson("/api/v1/orders/{$orderA['id']}/pay", ['method' => 'fawry'])
            ->assertOk();
        $fawryRef = $payA->json('reference_code');
        $this->assertStringStartsWith('FW-', (string) $fawryRef);

        // Render confirmation email with loaded payment & reference_code
        $arHtml = (new OrderConfirmationMail(Order::findOrFail($orderA['id']), 'ar'))->render();
        $this->assertStringContainsString('alt="Mousa Store"', $arHtml);
        $this->assertStringContainsString('shoe.jpg', $arHtml);
        $this->assertStringContainsString($orderA['order_number'], $arHtml);
        $this->assertStringContainsString('WELCOME10', $arHtml);
        $this->assertStringContainsString('فوري', $arHtml);
        $this->assertStringContainsString($fawryRef, $arHtml);
        $this->assertStringContainsString('https://mousa-store-sooty.vercel.app/orders', $arHtml);

        // 2. Guest B (different X-Device-Id, NO email, SAME phone 01011112222) - must NOT merge into customer by phone alone
        $orderB = $this->withHeaders(['X-Device-Id' => 'dev-other'])
            ->postJson('/api/v1/checkouts', [
                'user_name' => 'Other Stranger',
                'user_phone' => '01011112222',
                'user_address' => '22 Dokki St, Giza',
                'governorate_id' => $gov->id,
                'items' => [['property_id' => $variant->id, 'quantity' => 1]],
            ])->assertOk()->json('order');

        // Login as $this->customer using X-Device-Id: dev-login-merge
        $loginRes = $this->withHeaders(['X-Device-Id' => 'dev-login-merge'])
            ->postJson('/api/v1/login', [
                'email' => $this->customer->email,
                'password' => '123456789',
            ])->assertOk();

        $customerToken = $loginRes->json('token');
        $this->assertSame($this->customer->id, Order::findOrFail($orderA['id'])->user_id);
        $this->assertNull(Order::findOrFail($orderB['id'])->user_id);

        $this->withToken($customerToken)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonFragment(['order_number' => $orderA['order_number']])
            ->assertJsonMissing(['order_number' => $orderB['order_number']]);

        // Cross-device guest tracking works via order_number + formatted phone
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withHeaders(['X-Device-Id' => 'fresh-device-999'])
            ->getJson('/api/v1/order?order_number=' . urlencode($orderB['order_number']) . '&phone=' . urlencode('+201011112222'))
            ->assertOk()
            ->assertJsonPath('data.order.order_number', $orderB['order_number']);

        // 3. Guest places English checkout + another guest order with same email from another device -> register + verify-otp merges both AFTER OTP verification
        $enOrder = $this->withHeaders([
            'X-Device-Id' => 'dev-reg-1',
            'Accept-Language' => 'en',
        ])->postJson('/api/v1/checkouts', [
            'user_name' => 'Mariam Ali',
            'user_phone' => '01098765432',
            'email' => 'Mariam.New@Example.com',
            'user_address' => '5 Zamalek St, Cairo',
            'governorate_id' => $gov->id,
            'items' => [['property_id' => $variant->id, 'quantity' => 1]],
        ])->assertOk()->json('order');

        Mail::assertQueued(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($enOrder): bool {
            return $mail->order->id === $enOrder['id']
                && $mail->mailLocale === 'en'
                && $mail->hasTo('Mariam.New@Example.com');
        });

        $enHtml = (new OrderConfirmationMail(Order::findOrFail($enOrder['id']), 'en'))->render();
        $this->assertStringContainsString('Thank you for your order with Mousa Store!', $enHtml);
        $this->assertStringContainsString('Classic Running Shoe', $enHtml);
        $this->assertStringContainsString('Track Your Order', $enHtml);
        $this->assertStringContainsString('https://mousa-store-sooty.vercel.app/orders', $enHtml);

        $enOrderOtherDevice = $this->withHeaders(['X-Device-Id' => 'dev-reg-other'])
            ->postJson('/api/v1/checkouts', [
                'user_name' => 'Mariam Other Device',
                'user_phone' => '01098765432',
                'email' => 'mariam.new@example.com',
                'user_address' => '8 Maadi St, Cairo',
                'governorate_id' => $gov->id,
                'items' => [['property_id' => $variant->id, 'quantity' => 1]],
            ])->assertOk()->json('order');

        $this->withHeaders(['X-Device-Id' => 'dev-reg-1'])
            ->postJson('/api/v1/register', [
                'first_name' => 'Mariam',
                'last_name' => 'Adel',
                'email' => 'mariam.new@example.com',
                'phone' => '01098765432',
                'password' => 'SecretPass123',
                'password_confirmation' => 'SecretPass123',
            ])->assertOk();

        // Must NOT merge before OTP verification
        $this->assertNull(Order::findOrFail($enOrder['id'])->user_id);
        $this->assertNull(Order::findOrFail($enOrderOtherDevice['id'])->user_id);

        $otpCode = null;
        Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use (&$otpCode): bool {
            if ($mail->hasTo('mariam.new@example.com')) {
                $otpCode = $mail->otpCode;

                return true;
            }

            return false;
        });
        $this->assertNotNull($otpCode);

        $this->withHeaders(['X-Device-Id' => 'dev-reg-1'])
            ->postJson('/api/v1/verify-otp', [
                'email' => 'mariam.new@example.com',
                'otp' => $otpCode,
            ])->assertOk()
            ->assertJsonPath('success', true);

        $newUser = User::where('email', 'mariam.new@example.com')->firstOrFail();
        $this->assertSame($newUser->id, Order::findOrFail($enOrder['id'])->user_id);
        $this->assertSame($newUser->id, Order::findOrFail($enOrderOtherDevice['id'])->user_id);

        $newLogin = $this->postJson('/api/v1/login', [
            'email' => 'mariam.new@example.com',
            'password' => 'SecretPass123',
        ])->assertOk();

        $this->withToken($newLogin->json('token'))
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonFragment(['order_number' => $enOrder['order_number']])
            ->assertJsonFragment(['order_number' => $enOrderOtherDevice['order_number']]);
    }

    public function test_dashboard_surfaces_variant_attributes_gallery_customer_email_and_payment_reference(): void
    {
        $gov = Governorate::firstOrFail();
        $category = Category::create(['name_ar' => 'إكسسوارات', 'name_en' => 'Accessories', 'image' => 'c.jpg', 'sort_order' => 1]);
        $brand = Brand::create(['name_ar' => 'بوما', 'name_en' => 'Puma', 'image' => 'b.jpg']);

        $product = Product::create([
            'name_ar' => 'حقيبة ظهر رياضية',
            'name_en' => 'Sports Backpack',
            'desc_ar' => 'وصف عربي للحقيبة',
            'desc_en' => 'English bag description',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        $variant = Property::create([
            'product_id' => $product->id,
            'price' => 500,
            'stock' => 14,
            'main_image' => 'bag-main.jpg',
            'images' => ['bag-gallery-1.jpg'],
        ]);

        Attribute::create([
            'property_id' => $variant->id,
            'key_ar' => 'اللون',
            'key_en' => 'Color',
            'value_ar' => 'كحلي',
            'value_en' => 'Navy',
        ]);

        Offer::create([
            'property_id' => $variant->id,
            'discount_price' => 20,
            'start' => now()->subHour(),
            'end' => now()->addDays(3),
        ]);

        $order = Order::create([
            'order_number' => 'ORD-DASH-991',
            'user_id' => $this->customer->id,
            'user_email' => null,
            'total_price' => 550,
            'status' => 'pending',
            'user_name' => 'Ahmed Customer',
            'user_phone' => '01022222222',
            'user_address' => '15 Nasr City',
            'governorate_id' => $gov->id,
        ]);
        $order->items()->attach($variant->id, ['quantity' => 1, 'price' => 500]);

        Payment::create([
            'order_id' => $order->id,
            'method' => 'fawry',
            'amount' => 550,
            'status' => 'pending',
            'transaction_id' => null,
            'response' => json_encode(['reference_code' => 'FAW-998877']),
        ]);

        app()->setLocale('ar');

        $productView = $this->actingAs($this->admin)->get("/admin/products/{$product->id}");
        $productView->assertOk();
        $productView->assertSee('اللون: كحلي');
        $productView->assertSee('-20%');
        $productView->assertSee('bag-gallery-1.jpg', false);

        $orderView = $this->actingAs($this->admin)->get("/admin/orders/{$order->id}");
        $orderView->assertOk();
        $orderView->assertSee('customer@example.com');
        $orderView->assertSee('FAW-998877');
        $orderView->assertDontSee('dashboard/assets/img/placeholder.png', false);

        $paymentsPage = $this->actingAs($this->admin)->get('/admin/payments');
        $paymentsPage->assertOk();
        $paymentsPage->assertSee('FAW-998877');
        $paymentsPage->assertSee('فوري');

        $offersPage = $this->actingAs($this->admin)->get('/admin/offers');
        $offersPage->assertOk();
        $offersPage->assertSee('400.00');
        $offersPage->assertSee('مفعل');

        $dashboard = $this->actingAs($this->admin)->get('/admin');
        $dashboard->assertOk();
        $dashboard->assertSee('https://mousa-store-sooty.vercel.app/', false);
        $dashboard->assertSee('زيارة الموقع');

        $arabicOnlyBanner = Banner::create([
            'title_ar' => 'بانر عربي فقط',
            'short_desc_ar' => 'وصف عربي للبانر',
            'image' => 'hero-ar.jpg',
        ]);
        app()->setLocale('en');
        $this->assertSame('بانر عربي فقط', $arabicOnlyBanner->title);
        $this->assertSame('وصف عربي للبانر', $arabicOnlyBanner->desc);
        app()->setLocale('ar');

        $bannerEdit = $this->actingAs($this->admin)->get("/admin/banners/{$arabicOnlyBanner->id}/edit");
        $bannerEdit->assertOk();
        $bannerEdit->assertSee('title_ar', false);
        $bannerEdit->assertSee('short_desc_ar', false);

        $this->getJson('/api/v1/banners', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'بانر عربي فقط',
                'desc' => 'وصف عربي للبانر',
            ]);

        $productBanner = ProductBanner::create([
            'title_ar' => 'إعلان منتج عربي',
            'title_en' => 'English Product Ad',
            'desc_ar' => 'وصف إعلان المنتج',
            'desc_en' => 'English product ad description',
            'price' => 1499,
            'image' => 'ad-test.jpg',
        ]);

        // Edit pages must expose hidden localization fields while Filament serves
        $adEdit = $this->actingAs($this->admin)->get("/admin/product-banners/{$productBanner->id}/edit");
        $adEdit->assertOk();
        $adEdit->assertSee('English Product Ad');
        $adEdit->assertSee('English product ad description');

        $productEdit = $this->actingAs($this->admin)->get("/admin/products/{$product->id}/edit");
        $productEdit->assertOk();
        $productEdit->assertSee('Sports Backpack');

        // Public API responses must continue keeping raw _ar/_en attributes in $hidden
        \Filament\Facades\Filament::setServingStatus(false);
        $apiBanner = $this->getJson('/api/v1/banners-product', ['Accept-Language' => 'ar'])
            ->assertOk()
            ->json('data.0');
        $this->assertArrayNotHasKey('title_ar', $apiBanner);
        $this->assertArrayNotHasKey('desc_ar', $apiBanner);

        // Mailables include plain-text alternative + transactional headers, and avoid heavy CID attachments on HTTPS production
        config(['app.url' => 'https://mousa-store.fourthpyramidagcy.com']);
        $confMail = new OrderConfirmationMail($order->fresh(), 'ar');
        $this->assertFalse(OrderStatusMail::shouldEmbedLocalImages());
        $this->assertSame('emails.order-confirmation-text', $confMail->content()->text);
        $this->assertSame('auto-generated', $confMail->headers()->text['Auto-Submitted'] ?? null);
        $renderedConf = $confMail->render();
        $this->assertStringContainsString('mainlogo-dark.png', $renderedConf);
        $this->assertStringNotContainsString('fonts.googleapis.com', $renderedConf);

        $this->actingAs($this->admin)->get('/admin/payment-methods')->assertOk();
    }
}
