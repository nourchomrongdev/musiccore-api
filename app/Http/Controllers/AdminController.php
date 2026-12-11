<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Genre;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Track;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    private array $userStatuses = ['active', 'inactive', 'suspended'];
    private array $trackStatuses = ['processing', 'published', 'rejected'];
    private array $albumStatuses = ['draft', 'published', 'archived'];

    public function login(): View|RedirectResponse
    {
        if (Auth::check() && $this->isAdmin(Auth::user())) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = strtolower($validated['username']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (Auth::attempt([$field => $login, 'password' => $validated['password']], true)) {
            $request->session()->regenerate();

            if ($this->isAdmin(Auth::user()) && Auth::user()->status !== 'suspended') {
                return redirect()->route('admin.dashboard');
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return back()
            ->withErrors(['username' => 'Invalid admin credentials.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function dashboard(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return view('admin.dashboard', [
            'stats' => $this->dashboardStats(),
        ]);
    }

    public function settings(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $languages = json_decode(Setting::getValue('languages', '[]'), true);
        if (empty($languages)) {
            $languages = [
                ['code' => 'en', 'name' => 'English'],
            ];
        }

        $selectedLocale = request()->query('locale', Setting::getValue('about_us_locale', 'en'));
        if (! in_array($selectedLocale, array_column($languages, 'code'), true)) {
            $selectedLocale = 'en';
        }

        $dataKey = $selectedLocale === 'en' ? 'about_us_data' : "about_us_data_{$selectedLocale}";
        $data = json_decode(Setting::getValue($dataKey, '{}'), true);
        if (! is_array($data)) {
            $data = [];
        }

        // Support for both 'header/subheader' and 'title/subtitle'
        $header = $data['header'] ?? $data['title'] ?? '';
        $subheader = $data['subheader'] ?? $data['subtitle'] ?? '';

        if (empty($data['sections']) && $selectedLocale !== 'en') {
            $defaultData = json_decode(Setting::getValue('about_us_data', '{}'), true);
            if (is_array($defaultData) && ! empty($defaultData['sections'])) {
                $data = $defaultData;
                $header = $data['header'] ?? $data['title'] ?? '';
                $subheader = $data['subheader'] ?? $data['subtitle'] ?? '';
            }
        }

        if (empty($data['sections'])) {
            $legacySections = json_decode(Setting::getValue('about_us_sections', '[]'), true);
            if (is_array($legacySections) && count($legacySections) > 0) {
                $data['sections'] = $legacySections;
            } else {
                $legacyText = Setting::getValue('about_us', '');
                if ($legacyText !== '') {
                    $data['sections'] = [
                        ['title' => 'About Us', 'subtitle' => '', 'content' => $legacyText],
                    ];
                }
            }
        }

        $sections = array_map(function ($section) {
            if (! is_array($section)) {
                return ['title' => '', 'subtitle' => '', 'subtitle_content' => '', 'content' => ''];
            }

            return [
                'title' => $section['title'] ?? $section['heading'] ?? '',
                'subtitle' => $section['subtitle'] ?? '',
                'subtitle_content' => $section['subtitle_content'] ?? '',
                'content' => $section['content'] ?? '',
            ];
        }, $data['sections'] ?? []);

        return view('admin.settings', [
            'pageTitle' => $header,
            'pageSubtitle' => $subheader,
            'sections' => $sections,
            'languages' => $languages,
            'selectedLocale' => $selectedLocale,
            'rateLimits' => [
                'enabled' => (bool) (int) Setting::getValue('enabled', 1),
                'public_api_limit' => (int) Setting::getValue('public_api_limit', 400),
                'authenticated_api_limit' => (int) Setting::getValue('authenticated_api_limit', 800),
                'search_api_limit' => (int) Setting::getValue('search_api_limit', 400),
                'metadata_api_limit' => (int) Setting::getValue('metadata_api_limit', 800),
                'login_limit' => (int) Setting::getValue('login_limit', 5),
                'otp_limit' => (int) Setting::getValue('otp_limit', 5),
                'password_recovery_limit' => (int) Setting::getValue('password_recovery_limit', 3),
                'upload_limit' => (int) Setting::getValue('upload_limit', 10),
                'streaming_limit' => (int) Setting::getValue('streaming_limit', 120),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $languages = json_decode(Setting::getValue('languages', '[]'), true);
        if (empty($languages)) {
            $languages = [
                ['code' => 'en', 'name' => 'English'],
            ];
        }
        $languageCodes = implode(',', array_column($languages, 'code'));

        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:' . $languageCodes],
            'header' => 'nullable|string|max:255',
            'subheader' => 'nullable|string|max:500',
            'sections' => 'required|array|min:1',
            'sections.*.title' => 'required|string|max:255',
            'sections.*.subtitle' => 'nullable|string|max:255',
            'sections.*.subtitle_content' => 'nullable|string',
            'sections.*.content' => 'nullable|string',
        ]);

        $selectedLocale = $validated['locale'];
        $dataKey = $selectedLocale === 'en' ? 'about_us_data' : "about_us_data_{$selectedLocale}";

        Setting::setValue($dataKey, json_encode([
            'header' => $validated['header'] ?? '',
            'subheader' => $validated['subheader'] ?? '',
            'sections' => $validated['sections'],
        ]));

        Setting::setValue('about_us_locale', $selectedLocale);

        return back()->with('success', 'About Us settings saved.');
    }

    public function updateRateLimits(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'public_api_limit' => 'required|integer|min:1|max:10000',
            'authenticated_api_limit' => 'required|integer|min:1|max:10000',
            'search_api_limit' => 'required|integer|min:1|max:10000',
            'metadata_api_limit' => 'required|integer|min:1|max:10000',
            'login_limit' => 'required|integer|min:1|max:1000',
            'otp_limit' => 'required|integer|min:1|max:1000',
            'password_recovery_limit' => 'required|integer|min:1|max:1000',
            'upload_limit' => 'required|integer|min:1|max:1000',
            'streaming_limit' => 'required|integer|min:1|max:10000',
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, (string) ($key === 'enabled' ? (int) $request->boolean('enabled') : $value));
        }

        return back()->with('success', 'Rate limiting settings saved. New limits apply on the next application process.');
    }

    public function languages(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $languages = json_decode(Setting::getValue('languages', '[]'), true);
        if (empty($languages)) {
            // Default to empty or whatever was synced
            $languages = [];
        }

        $selectedLocale = $request->query('locale');
        if (!$selectedLocale && !empty($languages)) {
            $selectedLocale = $languages[0]['code'];
        }

        $translations = $selectedLocale ? json_decode(Setting::getValue("translations_{$selectedLocale}", '{}'), true) : [];
        if (! is_array($translations)) {
            $translations = [];
        }

        // Get the master keys synced from the mobile app
        $masterKeys = json_decode(Setting::getValue('translation_master_keys', '{}'), true);

        return view('admin.languages', [
            'languages' => $languages,
            'selectedLocale' => $selectedLocale,
            'translations' => $translations,
            'masterKeys' => $masterKeys,
            'translationsJson' => json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function updateLanguages(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'languages' => 'required|array|min:1',
            'languages.*.code' => 'required|string|max:10',
            'languages.*.name' => 'required|string|max:100',
        ]);

        $languages = array_map(function ($language) {
            return [
                'code' => strtolower(trim($language['code'])),
                'name' => trim($language['name']),
            ];
        }, $validated['languages']);

        Setting::setValue('languages', json_encode(array_values($languages)));

        return redirect()->route('admin.languages');
    }

    public function updateTranslations(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $languages = json_decode(Setting::getValue('languages', '[]'), true);
        if (empty($languages)) {
            $languages = [
                ['code' => 'en', 'name' => 'English'],
            ];
        }

        $languageCodes = implode(',', array_column($languages, 'code'));
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:' . $languageCodes],
            'translations' => 'nullable|array',
            'translations_json' => 'nullable|string',
        ]);

        if ($request->has('translations')) {
            $translations = $validated['translations'] ?? [];
        } else {
            $translations = json_decode($validated['translations_json'] ?? '{}', true);
            if (! is_array($translations)) {
                return back()->withErrors(['translations_json' => 'Translations must be a valid JSON object.']);
            }
        }

        Setting::setValue("translations_{$validated['locale']}", json_encode($translations, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return redirect()->route('admin.languages', ['locale' => $validated['locale']])->with('success', 'Translations saved.');
    }

    public function users(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $query = $this->userAccountsQuery();
        $search = trim((string) request()->query('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('admin.users.index', [
            'users' => $query->latest()->paginate(10)->withQueryString(),
            'userStatuses' => $this->userStatuses,
            'search' => $search,
        ]);
    }

    public function genres(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $search = trim((string) request()->query('search', ''));
        $query = Genre::withCount('tracks')->orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return view('admin.genres.index', [
            'genres' => $query->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function tracks(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $query = Track::with(['genre', 'user', 'reviewer'])->latest();
        $filter = request()->query('filter', 'all');
        $search = trim((string) request()->query('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('artist_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('username', 'like', "%{$search}%"));
            });
        }

        if ($filter === 'pending') {
            $query->where('approval_status', 'pending');
        } elseif ($filter === 'approved') {
            $query->where('approval_status', 'approved');
        } elseif ($filter === 'rejected') {
            $query->where('approval_status', 'rejected');
        } elseif ($filter === 'draft') {
            $query->where('status', 'processing')->where('is_published', false);
        } elseif ($filter === 'published') {
            $query->where('is_published', true);
        }

        return view('admin.tracks.index', [
            'tracks' => $query->paginate(10)->withQueryString(),
            'trackStatuses' => $this->trackStatuses,
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    public function albums(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $search = trim((string) request()->query('search', ''));
        $query = Album::with(['user'])->withCount('tracks')->latest();
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('artist_name', 'like', "%{$search}%");
            });
        }

        return view('admin.albums.index', [
            'albums' => $query->paginate(10)->withQueryString(),
            'albumStatuses' => $this->albumStatuses,
            'search' => $search,
        ]);
    }

    public function createUser(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return view('admin.users.form', [
            'user' => new User(['status' => 'active']),
            'statuses' => $this->userStatuses,
            'roles' => $this->accountRoles(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $this->validateUser($request);
        $validated['password'] = Hash::make($validated['password']);
        $validated['is_password_set'] = true;

        User::create($validated);

        return redirect()->route('admin.users.index')->with('success', 'Account added.');
    }

    public function editUser(User $user): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        if ($this->isAdmin($user)) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Admin accounts are not shown in account management.']);
        }

        return view('admin.users.form', [
            'user' => $user,
            'statuses' => $this->userStatuses,
            'roles' => $this->accountRoles(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        if ($this->isAdmin($user)) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Admin accounts are not shown in account management.']);
        }

        $validated = $this->validateUser($request, $user);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
            $validated['is_password_set'] = true;
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'Account updated.');
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', $this->userStatuses),
        ]);

        $user->update($validated);

        return back()->with('success', 'User status updated.');
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $newStatus = $user->status === 'suspended' ? 'active' : 'suspended';
        $user->update(['status' => $newStatus]);

        if ($newStatus === 'suspended') {
            // Log out the user from all devices immediately
            $user->tokens()->delete();
        }

        return back()->with('success', $newStatus === 'suspended' ? 'User suspended.' : 'User unsuspended.');
    }

    public function storeGenre(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate(['name' => 'required|string|max:80|unique:genres,name']);
        Genre::create($validated);

        Cache::forget('genres_list');

        return redirect()->route('admin.genres.index')->with('success', 'Genre added.');
    }

    public function updateGenre(Request $request, Genre $genre): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate(['name' => 'required|string|max:80|unique:genres,name,' . $genre->id]);
        $genre->update($validated);

        Cache::forget('genres_list');

        return back()->with('success', 'Genre updated.');
    }

    public function destroyGenre(Genre $genre): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $genre->delete();

        Cache::forget('genres_list');

        return back()->with('success', 'Genre deleted.');
    }

    public function createTrack(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return $this->trackForm(new Track(['status' => 'processing']));
    }

    public function storeTrack(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        Track::create($this->validateTrack($request));

        return redirect()->route('admin.tracks.index')->with('success', 'Track added.');
    }

    public function editTrack(Track $track): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return $this->trackForm($track);
    }

    public function updateTrack(Request $request, Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $track->update($this->validateTrack($request, $track));

        return redirect()->route('admin.tracks.index')->with('success', 'Track updated.');
    }

    public function updateTrackStatus(Request $request, Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', $this->trackStatuses),
        ]);

        if ($validated['status'] === 'published') {
            if ($track->approval_status !== 'approved') {
                return back()->withErrors(['status' => 'Only approved tracks can be published.']);
            }
            $track->update([
                'status' => 'published',
                'is_published' => true,
                'published_at' => now(),
            ]);
        } elseif ($validated['status'] === 'rejected') {
            $track->update([
                'status' => 'rejected',
                'approval_status' => 'rejected',
                'is_published' => false,
                'reviewed_at' => now(),
                'reviewed_by' => Auth::id(),
            ]);
        } else {
            $track->update([
                'status' => 'processing',
                'is_published' => false,
            ]);
        }

        return back()->with('success', 'Track status updated.');
    }

    public function approveTrack(Request $request, Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'admin_comment' => 'nullable|string|max:2000',
            'publish' => 'nullable|boolean',
        ]);

        $publish = (bool) ($validated['publish'] ?? false);
        $track->update([
            'approval_status' => 'approved',
            'status' => $publish ? 'published' : 'processing',
            'is_published' => $publish,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'admin_comment' => $validated['admin_comment'] ?? null,
            'published_at' => $publish ? now() : null,
        ]);

        Cache::forget('new_releases_tracks');

        return back()->with('success', $publish ? 'Track approved and published.' : 'Track approved for publishing.');
    }

    public function rejectTrack(Request $request, Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'admin_comment' => 'required|string|max:2000',
        ]);

        $track->update([
            'approval_status' => 'rejected',
            'status' => 'rejected',
            'is_published' => false,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'admin_comment' => $validated['admin_comment'],
            'published_at' => null,
        ]);

        Cache::forget('new_releases_tracks');

        return back()->with('success', 'Track rejected.');
    }

    public function requestTrackChanges(Request $request, Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'admin_comment' => 'required|string|max:2000',
        ]);

        $track->update([
            'approval_status' => 'changes_requested',
            'status' => 'processing',
            'is_published' => false,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'admin_comment' => $validated['admin_comment'],
            'published_at' => null,
        ]);

        Cache::forget('new_releases_tracks');

        return back()->with('success', 'Changes requested from the artist.');
    }

    public function destroyTrack(Track $track): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $track->delete();

        return back()->with('success', 'Track deleted.');
    }

    public function createAlbum(): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return $this->albumForm(new Album(['status' => 'draft']));
    }

    public function storeAlbum(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        Album::create($this->validateAlbum($request));

        return redirect()->route('admin.albums.index')->with('success', 'Album added.');
    }

    public function editAlbum(Album $album): View|RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return $this->albumForm($album);
    }

    public function updateAlbum(Request $request, Album $album): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $album->update($this->validateAlbum($request));

        return redirect()->route('admin.albums.index')->with('success', 'Album updated.');
    }

    public function updateAlbumStatus(Request $request, Album $album): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', $this->albumStatuses),
        ]);

        $album->update($validated);

        return back()->with('success', 'Album status updated.');
    }

    public function destroyAlbum(Album $album): RedirectResponse
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        $album->delete();

        return back()->with('success', 'Album deleted.');
    }

    private function guard(): ?RedirectResponse
    {
        return Auth::check() && $this->isAdmin(Auth::user()) && Auth::user()->status !== 'suspended'
            ? null
            : redirect()->route('admin.login');
    }

    private function isAdmin(User $user): bool
    {
        return $user->role_id === 1 || $user->role?->role_name === 'admin';
    }

    private function dashboardStats(): array
    {
        return [
            'users' => $this->userAccountsQuery()->count(),
            'genres' => Genre::count(),
            'tracks' => Track::count(),
            'albums' => Album::count(),
            'pending_approvals' => Track::where('approval_status', 'pending')->count(),
            'approved_tracks' => Track::where('approval_status', 'approved')->count(),
            'published_tracks' => Track::where('is_published', true)->where('approval_status', 'approved')->count(),
            'rejected_tracks' => Track::where('approval_status', 'rejected')->count(),
            'recent_uploads' => Track::with(['genre', 'user'])->latest()->limit(5)->get(),
            'recent_users' => $this->userAccountsQuery()->latest()->limit(5)->get(),
            'publishing_activity' => Track::whereNotNull('published_at')->latest('published_at')->limit(5)->get(),
        ];
    }

    private function userAccountsQuery()
    {
        return User::with('role')->whereHas('role', function ($query) {
            $query->where('role_name', 'user');
        });
    }

    private function accountRoles()
    {
        return Role::where('role_name', 'user')->orderBy('id')->get();
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        $passwordRule = $user ? 'nullable|min:8|max:64' : 'required|min:8|max:64';

        $usernameRule = $user
            ? 'required|string|max:32|unique:users,username,' . $user->id
            : 'required|string|max:32|unique:users,username';
        $emailRule = $user
            ? 'required|email|max:64|unique:users,email,' . $user->id
            : 'required|email|max:64|unique:users,email';

        return $request->validate([
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where('role_name', 'user'),
            ],
            'username' => $usernameRule,
            'email' => $emailRule,
            'password' => $passwordRule,
            'bio' => 'nullable|string|max:255',
            'status' => 'required|in:' . implode(',', $this->userStatuses),
            'is_verified' => 'nullable|boolean',
        ]);
    }

    private function validateTrack(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:120',
            'user_id' => 'nullable|exists:users,id',
            'artist_name' => 'required|string|max:120',
            'album' => 'nullable|string|max:120',
            'album_id' => 'nullable|exists:albums,id',
            'genre_id' => 'nullable|exists:genres,id',
            'audio_file' => 'required|string|max:255',
            'cover_image' => 'nullable|string|max:255',
            'status' => 'required|in:' . implode(',', $this->trackStatuses),
        ]);
    }

    private function validateAlbum(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:120',
            'user_id' => 'nullable|exists:users,id',
            'artist_name' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'cover_image' => 'nullable|string|max:255',
            'status' => 'required|in:' . implode(',', $this->albumStatuses),
        ]);
    }

    private function trackForm(Track $track): View
    {
        return view('admin.tracks.form', [
            'track' => $track,
            'statuses' => $this->trackStatuses,
            'genres' => Genre::orderBy('name')->get(),
            'albums' => Album::orderBy('title')->get(),
            'users' => User::orderBy('username')->get(),
        ]);
    }

    private function albumForm(Album $album): View
    {
        return view('admin.albums.form', [
            'album' => $album,
            'statuses' => $this->albumStatuses,
            'users' => User::orderBy('username')->get(),
        ]);
    }
}
