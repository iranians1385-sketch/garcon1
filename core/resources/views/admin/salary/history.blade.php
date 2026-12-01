@extends('admin.layouts.main')
@section('title', ___('Salary Payment History'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ ___('Salary Payment History') }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.salary.index') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-arrow-left"></i> {{ ___('Back to Pending Requests') }}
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
                                    <th>{{ ___('Status') }}</th>
                                    <th>{{ ___('Date') }}</th>
                                    <th>{{ ___('Description') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transactions as $transaction)
                                    <tr>
                                        <td>{{ $transaction->post ? $transaction->post->title : ___('Unknown Restaurant') }}</td>
                                        <td>{{ $transaction->user->name }}</td>
                                        <td>{{ number_format(abs($transaction->amount)) }}</td>
                                        <td>
                                            @if($transaction->status == 'success')
                                                <span class="badge btn-success">{{ ___('Approved') }}</span>
                                            @elseif($transaction->status == 'rejected')
                                                <span class="badge btn-danger">{{ ___('Rejected') }}</span>
                                            @else
                                                <span class="badge btn-warning">{{ ___('Pending') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                                        <td>{{ $transaction->transaction_description }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">{{ ___('No salary payment history found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $transactions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
