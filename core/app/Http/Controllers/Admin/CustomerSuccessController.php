<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyInsightPackage;
use App\Models\GrowthAction;
use App\Models\Post;
use App\Services\Insights\AiPrompt;
use App\Services\Insights\DailyInsightBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use ZipArchive;

class CustomerSuccessController extends Controller
{
    public function __construct(
        protected DailyInsightBuilder $builder
    ) {
    }

    public function index(Request $request)
    {
        $date = $this->resolveDate($request);
        $packages = DailyInsightPackage::query()
            ->whereDate('report_date', $date)
            ->get()
            ->keyBy('restaurant_id');

        $restaurants = Post::query()->orderBy('title')->get()->map(function (Post $restaurant) use ($packages) {
            $package = $packages->get($restaurant->id);
            $payload = $package?->payload ?? [];

            return [
                'restaurant' => $restaurant,
                'package' => $package,
                'revenue' => data_get($payload, 'sales.today.revenue', 0),
                'opportunities' => count(data_get($payload, 'opportunities', [])),
                'alerts' => count(data_get($payload, 'alerts', [])),
                'confidence' => data_get($payload, 'meta.data_quality.confidence', '—'),
            ];
        });

        return view('admin.customer-success.index', [
            'date' => $date,
            'rows' => $restaurants,
        ]);
    }

    public function show(Request $request, Post $post)
    {
        $date = $this->resolveDate($request);
        $package = DailyInsightPackage::query()
            ->where('restaurant_id', $post->id)
            ->whereDate('report_date', $date)
            ->first();

        if (!$package) {
            $package = $this->builder->persist($post->id, $date);
        }

        $payload = $package->payload ?? [];
        $actions = GrowthAction::query()
            ->where('restaurant_id', $post->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('admin.customer-success.show', [
            'date' => $date,
            'restaurant' => $post,
            'package' => $package,
            'payload' => $payload,
            'actions' => $actions,
        ]);
    }

    public function export(Request $request, Post $post)
    {
        $date = $this->resolveDate($request);
        $package = DailyInsightPackage::query()
            ->where('restaurant_id', $post->id)
            ->whereDate('report_date', $date)
            ->first();

        if (!$package) {
            $package = $this->builder->persist($post->id, $date);
        }

        $payload = $this->builder->exportForAi($package->payload ?? []);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $prompt = AiPrompt::text();
        $slug = $post->slug ?: ('restaurant-'.$post->id);
        $base = 'cs-insight-'.$slug.'-'.$date;

        if (class_exists(ZipArchive::class)) {
            $tmp = tempnam(sys_get_temp_dir(), 'csai');
            $zip = new ZipArchive();
            $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString($base.'.json', (string) $json);
            $zip->addFromString('PROMPT.txt', $prompt."\n");
            $zip->close();

            return response()->download($tmp, $base.'.zip')->deleteFileAfterSend(true);
        }

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$base.'.json"',
        ]);
    }

    public function storeAction(Request $request, Post $post)
    {
        $data = $request->validate([
            'insight_date' => ['required', 'date'],
            'opportunity_id' => ['nullable', 'string', 'max:80'],
            'item_id' => ['nullable', 'integer'],
            'hypothesis' => ['required', 'string', 'max:2000'],
            'channel' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:accepted,executed,skipped'],
        ]);

        $status = $data['status'];
        GrowthAction::query()->create([
            'restaurant_id' => $post->id,
            'insight_date' => $data['insight_date'],
            'item_id' => $data['item_id'] ?: null,
            'opportunity_id' => $data['opportunity_id'] ?: null,
            'hypothesis' => $data['hypothesis'],
            'channel' => $data['channel'] ?: 'manual',
            'status' => $status,
            'executed_at' => $status === GrowthAction::STATUS_EXECUTED ? now() : null,
            'created_by' => $request->user()?->id,
        ]);

        quick_alert_success('اقدام ثبت شد.');

        return redirect()->route('admin.customer-success.show', [
            'post' => $post->id,
            'date' => $data['insight_date'],
        ]);
    }

    public function rebuild(Request $request, Post $post)
    {
        $date = $this->resolveDate($request);
        $this->builder->persist($post->id, $date);
        quick_alert_success('گزارش روزانه بازسازی شد.');

        return redirect()->route('admin.customer-success.show', [
            'post' => $post->id,
            'date' => $date,
        ]);
    }

    protected function resolveDate(Request $request): string
    {
        $raw = $request->input('date');
        if ($raw) {
            return Carbon::parse($raw, 'Asia/Tehran')->toDateString();
        }

        return Carbon::now('Asia/Tehran')->subDay()->toDateString();
    }
}
