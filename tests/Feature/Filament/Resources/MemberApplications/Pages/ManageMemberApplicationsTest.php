<?php

namespace Tests\Feature\Filament\Resources\MemberApplications\Pages;

use App\Enums\ApplicationStatus;
use App\Filament\Resources\MemberApplications\Pages\ManageMemberApplications;
use App\Models\MemberApplication;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ManageMemberApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_an_application_creates_a_hidden_profile_and_a_login(): void
    {
        $application = MemberApplication::factory()->create(['name' => 'Raka Wibisono', 'city' => 'Denpasar']);
        $this->actingAs(User::factory()->admin()->create());
        $this->freezeTime();

        Livewire::test(ManageMemberApplications::class)
            ->callAction(TestAction::make('accept')->table($application), data: [
                'email' => 'raka@example.com',
                'password' => 'first-password',
            ])
            ->assertHasNoActionErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Accepted, $application->status);
        $this->assertSame(now()->toDateTimeString(), $application->reviewed_at?->toDateTimeString());
        $this->assertSame('Raka Wibisono', $application->designer->name);
        $this->assertSame('Denpasar', $application->designer->location);
        $this->assertFalse($application->designer->is_published);

        $member = $application->designer->user;
        $this->assertSame('raka@example.com', $member->email);
        $this->assertTrue($member->isDesigner());
        $this->assertTrue(Hash::check('first-password', $member->password));
    }

    public function test_approving_needs_a_login_email_that_is_not_taken(): void
    {
        $application = MemberApplication::factory()->create(['email' => 'taken@example.com']);
        User::factory()->designer()->create(['email' => 'taken@example.com']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageMemberApplications::class)
            ->callAction(TestAction::make('accept')->table($application))
            ->assertHasActionErrors(['email' => 'unique']);

        $this->assertSame(ApplicationStatus::Pending, $application->fresh()->status);
    }

    public function test_an_approved_application_cannot_be_approved_or_declined_again(): void
    {
        $application = MemberApplication::factory()->create();
        $application->approve('member@example.com', 'first-password');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageMemberApplications::class)
            ->assertActionHidden(TestAction::make('accept')->table($application))
            ->assertActionHidden(TestAction::make('decline')->table($application));
    }

    public function test_admin_declines_an_application(): void
    {
        $application = MemberApplication::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageMemberApplications::class)
            ->callAction(TestAction::make('decline')->table($application));

        $this->assertSame(ApplicationStatus::Declined, $application->fresh()->status);
    }

    public function test_filters_applications_by_status(): void
    {
        $pending = MemberApplication::factory()->create();
        $accepted = MemberApplication::factory()->accepted()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageMemberApplications::class)
            ->filterTable('status', ApplicationStatus::Pending->value)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$accepted]);
    }

    public function test_designer_gets_403(): void
    {
        $this->actingAs(User::factory()->designer()->create());

        $response = $this->get(route('filament.admin.resources.member-applications.index'));

        $response->assertForbidden();
    }
}
