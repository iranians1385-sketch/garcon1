@extends($activeTheme . 'layouts.app')
@section('title', ___('permissions'))
@section('content')
    <div class="dashboard-box margin-top-0">
        <a style="color: var(--theme-color-1)" href="{{ route('accountants.create') }}">
            <div class="headline mb-3">
                <h3 class="btn with-border"
                    style="color: var(--theme-color-1);font-family: vazir;margin:0;border:1px solid var(--theme-color-1);"><i
                        style="color: var(--theme-color-1)" class="tf-icons bx bx-group"></i>
                    ایجاد حساب دسترسی
                </h3>
            </div>
        </a>
        <div class="container vazir">
            <table class="basic-table mb-3">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>ایمیل</th>
                        <th>پرمیشن</th>
                        <th>مجموعه‌های مرتبط</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $account)
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            @php
                                $permissions = [
                                    'accountant' => 'حسابدار',
                                    'receiver' => 'کارمند',
                                    'waiter' => 'گارسون',
                                ];
                            @endphp
                            <td>{{ $permissions[$account->permission] ?? 'نامشخص' }}</td>
                            <td>
                                @if (count($account->restaurants) > 0)
                                    {{ implode(', ', $account->restaurants) }}
                                @else
                                    <span class="text-muted">بدون دسترسی به مجموعه</span>
                                @endif
                            </td>
                            <td style="display: flex;align-items: flex-end;font-family: auto;">
                                <a href="{{ route('accountants.edit', $account) }}" class="mx-2 btn editBtn " style="border:2px solid rgba(40, 40, 247, 0.568)"><i
                                        class="tf-icons bx bx-edit"
                                        style="color:rgba(40, 40, 247, 0.568) !important;background:rgb(50, 39, 202));color: white;;font-size:23px"></i></a>
                                <form action="{{ route('accountants.destroy', $account) }}" method="POST"
                                    style="display:inline;font-size:23px">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn " style="border:2px solid #e6381a;color: white;;font-size:16px;background:#e6381a !important;"
                                        onclick="return confirm('آیا مطمئن هستید؟')"><i
                                            class="tf-icons bx bx-trash " style="color: #ffffff !important" ></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        </div>
    </div>

@endsection
