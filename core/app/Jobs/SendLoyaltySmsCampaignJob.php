<?php

namespace App\Jobs;

use App\Models\LoyaltySmsLog;
use App\Models\Post;
use App\Models\RestaurantCampaign;
use App\Services\SmsCreditService;
use App\Services\Loyalty\CampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendLoyaltySmsCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $campaignId)
    {
    }

    public function handle(CampaignService $campaignService, SmsCreditService $credits): void
    {
        $campaign = RestaurantCampaign::find($this->campaignId);
        if (!$campaign || $campaign->type !== RestaurantCampaign::TYPE_SMS) {
            return;
        }

        $message = trim((string) $campaign->sms_message);
        if ($message === '') {
            return;
        }

        $restaurant = Post::find($campaign->restaurant_id);
        $owner = $credits->ownerForRestaurant($restaurant);

        $customers = $campaignService->audienceCustomers($campaign);
        $stopped = false;
        $couponCode = (string) (($campaign->rules['coupon_code'] ?? '') ?: '');

        foreach ($customers as $customer) {
            $personalized = str_replace(
                ['%name%', '%points%', '%referral%', '%code%'],
                [
                    $customer->name ?: 'مشتری',
                    (string) $customer->points_balance,
                    (string) $customer->referral_code,
                    $couponCode,
                ],
                $message
            );

            $log = LoyaltySmsLog::create([
                'restaurant_id' => $campaign->restaurant_id,
                'campaign_id' => $campaign->id,
                'customer_id' => $customer->id,
                'phone' => $customer->phone,
                'message' => $personalized,
                'status' => 'pending',
            ]);

            if ($stopped || !$owner) {
                $log->update([
                    'status' => 'failed',
                    'error' => 'اعتبار ناکافی',
                ]);
                continue;
            }

            $need = $credits->segmentsFor($personalized);
            if (!$credits->hasCredits($owner, $need)) {
                $stopped = true;
                $owner->refresh();
                $log->update([
                    'status' => 'failed',
                    'error' => 'اعتبار ناکافی',
                ]);
                continue;
            }

            $ok = $credits->sendBilled($owner, $customer->phone, $personalized, [
                'reason' => 'loyalty',
                'restaurant_id' => $campaign->restaurant_id,
                'campaign_id' => $campaign->id,
            ]);
            $owner->refresh();

            $log->update([
                'status' => $ok ? 'sent' : 'failed',
                'error' => $ok ? null : 'ارسال ناموفق',
            ]);

            if (!$ok && !$credits->hasCredits($owner, $need)) {
                $stopped = true;
            }
        }

        $campaign->sms_sent_at = now();
        if ($campaign->status === 'draft') {
            $campaign->status = 'active';
        }
        $campaign->save();
    }
}
