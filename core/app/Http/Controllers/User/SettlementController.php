<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettlementRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;

class SettlementController extends Controller
{
    /**
     * لیست درخواست‌های تسویه‌حساب
     * کاربران فقط درخواست‌های خودشون رو ببینند، ولی ادمین همه رو می‌بینه.
     */
    public function index()
    {

        $settlements = SettlementRequest::where('user_id', Auth::id())->orderBy('created_at', 'desc')->get();


        return view('user.settlements.index', compact('settlements'));
    }

    /**
     * نمایش فرم درخواست تسویه‌حساب برای کاربر
     */
    public function create()
    {
        return view('user.settlements.create');
    }

    /**
     * ارسال درخواست تسویه‌حساب جدید توسط کاربر
     */
    public function store(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:10000', // حداقل مقدار تسویه ۱۰ هزار تومان
        ]);

        SettlementRequest::create([
            'user_id' => Auth::id(),
            'amount' => $request->amount,
            'status' => 'pending', // درخواست در انتظار تایید
        ]);

        return redirect()->route('settlements')->with('success', 'درخواست تسویه‌حساب ثبت شد و در انتظار تایید است.');
    }

    /**
     * نمایش جزئیات یک درخواست تسویه‌حساب
     */
    public function show(SettlementRequest $settlement)
    {
        if (Auth::user()->user_type != 'admin' && $settlement->user_id != Auth::id()) {
            abort(403, 'دسترسی غیرمجاز');
        }

        return view('admin.settlements.show', compact('settlement'));
    }

    /**
     * تایید یا رد درخواست تسویه‌حساب توسط ادمین
     */
    public function update(Request $request, SettlementRequest $settlement)
    {
        if (Auth::user()->user_type != 'admin') {
            abort(403, 'شما مجاز به انجام این عملیات نیستید.');
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_response' => 'nullable|string|max:500',
        ]);

        $settlement->update([
            'status' => $request->status,
            'admin_response' => $request->admin_response,
        ]);

        return redirect()->route('settlements')->with('success', 'درخواست تسویه‌حساب بروزرسانی شد.');
    }
}
