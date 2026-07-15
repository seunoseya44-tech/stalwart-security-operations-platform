<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Client;
use App\Models\AuditLog;
use App\Models\AppNotification;
use App\Models\DeploymentUpdate;
use App\Models\GuardDeployment;
use App\Models\Guard;
use App\Models\IncidentReport;
use App\Models\QuoteRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_service_and_admin_module_pages_render(): void
    {
        $this->seed();

        $this->get('/services')->assertOk()->assertSee('Services management preview');
        $this->get('/services/professional-security-guards')->assertOk()->assertSee('Professional Security Guards');
        $user = User::first();

        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($user)->get('/admin/guards')->assertOk()->assertSee('Guard Management');
        $this->actingAs($user)->get('/admin/vehicles')->assertOk()->assertSee('Vehicle Tracking Records');
    }

    public function test_quote_and_contact_forms_persist_records(): void
    {
        $this->seed();

        $this->post('/quote', [
            'full_name' => 'Test Client',
            'company_name' => 'Secure Homes Ltd',
            'phone' => '+2348000000000',
            'email' => 'client@example.com',
            'location' => 'Abuja',
            'service_needed' => 'Professional Security Guards',
            'property_type' => 'Estate',
            'number_of_guards' => 4,
            'message' => 'Need coverage next week.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->post('/contact', [
            'name' => 'Support Client',
            'phone' => '+2348111111111',
            'email' => 'support@example.com',
            'subject' => 'Vehicle alert',
            'message' => 'Please review our tracking alert.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas(QuoteRequest::class, ['email' => 'client@example.com']);
        $this->assertDatabaseHas(ContactMessage::class, ['email' => 'support@example.com']);
    }

    public function test_seeded_admin_can_login(): void
    {
        $this->seed();

        $this->post('/login', [
            'email' => 'admin@stalwartsecurity.ng',
            'password' => 'password',
            'portal' => 'admin',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin');
    }

    public function test_admin_dashboard_shows_operational_analytics(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Action Queue')
            ->assertSee('Status Breakdown')
            ->assertSee('Open quote pipeline')
            ->assertSee('Active deployments')
            ->assertSee('Recent shift updates')
            ->assertDontSee('Recent audit activity');
    }

    public function test_seeded_super_admin_and_staff_have_their_own_portals(): void
    {
        $this->seed();

        $this->post('/login', [
            'email' => 'superadmin@stalwartsecurity.ng',
            'password' => 'password',
            'portal' => 'super_admin',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin');

        auth()->logout();

        $this->post('/login', [
            'email' => 'staff@stalwartsecurity.ng',
            'password' => 'password',
            'portal' => 'staff',
        ])->assertSessionHasNoErrors()->assertRedirect('/staff');

        $this->get('/staff')->assertOk()->assertSee('Staff Dashboard');
    }

    public function test_staff_cannot_enter_admin_portal(): void
    {
        $this->seed();

        $this->post('/login', [
            'email' => 'staff@stalwartsecurity.ng',
            'password' => 'password',
            'portal' => 'admin',
        ])->assertSessionHasErrors('portal');
    }

    public function test_super_admin_can_manage_users_but_admin_cannot(): void
    {
        $this->seed();

        $superAdmin = User::where('role', 'super_admin')->first();
        $admin = User::where('role', 'admin')->first();

        $this->actingAs($admin)->get('/admin/users')->assertForbidden();

        $this->actingAs($superAdmin)->get('/admin/users')->assertOk()->assertSee('Users & Roles');

        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Control Room Officer',
            'email' => 'control@example.com',
            'password' => 'password123',
            'role' => 'staff',
            'guard_id_number' => 'SG-1048',
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas(User::class, [
            'email' => 'control@example.com',
            'role' => 'staff',
            'guard_id_number' => 'SG-1048',
            'status' => 'active',
        ]);
    }

    public function test_admin_module_permissions_limit_visible_and_accessible_sections(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $admin->update(['permissions' => ['services', 'quotes']]);

        $this->actingAs($admin)->get('/admin/services')
            ->assertOk()
            ->assertSee('Services Management')
            ->assertSee('Quotes')
            ->assertDontSee('Vehicle Tracking Records');

        $this->actingAs($admin)->get('/admin/vehicles')->assertForbidden();
        $this->actingAs($admin)->get('/admin/archive/services')->assertForbidden();
    }

    public function test_super_admin_can_view_audit_logs_but_admin_cannot(): void
    {
        $this->seed();

        $superAdmin = User::where('role', 'super_admin')->first();
        $admin = User::where('role', 'admin')->first();

        AuditLog::create([
            'user_id' => $superAdmin->id,
            'actor_name' => $superAdmin->name,
            'actor_role' => $superAdmin->role,
            'action' => 'created',
            'module' => 'services',
            'description' => 'Service created.',
        ]);

        $this->actingAs($admin)->get('/admin/audit-logs')->assertForbidden();

        $this->actingAs($superAdmin)->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertSee('Service created.');
    }

    public function test_admin_can_create_service_and_update_quote_status(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $category = ServiceCategory::first();
        $quote = QuoteRequest::first();

        $this->actingAs($admin)->get('/admin/services/create')->assertOk()->assertSee('Create Service');

        $this->actingAs($admin)->post('/admin/services', [
            'service_category_id' => $category->id,
            'title' => 'Control Room Monitoring',
            'slug' => '',
            'icon' => 'monitoring',
            'image' => 'https://example.com/control-room.jpg',
            'short_description' => 'Dedicated monitoring desk for CCTV and incident escalation.',
            'full_description' => 'Dedicated monitoring desk for CCTV and incident escalation.',
            'benefits' => "Live escalation\nDaily reports",
            'who_needs_this' => 'Estates and corporate sites.',
            'faqs' => 'Is it 24/7? | Yes, coverage can be configured around the clock.',
            'is_featured' => '1',
            'is_published' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/services');

        $this->assertDatabaseHas(Service::class, [
            'slug' => 'control-room-monitoring',
            'is_featured' => true,
            'is_published' => true,
        ]);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'created',
            'module' => 'services',
            'description' => 'Service created.',
        ]);

        $this->actingAs($admin)->patch("/admin/quotes/{$quote->id}", [
            'status' => 'quotation sent',
            'assigned_to' => 'Operations Admin',
            'internal_note' => 'Prepared quotation for management review.',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/quotes');

        $this->assertDatabaseHas(QuoteRequest::class, [
            'id' => $quote->id,
            'status' => 'quotation sent',
        ]);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'updated',
            'module' => 'quotes',
            'description' => 'Quote Request updated.',
        ]);
    }

    public function test_staff_cannot_open_admin_resource_forms(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();

        $this->actingAs($staff)->get('/admin/services/create')->assertForbidden();
    }

    public function test_staff_dashboard_only_shows_assigned_guard_work(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $otherGuard = Guard::where('guard_id_number', 'SG-1048')->first();
        $client = Client::first();

        GuardDeployment::create([
            'client_id' => $client->id,
            'site_location' => 'Unassigned Corporate Tower',
            'guards_required' => 2,
            'assigned_guard_ids' => ['SG-1048'],
            'shift_type' => 'morning',
            'status' => 'active',
        ]);

        IncidentReport::create([
            'title' => 'Unassigned loading bay issue',
            'type' => 'Access violation',
            'location' => 'Unassigned Corporate Tower',
            'guard_id' => $otherGuard->id,
            'status' => 'active',
        ]);

        $this->actingAs($staff)->get('/staff')
            ->assertOk()
            ->assertSee('Northgate Estate - Main Gate')
            ->assertSee('Zone 4 perimeter breach')
            ->assertDontSee('Unassigned Corporate Tower')
            ->assertDontSee('Unassigned loading bay issue')
            ->assertSee('Linked guard: SG-1024');
    }

    public function test_staff_can_submit_incident_report_for_linked_guard(): void
    {
        Storage::fake('public');
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $guard = Guard::where('guard_id_number', 'SG-1024')->first();
        $client = Client::where('name', 'Northgate Estate')->first();

        $this->actingAs($staff)->from('/staff')->post('/staff/incidents', [
            'title' => 'Visitor gate confrontation',
            'type' => 'Access violation',
            'incident_at' => now()->format('Y-m-d\TH:i'),
            'location' => 'Northgate Estate - Main Gate',
            'client_id' => $client->id,
            'description' => 'Visitor refused to provide valid identification at the main gate.',
            'action_taken' => 'Entry denied and supervisor informed.',
            'police_contacted' => '1',
            'evidence_upload' => [UploadedFile::fake()->create('visitor-note.txt', 4, 'text/plain')],
        ])->assertSessionHasNoErrors()->assertRedirect('/staff');

        $incident = IncidentReport::where('title', 'Visitor gate confrontation')->firstOrFail();

        $this->assertSame($guard->id, $incident->guard_id);
        $this->assertSame($client->id, $incident->client_id);
        $this->assertTrue($incident->police_contacted);
        $this->assertStringContainsString('Reported by Field Staff from staff portal.', $incident->action_taken);
        Storage::disk('public')->assertExists($incident->evidence_paths[0]['path']);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'submitted',
            'module' => 'incidents',
            'description' => 'Staff incident report submitted.',
        ]);

        $this->assertDatabaseHas(AppNotification::class, [
            'title' => 'New staff incident report',
            'type' => 'warning',
        ]);
    }

    public function test_incident_assignment_and_status_change_notify_assignee(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $staff = User::where('role', 'staff')->first();
        $incident = IncidentReport::first();

        $this->actingAs($admin)->patch("/admin/incidents/{$incident->id}", [
            'title' => $incident->title,
            'type' => $incident->type,
            'incident_at' => optional($incident->incident_at)->format('Y-m-d\TH:i'),
            'location' => $incident->location,
            'assigned_user_id' => $staff->id,
            'description' => $incident->description,
            'action_taken' => $incident->action_taken,
            'status' => 'investigating',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/incidents');

        $incident->refresh();

        $this->assertSame($staff->id, $incident->assigned_user_id);
        $this->assertSame('investigating', $incident->status);
        $this->assertDatabaseHas(AppNotification::class, [
            'user_id' => $staff->id,
            'title' => 'Incident assigned',
            'type' => 'warning',
        ]);
        $this->assertDatabaseHas(AppNotification::class, [
            'user_id' => $staff->id,
            'title' => 'Incident status updated',
            'type' => 'info',
        ]);
    }

    public function test_user_can_view_and_mark_notification_read(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $notification = AppNotification::create([
            'user_id' => $staff->id,
            'type' => 'info',
            'title' => 'Shift reminder',
            'message' => 'Check your deployment instructions.',
        ]);

        $this->actingAs($staff)->get('/notifications')
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('Shift reminder');

        $this->actingAs($staff)->patch("/notifications/{$notification->id}/read")
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_staff_cannot_submit_incident_for_unassigned_client(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $unassignedClient = Client::where('name', 'Okafor Logistics')->first();

        $this->actingAs($staff)->post('/staff/incidents', [
            'title' => 'Unassigned client incident',
            'type' => 'Other',
            'location' => 'Okafor Logistics Yard',
            'client_id' => $unassignedClient->id,
            'description' => 'This should not be accepted for this staff assignment.',
        ])->assertForbidden();

        $this->assertDatabaseMissing(IncidentReport::class, [
            'title' => 'Unassigned client incident',
        ]);
    }

    public function test_staff_can_record_shift_update_for_assigned_deployment(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $guard = Guard::where('guard_id_number', 'SG-1024')->first();
        $deployment = GuardDeployment::where('site_location', 'Northgate Estate - Main Gate')->first();

        $this->actingAs($staff)->from('/staff')->post("/staff/deployments/{$deployment->id}/updates", [
            'type' => 'check_in',
            'reported_at' => now()->format('Y-m-d\TH:i'),
            'location_note' => 'Main Gate Post',
            'remarks' => 'Shift started. Visitor log and radio checked.',
        ])->assertSessionHasNoErrors()->assertRedirect('/staff');

        $this->assertDatabaseHas(DeploymentUpdate::class, [
            'guard_deployment_id' => $deployment->id,
            'guard_id' => $guard->id,
            'user_id' => $staff->id,
            'type' => 'check_in',
            'location_note' => 'Main Gate Post',
        ]);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'shift_update',
            'module' => 'deployments',
            'description' => 'Staff deployment update recorded.',
        ]);

        $this->actingAs($staff)->get('/staff')
            ->assertOk()
            ->assertSee('Recent Shift Updates')
            ->assertSee('Main Gate Post');
    }

    public function test_staff_cannot_record_shift_update_for_unassigned_deployment(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        $client = Client::first();

        $deployment = GuardDeployment::create([
            'client_id' => $client->id,
            'site_location' => 'Restricted Remote Site',
            'guards_required' => 1,
            'assigned_guard_ids' => ['SG-1048'],
            'shift_type' => 'night',
            'status' => 'active',
        ]);

        $this->actingAs($staff)->post("/staff/deployments/{$deployment->id}/updates", [
            'type' => 'check_in',
            'location_note' => 'Remote Gate',
        ])->assertForbidden();

        $this->assertDatabaseMissing(DeploymentUpdate::class, [
            'guard_deployment_id' => $deployment->id,
            'location_note' => 'Remote Gate',
        ]);
    }

    public function test_admin_can_create_deployment_and_update_contact_follow_up(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $client = Client::first();
        $contact = ContactMessage::first();

        $this->actingAs($admin)->get('/admin/deployments/create')->assertOk()->assertSee('Create Deployment');

        $this->actingAs($admin)->post('/admin/deployments', [
            'client_id' => $client->id,
            'site_location' => 'Northgate Estate - Service Gate',
            'guards_required' => 4,
            'assigned_guard_ids' => "SG-1024\nSG-1048",
            'shift_type' => 'night',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'supervisor' => 'Musa Danjuma',
            'status' => 'active',
            'special_instructions' => 'Log all visitor movements.',
            'supervisor_report' => 'Initial deployment ready.',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/deployments');

        $this->assertDatabaseHas(GuardDeployment::class, [
            'site_location' => 'Northgate Estate - Service Gate',
            'guards_required' => 4,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->patch("/admin/contacts/{$contact->id}", [
            'status' => 'replied',
            'assigned_to' => 'Support Desk',
            'internal_note' => 'Maintenance enquiry acknowledged.',
            'replied_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/contacts');

        $this->assertDatabaseHas(ContactMessage::class, [
            'id' => $contact->id,
            'status' => 'replied',
            'assigned_to' => 'Support Desk',
        ]);
    }

    public function test_admin_can_convert_quote_to_client(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $quote = QuoteRequest::first();

        $this->actingAs($admin)->post("/admin/quotes/{$quote->id}/convert")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/clients');

        $quote->refresh();

        $this->assertSame('converted to client', $quote->status);
        $this->assertNotNull($quote->converted_client_id);
        $this->assertDatabaseHas(Client::class, ['id' => $quote->converted_client_id]);
    }

    public function test_admin_can_upload_service_guard_and_incident_files(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $category = ServiceCategory::first();
        $guard = Guard::first();
        $incident = IncidentReport::first();

        $this->actingAs($admin)->post('/admin/services', [
            'service_category_id' => $category->id,
            'title' => 'Mobile CCTV Tower',
            'slug' => '',
            'icon' => 'videocam',
            'image' => '',
            'image_upload' => UploadedFile::fake()->image('tower.jpg'),
            'short_description' => 'Temporary surveillance tower for sites and events.',
            'full_description' => 'Temporary surveillance tower for sites and events.',
            'benefits' => 'Rapid deployment',
            'who_needs_this' => 'Construction and event sites.',
            'faqs' => '',
            'is_featured' => '1',
            'is_published' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/services');

        $service = Service::where('slug', 'mobile-cctv-tower')->firstOrFail();
        $this->assertStringContainsString('/storage/services/', $service->image);
        Storage::disk('public')->assertExists('services/'.basename($service->image));

        $this->actingAs($admin)->patch("/admin/guards/{$guard->id}", [
            'full_name' => $guard->full_name,
            'profile_photo' => UploadedFile::fake()->image('guard.jpg'),
            'guard_id_number' => $guard->guard_id_number,
            'phone' => $guard->phone,
            'email' => $guard->email,
            'gender' => $guard->gender ?: 'male',
            'rank' => $guard->rank,
            'employment_status' => $guard->employment_status,
            'deployment_status' => $guard->deployment_status,
            'assigned_branch' => $guard->assigned_branch,
            'date_employed' => optional($guard->date_employed)->format('Y-m-d'),
            'documents_upload' => [UploadedFile::fake()->create('training.pdf', 128, 'application/pdf')],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/guards');

        $guard->refresh();
        $this->assertNotNull($guard->profile_photo_path);
        $this->assertCount(4, $guard->documents);
        Storage::disk('public')->assertExists($guard->profile_photo_path);
        Storage::disk('public')->assertExists($guard->documents[3]['path']);

        $this->actingAs($admin)->patch("/admin/incidents/{$incident->id}", [
            'title' => $incident->title,
            'type' => $incident->type,
            'incident_at' => optional($incident->incident_at)->format('Y-m-d\TH:i'),
            'location' => $incident->location,
            'description' => $incident->description,
            'action_taken' => $incident->action_taken,
            'status' => $incident->status,
            'evidence_upload' => [UploadedFile::fake()->create('evidence.txt', 4, 'text/plain')],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/incidents');

        $incident->refresh();
        $this->assertCount(1, $incident->evidence_paths);
        Storage::disk('public')->assertExists($incident->evidence_paths[0]['path']);
    }

    public function test_admin_can_archive_records_with_soft_deletes(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $service = Service::first();
        $quote = QuoteRequest::first();

        $this->actingAs($admin)->delete("/admin/services/{$service->id}")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/services');

        $this->assertSoftDeleted('services', ['id' => $service->id]);
        $this->assertNull(Service::find($service->id));
        $this->assertNotNull(Service::withTrashed()->find($service->id));

        $this->actingAs($admin)->delete("/admin/quotes/{$quote->id}")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/quotes');

        $this->assertSoftDeleted('quote_requests', ['id' => $quote->id]);
    }

    public function test_admin_can_view_and_restore_archived_records(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $service = Service::first();
        $service->delete();

        $this->actingAs($admin)->get('/admin/archive/services')
            ->assertOk()
            ->assertSee('Archived Records')
            ->assertSee($service->title);

        $this->actingAs($admin)->patch("/admin/archive/services/{$service->id}/restore")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/archive/services');

        $this->assertNotSoftDeleted('services', ['id' => $service->id]);
        $this->assertNotNull(Service::find($service->id));
    }

    public function test_only_super_admin_can_permanently_delete_archived_records(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $superAdmin = User::where('role', 'super_admin')->first();
        $service = Service::first();
        $service->delete();

        $this->actingAs($admin)->delete("/admin/archive/services/{$service->id}/force")
            ->assertForbidden();

        $this->assertNotNull(Service::withTrashed()->find($service->id));

        $this->actingAs($superAdmin)->delete("/admin/archive/services/{$service->id}/force")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/archive/services');

        $this->assertNull(Service::withTrashed()->find($service->id));
    }
}
