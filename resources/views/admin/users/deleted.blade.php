@extends('layouts.admin')

@section('title', 'Deleted users')

@section('content')
@include('partials.page-header', ['title' => 'Deleted users', 'back' => route('users.index')])

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Deleted</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td class="fw-semibold">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone }}</td>
                        <td><span class="badge text-bg-secondary">{{ $user->is_admin ? 'Admin' : ($user->seller ? 'Seller' : 'Buyer') }}</span></td>
                        <td>{{ $user->deleted_at?->format('Y-m-d H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <form action="{{ route('users.restore', $user->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No deleted users.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
