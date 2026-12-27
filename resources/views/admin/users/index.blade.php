@extends('layouts.admin')

@section('title', 'Users')

@section('content')
@include('partials.page-header', ['title' => 'Users', 'url' => route('users.create'), 'label' => 'New user'])

<div class="mb-3">
    <a href="{{ route('users.deleted') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person-x"></i> Deleted users</a>
</div>

<form method="GET" action="{{ route('users.index') }}" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-lg-3 col-md-6">
            <label class="form-label small mb-1">Search</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email or phone">
        </div>
        <div class="col-lg-2 col-md-6">
            <label class="form-label small mb-1">Role</label>
            <select name="role" class="form-select">
                <option value="">All roles</option>
                @foreach(['admin' => 'Admin', 'seller' => 'Seller', 'buyer' => 'Buyer'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('role') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2 col-md-4">
            <label class="form-label small mb-1">Joined from</label>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="col-lg-2 col-md-4">
            <label class="form-label small mb-1">Joined to</label>
            <input type="date" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <div class="col-lg-2 col-md-4">
            <label class="form-label small mb-1">Sort by</label>
            <select name="sort" class="form-select">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest</option>
                <option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option>
                <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
            </select>
        </div>
        <div class="col-lg-1 col-12 d-flex gap-2">
            <button class="btn btn-primary flex-fill" title="Apply"><i class="bi bi-funnel"></i></button>
            @if(request()->hasAny(['q','role','from','to','sort']))
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary" title="Clear"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><a href="{{ route('users.show', $user) }}" class="fw-semibold text-decoration-none">{{ $user->name }}</a></td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone }}</td>
                        <td><span class="badge text-bg-secondary">{{ $user->is_admin ? 'Admin' : ($user->seller ? 'Seller' : 'Buyer') }}</span></td>
                        <td>{{ $user->created_at?->format('Y-m-d') }}</td>
                        <td class="text-end text-nowrap">
                            <a class="jo-icon-btn" href="{{ route('users.show', $user) }}" title="View" aria-label="View"><i class="bi bi-eye"></i></a>
                            <a class="jo-icon-btn" href="{{ route('users.edit', $user) }}" title="Edit" aria-label="Edit"><i class="bi bi-pencil-square"></i></a>
                            @include('partials.delete-button', ['icon' => true, 'action' => route('users.destroy', $user)])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
