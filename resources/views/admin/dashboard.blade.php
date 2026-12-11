@extends('admin.layout', ['title' => 'Admin Dashboard'])

@section('body')
@include('admin.partials.header')

    @if (session('success'))
        <div class="alert ok">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
    @endif

    <div class="admin-topbar">
        <div><h1>Dashboard</h1><p class="muted">Music distribution overview</p></div>
    </div>

    <section class="panel">
        <div class="grid-stats">
            <a class="stat-card" href="{{ route('admin.users.index') }}">
                <strong>{{ $stats['users'] }}</strong>
                <span class="muted">User accounts</span>
            </a>
            <a class="stat-card" href="{{ route('admin.genres.index') }}">
                <strong>{{ $stats['genres'] }}</strong>
                <span class="muted">Genres</span>
            </a>
            <a class="stat-card" href="{{ route('admin.tracks.index') }}">
                <strong>{{ $stats['tracks'] }}</strong>
                <span class="muted">Tracks</span>
            </a>
            <a class="stat-card" href="{{ route('admin.albums.index') }}">
                <strong>{{ $stats['albums'] }}</strong>
                <span class="muted">Albums</span>
            </a>
            <a class="stat-card" href="{{ route('admin.tracks.index', ['filter' => 'pending']) }}">
                <strong>{{ $stats['pending_approvals'] }}</strong>
                <span>Pending approvals</span>
            </a>
            <a class="stat-card" href="{{ route('admin.tracks.index', ['filter' => 'published']) }}">
                <strong>{{ $stats['published_tracks'] }}</strong>
                <span>Published tracks</span>
            </a>
            <a class="stat-card" href="{{ route('admin.tracks.index', ['filter' => 'rejected']) }}">
                <strong>{{ $stats['rejected_tracks'] }}</strong>
                <span>Rejected tracks</span>
            </a>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><div><h2>Recent uploads</h2><p class="muted">Latest submitted music</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Track</th><th>Artist</th><th>Status</th><th>Uploaded</th></tr></thead>
                <tbody>
                @forelse ($stats['recent_uploads'] as $track)
                    <tr>
                        <td><strong>{{ $track->title }}</strong></td>
                        <td>{{ $track->artist_name ?? $track->user?->username ?? 'Unknown' }}</td>
                        <td><span class="badge {{ $track->is_published ? 'good' : ($track->approval_status === 'rejected' ? 'bad' : 'warn') }}">{{ ucfirst(str_replace('_', ' ', $track->approval_status)) }}</span></td>
                        <td>{{ $track->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No uploads found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main></div>
@endsection
