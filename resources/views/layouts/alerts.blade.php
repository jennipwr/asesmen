@php
    $flashTypes = [
        'success' => ['title' => 'Berhasil', 'icon' => 'ti-circle-check'],
        'error' => ['title' => 'Terjadi kesalahan', 'icon' => 'ti-circle-x'],
        'warning' => ['title' => 'Perhatian', 'icon' => 'ti-alert-triangle'],
        'info' => ['title' => 'Informasi', 'icon' => 'ti-info-circle'],
    ];

    $flashMessages = [];

    foreach ($flashTypes as $type => $settings) {
        $messages = (array) session($type, []);

        if ($type === 'error') {
            $messages = array_merge($messages, (array) session('danger', []), $errors->all());
        }

        $messages = array_values(array_unique(array_filter($messages, function ($message) {
            return is_string($message) && trim($message) !== '';
        })));

        if ($messages !== []) {
            $flashMessages[$type] = $messages;
        }
    }
@endphp

@once
    <link rel="stylesheet" href="{{ asset('assets/css/layouts/alerts.css') }}">
@endonce

@foreach ($flashMessages as $type => $messages)
    <div
        class="alert probisa-alert probisa-alert--{{ $type }} fade show"
        role="{{ in_array($type, ['error', 'warning'], true) ? 'alert' : 'status' }}"
    >
        <span class="probisa-alert-icon" aria-hidden="true">
            <i class="ti {{ $flashTypes[$type]['icon'] }}"></i>
        </span>

        <div class="probisa-alert-content">
            <div class="probisa-alert-title">{{ $flashTypes[$type]['title'] }}</div>

            @if (count($messages) === 1)
                <div>{{ $messages[0] }}</div>
            @else
                <ul>
                    @foreach ($messages as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <button
            type="button"
            class="probisa-alert-close"
            data-bs-dismiss="alert"
            aria-label="Tutup pesan"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>
@endforeach
