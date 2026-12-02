<?php

namespace Tests\Feature;

use App\Mail\NewOrderAdminMail;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Services\TelegramNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flushCache(); // per-request memo outlives the refreshed DB between tests
    }

    private function order(array $attrs = []): Order
    {
        $order = Order::create(array_merge([
            'order_number' => 'FY-'.random_int(10000, 99999),
            'name' => 'Rahim Uddin',
            'phone' => '01711000000',
            'email' => 'buyer@example.com',
            'address' => 'House 1, Road 2',
            'city' => 'Dhaka',
            'subtotal' => 1200,
            'discount' => 0,
            'shipping_fee' => 60,
            'total' => 1260,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ], $attrs));
        $order->items()->create(['product_name' => 'Winter Shawl', 'price' => 600, 'quantity' => 2, 'subtotal' => 1200]);

        return $order;
    }

    private function smtp(array $extra = []): void
    {
        foreach (array_merge(['smtp_host' => 'smtp.example.com', 'smtp_port' => '587', 'contact_email' => 'shop@example.com'], $extra) as $k => $v) {
            SiteSetting::set($k, $v);
        }
    }

    public function test_customer_and_admin_both_get_an_email(): void
    {
        Mail::fake();
        $this->smtp(['order_admin_emails' => 'owner@example.com, manager@example.com']);
        $order = $this->order();

        app(TelegramNotifier::class)->orderPlaced($order);
        $this->app->terminate();

        Mail::assertSent(OrderConfirmation::class, fn ($m) => $m->hasTo('buyer@example.com'));
        Mail::assertSent(NewOrderAdminMail::class, fn ($m) => $m->hasTo('owner@example.com') && $m->hasTo('manager@example.com') && $m->previousOrders === 0);

        $html = (new NewOrderAdminMail($order))->render();
        $this->assertStringContainsString($order->order_number, $html);
        $this->assertStringContainsString('New customer', $html);
        $this->assertStringContainsString('01711000000', $html);
    }

    public function test_admin_alert_falls_back_to_contact_email_and_marks_returning_customer(): void
    {
        Mail::fake();
        $this->smtp();
        $this->order();
        $second = $this->order(['email' => null]);

        app(TelegramNotifier::class)->orderPlaced($second);
        $this->app->terminate();

        Mail::assertNotSent(OrderConfirmation::class); // no customer email typed
        Mail::assertSent(NewOrderAdminMail::class, fn ($m) => $m->hasTo('shop@example.com') && $m->previousOrders === 1);
        $this->assertStringContainsString('Returning customer', (new NewOrderAdminMail($second))->render());
    }

    public function test_toggles_turn_emails_off_and_admin_created_orders_skip_the_alert(): void
    {
        Mail::fake();
        $this->smtp(['order_mail_customer' => '0']);
        $order = $this->order();

        app(TelegramNotifier::class)->orderPlaced($order, placedByAdmin: true);
        $this->app->terminate();

        Mail::assertNothingSent();
    }

    public function test_admin_can_save_order_email_settings(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'super_admin', 'is_admin' => true]);

        $this->actingAs($admin)->get(route('admin.smtp.edit'))
            ->assertOk()->assertSee('Order Emails')->assertSee('Admin email(s) for new-order alerts');

        $this->actingAs($admin)->put(route('admin.smtp.update'), [
            'smtp_host' => 'smtp.example.com', 'smtp_port' => '465', 'smtp_encryption' => 'ssl',
            'order_admin_emails' => 'owner@example.com, manager@example.com',
            'order_mail_customer' => '0', 'order_mail_admin' => '1',
        ])->assertRedirect(route('admin.smtp.edit'))->assertSessionHasNoErrors();

        SiteSetting::flushCache();
        $this->assertSame('0', SiteSetting::get('order_mail_customer'));
        $this->assertSame('1', SiteSetting::get('order_mail_admin'));
        $this->assertSame(['owner@example.com', 'manager@example.com'], TelegramNotifier::adminOrderEmails());

        $this->actingAs($admin)->put(route('admin.smtp.update'), ['order_admin_emails' => 'owner@example.com, not-an-email'])
            ->assertSessionHasErrors('order_admin_emails');
    }

    public function test_nothing_is_sent_without_smtp(): void
    {
        Mail::fake();
        $order = $this->order();

        app(TelegramNotifier::class)->orderPlaced($order);
        $this->app->terminate();

        Mail::assertNothingSent();
    }
}
