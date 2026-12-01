<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Get all posts
        $posts = DB::table('posts')->get();

        foreach ($posts as $post) {
            // Check if currency_code exists for this post
            $currencyCode = DB::table('post_options')
                ->where('post_id', $post->id)
                ->where('option_name', 'currency_code')
                ->first();

            $currencySign = DB::table('post_options')
                ->where('post_id', $post->id)
                ->where('option_name', 'currency_sign')
                ->first();

            $currencyPos = DB::table('post_options')
                ->where('post_id', $post->id)
                ->where('option_name', 'currency_pos')
                ->first();

            // Update or insert currency_code
            if ($currencyCode) {
                DB::table('post_options')
                    ->where('id', $currencyCode->id)
                    ->update(['option_value' => 'IRT']);
            } else {
                DB::table('post_options')->insert([
                    'post_id' => $post->id,
                    'option_name' => 'currency_code',
                    'option_value' => 'IRT',
                ]);
            }

            // Update or insert currency_sign
            if ($currencySign) {
                DB::table('post_options')
                    ->where('id', $currencySign->id)
                    ->update(['option_value' => 'ت']);
            } else {
                DB::table('post_options')->insert([
                    'post_id' => $post->id,
                    'option_name' => 'currency_sign',
                    'option_value' => 'ت',
                ]);
            }

            // Update or insert currency_pos (1 means after the price)
            if ($currencyPos) {
                DB::table('post_options')
                    ->where('id', $currencyPos->id)
                    ->update(['option_value' => '1']);
            } else {
                DB::table('post_options')->insert([
                    'post_id' => $post->id,
                    'option_name' => 'currency_pos',
                    'option_value' => '1',
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // No need to reverse
    }
};
