<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use App\Models\Post;
use App\Models\User;
use Faker\Factory as Faker;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Log::info('Starting PostSeeder');

        $faker = Faker::create();

        // Get all non-admin users for creating posts
        $users = User::where('is_admin', false)->pluck('id')->toArray();

        if (empty($users)) {
            Log::warning('No regular users found for creating posts');
            $this->command->warn('No regular users found. Skipping PostSeeder.');
            return;
        }

        // Sample post categories and titles for realistic data
        $postCategories = [
            'electronics' => [
                'titles' => [
                    'iPhone 13 Pro for Sale',
                    'Gaming Laptop - Almost New',
                    'Samsung 4K TV 55 inch',
                    'Wireless Headphones',
                    'MacBook Pro 2021',
                    'PlayStation 5 Console',
                    'iPad Air with Case',
                    'Canon DSLR Camera',
                    'Smart Watch for Sale',
                    'Bluetooth Speaker'
                ],
                'descriptions' => [
                    'Excellent condition iPhone 13 Pro with original charger and case. Barely used, no scratches or dents. All functions working perfectly.',
                    'High-performance gaming laptop with RTX 3070, perfect for gaming and work. Includes original box and accessories.',
                    'Beautiful 4K Samsung TV in perfect condition. Includes wall mount and remote. Great for movies and gaming.',
                    'Premium wireless headphones with noise cancellation. Battery life up to 30 hours. Comes with charging case.',
                ]
            ],
            'furniture' => [
                'titles' => [
                    'Wooden Dining Table Set',
                    'Comfortable Sofa - 3 Seater',
                    'Office Chair - Ergonomic',
                    'Bookshelf - Oak Wood',
                    'King Size Bed Frame',
                    'Coffee Table - Modern Design',
                    'Wardrobe with Mirror',
                    'Study Desk with Drawers',
                ],
                'descriptions' => [
                    'Beautiful wooden dining table with 4 chairs. Perfect for family meals. Well-maintained and solid construction.',
                    'Very comfortable 3-seater sofa in excellent condition. Perfect for living room. Non-smoking household.',
                    'Ergonomic office chair with lumbar support. Adjustable height and tilt. Great for long working hours.',
                    'Solid oak bookshelf with 5 shelves. Perfect for storing books and decorative items. Very stable.',
                ]
            ],
            'vehicles' => [
                'titles' => [
                    'Toyota Camry 2019',
                    'Honda Civic - Low Mileage',
                    'Mountain Bike for Sale',
                    'Motorcycle - Yamaha',
                    'Electric Scooter',
                ],
                'descriptions' => [
                    'Reliable Toyota Camry in excellent condition. Regular maintenance, low mileage. Single owner, non-smoker.',
                    'Well-maintained Honda Civic with low mileage. All service records available. Great fuel efficiency.',
                    'High-quality mountain bike perfect for trails and city riding. Recently serviced with new tires.',
                ]
            ],
            'services' => [
                'titles' => [
                    'Home Cleaning Services',
                    'Tutoring - Math & Science',
                    'Web Development Services',
                    'Car Repair Service',
                    'Landscaping & Gardening',
                    'Pet Sitting Available',
                    'Moving & Transportation',
                ],
                'descriptions' => [
                    'Professional home cleaning services available. Reliable, insured, and experienced. Weekly or monthly packages.',
                    'Experienced tutor available for math and science subjects. All grade levels. Flexible scheduling.',
                    'Professional web development services. Custom websites, e-commerce solutions, and maintenance.',
                ]
            ]
        ];

        $createdPosts = 0;

        // Create posts for each category
        foreach ($postCategories as $category => $data) {
            for ($i = 0; $i < 8; $i++) { // 8 posts per category
                $titleIndex = array_rand($data['titles']);
                $descriptionIndex = array_rand($data['descriptions']);
                
                $description = $data['descriptions'][$descriptionIndex];
                
                // Sometimes add extra content to description
                if ($faker->boolean(40)) {
                    $description .= "\n\n" . $faker->paragraph(2);
                }
                
                // Ensure description doesn't exceed 2KB
                if (strlen($description) > 2048) {
                    $description = substr($description, 0, 2045) . '...';
                }

                $post = Post::create([
                    'user_id' => $faker->randomElement($users),
                    'title' => $data['titles'][$titleIndex],
                    'description' => $description,
                    'contact_phone_number' => $faker->phoneNumber,
                    'is_active' => $faker->boolean(90), // 90% active posts
                    'created_at' => $faker->dateTimeBetween('-3 months', 'now'),
                    'updated_at' => now(),
                ]);

                $createdPosts++;
            }
        }

        // Create some additional random posts
        for ($i = 1; $i <= 20; $i++) {
            $title = $faker->sentence(3, true);
            $description = $faker->paragraphs(rand(1, 4), true);
            
            // Ensure description doesn't exceed 2KB
            if (strlen($description) > 2048) {
                $description = substr($description, 0, 2045) . '...';
            }

            $post = Post::create([
                'user_id' => $faker->randomElement($users),
                'title' => ucfirst(rtrim($title, '.')),
                'description' => $description,
                'contact_phone_number' => $faker->phoneNumber,
                'is_active' => $faker->boolean(85), // 85% active posts
                'created_at' => $faker->dateTimeBetween('-6 months', 'now'),
                'updated_at' => now(),
            ]);

            $createdPosts++;
        }

        $totalPosts = Post::count();
        $activePosts = Post::where('is_active', true)->count();
        $postsToday = Post::whereDate('created_at', today())->count();

        Log::info('PostSeeder completed', [
            'total_posts' => $totalPosts,
            'active_posts' => $activePosts,
            'inactive_posts' => $totalPosts - $activePosts,
            'posts_created_today' => $postsToday
        ]);

        // Output summary to console
        $this->command->info("PostSeeder Summary:");
        $this->command->info("- Total posts created: {$totalPosts}");
        $this->command->info("- Active posts: {$activePosts}");
        $this->command->info("- Inactive posts: " . ($totalPosts - $activePosts));
        $this->command->info("- Posts by category: Electronics (8), Furniture (8), Vehicles (5), Services (7), Random (20)");

        // Check for posts that might exceed size limit (shouldn't happen with our logic, but good to verify)
        $oversizedPosts = Post::whereRaw('LENGTH(description) > 2048')->count();
        if ($oversizedPosts > 0) {
            Log::warning('Found posts exceeding 2KB limit', ['count' => $oversizedPosts]);
            $this->command->warn("Warning: {$oversizedPosts} posts exceed the 2KB description limit!");
        } else {
            $this->command->info("✓ All posts are within the 2KB description limit");
        }
    }
}