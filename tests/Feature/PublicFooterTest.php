<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Models\Property;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicFooterTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_sees_expanded_footer_on_public_pages(): void
    {
        $vacancy = Vacancy::factory()->published()->create();
        $property = Property::factory()->published()->create();

        foreach (['/', route('jobs.index'), route('jobs.show', $vacancy), route('housing.index'), route('housing.show', $property)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="site-footer"', false)
                ->assertSee('Job Seeker')
                ->assertSee('Employers')
                ->assertSee('Shared Residence')
                ->assertSee('About Us')
                ->assertSee('Contact')
                ->assertSee(route('register', ['role' => 'employer']), false)
                ->assertSee(route('register', ['role' => 'host']), false)
                ->assertSee(route('about'), false)
                ->assertSee(route('contact'), false);
        }
    }

    public function test_authenticated_user_does_not_see_expanded_footer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertDontSee('id="site-footer"', false)
            ->assertSee('Built for international students.');
    }

    public function test_guest_can_view_about_and_contact_pages(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('About LivWork')
            ->assertSee('id="site-footer"', false);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Talk to the LivWork team.')
            ->assertSee('Send message');
    }

    public function test_contact_form_sends_mail_to_configured_address(): void
    {
        Mail::fake();

        config(['livwork.contact.email' => 'support@livwork.test']);

        $this->post(route('contact.store'), [
            'name' => 'Alex Morgan',
            'email' => 'alex@example.com',
            'subject' => 'Question about my application',
            'message' => 'Hello, I need help with my application.',
        ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('status');

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
            return $mail->hasTo('support@livwork.test')
                && $mail->senderName === 'Alex Morgan'
                && $mail->senderEmail === 'alex@example.com'
                && $mail->subjectLine === 'Question about my application'
                && $mail->messageText === 'Hello, I need help with my application.';
        });
    }

    public function test_contact_form_requires_valid_input(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'message' => '',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_contact_form_is_rate_limited(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'Alex Morgan',
            'email' => 'alex@example.com',
            'message' => 'Hello.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contact.store'), $payload)->assertRedirect(route('contact'));
        }

        $this->post(route('contact.store'), $payload)->assertTooManyRequests();
    }

    public function test_register_preselect_mode_from_role_query(): void
    {
        $this->get(route('register', ['role' => 'employer']))
            ->assertOk()
            ->assertSee('<option value="employer" selected>', false);

        $this->get(route('register', ['role' => 'host']))
            ->assertOk()
            ->assertSee('<option value="host" selected>', false);
    }

    public function test_register_ignores_invalid_role_query(): void
    {
        $this->get(route('register', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('<option value="student" selected>', false)
            ->assertDontSee('<option value="admin" selected>', false);
    }
}
