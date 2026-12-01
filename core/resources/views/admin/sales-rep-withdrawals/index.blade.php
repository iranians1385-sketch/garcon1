@extends('admin.layouts.main')
@section('title', ___('Sales Rep Withdrawals'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ ___('Pending Sales Rep Withdrawals') }}</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ ___('Sales Representative') }}</th>
                                    <th>{{ ___('Phone Number') }}</th>
                                    <th>{{ ___('Amount') }}</th>
                                    <th>{{ ___('Bank Info') }}</th>
                                    <th>{{ ___('Request Date') }}</th>
                                    <th>{{ ___('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pendingWithdrawals as $withdrawal)
                                    <tr>
                                        <td>{{ $withdrawal->salesRep?->name ?? ___('Unknown') }}</td>
                                        <td>{{ $withdrawal->salesRep?->phone_number ?? '—' }}</td>
                                        <td>{{ number_format($withdrawal->amount) }} {{ ___('Toman') }}</td>
                                        <td style="max-width: 260px; white-space: pre-wrap;">{{ $withdrawal->bank_info }}</td>
                                        <td>{{ $withdrawal->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <form action="{{ route('admin.sales-rep-withdrawals.approve', $withdrawal->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('{{ ___('Are you sure you want to approve this withdrawal request?') }}')">
                                                    {{ ___('Approve') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.sales-rep-withdrawals.reject', $withdrawal->id) }}" method="POST" class="d-inline mt-1">
                                                @csrf
                                                <input type="text" name="admin_response" class="form-control form-control-sm mb-1" placeholder="{{ ___('Rejection reason (optional)') }}">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('{{ ___('Are you sure you want to reject this withdrawal request?') }}')">
                                                    {{ ___('Reject') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">{{ ___('No pending withdrawal requests found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $pendingWithdrawals->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts_at_top')
    <script type="text/javascript">
        "use strict";
        var QuickMenu = {"page": "sales-rep-withdrawals"};
    </script>
@endpush
