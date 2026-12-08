<div class="{{ $requestNumberClass ?? '' }}">{{ $claim->request_number ?: 'Nomor belum tersedia' }}</div>
<div class="{{ $requestDateClass ?? 'small text-secondary' }}">{{ $claim->effective_submission_date_label }} {{ $claim->effective_submission_date?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?: '—' }}</div>
