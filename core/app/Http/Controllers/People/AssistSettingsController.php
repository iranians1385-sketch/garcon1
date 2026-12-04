<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\People\AssistAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssistSettingsController extends Controller
{
    public function __construct(private AssistAccessService $access)
    {
    }

    /**
     * Non-financial operational settings only: public description, opening
     * hours text, address and menu appearance colour. Financial, payment,
     * ownership and security fields are never accepted here.
     */
    public function update(Request $request, Post $restaurant)
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'timing' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        DB::transaction(function () use ($request, $restaurant, $data) {
            $restaurant->forceFill($data)->save();

            $this->access->audit(
                $request,
                $request->attributes->get('assist_session'),
                $request->attributes->get('assist_grant'),
                'assist.settings.operational.updated',
                'assist.settings.operational',
                ['fields' => array_keys($data)],
                Post::class,
                $restaurant->id
            );
        });

        return back()->with('success', 'تنظیمات عملیاتی مجموعه به‌روز شد.');
    }
}
