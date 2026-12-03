{{-- Strictly Read-Only Chronological Surgery Lifecycle Timeline --}}
@if(isset($lifecycleTimeline) && $lifecycleTimeline->isNotEmpty())
<div class="card shadow-sm border-0 mt-4" style="border-radius: 0.75rem; background: var(--card);">
    <div class="card-header border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(0,0,0,0.015);">
        <h6 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display);">
            <i class="bi bi-clock-history text-primary"></i>Complete Surgery Lifecycle Timeline ({{ $lifecycleTimeline->count() }} Recorded Events)
        </h6>
        <span class="badge bg-secondary-subtle text-secondary border">Read-Only Audit Trail</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4 py-2 text-nowrap">Date &amp; Time</th>
                        <th class="py-2">Event</th>
                        <th class="py-2 text-nowrap">Ref</th>
                        <th class="py-2">Status Transition</th>
                        <th class="py-2">Reason / Remarks</th>
                        <th class="pe-4 py-2 text-nowrap">Performed By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lifecycleTimeline as $ev)
                        <tr>
                            <td class="ps-4 text-nowrap text-muted">
                                {{ $ev['timestamp'] ? $ev['timestamp']->format('M d, Y h:i A') : '—' }}
                            </td>
                            <td class="fw-semibold">
                                <span class="badge {{ $ev['badge_class'] ?? 'bg-secondary' }}">{{ $ev['event_name'] }}</span>
                            </td>
                            <td class="text-nowrap font-monospace text-muted">{{ $ev['record_ref'] ?? '—' }}</td>
                            <td class="text-nowrap">
                                @if(!empty($ev['previous_status']) && !empty($ev['new_status']))
                                    <span class="badge bg-light text-dark border">{{ $ev['previous_status'] }}</span>
                                    <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $ev['new_status'] }}</span>
                                @elseif(!empty($ev['new_status']))
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $ev['new_status'] }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td style="max-width: 340px; white-space: normal; word-break: break-word;">
                                {{ $ev['reason_or_remarks'] ?: '—' }}
                            </td>
                            <td class="pe-4 text-nowrap fw-semibold">
                                {{ $ev['performed_by'] ?? 'System' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
