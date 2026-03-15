<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CourseDummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a valid user ID (student/instructor doesn't strictly matter for review, usually student)
        $userId = User::inRandomOrder()->value('id');
        if (!$userId) {
            // Create a dummy user if none exists
            $userId = DB::table('users')->insertGetId([
                'name' => 'Demo Student',
                'email' => 'demo@example.com',
                'password' => bcrypt('password'),
                'status' => 'active',
                'role' => 'student' 
            ]);
        }

        $courses = Course::all();

        foreach ($courses as $course) {
            // 1. Add Reviews (Aiming for 3.0 - 4.5 average)
            if ($course->reviews()->count() < 3) {
                $reviewCount = rand(3, 6);
                for ($i = 0; $i < $reviewCount; $i++) {
                    CourseReview::create([
                        'course_id' => $course->id,
                        'user_id' => $userId,
                        'rating' => rand(3, 5), // Mix of 3, 4, 5
                        'review' => 'Excellent course, highly recommended!',
                        'status' => 1, // Approved
                    ]);
                }
            }
        }
    }
}
