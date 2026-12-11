@extends('admin.layout', ['title' => 'Tracks'])

@section('body')
@include('admin.partials.header')

    @if (session('success'))
        <div class="alert ok">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
    @endif

    <div class="admin-topbar">
        <div><h1>Tracks</h1><p class="muted">Moderate submissions and publishing</p></div>
        <a class="btn primary" href="{{ route('admin.tracks.create') }}">Add Track</a>
    </div>

    <section class="panel">
        <div class="panel-head">
            <form method="get" class="admin-search" action="{{ route('admin.tracks.index') }}">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search title or artist">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <button class="btn" type="submit">Search</button>
            </form>
            <div class="actions">
                @foreach(['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','draft'=>'Drafts','published'=>'Published'] as $key=>$label)
                    <a class="btn {{ $filter === $key ? 'primary' : '' }}" href="{{ route('admin.tracks.index', ['filter'=>$key,'search'=>$search]) }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Track</th><th>Owner</th><th>Genre</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($tracks as $track)
                    <tr>
                        <td>
                            <div class="track-cell">
                                @if ($track->cover_url)
                                    <img class="track-art" src="{{ $track->cover_url }}" alt="">
                                @else
                                    <span class="track-art">{{ strtoupper(substr($track->title,0,1)) }}</span>
                                @endif
                                <div><strong>{{ $track->title }}</strong><br><span class="muted">{{ $track->artist_name }}</span></div>
                            </div>
                        </td>
                        <td>{{ $track->user?->username ?? 'No owner' }}</td>
                        <td>{{ $track->genre?->name ?? 'None' }}</td>
                        <td>
                            <span class="badge {{ $track->is_published ? 'good' : ($track->approval_status === 'rejected' ? 'bad' : 'warn') }}">{{ ucfirst(str_replace('_',' ', $track->approval_status)) }}</span>
                            @if ($track->admin_comment)<br><span class="muted">{{ Str::limit($track->admin_comment, 60) }}</span>@endif
                        </td>
                        <td class="actions">
                            @if ($track->audio_url)
                                <button type="button" class="btn preview-track" data-src="{{ $track->streaming_url }}" data-title="{{ $track->title }}" data-artist="{{ $track->artist_name ?? 'Unknown artist' }}">Preview</button>
                            @endif
                            @if ($track->approval_status === 'pending')
                                <form method="post" action="{{ route('admin.tracks.approve', $track) }}">
                                    @csrf
                                    <button class="btn primary" type="submit">Approve</button>
                                </form>
                            @elseif ($track->approval_status === 'approved' && !$track->is_published)
                                <form method="post" action="{{ route('admin.tracks.approve', $track) }}">
                                    @csrf
                                    <input type="hidden" name="publish" value="1">
                                    <button class="btn primary" type="submit">Publish</button>
                                </form>
                            @elseif ($track->is_published)
                                <form method="post" action="{{ route('admin.tracks.status', $track) }}">
                                    @csrf @method('patch')
                                    <input type="hidden" name="status" value="processing">
                                    <button class="btn" type="submit">Unpublish</button>
                                </form>
                            @elseif ($track->approval_status === 'rejected')
                                <form method="post" action="{{ route('admin.tracks.approve', $track) }}">
                                    @csrf
                                    <button class="btn" type="submit">Re-review</button>
                                </form>
                            @endif
                            @if ($track->approval_status !== 'rejected' && !$track->is_published)
                                <form method="post" action="{{ route('admin.tracks.reject', $track) }}" onsubmit="return promptReject(this)">
                                    @csrf
                                    <input type="hidden" name="admin_comment" value="Rejected by administrator">
                                    <button class="btn danger" type="submit">Reject</button>
                                </form>
                            @endif
                            <a class="btn" href="{{ route('admin.tracks.edit', $track) }}">Edit</a>
                            <form method="post" action="{{ route('admin.tracks.destroy', $track) }}" onsubmit="return confirm('Delete this track?')">
                                @csrf @method('delete')
                                <button class="btn danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No tracks found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $tracks->links() }}</div>
    </section>
</main></div>
<script>
function promptReject(form) {
    const comment = prompt('Reason for rejection:', 'Rejected by administrator');
    if (!comment) return false;
    form.admin_comment.value = comment;
    return true;
}
</script>
@endsection
