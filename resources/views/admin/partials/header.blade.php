<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand-mark">M</span>
            <span>Music App</span>
        </a>
        <nav class="admin-nav" aria-label="Admin navigation">
            <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><span>Dashboard</span></a>
            <a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><span>Accounts</span></a>
            <a class="{{ request()->routeIs('admin.genres.*') ? 'active' : '' }}" href="{{ route('admin.genres.index') }}"><span>Genres</span></a>
            <a class="{{ request()->routeIs('admin.tracks.*') ? 'active' : '' }}" href="{{ route('admin.tracks.index') }}"><span>Tracks</span></a>
            <a class="{{ request()->routeIs('admin.albums.*') ? 'active' : '' }}" href="{{ route('admin.albums.index') }}"><span>Albums</span></a>
            <a class="{{ request()->routeIs('admin.languages') ? 'active' : '' }}" href="{{ route('admin.languages') }}"><span>Languages</span></a>
            <a class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}" href="{{ route('admin.settings') }}"><span>Settings</span></a>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit"><span>Logout</span></button>
            </form>
        </nav>
    </aside>
    <main class="admin-main">
