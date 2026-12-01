@extends('admin.layouts.main')
@section('title', ___('Salary Payment Requests'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ ___('Pending Salary Requests') }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.salary.history') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-history"></i> {{ ___('View History') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ ___('Restaurant') }}</th>
                                    <th>{{ ___('Employee') }}</th>
                                    <th>{{ ___('Amount') }}</th>
                                    <th>{{ ___('Request Date') }}</th>
                                    <th>{{ ___('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pendingTransactions as $transaction)
                                    <tr>
                                        <td>{{ $transaction->post ? $transaction->post->title : ___('Unknown Restaurant') }}</td>
                                        <td>{{ $transaction->user->name }}</td>
                                        <td>{{ number_format(abs($transaction->amount)) }}</td>
                                        <td>{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <form action="{{ route('admin.salary.approve', $transaction->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('{{ ___('Are you sure you want to approve this salary payment?') }}')">
                                                    {{ ___('Approve') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.salary.reject', $transaction->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('{{ ___('Are you sure you want to reject this salary payment?') }}')">
                                                    {{ ___('Reject') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">{{ ___('No pending salary requests found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $pendingTransactions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
