@switch($icon)
    @case('dashboard')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="10" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="16" width="6" height="4" rx="1"/></svg>
        @break
    @case('company') @case('vendor')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M2 21h20M8 7h2M8 11h2M13 7h2M13 11h2M18 21v-8h2v8"/></svg>
        @break
    @case('users') @case('account') @case('contact')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="10" r="2"/><path d="M3 20a6 6 0 0 1 12 0M15 16a4 4 0 0 1 6 4"/></svg>
        @break
    @case('lead') @case('opportunity') @case('activity') @case('leaderboard')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5M4 19h16M8 15l3-4 3 2 5-7"/><path d="M16 6h3v3"/></svg>
        @break
    @case('project') @case('board') @case('epic')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5h16v10H4M8 19h12M8 9h8M8 12h5"/></svg>
        @break
    @case('ticket') @case('note') @case('comment')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4V6a2 2 0 0 1 1-1.7"/><path d="M8 9h8M8 13h5"/></svg>
        @break
    @case('timeline')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="10" cy="18" r="2"/></svg>
        @break
    @case('queue')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h12v4H4zM4 11h12v4H4zM4 17h8v3H4z"/><circle cx="19" cy="17" r="3"/><path d="M19 15v2l1 1"/></svg>
        @break
    @case('hris')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 20a6 6 0 0 1 12 0M17 5h4M19 3v4M17 12h4M17 16h4M17 20h4"/></svg>
        @break
    @case('permissions')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6z"/><circle cx="12" cy="11" r="2"/><path d="M12 13v3"/></svg>
        @break
    @case('identity')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2.5"/><path d="M5.5 16a4 4 0 0 1 7 0M15 10h3M15 14h3"/></svg>
        @break
    @case('announcement')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 14V9a2 2 0 0 1 2-2h3l9-4v17l-9-4H6a2 2 0 0 1-2-2Z"/><path d="m8 16 1.5 5h4L11 17M21 9a4 4 0 0 1 0 5"/></svg>
        @break
    @case('announcement-manage')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h12v17H6zM9 2h6v4H9zM9 11h6M9 15h3"/><path d="m14 16 1.5 1.5L19 14"/></svg>
        @break
    @case('integration')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 7V4M16 7V4M7 8h10v5a5 5 0 0 1-10 0V8ZM12 18v3M8 21h8M4 10v4M20 10v4"/></svg>
        @break
    @case('company-map')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20V8l6-4 6 4v12M15 12h6v8M6 11h1M10 11h1M6 15h1M10 15h1M2 20h20"/><path d="m16 8 2-2 2 2M18 6v6"/></svg>
        @break
    @case('job-log')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h12v16H4V8zM8 4v4H4M9 13h8M9 17h5"/><path d="m6 12 1 1 2-2"/></svg>
        @break
    @case('email-queue')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="13" rx="2"/><path d="m4 7 8 6 8-6M8 21h8M12 18v3"/></svg>
        @break
    @case('sliders')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="18" r="2"/></svg>
        @break
    @case('workflow')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="6" rx="1"/><rect x="14" y="15" width="7" height="6" rx="1"/><path d="M6.5 9v4a3 3 0 0 0 3 3H14M12 13l2 3-2 3"/></svg>
        @break
    @case('org-chart')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="5" rx="1"/><rect x="2" y="16" width="6" height="5" rx="1"/><rect x="16" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M5 16v-4h14v4"/></svg>
        @break
    @case('numbering')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16M4 16h16M9 4 7 20M17 4l-2 16"/></svg>
        @break
    @case('health')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l3-7 4 14 3-7h4"/><path d="M3 4v16M21 4v16"/></svg>
        @break
    @case('audit')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4H5v17h14V4h-3M9 3h6v4H9zM8 12h8M8 16h5"/><path d="m15 16 1.5 1.5L20 14"/></svg>
        @break
    @case('notification')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
        @break
    @case('document') @case('document-type') @case('bundle')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6zM14 3v5h5M9 13h6M9 17h6"/></svg>
        @break
    @case('upload')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M8 8l4-4 4 4M5 14v5h14v-5"/></svg>
        @break
    @case('verification')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="m8 12 2.5 2.5L16 9"/></svg>
        @break
    @case('settings')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m4.9 4.9 2 1.4M17.1 17.7l2 1.4M4 12H2M22 12h-2M4.9 19.1l2-1.4M17.1 6.3l2-1.4M12 4V2M12 22v-2"/></svg>
        @break
    @case('calendar')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h3M13 14h3M8 17h3"/></svg>
        @break
    @case('my-approvals')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 8l8 5 8-5"/><path d="m15 16 2 2 4-4"/></svg>
        @break
    @case('attendance')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M5 4l-2 3M19 4l2 3"/></svg>
        @break
    @case('leave-summary')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="13" height="16" rx="2"/><path d="M7 2v4M12 2v4M3 9h13M7 13h2M7 16h2"/><path d="M18 13v7M21 16h-6"/></svg>
        @break
    @case('leave-request')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 9h18"/><path d="M12 17s-3-1.8-3-3.7a1.8 1.8 0 0 1 3-1.2 1.8 1.8 0 0 1 3 1.2C15 15.2 12 17 12 17Z"/></svg>
        @break
    @case('overtime-summary')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="12" r="8"/><path d="M10 7v5l3 2M20 5v6M17 8h6M18 17v4M21 17v4"/></svg>
        @break
    @case('overtime-request')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M19 3v5M16.5 5.5h5"/></svg>
        @break
    @case('holiday')
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M4.9 4.9 7 7M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>
        @break
    @case('finance')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9h18M5 9v10M9 9v10M15 9v10M19 9v10M3 20h18M12 3 3 7h18z"/><circle cx="18" cy="15" r="3"/><path d="M18 13.5v3M16.8 14.4h2.4"/></svg>
        @break
    @case('payroll')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18M7 15h4M16 13v4M14 15h4"/><path d="M7 5V3h10v2"/></svg>
        @break
    @case('claim-management')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h2"/><circle cx="16" cy="16" r="3"/><path d="M16 14.5v3M14.8 15.4h2.4"/></svg>
        @break
    @case('reimbursement-summary')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 11h5"/><path d="M8 16v-2M11 16v-4M14 16v-6M17 16v-3"/></svg>
        @break
    @case('cash-advance')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h16a2 2 0 0 1 2 2v10H5a2 2 0 0 1-2-2zM3 7l2-3h14"/><path d="M21 12h-5a2 2 0 0 0 0 4h5M17 14h.01"/></svg>
        @break
    @case('claim-list')
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h13v16H7zM4 6H3v15h13v-2"/><path d="M10 8h7M10 12h7M10 16h4"/></svg>
        @break
    @case('toggle')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="10" rx="5"/><circle cx="16" cy="12" r="3"/></svg>
        @break
    @case('grid')
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
        @break
    @default
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/></svg>
@endswitch
