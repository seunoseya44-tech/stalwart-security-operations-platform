<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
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
use App\Models\VehicleAlert;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        collect([
            ['Super Admin', 'superadmin@stalwartsecurity.ng', 'super_admin', null, ['*']],
            ['Operations Admin', 'admin@stalwartsecurity.ng', 'admin', null, User::ADMIN_MODULES],
            ['Field Staff', 'staff@stalwartsecurity.ng', 'staff', 'SG-1024', []],
        ])->each(fn ($user) => User::updateOrCreate([
            'email' => $user[1],
        ], [
            'name' => $user[0],
            'password' => Hash::make('password'),
            'role' => $user[2],
            'guard_id_number' => $user[3],
            'status' => 'active',
            'permissions' => $user[4],
        ]));

        collect([
            ['general', 'website_name', 'Stalwart Security Nigeria'],
            ['general', 'tagline', 'Reliable security solutions for homes, businesses and organisations'],
            ['general', 'phone', '+234 800 STALWART'],
            ['general', 'email', 'info@stalwartsecurity.ng'],
            ['general', 'address', 'Plot 12, Central Business District, Abuja'],
            ['general', 'working_hours', '24/7 emergency response'],
            ['general', 'emergency_contact', '+234 800 911 0000'],
            ['seo', 'default_meta_title', 'Stalwart Security Nigeria'],
            ['theme', 'primary_colour', '#000a1e'],
            ['theme', 'cta_colour', '#ffe16d'],
        ])->each(fn ($setting) => SiteSetting::updateOrCreate([
            'key' => $setting[1],
        ], [
            'group' => $setting[0],
            'value' => $setting[2],
        ]));

        $categoryDescriptions = [
            'Manpower Security' => 'Professional guards, escorts, patrols, and site protection.',
            'Electronic Security' => 'CCTV, access control, smart locks, alarm systems, and monitoring.',
            'Vehicle & Asset Tracking' => 'Fleet tracking, route history, geofencing, and alerts.',
            'Risk Management' => 'Risk assessment, security audits, and consultancy reports.',
            'Training & Investigation' => 'Guard training, private investigation, and background checks.',
        ];

        $categories = collect($categoryDescriptions)->mapWithKeys(function ($description, $name) {
            $category = ServiceCategory::updateOrCreate([
                'slug' => Str::slug($name),
            ], [
                'name' => $name,
                'description' => $description,
            ]);

            return [$name => $category];
        });

        $imageMap = [
            'guards' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC907phPvCPEft92FKdEyxLOidrPyISch5o71Aqer8NcwITZ4nf7r46GLobXX1SMSxCh8lD1fqYox6kfRzvyYNL0tgiBf2q2FpeTJeXEXCfXunMbWSx92__lvpQHx2GHTSgyJptcxn69Qw52lqx6xcpl44eom8D6jFfAJaVBMwNiMw5oUJ_tMHto5sHFC_ewYOiVrO98PKXih-0b7f7JqBMW7UNboojCkI4Qkcj-G5lcvMrGDU18EVXg25dmNWaRfaSWaeIt4s-yp_I',
            'cctv' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuAN0hhCmfzExDM1qrskyq_sXlcI1ltQH1I2yn4v4JmP5ef6Nzc9AweSXUA6gPN8BXlMVRPz52MCS28ihUQlioji5j1DTNcaQCTcoA4qeQtEbL9htoZ8zMsRPE1be4mLrQ5tL3sfFrovUjxgGUhmMhdc_uvOlpQ8nVi5yHJDSwAKeCZNkNHL2UOGDkcYofJhYKWsHffbF4G3Mamz6cQI68rPujdY6trqvB-xJC4ZGlzJA4QI4TlhXOy2PyrBZ6tfjGRJg6wUKwJP1w4W',
            'tracking' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDM9l-rD6EqnxYaMYTRfZ6HHGHdV64C9lcYC-ncs5SECa4EFBVAvjZ7MLemc-Fx5lfCy87m3pLsiIxb_F9sW2JGZQ1ZsMt9RNi9LV0Hc_4PYK3kGB8DxFGrnkzP_CeBd_9zQid4idj6c6N09klwn5HBYxjCQwaIv8hwxzoQNMghzqGLqw2C3HYSrzqrE0O45LtCgpIlLr_Cl2h3TzURWwtF2yVYvfjA3bwkYkLAhlqz4WGSzEbbynPMk650L8v0os0gjcA4NYbOT9M',
        ];

        $services = [
            ['Professional Security Guards', 'Manpower Security', 'diversity_3', $imageMap['guards'], 'Screened, trained, and supervised guards for homes, estates, schools, hotels, events, and corporate sites.', ['Static guarding and mobile patrol coverage', 'Shift planning with supervisor reports', 'Guard IDs, documents, training, and attendance records', 'Emergency escalation and incident reporting'], 'Residential estates, offices, schools, hotels, events, warehouses, construction sites, and government facilities.'],
            ['CCTV & Access Control', 'Electronic Security', 'videocam', $imageMap['cctv'], 'CCTV installation, monitoring, biometric access control, smart locks, alarms, and maintenance scheduling.', ['Site survey and camera placement plan', 'DVR/NVR, biometric, alarm, and smart lock setup', 'Maintenance records and warranty tracking', 'Access logs and alert workflows'], 'Businesses, schools, hotels, gated estates, factories, shops, warehouses, and private homes.'],
            ['Vehicle & Asset Tracking', 'Vehicle & Asset Tracking', 'location_searching', $imageMap['tracking'], 'GPS tracking, route history, geo-fencing, speed alerts, panic alerts, and fleet subscription management.', ['Live tracking readiness and route history', 'Geo-fence, overspeeding, battery, and panic alerts', 'Device ID, SIM, subscription, and renewal records', 'Fleet reports and driver behaviour notes'], 'Fleet owners, logistics firms, executives, schools, sales teams, and high-value asset operators.'],
            ['Security Risk Assessment', 'Risk Management', 'fact_check', $imageMap['cctv'], 'Professional site assessment reports with weaknesses, risk level, manpower needs, equipment needs, and estimates.', ['Property security setup review', 'Risk level scoring and mitigation plan', 'Recommended manpower and equipment', 'PDF-ready assessment report structure'], 'New sites, vulnerable facilities, high-value homes, offices, factories, warehouses, and event venues.'],
            ['VIP Protection & Escort', 'Manpower Security', 'admin_panel_settings', $imageMap['guards'], 'Executive protection, escort movement planning, secure pickup/destination coverage, and risk-based assignment.', ['Movement schedule and risk level capture', 'Personnel and vehicle requirement planning', 'Special instruction and status workflow', 'Assigned team tracking'], 'Executives, public figures, VIP guests, event organizers, and sensitive movements.'],
            ['Training & Investigation', 'Training & Investigation', 'school', $imageMap['cctv'], 'Guard training, refresher reminders, private investigation requests, and background check workflows.', ['Training courses and certificate tracking', 'Background check document collection', 'Investigation request status tracking', 'Recruitment and HR-ready records'], 'Security teams, HR departments, estates, companies, and organisations that need vetted personnel.'],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate([
                'slug' => Str::slug($service[0]),
            ], [
                'service_category_id' => $categories[$service[1]]->id,
                'title' => $service[0],
                'icon' => $service[2],
                'image' => $service[3],
                'short_description' => $service[4],
                'full_description' => $service[4],
                'benefits' => $service[5],
                'who_needs_this' => $service[6],
                'faqs' => [
                    ['question' => 'Can this be customised?', 'answer' => 'Yes. Staffing, technology, and reporting are aligned to site risk and client needs.'],
                    ['question' => 'Can this connect to admin workflows?', 'answer' => 'Yes. Quotes, clients, deployments, incidents, and reports are database-backed.'],
                ],
                'is_featured' => true,
                'is_published' => true,
            ]);
        }

        $northgate = Client::updateOrCreate(['name' => 'Northgate Estate'], [
            'type' => 'estate',
            'contact_person' => 'Amina Yusuf',
            'phone' => '+234 803 000 1245',
            'email' => 'amina@example.com',
            'address' => 'Abuja',
            'service_requested' => 'Guard deployment',
            'billing_status' => 'paid',
            'account_officer' => 'Operations Admin',
        ]);

        $okafor = Client::updateOrCreate(['name' => 'Okafor Logistics'], [
            'type' => 'corporate',
            'contact_person' => 'Chinedu Okafor',
            'phone' => '+234 802 111 8899',
            'email' => 'fleet@example.com',
            'address' => 'Lagos',
            'service_requested' => 'Fleet tracking',
            'billing_status' => 'part paid',
            'account_officer' => 'Operations Admin',
        ]);

        $guards = [
            ['Musa Danjuma', 'SG-1024', 'Supervisor', 'deployed', 'Northgate Estate'],
            ['Tunde Adeyemi', 'SG-1048', 'Officer', 'available', 'HQ Reserve'],
            ['Hauwa Ibrahim', 'SG-1091', 'Officer', 'on leave', 'Training Unit'],
        ];

        foreach ($guards as $guard) {
            Guard::updateOrCreate(['guard_id_number' => $guard[1]], [
                'full_name' => $guard[0],
                'rank' => $guard[2],
                'deployment_status' => $guard[3],
                'assigned_branch' => $guard[4],
                'phone' => '+234 800 000 0000',
                'date_employed' => now()->subYears(2),
                'documents' => ['ID card', 'Training certificate', 'Background check'],
                'training_records' => [['type' => 'Refresher training', 'expires' => now()->addMonths(8)->toDateString()]],
            ]);
        }

        GuardDeployment::updateOrCreate(['site_location' => 'Northgate Estate - Main Gate'], [
            'client_id' => $northgate->id,
            'guards_required' => 12,
            'assigned_guard_ids' => ['SG-1024', 'SG-1048'],
            'shift_type' => 'night',
            'start_date' => now()->subMonth(),
            'supervisor' => 'Musa Danjuma',
            'status' => 'active',
            'special_instructions' => 'Visitor log enforcement and perimeter reporting every two hours.',
        ]);

        $vehicle = Vehicle::updateOrCreate(['plate_number' => 'ABC-482KJ'], [
            'client_id' => $okafor->id,
            'owner_name' => 'Okafor Logistics',
            'vehicle_type' => 'Truck',
            'brand_model' => 'Toyota Dyna',
            'colour' => 'White',
            'tracking_device_id' => 'TRK-8842',
            'sim_number' => '08030000001',
            'installation_date' => now()->subMonths(6),
            'subscription_status' => 'active',
            'last_known_location' => 'Ikeja, Lagos',
            'tracking_status' => 'tracking',
            'subscription_expires_at' => now()->addMonths(5),
        ]);

        VehicleAlert::updateOrCreate(['vehicle_id' => $vehicle->id, 'type' => 'Geo-fence'], [
            'status' => 'new',
            'message' => 'Vehicle moved outside approved delivery zone.',
        ]);

        QuoteRequest::updateOrCreate(['email' => 'amina@example.com', 'service_needed' => 'Professional Security Guards'], [
            'full_name' => 'Amina Yusuf',
            'company_name' => 'Northgate Estate',
            'phone' => '+234 803 000 1245',
            'location' => 'Abuja',
            'property_type' => 'Estate',
            'number_of_guards' => 12,
            'message' => 'Need night and morning shift coverage.',
            'status' => 'assessment scheduled',
        ]);

        ContactMessage::updateOrCreate(['email' => 'grace@example.com', 'subject' => 'CCTV maintenance'], [
            'name' => 'Grace Bello',
            'phone' => '+234 805 220 3344',
            'message' => 'Need quarterly maintenance for existing cameras.',
            'status' => 'new',
        ]);

        IncidentReport::updateOrCreate(['title' => 'Zone 4 perimeter breach'], [
            'type' => 'Access violation',
            'incident_at' => now()->subHours(8),
            'location' => 'Northgate Estate',
            'guard_id' => Guard::where('guard_id_number', 'SG-1024')->value('id'),
            'client_id' => $northgate->id,
            'description' => 'Unregistered visitor approached service gate after hours.',
            'action_taken' => 'Rapid response team dispatched and entry refused.',
            'status' => 'active',
        ]);

        $blogCategory = BlogCategory::updateOrCreate(['slug' => 'security-tips'], ['name' => 'Security Tips']);

        foreach ([
            ['How estates can reduce gatehouse blind spots', 'Practical measures for visitor logs, CCTV angles, and supervisor reviews.'],
            ['Geo-fencing rules every fleet should set', 'Use movement zones, speed thresholds, and panic alerts for faster response.'],
            ['What to confirm before a CCTV installation', 'Power backup, night coverage, remote viewing, storage duration, and maintenance.'],
        ] as $post) {
            BlogPost::updateOrCreate(['slug' => Str::slug($post[0])], [
                'blog_category_id' => $blogCategory->id,
                'title' => $post[0],
                'excerpt' => $post[1],
                'body' => $post[1],
                'status' => 'published',
                'published_at' => now()->subDays(rand(1, 12)),
            ]);
        }

        foreach ([
            ['Amina Yusuf', 'Northgate Estate', 'Guard deployment'],
            ['Chinedu Okafor', 'Okafor Logistics', 'Fleet tracking'],
            ['Manager', 'Royal Crest Hotel', 'CCTV and guards'],
        ] as $testimonial) {
            Testimonial::updateOrCreate(['client_company' => $testimonial[1]], [
                'client_name' => $testimonial[0],
                'rating' => 5,
                'message' => 'Stalwart gave us clearer reporting, stronger site discipline, and faster response visibility across our operations.',
                'service_used' => $testimonial[2],
                'is_published' => true,
            ]);
        }

        foreach ([
            ['Security Guard', 'Abuja'],
            ['Operations Supervisor', 'Lagos'],
            ['CCTV Technician', 'Port Harcourt'],
        ] as $job) {
            JobPost::updateOrCreate(['title' => $job[0], 'location' => $job[1]], [
                'type' => 'full-time',
                'requirements' => 'Valid ID, guarantor details, security experience, and clean background check.',
                'deadline' => now()->addMonth(),
                'is_published' => true,
            ]);
        }
    }
}
