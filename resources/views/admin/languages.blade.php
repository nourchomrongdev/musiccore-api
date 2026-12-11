@extends('admin.layout', ['title' => 'Language Manager'])

@section('body')
    @include('admin.partials.header')

    <div class="admin-topbar">
        <div><h1>Languages</h1><p class="muted">Manage mobile app languages and translations</p></div>
    </div>
    <div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Language Manager</h2>
                    <p class="muted">Manage mobile app languages and translations.</p>
                </div>
                <div class="actions">
                    <a class="btn" href="{{ route('admin.dashboard') }}">Back to Dashboard</a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert ok">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('admin.languages.update') }}">
                @csrf

                <div class="panel" style="margin-bottom:24px;">
                    <div class="panel-head">
                        <div>
                            <h3 class="text-xl font-semibold">1. Available Languages</h3>
                            <div class="muted">Add or edit supported mobile app languages.</div>
                        </div>
                    </div>

                    <div id="languages-list" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 16px; align-items: end; padding: 16px;">
                        <div class="muted font-bold">Code</div>
                        <div class="muted font-bold">Name</div>
                        <div></div>
                        @foreach(old('languages', $languages) as $index => $language)
                            <input type="text" name="languages[{{ $index }}][code]" value="{{ $language['code'] }}" placeholder="en" required>
                            <input type="text" name="languages[{{ $index }}][name]" value="{{ $language['name'] }}" placeholder="English" required>
                            <button type="button" class="btn danger" onclick="removeLanguage(this)">Remove</button>
                        @endforeach
                    </div>

                    <div class="actions" style="padding: 16px; border-top: 1px solid #eee;">
                        <button type="button" class="btn" onclick="addLanguage()">Add Language</button>
                        <button type="submit" class="btn primary">Save Languages</button>
                    </div>
                </div>
            </form>

            @if($selectedLocale)
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h3 class="text-xl font-semibold">2. Translations Editor</h3>
                        <div class="muted">Editing text for: <strong>{{ $selectedLocale }}</strong></div>
                    </div>
                </div>

                <div style="padding: 16px; background: #f9f9f9; border-bottom: 1px solid #eee;">
                    <label>Select Language to Edit</label>
                    <select onchange="window.location.href = '{{ route('admin.languages') }}?locale=' + this.value">
                        @foreach($languages as $language)
                            <option value="{{ $language['code'] }}" {{ $selectedLocale === $language['code'] ? 'selected' : '' }}>{{ $language['name'] }} ({{ $language['code'] }})</option>
                        @endforeach
                    </select>
                </div>

                <form method="post" action="{{ route('admin.translations.update') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $selectedLocale }}">

                    <div style="padding: 16px;">
                        <h4 style="margin-bottom: 16px;">Form Input Mode</h4>
                        <p class="muted" style="font-size: 13px; margin-bottom: 20px;">Edit each field individually. Longer text fields will automatically expand.</p>

                        <div id="translations-list">
                            @php
                                $allKeys = array_keys($masterKeys);
                                if (empty($allKeys)) {
                                    $allKeys = array_keys($translations);
                                }
                            @endphp

                            @foreach($allKeys as $key)
                                <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px dashed #eee;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <span style="font-family: monospace; font-weight: bold; color: #333; background: #eee; padding: 2px 6px; border-radius: 4px;">{{ $key }}</span>
                                        @if(isset($masterKeys[$key]))
                                            <span style="font-size: 12px; color: #888;">Source: <em>{{ $masterKeys[$key] }}</em></span>
                                        @endif
                                    </div>
                                    <textarea name="translations[{{ $key }}]" rows="2" style="width: 100%; min-height: 40px; resize: vertical;" placeholder="Enter translation for {{ $key }}...">{{ $translations[$key] ?? '' }}</textarea>
                                </div>
                            @endforeach

                            @if(empty($allKeys))
                                <div class="alert warn">No translation keys found. Run the mobile app to sync keys from code.</div>
                            @endif
                        </div>

                        <div class="actions" style="margin-top: 32px; padding: 20px; background: #f0f7ff; border-radius: 8px;">
                            <h4 style="margin-top: 0;">Bulk JSON Mode</h4>
                            <p class="muted" style="font-size: 12px; margin-bottom: 12px;">Pasting JSON here will overwrite the individual fields above when you click Save.</p>
                            <textarea name="translations_json" rows="10" style="font-family: monospace; background: #fff;">{{ $translationsJson }}</textarea>
                        </div>

                        <div class="actions" style="margin-top: 24px;">
                            <button type="submit" class="btn primary" style="padding: 12px 24px; font-size: 16px;">Save All Changes</button>
                        </div>
                    </div>
                </form>
            </div>
            @endif
        </div>
    </div>

    <script>
        function addLanguage() {
            const list = document.getElementById('languages-list');
            const index = list.querySelectorAll('input[name$="[code]"]').length;

            const codeInput = document.createElement('input');
            codeInput.type = 'text';
            codeInput.name = `languages[${index}][code]`;
            codeInput.placeholder = 'code';
            codeInput.required = true;

            const nameInput = document.createElement('input');
            nameInput.type = 'text';
            nameInput.name = `languages[${index}][name]`;
            nameInput.placeholder = 'Name';
            nameInput.required = true;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn danger';
            removeBtn.innerText = 'Remove';
            removeBtn.onclick = function() {
                codeInput.remove();
                nameInput.remove();
                removeBtn.remove();
            };

            list.appendChild(codeInput);
            list.appendChild(nameInput);
            list.appendChild(removeBtn);
        }

        function removeLanguage(button) {
            const btn = button;
            const nameInput = btn.previousElementSibling;
            const codeInput = nameInput.previousElementSibling;

            if(codeInput) codeInput.remove();
            if(nameInput) nameInput.remove();
            btn.remove();
        }
    </script>
</main></div>
@endsection
