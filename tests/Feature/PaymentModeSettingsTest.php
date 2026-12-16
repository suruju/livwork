<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\FonepayPaymentSettings;
use App\Services\Payments\PaymentSettings;
use App\Services\Payments\PayPalGateway;
use App\Services\Payments\PayPalPaymentSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PaymentModeSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_save_paypal_payment_settings_with_encrypted_secret(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.payment-mode.paypal.edit'))
            ->put(route('admin.payment-mode.paypal.update'), [
                'enabled' => '1',
                'client_id' => 'paypal-client-id',
                'client_secret' => 'paypal-secret-value',
                'base_url' => 'https://api-m.paypal.com',
                'webhook_id' => 'paypal-webhook-id',
                'mode' => 'live',
            ])
            ->assertRedirect(route('admin.payment-mode.paypal.edit'))
            ->assertSessionHas('status', 'PayPal payment settings updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'services.paypal_payment.client_id',
            'value' => 'paypal-client-id',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'services.paypal_payment.base_url',
            'value' => 'https://api-m.paypal.com',
        ]);

        $storedSecret = PlatformSetting::valueFor('services.paypal_payment.client_secret');
        $this->assertNotNull($storedSecret);
        $this->assertStringNotContainsString('paypal-secret-value', (string) $storedSecret);
        $this->assertSame('paypal-secret-value', app(PayPalPaymentSettings::class)->clientSecret());
        $this->assertSame('live', app(PaymentSettings::class)->mode());
        $this->assertFalse(app(PaymentSettings::class)->allowDemo());

        $this->actingAs($admin)
            ->get(route('admin.payment-mode.paypal.edit'))
            ->assertOk()
            ->assertSee('Configured')
            ->assertSee('Live');
    }

    public function test_admin_can_save_fonepay_payment_settings_with_encrypted_secret(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.payment-mode.fonepay.edit'))
            ->put(route('admin.payment-mode.fonepay.update'), [
                'enabled' => '1',
                'merchant_id' => 'fonepay-merchant-id',
                'secret_key' => 'fonepay-secret-value',
                'gateway_url' => 'https://example.com/gateway',
                'inquiry_url' => 'https://example.com/inquiry',
                'mode' => 'sandbox',
                'allow_demo' => '1',
            ])
            ->assertRedirect(route('admin.payment-mode.fonepay.edit'))
            ->assertSessionHas('status', 'Fonepay payment settings updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'services.fonepay_payment.merchant_id',
            'value' => 'fonepay-merchant-id',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'services.fonepay_payment.inquiry_url',
            'value' => 'https://example.com/inquiry',
        ]);

        $storedSecret = PlatformSetting::valueFor('services.fonepay_payment.secret_key');
        $this->assertNotNull($storedSecret);
        $this->assertStringNotContainsString('fonepay-secret-value', (string) $storedSecret);
        $this->assertSame('fonepay-secret-value', app(FonepayPaymentSettings::class)->secretKey());
        $this->assertSame('sandbox', app(PaymentSettings::class)->mode());
        $this->assertTrue(app(PaymentSettings::class)->allowDemo());

        $this->actingAs($admin)
            ->get(route('admin.payment-mode.fonepay.edit'))
            ->assertOk()
            ->assertSee('Configured')
            ->assertSee('Sandbox');
    }

    public function test_paypal_cannot_be_enabled_without_credentials(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => null,
            'livwork.appointment.gateways.paypal.client_secret' => null,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payment-mode.paypal.update'), [
                'enabled' => '1',
                'base_url' => 'https://api-m.sandbox.paypal.com',
                'mode' => 'sandbox',
            ])
            ->assertSessionHasErrors('client_id');
    }

    public function test_fonepay_cannot_be_enabled_without_inquiry_url(): void
    {
        config(['livwork.appointment.gateways.fonepay.inquiry_url' => null]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payment-mode.fonepay.update'), [
                'enabled' => '1',
                'merchant_id' => 'fonepay-merchant-id',
                'secret_key' => 'fonepay-secret-value',
                'gateway_url' => 'https://example.com/gateway',
                'mode' => 'sandbox',
            ])
            ->assertSessionHasErrors('inquiry_url');
    }

    public function test_non_admin_cannot_manage_payment_mode_settings(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.payment-mode.paypal.edit'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.payment-mode.fonepay.edit'))
            ->assertForbidden();

        $this->actingAs($student)
            ->put(route('admin.payment-mode.paypal.update'), [])
            ->assertForbidden();

        $this->actingAs($student)
            ->put(route('admin.payment-mode.fonepay.update'), [])
            ->assertForbidden();
    }

    public function test_gateways_use_saved_admin_settings_at_runtime(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'env-paypal-client-id',
            'livwork.appointment.gateways.paypal.client_secret' => 'env-paypal-secret',
            'livwork.appointment.gateways.fonepay.merchant_id' => 'env-fonepay-merchant-id',
            'livwork.appointment.gateways.fonepay.secret_key' => 'env-fonepay-secret',
        ]);

        $this->assertTrue(app(PayPalGateway::class)->isConfigured());
        $this->assertTrue(app(FonepayGateway::class)->isConfigured());

        app(PayPalPaymentSettings::class)->update(false, null, null, null, null, true);
        app(FonepayPaymentSettings::class)->update(false, null, null, null, null, true);

        $this->assertFalse(app(PayPalGateway::class)->isConfigured());
        $this->assertFalse(app(FonepayGateway::class)->isConfigured());
    }
}
