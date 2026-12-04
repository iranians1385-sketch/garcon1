<?php

namespace Database\Seeders;

use App\Models\AssistGrant;
use App\Models\CommunityPost;
use App\Models\Post;
use App\Models\PrJournalEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local/demo data for Garcon People. Never run in production:
 *   php artisan db:seed --class=GarconPeopleDemoSeeder
 */
class GarconPeopleDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('GarconPeopleDemoSeeder is disabled in production.');
            return;
        }

        $partnerEmail = 'partner@garcon.test';
        $partnerPhone = $this->demoPhone($partnerEmail, 1);
        $partner = User::updateOrCreate(
            ['email' => $partnerEmail],
            [
                'name' => 'سارا همراه',
                'phone_number' => $partnerPhone,
                'password' => Hash::make('password'),
                'user_type' => 'community_partner',
                'status' => 1,
                'email_verified_at' => now(),
            ]
        );

        $teammateEmail = 'partner2@garcon.test';
        $teammatePhone = $this->demoPhone($teammateEmail, 2);
        $teammate = User::updateOrCreate(
            ['email' => $teammateEmail],
            [
                'name' => 'رضا همراه',
                'phone_number' => $teammatePhone,
                'password' => Hash::make('password'),
                'user_type' => 'community_partner',
                'status' => 1,
                'email_verified_at' => now(),
            ]
        );

        $cafes = Post::query()->orderBy('id')->limit(3)->get();
        foreach ($cafes as $index => $cafe) {
            AssistGrant::updateOrCreate(
                ['pr_user_id' => $partner->id, 'restaurant_id' => $cafe->id],
                [
                    'status' => AssistGrant::STATUS_ACTIVE,
                    'permission_template' => 'standard',
                    'relationship_status' => ['growing', 'healthy', 'new'][$index] ?? 'new',
                    'granted_at' => now()->subDays(20 - $index * 5),
                    'last_interaction_at' => $index === 2 ? null : now()->subDays($index + 1),
                ]
            );

            if ($index === 0) {
                PrJournalEntry::firstOrCreate(
                    [
                        'pr_user_id' => $partner->id,
                        'restaurant_id' => $cafe->id,
                        'type' => 'problem_solving',
                    ],
                    [
                        'mood' => 'great',
                        'happened' => 'مشکل منوی تصویری رو با تیم مجموعه حل کردیم و چند آیتم تازه اضافه شد.',
                        'learned' => 'تیم صبح‌ها برای آموزش راحت‌تره.',
                        'solved' => true,
                        'solved_text' => 'منوی تصویری دوباره فعال شد.',
                        'follow_up_at' => now()->addWeek()->toDateString(),
                    ]
                );
            }
        }

        if ($cafes->isNotEmpty()) {
            CommunityPost::firstOrCreate(
                [
                    'author_id' => $teammate->id,
                    'shoutout_user_id' => $partner->id,
                    'type' => 'shoutout',
                ],
                [
                    'restaurant_id' => $cafes->first()->id,
                    'body' => 'مرسی از سارا که امروز مشکل منوی سه تا مجموعه رو حل کرد. ❤️',
                ]
            );
        }

        $this->command?->info("Garcon People demo partner login: {$partnerPhone} / password");
    }

    private function demoPhone(string $email, int $start): string
    {
        $existingPhone = User::where('email', $email)->value('phone_number');
        if (
            is_string($existingPhone)
            && normalize_iranian_mobile($existingPhone) === $existingPhone
            && !User::where('phone_number', $existingPhone)->where('email', '!=', $email)->exists()
        ) {
            return $existingPhone;
        }

        for ($suffix = $start; $suffix < $start + 100; $suffix++) {
            $phone = '090000000'.str_pad((string) $suffix, 2, '0', STR_PAD_LEFT);
            if (!User::where('phone_number', $phone)->exists()) {
                return $phone;
            }
        }

        throw new \RuntimeException('No unused demo phone number is available.');
    }
}
