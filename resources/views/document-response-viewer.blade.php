<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Document by Response ID — Annapurna Yojana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-primary: #0a0f1d;
            --bg-card: #131c31;
            --bg-input: #0c1326;
            --border-color: #263554;
            --border-focus: #38bdf8;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --text-dim: #64748b;
            --accent-blue: #3b82f6;
            --accent-cyan: #38bdf8;
            --accent-emerald: #10b981;
            --accent-amber: #f59e0b;
            --accent-rose: #f43f5e;
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --shadow-card: 0 10px 25px -5px rgba(0, 0, 0, 0.5), 0 8px 10px -6px rgba(0, 0, 0, 0.5);
        }

        body {
            background-color: var(--bg-primary);
            background-image: 
                radial-gradient(at 0% 0%, rgba(56, 189, 248, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.08) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            padding: 2rem;
            line-height: 1.5;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ── Header ── */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.75rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--border-color);
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .header-badge {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            padding: 0.3rem 0.75rem;
            border-radius: 999px;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.3);
        }
        .header h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.65rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffffff 30%, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.02em;
        }
        .header-sub {
            font-size: 0.825rem;
            color: var(--text-muted);
            margin-top: 0.2rem;
        }
        .header-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.825rem;
            color: var(--text-muted);
            text-decoration: none;
            padding: 0.5rem 0.9rem;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            transition: all 0.2s;
        }
        .header-nav-link:hover {
            color: #fff;
            border-color: #475569;
            background: rgba(255, 255, 255, 0.05);
        }

        /* ── Cards ── */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 1.65rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-card);
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .card-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .card-title span.dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }

        /* ── Search Input Box & Dropdown ── */
        .search-box-wrap {
            display: grid;
            grid-template-columns: 280px 1fr auto auto;
            gap: 0.75rem;
            align-items: center;
            width: 100%;
        }
        @media (max-width: 860px) {
            .search-box-wrap {
                grid-template-columns: 1fr;
            }
        }
        .search-select-field {
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
            background: var(--bg-input);
            border: 1.5px solid var(--border-color);
            padding: 0.85rem 1.15rem;
            border-radius: 0.65rem;
            color: var(--text-main);
            transition: all 0.2s ease;
            outline: none;
            width: 100%;
            cursor: pointer;
        }
        .search-select-field:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
            background: #0f172e;
        }
        .search-select-field option {
            background: #131c31;
            color: var(--text-main);
        }
        .search-input-field {
            width: 100%;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.95rem;
            background: var(--bg-input);
            border: 1.5px solid var(--border-color);
            padding: 0.85rem 1.15rem;
            border-radius: 0.65rem;
            color: #38bdf8;
            transition: all 0.2s ease;
            outline: none;
        }
        .search-input-field:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
            background: #0f172e;
        }
        .search-input-field::placeholder {
            color: #475569;
            font-family: 'Inter', sans-serif;
            font-size: 0.875rem;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.35rem;
            border-radius: 0.55rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.18s ease;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            white-space: nowrap;
        }
        .btn:active {
            transform: scale(0.98);
        }
        .btn-cyan {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #fff;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
        }
        .btn-cyan:hover {
            background: linear-gradient(135deg, #38bdf8, #0284c7);
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: #fff;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #60a5fa, #2563eb);
            transform: translateY(-1px);
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-muted);
            border: 1px solid var(--border-color);
        }
        .btn-outline:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.08);
            border-color: #475569;
        }
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 0.45rem;
        }

        /* ── Badges ── */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1;
        }
        .badge-cyan { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.3); }
        .badge-blue { background: rgba(59, 130, 246, 0.15); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-green { background: rgba(16, 185, 129, 0.15); color: #86efac; border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-purple { background: rgba(139, 92, 246, 0.15); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.3); }
        .badge-amber { background: rgba(245, 158, 11, 0.15); color: #fde68a; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-red { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); }

        .response-id-code {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.825rem;
            color: #38bdf8;
            background: #090e1a;
            padding: 0.35rem 0.65rem;
            border-radius: 0.4rem;
            border: 1px solid #1e293b;
            word-break: break-all;
            display: inline-block;
        }

        /* ── Divider ── */
        .divider {
            border: none;
            border-top: 1px solid var(--border-color);
            margin: 1.5rem 0;
        }

        /* ── Grid Layouts ── */
        .result-layout {
            display: grid;
            grid-template-columns: 390px 1fr;
            gap: 1.5rem;
            margin-top: 1.25rem;
        }
        @media (max-width: 1024px) {
            .result-layout {
                grid-template-columns: 1fr;
            }
        }

        .meta-card {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.35rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .meta-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .meta-label {
            font-size: 0.725rem;
            font-weight: 600;
            color: var(--text-dim);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .meta-val {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .meta-val-highlight {
            color: #38bdf8;
            font-weight: 600;
        }

        /* ── Live Viewer Frame ── */
        .viewer-container {
            background: #020617;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.6);
        }
        .viewer-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #0b1329;
            padding: 0.75rem 1.15rem;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .viewer-info {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .viewer-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .viewer-frame {
            width: 100%;
            height: 740px;
            border: none;
            background: #090e1a;
            display: block;
        }

        /* ── Alerts ── */
        .alert {
            padding: 0.95rem 1.25rem;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            line-height: 1.4;
        }
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #fde68a;
        }
        .alert-info {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.25);
            color: #bfdbfe;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #86efac;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 4rem 1.5rem;
            color: var(--text-dim);
        }
        .empty-state .icon {
            font-size: 3.25rem;
            margin-bottom: 0.85rem;
            opacity: 0.85;
        }
        .empty-state h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.4rem;
        }
        .empty-state p {
            font-size: 0.875rem;
            max-width: 480px;
            margin: 0 auto;
        }

        /* ── Toast ── */
        #toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #1e293b;
            color: #fff;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            border: 1px solid #38bdf8;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            display: none;
            z-index: 999999;
            font-size: 0.85rem;
            animation: fadeIn 0.2s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- ── Header ── -->
    <div class="header">
        <div class="header-left">
            <span class="header-badge">Direct Lookup</span>
            <div>
                <h1>Document Viewer by Response ID</h1>
                <p class="header-sub">Fetches database metadata from <code>dbt_apy.family_member_documents</code> and streams live from document storage</p>
            </div>
        </div>
        <div>
            <a href="{{ route('document-tester.index') }}" class="header-nav-link" id="link-family-tester">
                <span>👥</span> Open Family Member Document Tester →
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-warning">
            <span>❌</span>
            <div>{{ session('error') }}</div>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    <!-- ── Main Search Card ── -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <span class="dot" style="background:#38bdf8"></span>
                <span>Enter Document Response ID</span>
            </div>
            <span class="badge badge-cyan">Query Target: dbt_apy.family_member_documents</span>
        </div>

        <form method="GET" action="{{ route('document-tester.response-viewer') }}" id="form-response-lookup">
            <div class="search-box-wrap">
                <select name="district_id" id="district_id" class="search-select-field">
                    <option value="">-- All Districts (Auto Zone Scan) --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ (string)$d->id === (string)$districtId ? 'selected' : '' }}>
                            {{ $d->name }} (LGD: {{ $d->lgd_code }})
                        </option>
                    @endforeach
                </select>

                <input type="text" 
                       name="response_id" 
                       id="response_id" 
                       class="search-input-field" 
                       value="{{ $responseId }}" 
                       placeholder="Enter response_id (e.g. 20241015143000_66a2b89c... or document UUID)" 
                       required 
                       autofocus 
                       autocomplete="off" />
                <button type="submit" class="btn btn-cyan" id="btn-submit">
                    <span>🔎</span> View Document
                </button>
                @if($searched || $districtId)
                    <a href="{{ route('document-tester.response-viewer', ['clear' => 1]) }}" class="btn btn-outline" id="btn-clear">
                        ✕ Clear
                    </a>
                @endif
            </div>
        </form>

        @if($searched)
            <hr class="divider">

            @if($result && $result['found'])
                <!-- ── Success Alert ── -->
                <div class="alert alert-success">
                    <span>✅</span>
                    <div>
                        Document record found in <strong>dbt_apy.family_member_documents</strong> via database connection: 
                        <span class="badge badge-purple" style="font-family:'JetBrains Mono',monospace;">{{ $result['connection'] }}</span>
                    </div>
                </div>

                <div class="result-layout">
                    <!-- ── Left Column: Metadata ── -->
                    <div class="meta-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;">
                            <h3 style="font-size:0.95rem;font-weight:700;color:var(--text-main);font-family:'Outfit',sans-serif;">
                                📋 Database Record
                            </h3>
                            @if($result['is_deleted'])
                                <span class="badge badge-red">Soft Deleted</span>
                            @else
                                <span class="badge badge-green">Active</span>
                            @endif
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Document Type</span>
                            <div class="meta-val">
                                <span class="meta-val-highlight">{{ $result['doc_name'] }}</span>
                                <span class="badge badge-cyan">Type {{ $result['doc_type_id'] }}</span>
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Beneficiary Member</span>
                            <div class="meta-val">
                                <span style="font-weight:600;">{{ $result['member_name'] }}</span>
                                @if($result['is_hof'])
                                    <span class="badge badge-amber">HoF</span>
                                @elseif($result['family_serial'])
                                    <span class="badge badge-blue">#{{ $result['family_serial'] }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Family ID</span>
                            <div class="meta-val">
                                <span style="font-family:'JetBrains Mono',monospace;color:#a5b4fc;">{{ $result['family_id'] }}</span>
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Mobile Number</span>
                            <div class="meta-val">
                                <span>{{ $result['mobile_no'] ?: 'N/A' }}</span>
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">District & LGD Code</span>
                            <div class="meta-val">
                                <span>{{ $result['district_name'] }}</span>
                                @if($result['lgd_district_code'])
                                    <span class="badge badge-purple">LGD: {{ $result['lgd_district_code'] }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Uploaded / Created At</span>
                            <div class="meta-val" style="font-size:0.825rem;color:var(--text-muted);">
                                {{ $result['created_at'] ? \Carbon\Carbon::parse($result['created_at'])->format('d M Y, h:i A') : 'N/A' }}
                            </div>
                        </div>

                        <div class="meta-item">
                            <span class="meta-label">Response ID</span>
                            <div>
                                <span class="response-id-code">{{ $result['response_id'] }}</span>
                            </div>
                        </div>

                        @if($result['family_member_id'] && $result['district'])
                            <div style="margin-top:0.5rem;">
                                <a href="{{ route('document-tester.index', ['district_id' => $result['district']->id, 'family_member_id' => $result['family_member_id']]) }}" 
                                   class="btn btn-outline btn-sm" 
                                   style="width:100%;">
                                    👥 Browse all docs for this member
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- ── Right Column: Interactive Live Document Viewer ── -->
                    <div class="viewer-container">
                        <div class="viewer-toolbar">
                            <div class="viewer-info">
                                <span>📄</span>
                                <strong>{{ $result['doc_name'] }}</strong>
                                <span style="color:var(--text-dim);">|</span>
                                <span style="font-family:'JetBrains Mono',monospace;font-size:0.75rem;">{{ Str::limit($result['response_id'], 28) }}</span>
                            </div>
                            <div class="viewer-controls">
                                <button type="button" class="btn btn-outline btn-sm" onclick="copyToClipboard('{{ $result['view_url'] }}', 'Direct URL copied!')">
                                    📋 Copy Link
                                </button>
                                <a href="{{ $result['view_url'] }}" target="_blank" class="btn btn-cyan btn-sm" id="btn-open-tab">
                                    👁 Open in New Tab
                                </a>
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleFullscreen('doc-frame')">
                                    ⛶ Fullscreen
                                </button>
                            </div>
                        </div>

                        <iframe id="doc-frame" 
                                class="viewer-frame" 
                                src="{{ $result['view_url'] }}" 
                                title="Document Viewer">
                        </iframe>
                    </div>
                </div>
            @else
                <!-- ── Not Found in Database ── -->
                <div class="alert alert-warning">
                    <span>⚠️</span>
                    <div>
                        No record found in <strong>dbt_apy.family_member_documents</strong> for response_id <code>{{ $responseId }}</code> across zone database connections.
                    </div>
                </div>

                <div class="viewer-container" style="margin-top: 1.25rem;">
                    <div class="viewer-toolbar">
                        <div class="viewer-info">
                            <span>🌐</span>
                            <strong>Direct Document Storage Service Preview</strong>
                            <span style="color:var(--text-dim);">|</span>
                            <span style="font-family:'JetBrains Mono',monospace;font-size:0.75rem;">{{ $responseId }}</span>
                        </div>
                        <div class="viewer-controls">
                            <a href="{{ route('document-tester.view', ['response_id' => $responseId]) }}" target="_blank" class="btn btn-cyan btn-sm">
                                👁 Open in New Tab
                            </a>
                            <button type="button" class="btn btn-outline btn-sm" onclick="toggleFullscreen('doc-frame-fallback')">
                                ⛶ Fullscreen
                            </button>
                        </div>
                    </div>

                    <iframe id="doc-frame-fallback" 
                            class="viewer-frame" 
                            src="{{ route('document-tester.view', ['response_id' => $responseId]) }}" 
                            title="Fallback Document Viewer">
                    </iframe>
                </div>
            @endif
        @else
            <!-- ── Initial Empty State ── -->
            <div class="empty-state">
                <div class="icon">🔍</div>
                <h3>Ready to View Document</h3>
                <p>Paste or enter any <strong>response_id</strong> above to look up its record in <code>dbt_apy.family_member_documents</code> and stream the file live.</p>
            </div>
        @endif
    </div>

</div>

<!-- ── Toast ── -->
<div id="toast"></div>

<script>
function copyToClipboard(text, message = 'Copied to clipboard!') {
    navigator.clipboard.writeText(text).then(() => {
        showToast(message);
    }).catch(err => {
        showToast('Failed to copy: ' + err);
    });
}

function showToast(message) {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.style.display = 'block';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 2500);
}

function toggleFullscreen(frameId) {
    const el = document.getElementById(frameId);
    if (!el) return;

    if (!document.fullscreenElement) {
        if (el.requestFullscreen) {
            el.requestFullscreen();
        } else if (el.webkitRequestFullscreen) {
            el.webkitRequestFullscreen();
        } else if (el.msRequestFullscreen) {
            el.msRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        }
    }
}
</script>

</body>
</html>
