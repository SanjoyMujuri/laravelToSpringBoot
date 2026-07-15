<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Tester — Dev Tool</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            padding: 2rem;
        }

        /* ── Header ── */
        .header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .header-badge {
            background: linear-gradient(135deg, #f97316, #ea580c);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #e2e8f0 30%, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ── Cards ── */
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .card-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .card-title span.dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #3b82f6;
            display: inline-block;
        }

        /* ── Forms ── */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
        }
        .form-group { display: flex; flex-direction: column; gap: 0.4rem; }
        .form-group label {
            font-size: 0.8rem;
            font-weight: 500;
            color: #94a3b8;
        }
        .form-group input,
        .form-group select {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 0.5rem;
            color: #e2e8f0;
            padding: 0.6rem 0.85rem;
            font-size: 0.875rem;
            font-family: 'Inter', sans-serif;
            transition: border-color 0.2s;
            outline: none;
            width: 100%;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .form-group select option { background: #1e293b; }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.6rem 1.25rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.18s;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #fff;
        }
        .btn-primary:hover { background: linear-gradient(135deg, #60a5fa, #3b82f6); transform: translateY(-1px); }
        .btn-success {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #fff;
        }
        .btn-success:hover { background: linear-gradient(135deg, #4ade80, #22c55e); transform: translateY(-1px); }
        .btn-outline {
            background: transparent;
            color: #94a3b8;
            border: 1px solid #334155;
        }
        .btn-outline:hover { color: #e2e8f0; border-color: #64748b; }
        .btn-row { display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; margin-top: 1rem; }

        /* ── Divider ── */
        .divider { border: none; border-top: 1px solid #334155; margin: 1.25rem 0; }

        /* ── Document Table ── */
        .doc-table { width: 100%; border-collapse: collapse; }
        .doc-table thead tr {
            background: #0f172a;
        }
        .doc-table th {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 1px solid #334155;
        }
        .doc-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #1e293b;
            font-size: 0.875rem;
            vertical-align: middle;
        }
        .doc-table tbody tr { transition: background 0.15s; }
        .doc-table tbody tr:hover { background: #1e293b; }

        .badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .badge-blue { background: rgba(59,130,246,0.15); color: #93c5fd; }
        .badge-green { background: rgba(34,197,94,0.15); color: #86efac; }

        .response-id {
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            color: #94a3b8;
            background: #0f172a;
            padding: 0.25rem 0.55rem;
            border-radius: 0.35rem;
            border: 1px solid #334155;
            word-break: break-all;
        }

        /* ── Direct Viewer ── */
        .viewer-frame {
            width: 100%;
            height: 78vh;
            border: none;
            border-radius: 0.75rem;
            background: #000;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #475569;
        }
        .empty-state .icon { font-size: 2.5rem; margin-bottom: 0.75rem; }
        .empty-state p { font-size: 0.9rem; }

        /* ── Alert ── */
        .alert {
            padding: 0.85rem 1.1rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 1rem;
        }
        .alert-warning { background: rgba(234,179,8,0.1); border: 1px solid rgba(234,179,8,0.25); color: #fde68a; }
        .alert-info    { background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.25); color: #bfdbfe; }

        /* ── Two-col layout ── */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        @media (max-width: 768px) { .two-col { grid-template-columns: 1fr; } }

        /* ── Quick test box ── */
        .quick-box {
            border: 1px dashed #334155;
            border-radius: 0.75rem;
            padding: 1.1rem;
            background: #0f172a;
        }
        .quick-box-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.65rem;
        }
    </style>
</head>
<body>

<!-- ── Header ── -->
<div class="header">
    <span class="header-badge">Dev Tool</span>
    <h1>Document Tester</h1>
</div>

<div class="alert alert-warning">
    ⚠️ This page is for development/testing only. It should be removed or protected before production deployment.
</div>

<!-- ══════════════════════════════════════════════════
     SECTION 1: Direct document view by response_id
     ══════════════════════════════════════════════════ -->
<div class="card">
    <div class="card-title"><span class="dot" style="background:#f97316"></span> Direct Document View (by Response ID)</div>

    <form method="GET" action="{{ route('document-tester.index') }}">
        {{-- preserve other query params --}}
        @if($familyMemberId)<input type="hidden" name="family_member_id" value="{{ $familyMemberId }}">@endif
        @if($districtId)<input type="hidden" name="district_id" value="{{ $districtId }}">@endif
        @if($mobileNo)<input type="hidden" name="mobile_no" value="{{ $mobileNo }}">@endif

        <div class="form-grid">
            <div class="form-group">
                <label>Response ID (Document Storage ID)</label>
                <input type="text" name="response_id"
                       value="{{ $responseId }}"
                       placeholder="e.g. abc123-uuid-from-db" />
            </div>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn-primary">🔍 Preview Document</button>
            @if($responseId)
                <a href="{{ route('document-tester.view', ['response_id' => $responseId]) }}"
                   target="_blank" class="btn btn-success">⬆ Open in New Tab</a>
            @endif
        </div>
    </form>

    @if($responseId)
        <hr class="divider">
        <div class="card-title"><span class="dot" style="background:#22c55e"></span> Preview: {{ $responseId }}</div>
        <iframe class="viewer-frame"
                src="{{ route('document-tester.view', ['response_id' => $responseId]) }}"
                title="Document Preview">
        </iframe>
    @endif
</div>

<!-- ══════════════════════════════════════════════════
     SECTION 2: Browse documents by family_member_id
     ══════════════════════════════════════════════════ -->
<div class="card">
    <div class="card-title"><span class="dot" style="background:#8b5cf6"></span> Browse Documents by Family Member</div>

    <form method="GET" action="{{ route('document-tester.index') }}" id="member-form">
        @if($responseId)<input type="hidden" name="response_id" value="{{ $responseId }}">@endif

        <div class="form-grid">
            <div class="form-group">
                <label>District</label>
                <select name="district_id" id="district_id" required>
                    <option value="">-- Select District --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ $d->id == $districtId ? 'selected' : '' }}>
                            {{ $d->name }} (LGD: {{ $d->lgd_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Mobile Number</label>
                <input type="text" name="mobile_no"
                       id="mobile_no"
                       value="{{ $mobileNo }}"
                       placeholder="Enter 10-digit mobile number" />
            </div>
            <div class="form-group">
                <label>Or Family Member ID (UUID) [Optional]</label>
                <input type="text" name="family_member_id"
                       id="family_member_id_input"
                       value="{{ $familyMemberId }}"
                       placeholder="UUID of the family member" />
            </div>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn-primary">🔎 Load Documents</button>
            @if($familyMemberId || $mobileNo || $districtId)
                <a href="{{ route('document-tester.index') }}" class="btn btn-outline">✕ Clear</a>
            @endif
        </div>
    </form>

    {{-- ── Matched Members by Mobile No ── --}}
    @if(!empty($matchedMembers))
        <hr class="divider">
        <div style="margin-bottom: 1rem;">
            <div class="card-title" style="margin-bottom: 0.5rem;"><span class="dot" style="background:#3b82f6"></span> Family Members found with Mobile No: {{ $mobileNo }}</div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @foreach($matchedMembers as $member)
                    <a href="{{ route('document-tester.index', array_filter([
                           'district_id' => $districtId,
                           'mobile_no' => $mobileNo,
                           'family_member_id' => $member->id,
                       ])) }}" 
                       class="btn {{ $member->id === $familyMemberId ? 'btn-primary' : 'btn-outline' }}"
                       style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">
                       {{ $member->member_name }} {{ $member->is_hof ? '(HoF)' : '' }} - Family Serial: #{{ $member->family_serial }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Dropdown: Switch member within same family ── --}}
    @if(!empty($membersList))
        <hr class="divider">
        <div class="form-group" style="max-width: 420px;">
            <label>Switch Member (same family)</label>
            <select id="member-switcher" onchange="switchMember(this.value)">
                @foreach($membersList as $m)
                    <option value="{{ $m->id }}"
                        {{ $m->id === $familyMemberId ? 'selected' : '' }}>
                        #{{ $m->family_serial ?? '?' }} — {{ $m->member_name }}
                        {{ $m->is_hof ? '(HoF)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    {{-- ── Documents Table ── --}}
    @if($familyMemberId)
        <hr class="divider">

        @if(empty($documents))
            <div class="empty-state">
                <div class="icon">📂</div>
                <p>No documents found for family member ID:<br>
                    <code style="color:#94a3b8">{{ $familyMemberId }}</code>
                </p>
            </div>
        @else
            <div class="alert alert-info" style="margin-bottom:1rem;">
                ✅ Found <strong>{{ count($documents) }}</strong> document(s) for this family member.
            </div>

            <div style="overflow-x:auto;">
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Document Type</th>
                            <th>Doc Type ID</th>
                            <th>Response ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $i => $doc)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <span class="badge badge-blue">{{ $doc['doc_name'] }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-green">{{ $doc['doc_type_id'] }}</span>
                                </td>
                                <td>
                                    <span class="response-id">{{ $doc['response_id'] }}</span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                                        {{-- Open in new tab --}}
                                        <a href="{{ $doc['view_url'] }}"
                                           target="_blank"
                                           class="btn btn-success"
                                           style="padding:0.35rem 0.8rem;font-size:0.78rem;">
                                            👁 View
                                        </a>
                                        {{-- Preview inline (reload page with response_id) --}}
                                        <a href="{{ route('document-tester.index', array_filter([
                                               'response_id'       => $doc['response_id'],
                                               'family_member_id'  => $familyMemberId,
                                               'district_id'       => $districtId,
                                               'mobile_no'         => $mobileNo,
                                           ])) }}"
                                           class="btn btn-outline"
                                           style="padding:0.35rem 0.8rem;font-size:0.78rem;">
                                            🖼 Preview
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>

{{-- ── Quick Reference ── --}}
<div class="card">
    <div class="card-title"><span class="dot" style="background:#64748b"></span> Quick Reference — Document Types</div>
    <div style="overflow-x:auto;">
        <table class="doc-table">
            <thead>
                <tr>
                    <th>Doc Type ID</th>
                    <th>Document Name</th>
                    <th>Allowed Extensions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($docMasterMap as $typeId => $doc)
                    <tr>
                        <td><span class="badge badge-blue">{{ $typeId }}</span></td>
                        <td>{{ $doc['doc_name'] }}</td>
                        <td style="color:#64748b;font-size:0.78rem;">{{ $doc['extensions'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
/**
 * When the user picks a different member from the dropdown,
 * reload the page preserving other query parameters.
 */
function switchMember(memberId) {
    const url = new URL(window.location.href);
    url.searchParams.set('family_member_id', memberId);
    window.location.href = url.toString();
}
</script>

</body>
</html>
