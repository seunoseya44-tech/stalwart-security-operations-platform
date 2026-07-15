<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AppNotification;
use App\Models\BlogPost;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Guard;
use App\Models\GuardDeployment;
use App\Models\IncidentReport;
use App\Models\JobPost;
use App\Models\QuoteRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function create(string $module): View
    {
        $this->authorizeModule($module);
        $config = $this->config($module);
        abort_if($config['create'] === false, 404);

        return view('admin.form', [
            'module' => $module,
            'title' => 'Create '.$config['singular'],
            'config' => $config,
            'record' => null,
        ]);
    }

    public function store(Request $request, string $module): RedirectResponse
    {
        $this->authorizeModule($module);
        $config = $this->config($module);
        abort_if($config['create'] === false, 404);
        $data = $this->validatedData($request, $module, $config);

        /** @var Model $model */
        $model = $config['model']::create($data);
        AuditLog::record('created', $config['singular'].' created.', $model, [
            'module' => $module,
            'label' => $this->recordLabel($model, $module),
        ], $module, $request);

        return redirect()->route('admin.module', $module)->with('status', $config['singular'].' created.');
    }

    public function edit(string $module, int $record): View
    {
        $this->authorizeModule($module);
        $config = $this->config($module);

        return view('admin.form', [
            'module' => $module,
            'title' => 'Edit '.$config['singular'],
            'config' => $config,
            'record' => $config['model']::findOrFail($record),
        ]);
    }

    public function update(Request $request, string $module, int $record): RedirectResponse
    {
        $this->authorizeModule($module);
        $config = $this->config($module);
        /** @var Model $model */
        $model = $config['model']::findOrFail($record);

        $before = $model->getOriginal();
        $model->update($this->validatedData($request, $module, $config, $model));
        if ($module === 'incidents') {
            $this->notifyIncidentWorkflow($model, $before);
        }
        AuditLog::record('updated', $config['singular'].' updated.', $model, [
            'module' => $module,
            'label' => $this->recordLabel($model, $module),
            'changed' => array_keys($model->getChanges()),
            'previous_status' => $before['status'] ?? null,
            'current_status' => $model->status ?? null,
        ], $module, $request);

        return redirect()->route('admin.module', $module)->with('status', $config['singular'].' updated.');
    }

    public function destroy(string $module, int $record): RedirectResponse
    {
        $this->authorizeModule($module);
        $config = $this->config($module);
        /** @var Model $model */
        $model = $config['model']::findOrFail($record);
        $model->delete();
        AuditLog::record('archived', $config['singular'].' archived.', $model, [
            'module' => $module,
            'label' => $this->recordLabel($model, $module),
        ], $module);

        return redirect()->route('admin.module', $module)->with('status', $config['singular'].' archived.');
    }

    public function archive(string $module = 'services'): View
    {
        abort_unless(Auth::user()?->canAccessModule('archive'), 403);
        $this->authorizeModule($module);
        $config = $this->config($module);

        return view('admin.archive', [
            'module' => $module,
            'config' => $config,
            'modules' => $this->archiveModules(),
            'labelField' => $this->archiveLabelField($module),
            'records' => $config['model']::onlyTrashed()->latest('deleted_at')->paginate(15),
        ]);
    }

    public function restore(string $module, int $record): RedirectResponse
    {
        abort_unless(Auth::user()?->canAccessModule('archive'), 403);
        $this->authorizeModule($module);
        $config = $this->config($module);
        /** @var Model $model */
        $model = $config['model']::onlyTrashed()->findOrFail($record);
        $model->restore();
        AuditLog::record('restored', $config['singular'].' restored from archive.', $model, [
            'module' => $module,
            'label' => $this->recordLabel($model, $module),
        ], $module);

        return redirect()->route('admin.archive', $module)->with('status', $config['singular'].' restored.');
    }

    public function forceDelete(string $module, int $record): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
        $config = $this->config($module);
        /** @var Model $model */
        $model = $config['model']::onlyTrashed()->findOrFail($record);
        AuditLog::record('force_deleted', $config['singular'].' permanently deleted.', $model, [
            'module' => $module,
            'label' => $this->recordLabel($model, $module),
        ], $module);
        $model->forceDelete();

        return redirect()->route('admin.archive', $module)->with('status', $config['singular'].' permanently deleted.');
    }

    private function validatedData(Request $request, string $module, array $config, ?Model $record = null): array
    {
        $data = $request->validate($this->rules($module, $record));

        foreach ($config['fields'] as $name => $field) {
            if (($field['type'] ?? 'text') === 'checkbox') {
                $data[$name] = $request->boolean($name);
            }
        }

        if ($module === 'services') {
            $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
            $data['benefits'] = $this->linesToArray($data['benefits'] ?? '');
            $data['faqs'] = $this->faqLinesToArray($data['faqs'] ?? '');

            if ($request->hasFile('image_upload')) {
                $data['image'] = Storage::disk('public')->url($request->file('image_upload')->store('services', 'public'));
            }

            unset($data['image_upload']);
        }

        if ($module === 'blog') {
            $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        }

        if ($module === 'deployments') {
            $data['assigned_guard_ids'] = $this->linesToArray($data['assigned_guard_ids'] ?? '');
        }

        if ($module === 'contacts' && ($data['status'] ?? null) === 'replied') {
            $data['replied_at'] ??= now();
        }

        if ($module === 'guards') {
            if ($request->hasFile('profile_photo')) {
                $data['profile_photo_path'] = $request->file('profile_photo')->store('guards/photos', 'public');
            }

            if ($request->hasFile('documents_upload')) {
                $existing = is_array($record?->documents) ? $record->documents : [];
                $uploaded = collect($request->file('documents_upload'))
                    ->map(fn ($file) => [
                        'name' => $file->getClientOriginalName(),
                        'path' => $file->store('guards/documents', 'public'),
                    ])
                    ->all();

                $data['documents'] = array_values(array_merge($existing, $uploaded));
            }

            unset($data['profile_photo'], $data['documents_upload']);
        }

        if ($module === 'incidents' && $request->hasFile('evidence_upload')) {
            $existing = is_array($record?->evidence_paths) ? $record->evidence_paths : [];
            $uploaded = collect($request->file('evidence_upload'))
                ->map(fn ($file) => [
                    'name' => $file->getClientOriginalName(),
                    'path' => $file->store('incidents/evidence', 'public'),
                ])
                ->all();

            $data['evidence_paths'] = array_values(array_merge($existing, $uploaded));
        }

        unset($data['evidence_upload']);

        return $data;
    }

    private function rules(string $module, ?Model $record = null): array
    {
        $id = $record?->getKey();

        return match ($module) {
            'services' => [
                'service_category_id' => ['required', 'exists:service_categories,id'],
                'title' => ['required', 'string', 'max:255'],
                'slug' => ['nullable', 'string', 'max:255', Rule::unique('services', 'slug')->ignore($id)],
                'icon' => ['nullable', 'string', 'max:80'],
                'image' => ['nullable', 'url', 'max:5000'],
                'image_upload' => ['nullable', 'image', 'max:4096'],
                'short_description' => ['required', 'string', 'max:1000'],
                'full_description' => ['nullable', 'string'],
                'benefits' => ['nullable', 'string'],
                'who_needs_this' => ['nullable', 'string'],
                'faqs' => ['nullable', 'string'],
                'is_featured' => ['nullable'],
                'is_published' => ['nullable'],
            ],
            'clients' => [
                'name' => ['required', 'string', 'max:255'],
                'type' => ['required', 'string', 'max:80'],
                'contact_person' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:80'],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string'],
                'service_requested' => ['nullable', 'string', 'max:255'],
                'billing_status' => ['required', 'string', 'max:80'],
                'account_officer' => ['nullable', 'string', 'max:255'],
            ],
            'guards' => [
                'full_name' => ['required', 'string', 'max:255'],
                'profile_photo' => ['nullable', 'image', 'max:4096'],
                'guard_id_number' => ['required', 'string', 'max:80', Rule::unique('guards', 'guard_id_number')->ignore($id)],
                'phone' => ['nullable', 'string', 'max:80'],
                'email' => ['nullable', 'email', 'max:255'],
                'gender' => ['nullable', 'string', 'max:30'],
                'rank' => ['required', 'string', 'max:120'],
                'employment_status' => ['required', 'string', 'max:80'],
                'deployment_status' => ['required', 'string', 'max:80'],
                'assigned_branch' => ['nullable', 'string', 'max:255'],
                'date_employed' => ['nullable', 'date'],
                'documents_upload' => ['nullable', 'array'],
                'documents_upload.*' => ['file', 'max:8192'],
            ],
            'vehicles' => [
                'client_id' => ['nullable', 'exists:clients,id'],
                'owner_name' => ['nullable', 'string', 'max:255'],
                'vehicle_type' => ['nullable', 'string', 'max:100'],
                'plate_number' => ['required', 'string', 'max:80', Rule::unique('vehicles', 'plate_number')->ignore($id)],
                'brand_model' => ['nullable', 'string', 'max:255'],
                'colour' => ['nullable', 'string', 'max:80'],
                'tracking_device_id' => ['nullable', 'string', 'max:120'],
                'subscription_status' => ['required', 'string', 'max:80'],
                'last_known_location' => ['nullable', 'string', 'max:255'],
                'tracking_status' => ['required', 'string', 'max:80'],
                'subscription_expires_at' => ['nullable', 'date'],
            ],
            'incidents' => [
                'title' => ['required', 'string', 'max:255'],
                'type' => ['required', 'string', 'max:120'],
                'incident_at' => ['nullable', 'date'],
                'location' => ['required', 'string', 'max:255'],
                'assigned_user_id' => ['nullable', 'exists:users,id'],
                'description' => ['nullable', 'string'],
                'action_taken' => ['nullable', 'string'],
                'police_contacted' => ['nullable'],
                'status' => ['required', 'string', 'max:80'],
                'evidence_upload' => ['nullable', 'array'],
                'evidence_upload.*' => ['file', 'max:12288'],
            ],
            'blog' => [
                'title' => ['required', 'string', 'max:255'],
                'slug' => ['nullable', 'string', 'max:255', Rule::unique('blog_posts', 'slug')->ignore($id)],
                'excerpt' => ['nullable', 'string', 'max:1000'],
                'body' => ['nullable', 'string'],
                'author' => ['required', 'string', 'max:255'],
                'status' => ['required', 'string', 'max:80'],
                'published_at' => ['nullable', 'date'],
            ],
            'testimonials' => [
                'client_name' => ['required', 'string', 'max:255'],
                'client_company' => ['nullable', 'string', 'max:255'],
                'rating' => ['required', 'integer', 'min:1', 'max:5'],
                'message' => ['required', 'string'],
                'service_used' => ['nullable', 'string', 'max:255'],
                'is_published' => ['nullable'],
            ],
            'careers' => [
                'title' => ['required', 'string', 'max:255'],
                'type' => ['required', 'string', 'max:80'],
                'location' => ['required', 'string', 'max:255'],
                'requirements' => ['nullable', 'string'],
                'salary_range' => ['nullable', 'string', 'max:120'],
                'deadline' => ['nullable', 'date'],
                'is_published' => ['nullable'],
            ],
            'settings' => [
                'group' => ['required', 'string', 'max:120'],
                'key' => ['required', 'string', 'max:255', Rule::unique('site_settings', 'key')->ignore($id)],
                'value' => ['nullable', 'string'],
                'type' => ['required', 'string', 'max:80'],
            ],
            'quotes' => [
                'status' => ['required', 'string', 'max:120'],
                'assigned_to' => ['nullable', 'string', 'max:255'],
                'internal_note' => ['nullable', 'string'],
            ],
            'contacts' => [
                'status' => ['required', 'string', 'max:120'],
                'assigned_to' => ['nullable', 'string', 'max:255'],
                'internal_note' => ['nullable', 'string'],
                'replied_at' => ['nullable', 'date'],
            ],
            'deployments' => [
                'client_id' => ['nullable', 'exists:clients,id'],
                'site_location' => ['required', 'string', 'max:255'],
                'guards_required' => ['required', 'integer', 'min:1'],
                'assigned_guard_ids' => ['nullable', 'string'],
                'shift_type' => ['required', 'string', 'max:120'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'supervisor' => ['nullable', 'string', 'max:255'],
                'status' => ['required', 'string', 'max:120'],
                'special_instructions' => ['nullable', 'string'],
                'supervisor_report' => ['nullable', 'string'],
            ],
            default => abort(404),
        };
    }

    private function config(string $module): array
    {
        $categories = ServiceCategory::orderBy('name')->pluck('name', 'id')->all();
        $clients = Client::orderBy('name')->pluck('name', 'id')->all();
        $incidentAssignees = User::where('status', 'active')
            ->whereIn('role', ['super_admin', 'admin', 'staff'])
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $configs = [
            'services' => [
                'model' => Service::class,
                'singular' => 'Service',
                'create' => true,
                'fields' => [
                    'service_category_id' => ['label' => 'Category', 'type' => 'select', 'options' => $categories],
                    'title' => ['label' => 'Title'],
                    'slug' => ['label' => 'Slug', 'hint' => 'Leave blank to generate from title.'],
                    'icon' => ['label' => 'Material Icon'],
                    'image' => ['label' => 'Image URL'],
                    'image_upload' => ['label' => 'Upload Image', 'type' => 'file', 'accept' => 'image/*'],
                    'short_description' => ['label' => 'Short Description', 'type' => 'textarea'],
                    'full_description' => ['label' => 'Full Description', 'type' => 'textarea'],
                    'benefits' => ['label' => 'Benefits', 'type' => 'textarea', 'hint' => 'One benefit per line.'],
                    'who_needs_this' => ['label' => 'Who Needs This', 'type' => 'textarea'],
                    'faqs' => ['label' => 'FAQ', 'type' => 'textarea', 'hint' => 'One per line: Question | Answer'],
                    'is_featured' => ['label' => 'Featured', 'type' => 'checkbox'],
                    'is_published' => ['label' => 'Published', 'type' => 'checkbox'],
                ],
            ],
            'clients' => [
                'model' => Client::class,
                'singular' => 'Client',
                'create' => true,
                'fields' => [
                    'name' => ['label' => 'Client Name'],
                    'type' => ['label' => 'Client Type', 'type' => 'select', 'options' => ['individual' => 'Individual', 'corporate' => 'Corporate', 'estate' => 'Estate', 'school' => 'School', 'hotel' => 'Hotel', 'government' => 'Government', 'event' => 'Event']],
                    'contact_person' => ['label' => 'Contact Person'],
                    'phone' => ['label' => 'Phone'],
                    'email' => ['label' => 'Email'],
                    'address' => ['label' => 'Address', 'type' => 'textarea'],
                    'service_requested' => ['label' => 'Service Requested'],
                    'billing_status' => ['label' => 'Billing Status', 'type' => 'select', 'options' => ['unpaid' => 'Unpaid', 'part paid' => 'Part Paid', 'paid' => 'Paid', 'overdue' => 'Overdue']],
                    'account_officer' => ['label' => 'Account Officer'],
                ],
            ],
            'guards' => [
                'model' => Guard::class,
                'singular' => 'Guard',
                'create' => true,
                'fields' => [
                    'full_name' => ['label' => 'Full Name'],
                    'profile_photo' => ['label' => 'Profile Photo', 'type' => 'file', 'accept' => 'image/*'],
                    'guard_id_number' => ['label' => 'Guard ID'],
                    'phone' => ['label' => 'Phone'],
                    'email' => ['label' => 'Email'],
                    'gender' => ['label' => 'Gender', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female']],
                    'rank' => ['label' => 'Rank'],
                    'employment_status' => ['label' => 'Employment Status', 'type' => 'select', 'options' => ['active' => 'Active', 'on leave' => 'On Leave', 'suspended' => 'Suspended', 'resigned' => 'Resigned', 'terminated' => 'Terminated']],
                    'deployment_status' => ['label' => 'Deployment Status', 'type' => 'select', 'options' => ['available' => 'Available', 'deployed' => 'Deployed', 'on leave' => 'On Leave', 'suspended' => 'Suspended']],
                    'assigned_branch' => ['label' => 'Assigned Branch'],
                    'date_employed' => ['label' => 'Date Employed', 'type' => 'date'],
                    'documents_upload' => ['label' => 'Upload Documents', 'type' => 'file', 'multiple' => true],
                ],
            ],
            'vehicles' => [
                'model' => Vehicle::class,
                'singular' => 'Vehicle',
                'create' => true,
                'fields' => [
                    'client_id' => ['label' => 'Client', 'type' => 'select', 'options' => ['' => 'No client assigned'] + $clients],
                    'owner_name' => ['label' => 'Owner Name'],
                    'vehicle_type' => ['label' => 'Vehicle Type'],
                    'plate_number' => ['label' => 'Plate Number'],
                    'brand_model' => ['label' => 'Brand / Model'],
                    'colour' => ['label' => 'Colour'],
                    'tracking_device_id' => ['label' => 'Tracking Device ID'],
                    'subscription_status' => ['label' => 'Subscription Status', 'type' => 'select', 'options' => ['active' => 'Active', 'expired' => 'Expired', 'pending' => 'Pending']],
                    'last_known_location' => ['label' => 'Last Known Location'],
                    'tracking_status' => ['label' => 'Tracking Status', 'type' => 'select', 'options' => ['tracking' => 'Tracking', 'offline' => 'Offline', 'maintenance' => 'Maintenance']],
                    'subscription_expires_at' => ['label' => 'Subscription Expires', 'type' => 'date'],
                ],
            ],
            'incidents' => [
                'model' => IncidentReport::class,
                'singular' => 'Incident',
                'create' => true,
                'fields' => [
                    'title' => ['label' => 'Title'],
                    'type' => ['label' => 'Incident Type'],
                    'incident_at' => ['label' => 'Incident Date/Time', 'type' => 'datetime-local'],
                    'location' => ['label' => 'Location'],
                    'assigned_user_id' => ['label' => 'Assigned Officer', 'type' => 'select', 'options' => ['' => 'Unassigned'] + $incidentAssignees],
                    'description' => ['label' => 'Description', 'type' => 'textarea'],
                    'action_taken' => ['label' => 'Action Taken', 'type' => 'textarea'],
                    'police_contacted' => ['label' => 'Police Contacted', 'type' => 'checkbox'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['new' => 'New', 'active' => 'Active', 'investigating' => 'Investigating', 'resolved' => 'Resolved', 'closed' => 'Closed']],
                    'evidence_upload' => ['label' => 'Evidence Files', 'type' => 'file', 'multiple' => true],
                ],
            ],
            'blog' => [
                'model' => BlogPost::class,
                'singular' => 'Blog Post',
                'create' => true,
                'fields' => [
                    'title' => ['label' => 'Title'],
                    'slug' => ['label' => 'Slug', 'hint' => 'Leave blank to generate from title.'],
                    'excerpt' => ['label' => 'Excerpt', 'type' => 'textarea'],
                    'body' => ['label' => 'Body', 'type' => 'textarea'],
                    'author' => ['label' => 'Author'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published']],
                    'published_at' => ['label' => 'Published At', 'type' => 'datetime-local'],
                ],
            ],
            'testimonials' => [
                'model' => Testimonial::class,
                'singular' => 'Testimonial',
                'create' => true,
                'fields' => [
                    'client_name' => ['label' => 'Client Name'],
                    'client_company' => ['label' => 'Client Company'],
                    'rating' => ['label' => 'Rating', 'type' => 'number'],
                    'message' => ['label' => 'Message', 'type' => 'textarea'],
                    'service_used' => ['label' => 'Service Used'],
                    'is_published' => ['label' => 'Published', 'type' => 'checkbox'],
                ],
            ],
            'careers' => [
                'model' => JobPost::class,
                'singular' => 'Job Post',
                'create' => true,
                'fields' => [
                    'title' => ['label' => 'Job Title'],
                    'type' => ['label' => 'Job Type'],
                    'location' => ['label' => 'Location'],
                    'requirements' => ['label' => 'Requirements', 'type' => 'textarea'],
                    'salary_range' => ['label' => 'Salary Range'],
                    'deadline' => ['label' => 'Deadline', 'type' => 'date'],
                    'is_published' => ['label' => 'Published', 'type' => 'checkbox'],
                ],
            ],
            'settings' => [
                'model' => SiteSetting::class,
                'singular' => 'Setting',
                'create' => true,
                'fields' => [
                    'group' => ['label' => 'Group'],
                    'key' => ['label' => 'Key'],
                    'value' => ['label' => 'Value', 'type' => 'textarea'],
                    'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['text' => 'Text', 'textarea' => 'Textarea', 'image' => 'Image', 'color' => 'Color']],
                ],
            ],
            'quotes' => [
                'model' => QuoteRequest::class,
                'singular' => 'Quote Request',
                'create' => false,
                'fields' => [
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['new' => 'New', 'contacted' => 'Contacted', 'assessment scheduled' => 'Assessment Scheduled', 'quotation sent' => 'Quotation Sent', 'converted to client' => 'Converted to Client', 'closed' => 'Closed', 'rejected' => 'Rejected']],
                    'assigned_to' => ['label' => 'Assigned To'],
                    'internal_note' => ['label' => 'Internal Note', 'type' => 'textarea'],
                ],
                'readonly' => ['full_name', 'company_name', 'phone', 'email', 'location', 'service_needed', 'message'],
            ],
            'contacts' => [
                'model' => ContactMessage::class,
                'singular' => 'Contact Message',
                'create' => false,
                'fields' => [
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived']],
                    'assigned_to' => ['label' => 'Assigned To'],
                    'internal_note' => ['label' => 'Internal Note', 'type' => 'textarea'],
                    'replied_at' => ['label' => 'Replied At', 'type' => 'datetime-local'],
                ],
                'readonly' => ['name', 'email', 'phone', 'subject', 'message'],
            ],
            'deployments' => [
                'model' => GuardDeployment::class,
                'singular' => 'Deployment',
                'create' => true,
                'fields' => [
                    'client_id' => ['label' => 'Client', 'type' => 'select', 'options' => ['' => 'No client assigned'] + $clients],
                    'site_location' => ['label' => 'Site / Location'],
                    'guards_required' => ['label' => 'Guards Required', 'type' => 'number'],
                    'assigned_guard_ids' => ['label' => 'Assigned Guard IDs', 'type' => 'textarea', 'hint' => 'One guard ID per line, for example SG-1024.'],
                    'shift_type' => ['label' => 'Shift Type', 'type' => 'select', 'options' => ['morning' => 'Morning', 'night' => 'Night', '24-hour' => '24-hour', 'rotational' => 'Rotational', 'custom' => 'Custom']],
                    'start_date' => ['label' => 'Start Date', 'type' => 'date'],
                    'end_date' => ['label' => 'End Date', 'type' => 'date'],
                    'supervisor' => ['label' => 'Supervisor'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'reassigned' => 'Reassigned']],
                    'special_instructions' => ['label' => 'Special Instructions', 'type' => 'textarea'],
                    'supervisor_report' => ['label' => 'Supervisor Report', 'type' => 'textarea'],
                ],
            ],
        ];

        abort_unless(isset($configs[$module]), 404);

        return $configs[$module];
    }

    private function linesToArray(string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    private function faqLinesToArray(string $value): array
    {
        return collect($this->linesToArray($value))
            ->map(function ($line) {
                [$question, $answer] = array_pad(explode('|', $line, 2), 2, '');

                return ['question' => trim($question), 'answer' => trim($answer)];
            })
            ->filter(fn ($faq) => $faq['question'] !== '')
            ->values()
            ->all();
    }

    private function archiveModules(): array
    {
        return collect([
            'services' => 'Services',
            'quotes' => 'Quotes',
            'contacts' => 'Enquiries',
            'guards' => 'Guards',
            'deployments' => 'Deployments',
            'clients' => 'Clients',
            'vehicles' => 'Vehicles',
            'incidents' => 'Incidents',
            'blog' => 'Blog',
            'testimonials' => 'Testimonials',
            'careers' => 'Careers',
            'settings' => 'Settings',
        ])->filter(fn ($label, $module) => Auth::user()?->canAccessModule($module))->all();
    }

    private function archiveLabelField(string $module): string
    {
        return match ($module) {
            'quotes' => 'full_name',
            'contacts', 'clients' => 'name',
            'settings' => 'key',
            'guards' => 'full_name',
            'vehicles' => 'plate_number',
            'testimonials' => 'client_company',
            default => 'title',
        };
    }

    private function authorizeModule(string $module): void
    {
        abort_unless(Auth::user()?->canAccessModule($module), 403);
    }

    private function recordLabel(Model $model, string $module): string
    {
        return (string) data_get($model, $this->archiveLabelField($module), 'Record #'.$model->getKey());
    }

    private function notifyIncidentWorkflow(IncidentReport $incident, array $before): void
    {
        $statusChanged = ($before['status'] ?? null) !== $incident->status;
        $assigneeChanged = (int) ($before['assigned_user_id'] ?? 0) !== (int) ($incident->assigned_user_id ?? 0);

        if ($assigneeChanged && $incident->assignedUser) {
            AppNotification::notify(
                $incident->assignedUser,
                'Incident assigned',
                "You have been assigned to {$incident->title} at {$incident->location}.",
                route('admin.resources.edit', ['incidents', $incident->id]),
                'warning',
                ['incident_id' => $incident->id, 'status' => $incident->status]
            );
        }

        if ($statusChanged) {
            $recipients = User::whereIn('role', ['super_admin', 'admin'])
                ->where('status', 'active')
                ->get();

            if ($incident->assignedUser) {
                $recipients->push($incident->assignedUser);
            }

            $recipients->unique('id')->each(fn (User $user) => AppNotification::notify(
                $user,
                'Incident status updated',
                "{$incident->title} moved from ".str($before['status'] ?? 'unknown')->headline()." to ".str($incident->status)->headline().'.',
                $user->isAdmin() ? route('admin.resources.edit', ['incidents', $incident->id]) : route('notifications.index'),
                'info',
                ['incident_id' => $incident->id, 'previous_status' => $before['status'] ?? null, 'current_status' => $incident->status]
            ));
        }
    }
}
